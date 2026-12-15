<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\SecurityLog;
use App\Models\SiteSetting;
use App\Services\ImagePipeline;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    public function index()
    {
        $items = Media::with('user')->latest()->paginate(24);
        $imageSettings = ImagePipeline::settings();

        return view('admin.media.index', compact('items', 'imageSettings'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:16384'],
            'alt_text' => ['nullable', 'string', 'max:255'],
        ]);

        $file = $request->file('file');
        $options = [];
        if ($request->has('apply_watermark')) {
            $options['apply_watermark'] = $request->boolean('apply_watermark');
        }
        if ($request->has('max_width') && is_numeric($request->input('max_width'))) {
            $options['max_width'] = max(0, min(4096, (int) $request->input('max_width')));
        }

        try {
            $processed = ImagePipeline::processAndStore($file, $options);
        } catch (\InvalidArgumentException $e) {
            SecurityLog::record('upload', 'warning', [
                'rejected_reason' => $e->getMessage(),
                'name' => $file->getClientOriginalName(),
            ]);
            if ($request->expectsJson()) {
                return response()->json(['error' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }

        $media = Media::create([
            'user_id' => auth()->id(),
            'original_name' => mb_substr($file->getClientOriginalName() ?: 'pasted-image.png', 0, 250),
            'filename' => $processed['filename'],
            'disk_path' => $processed['disk_path'],
            'mime_type' => $processed['mime_type'],
            'size_bytes' => $processed['size_bytes'],
            'width' => $processed['width'],
            'height' => $processed['height'],
            'alt_text' => $request->input('alt_text'),
            'exif_json' => $processed['exif_json'],
        ]);

        SecurityLog::record('upload', 'info', [
            'media_id' => $media->id,
            'mime' => $media->mime_type,
            'resized' => $processed['resized'],
            'watermarked' => $processed['watermarked'],
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $media->id,
                'url' => $media->url,
                'original_name' => $media->original_name,
                'width' => $media->width,
                'height' => $media->height,
                'size_kb' => round($media->size_bytes / 1024, 1),
                'exif_summary' => $media->exifSummary(),
                'resized' => $processed['resized'],
                'watermarked' => $processed['watermarked'],
            ]);
        }

        $notes = [];
        if ($processed['resized']) {
            $notes[] = __('リサイズ済 (:w x :h)', ['w' => $media->width, 'h' => $media->height]);
        }
        if ($processed['watermarked']) {
            $notes[] = __('透かし合成済');
        }
        if ($media->exifSummary()) {
            $notes[] = __('EXIF抽出＆GPS除去済');
        }
        $suffix = empty($notes) ? '' : '（' . implode(' / ', $notes) . '）';

        return back()->with('status', __('画像をアップロードしました') . $suffix . '。');
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'media_max_width' => ['required', 'integer', 'min:0', 'max:4096'],
            'media_quality' => ['required', 'integer', 'min:50', 'max:98'],
            'media_watermark_text' => ['nullable', 'string', 'max:80'],
            'media_watermark_position' => ['required', 'in:bottom-right,bottom-left,top-right,top-left'],
        ]);

        SiteSetting::updateOrCreate(['key' => 'media_max_width'], ['value' => (string) $data['media_max_width']]);
        SiteSetting::updateOrCreate(['key' => 'media_quality'], ['value' => (string) $data['media_quality']]);
        SiteSetting::updateOrCreate(['key' => 'media_watermark_enabled'], ['value' => $request->boolean('media_watermark_enabled') ? '1' : '0']);
        SiteSetting::updateOrCreate(['key' => 'media_watermark_text'], ['value' => trim((string) ($data['media_watermark_text'] ?? ''))]);
        SiteSetting::updateOrCreate(['key' => 'media_watermark_position'], ['value' => $data['media_watermark_position']]);

        SecurityLog::record('admin_action', 'info', ['action' => 'media_pipeline_settings_updated']);

        return back()->with('status', __('画像自動処理（リサイズ・透かし）の設定を保存しました。'));
    }

    /**
     * Upload 3D models (.glb/.gltf) or videos (.mp4/.webm) for rich article embeds.
     */
    public function storeAsset(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:32768'],
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        $allowed = [
            'glb' => 'model/gltf-binary',
            'gltf' => 'model/gltf+json',
            'mp4' => 'video/mp4',
            'webm' => 'video/webm',
        ];
        if (!isset($allowed[$ext])) {
            return response()->json(['error' => __('許可された形式は .glb / .gltf / .mp4 / .webm のみです。')], 422);
        }

        // Basic magic-byte validation for binary formats
        $head = @file_get_contents($file->getRealPath(), false, null, 0, 16) ?: '';
        if ($ext === 'glb' && !str_starts_with($head, 'glTF')) {
            return response()->json(['error' => __('GLB ファイルのヘッダー検証に失敗しました。')], 422);
        }
        if ($ext === 'mp4' && !str_contains($head, 'ftyp')) {
            return response()->json(['error' => __('MP4 ファイルのヘッダー検証に失敗しました。')], 422);
        }
        if ($ext === 'webm' && !str_starts_with($head, "\x1A\x45\xDF\xA3")) {
            return response()->json(['error' => __('WebM ファイルのヘッダー検証に失敗しました。')], 422);
        }

        $filename = \Illuminate\Support\Str::uuid()->toString() . '.' . $ext;
        $dir = 'uploads/' . now()->format('Y/m');
        $path = $file->storeAs($dir, $filename, 'public');

        $media = Media::create([
            'user_id' => auth()->id(),
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 250),
            'filename' => $filename,
            'disk_path' => $path,
            'mime_type' => $allowed[$ext],
            'size_bytes' => $file->getSize(),
            'width' => null,
            'height' => null,
            'alt_text' => null,
        ]);

        SecurityLog::record('upload', 'info', ['media_id' => $media->id, 'asset_ext' => $ext]);

        return response()->json([
            'ok' => true,
            'id' => $media->id,
            'url' => $media->url,
            'ext' => $ext,
            'size_kb' => round($media->size_bytes / 1024, 1),
        ], 201);
    }

    public function destroy(Media $media)
    {
        Storage::disk('public')->delete($media->disk_path);
        $media->delete();
        SecurityLog::record('admin_action', 'info', ['action' => 'media_delete', 'filename' => $media->filename]);

        return back()->with('status', __('メディアを削除しました。'));
    }
}
