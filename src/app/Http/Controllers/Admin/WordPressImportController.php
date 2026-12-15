<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RedirectRule;
use App\Models\SecurityLog;
use App\Services\MovableTypeImporter;
use App\Services\TranslationService;
use App\Services\WordPressImporter;
use Illuminate\Http\Request;

class WordPressImportController extends Controller
{
    public function index()
    {
        return view('admin.import.wordpress', [
            'languages' => TranslationService::LANGUAGES,
            'redirects' => RedirectRule::latest('id')->take(50)->get(),
        ]);
    }

    public function handle(Request $request)
    {
        $request->validate([
            'wxr_file' => ['required', 'file', 'max:32768'],
            'mode' => ['required', 'in:dry_run,import'],
            'duplicate_mode' => ['nullable', 'in:skip,overwrite'],
            'source_lang' => ['nullable', 'in:' . implode(',', TranslationService::supportedCodes())],
        ]);

        $file = $request->file('wxr_file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['xml', 'wxr', 'txt', 'mt'], true)) {
            return back()->with('error', __('WordPress（.xml）または Movable Type 形式（.txt）のエクスポートファイルを選択してください。'));
        }

        $rawContent = (string) file_get_contents($file->getRealPath());
        $trimmedHead = ltrim($rawContent);
        $isXml = in_array($ext, ['xml', 'wxr'], true) || str_starts_with($trimmedHead, '<?xml') || str_starts_with($trimmedHead, '<rss');
        $formatLabel = $isXml ? 'WordPress (WXR)' : __('Movable Type 形式');

        try {
            if ($request->input('mode') === 'dry_run') {
                $analysis = $isXml
                    ? WordPressImporter::analyze($rawContent)
                    : MovableTypeImporter::analyze($rawContent);
                return back()
                    ->with('status', __(':format のドライラン解析が完了しました。内容を確認してから本移行を実行してください。', ['format' => $formatLabel]))
                    ->with('wp_analysis', $analysis);
            }

            set_time_limit(180);
            $options = [
                'duplicate_mode' => $request->input('duplicate_mode', 'skip'),
                'import_comments' => $request->boolean('import_comments', true),
                'download_images' => $request->boolean('download_images', false),
                'apply_watermark' => $request->boolean('apply_watermark', false),
                'create_redirects' => $request->boolean('create_redirects', true),
                'source_lang' => $request->input('source_lang', 'ja'),
            ];
            $report = $isXml
                ? WordPressImporter::import($rawContent, (int) auth()->id(), $options)
                : MovableTypeImporter::import($rawContent, (int) auth()->id(), $options);

            SecurityLog::record('admin_action', 'info', [
                'action' => $isXml ? 'wp_import' : 'mt_import',
                'posts' => $report['posts_imported'],
                'pages' => $report['pages_imported'],
                'comments' => $report['comments_imported'],
                'images' => $report['images_downloaded'],
                'redirects' => $report['redirects_created'],
            ]);

            return back()
                ->with('status', "{$formatLabel} の移行が完了しました（記事 {$report['posts_imported']} 件・固定ページ {$report['pages_imported']} 件・コメント {$report['comments_imported']} 件・画像 {$report['images_downloaded']} 枚・301リダイレクト {$report['redirects_created']} 件）。")
                ->with('wp_report', $report);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return back()->with('error', __('インポート処理中にエラーが発生しました: ') . $e->getMessage());
        }
    }

    public function destroyRedirect(RedirectRule $redirectRule)
    {
        $redirectRule->delete();
        RedirectRule::clearCache();
        return back()->with('status', __('リダイレクトルールを削除しました。'));
    }
}
