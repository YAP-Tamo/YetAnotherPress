<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Download;
use App\Models\Media;
use App\Models\Post;
use App\Models\PostRevision;
use App\Models\SecurityLog;
use App\Models\SiteSetting;
use App\Models\Tag;
use App\Services\DiscordNotifier;
use App\Services\GeminiService;
use App\Services\GrowthService;
use App\Services\ImagePipeline;
use App\Services\SafeMarkdown;
use App\Services\TranslationService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->query('type', 'post');
        if (!in_array($type, ['post', 'page'], true)) {
            $type = 'post';
        }

        $posts = Post::where('type', $type)
            ->with(['category', 'user'])
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.posts.index', compact('posts', 'type'));
    }

    public function create(Request $request)
    {
        $type = $request->query('type', 'post') === 'page' ? 'page' : 'post';
        return view('admin.posts.form', [
            'post' => new Post(['type' => $type, 'status' => 'draft', 'allow_comments' => $type === 'post']),
            'categories' => Category::orderBy('sort_order')->get(),
            'tags' => Tag::orderBy('name')->get(),
            'mediaItems' => Media::latest()->take(24)->get(),
            'downloads' => Download::where('is_published', true)->latest()->take(30)->get(),
            'imageSettings' => ImagePipeline::settings(),
            'aiSummary' => GeminiService::settingsSummary(),
            'autoTranslateDefault' => SiteSetting::getValue('auto_translate_post_on_publish', '0') === '1',
            'languages' => TranslationService::LANGUAGES,
            'translationsMap' => collect(),
            'revisions' => collect(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validatePost($request);
        $data['user_id'] = auth()->id();
        $data['content_html'] = SafeMarkdown::toHtml($data['content_md']);
        $data['slug'] = $this->uniqueSlug($data['slug'] ?: $data['title']);
        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        $post = Post::create($data);
        $this->syncTags($post, $request->input('tags', []), (string) $request->input('new_tags', ''));

        PostRevision::create([
            'post_id' => $post->id,
            'user_id' => auth()->id(),
            'title' => $post->title,
            'content_md' => $post->content_md,
            'created_at' => now(),
        ]);

        SecurityLog::record('admin_action', 'info', ['action' => 'post_create', 'post_id' => $post->id, 'title' => $post->title]);

        $autoTranslated = false;
        if ($post->status === 'published') {
            GrowthService::onPostPublished($post);
            $autoTranslated = $this->scheduleAutoTranslateIfRequested($request, $post);
        } elseif ($post->status === 'pending_review') {
            $authorName = auth()->user()->name ?? 'Author';
            app()->terminating(fn () => DiscordNotifier::notifyReviewRequest($post, $authorName));
        }

        return redirect()->route('admin.posts.edit', $post)->with(
            'status',
            $autoTranslated ? __('保存しました（他言語への自動翻訳をバックグラウンドで実行中です）。') : __('保存しました。')
        );
    }

    public function edit(Post $post)
    {
        return view('admin.posts.form', [
            'post' => $post->load('tags'),
            'categories' => Category::orderBy('sort_order')->get(),
            'tags' => Tag::orderBy('name')->get(),
            'mediaItems' => Media::latest()->take(24)->get(),
            'downloads' => Download::where('is_published', true)->latest()->take(30)->get(),
            'imageSettings' => ImagePipeline::settings(),
            'aiSummary' => GeminiService::settingsSummary(),
            'autoTranslateDefault' => SiteSetting::getValue('auto_translate_post_on_publish', '0') === '1',
            'languages' => TranslationService::LANGUAGES,
            'translationsMap' => $post->translations()->get()->keyBy('lang'),
            'revisions' => $post->revisions()->with('user')->take(15)->get(),
        ]);
    }

    public function update(Request $request, Post $post)
    {
        $data = $this->validatePost($request, $post->id);
        $data['content_html'] = SafeMarkdown::toHtml($data['content_md']);
        $data['slug'] = $this->uniqueSlug($data['slug'] ?: $data['title'], $post->id);
        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = $post->published_at ?? now();
        }

        $wasPublished = $post->status === 'published';
        $changed = $post->content_md !== $data['content_md'] || $post->title !== $data['title'];
        $post->update($data);
        $this->syncTags($post, $request->input('tags', []), (string) $request->input('new_tags', ''));

        if ($changed) {
            PostRevision::create([
                'post_id' => $post->id,
                'user_id' => auth()->id(),
                'title' => $post->title,
                'content_md' => $post->content_md,
                'created_at' => now(),
            ]);
        }

        $autoTranslated = false;
        if (!$wasPublished && $post->status === 'published') {
            GrowthService::onPostPublished($post);
        } elseif ($post->status === 'pending_review') {
            $authorName = auth()->user()->name ?? 'Author';
            app()->terminating(fn () => DiscordNotifier::notifyReviewRequest($post, $authorName));
        }
        if ($post->status === 'published') {
            $autoTranslated = $this->scheduleAutoTranslateIfRequested($request, $post);
        }

        SecurityLog::record('admin_action', 'info', ['action' => 'post_update', 'post_id' => $post->id]);

        return redirect()->route('admin.posts.edit', $post)->with(
            'status',
            $autoTranslated ? __('更新しました（他言語への自動翻訳をバックグラウンドで実行中です）。') : __('更新しました。')
        );
    }

    public function destroy(Post $post)
    {
        $type = $post->type;
        $title = $post->title;
        $post->delete();
        SecurityLog::record('admin_action', 'warning', ['action' => 'post_delete', 'title' => $title]);

        return redirect()->route('admin.posts.index', ['type' => $type])->with('status', __('削除しました。'));
    }

    public function restoreRevision(Post $post, PostRevision $revision)
    {
        abort_if($revision->post_id !== $post->id, 404);

        $post->update([
            'title' => $revision->title,
            'content_md' => $revision->content_md,
            'content_html' => SafeMarkdown::toHtml($revision->content_md),
        ]);

        SecurityLog::record('admin_action', 'info', ['action' => 'post_restore_revision', 'post_id' => $post->id, 'revision_id' => $revision->id]);

        return redirect()->route('admin.posts.edit', $post)->with('status', __('リビジョンから復元しました。'));
    }

    public function previewMarkdown(Request $request)
    {
        $md = (string) $request->input('markdown', '');
        return response()->json(['html' => SafeMarkdown::toHtml($md)]);
    }

    public function translate(Request $request, Post $post)
    {
        $data = $request->validate([
            'lang' => ['required', 'string', 'in:' . implode(',', TranslationService::supportedCodes())],
        ]);

        $res = TranslationService::translatePost($post, $data['lang']);

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    private function scheduleAutoTranslateIfRequested(Request $request, Post $post): bool
    {
        if (!$request->boolean('auto_translate_on_publish') || !GeminiService::hasApiKey()) {
            return false;
        }

        $configured = json_decode((string) SiteSetting::getValue('auto_translate_post_langs', '[]'), true);
        $sourceLang = $post->source_lang ?: TranslationService::DEFAULT_LANG;
        $targets = (!empty($configured) && is_array($configured))
            ? array_values(array_diff(array_intersect($configured, TranslationService::supportedCodes()), [$sourceLang]))
            : array_values(array_diff(TranslationService::supportedCodes(), [$sourceLang]));

        if (empty($targets)) {
            return false;
        }

        $postId = $post->id;
        app()->terminating(function () use ($postId, $targets) {
            @ignore_user_abort(true);
            @set_time_limit(300);
            $fresh = Post::find($postId);
            if (!$fresh) {
                return;
            }
            $currentHash = $fresh->sourceHash();
            $existing = $fresh->translations()->pluck('source_hash', 'lang')->all();
            foreach ($targets as $lang) {
                if (($existing[$lang] ?? null) === $currentHash) {
                    continue;
                }
                @set_time_limit(60);
                try {
                    TranslationService::translatePost($fresh, $lang);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("Auto-translate post #{$postId} failed for {$lang}: " . $e->getMessage());
                }
            }
        });

        return true;
    }

    private function validatePost(Request $request, ?int $ignoreId = null): array
    {
        $validated = $request->validate([
            'type' => ['required', 'in:post,page'],
            'source_lang' => ['nullable', 'in:' . implode(',', TranslationService::supportedCodes())],
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:200'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content_md' => ['required', 'string'],
            'featured_image' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:draft,pending_review,published,scheduled'],
            'published_at' => ['nullable', 'date'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['allow_comments'] = $request->boolean('allow_comments');
        $validated['disable_ads'] = $request->boolean('disable_ads');
        $validated['is_pinned'] = $request->boolean('is_pinned');

        return $validated;
    }

    private function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source);
        if ($base === '') {
            $base = 'post-' . now()->format('Ymd-His');
        }
        $slug = $base;
        $i = 2;
        while (Post::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    private function syncTags(Post $post, array $tagIds, string $newTagsCsv): void
    {
        $ids = array_map('intval', $tagIds);
        foreach (array_filter(array_map('trim', explode(',', $newTagsCsv))) as $name) {
            $slug = Str::slug($name) ?: 'tag-' . substr(md5($name), 0, 8);
            $tag = Tag::firstOrCreate(['slug' => $slug], ['name' => mb_substr($name, 0, 80)]);
            $ids[] = $tag->id;
        }
        $post->tags()->sync(array_unique($ids));
    }
}
