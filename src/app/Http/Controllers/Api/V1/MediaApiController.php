<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\SecurityLog;
use App\Services\ImagePipeline;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaApiController extends Controller
{
    public function index(Request $request)
    {
        $perPage = max(1, min(50, (int) $request->query('per_page', 20)));
        $items = Media::latest('id')->paginate($perPage);

        return response()->json([
            'ok' => true,
            'data' => $items->getCollection()->map(fn (Media $m) => $this->formatMedia($m))->values(),
            'meta' => [
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'total' => $items->total(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $token = $request->attributes->get('api_token');
        $tmpToCleanup = null;

        if ($request->hasFile('file')) {
            $request->validate([
                'file' => ['required', 'file', 'max:16384'],
                'alt_text' => ['nullable', 'string', 'max:255'],
            ]);
            $uploaded = $request->file('file');
        } elseif ($request->filled('image_base64')) {
            $request->validate([
                'image_base64' => ['required', 'string'],
                'filename' => ['nullable', 'string', 'max:120'],
                'alt_text' => ['nullable', 'string', 'max:255'],
            ]);
            $raw = trim((string) $request->input('image_base64'));
            if (preg_match('/^data:image\/([a-zA-Z0-9+.\-]+);base64,(.+)$/s', $raw, $m)) {
                $raw = $m[2];
            }
            $binary = base64_decode($raw, true);
            if ($binary === false || strlen($binary) === 0 || strlen($binary) > 16 * 1024 * 1024) {
                return response()->json(['ok' => false, 'error' => 'Invalid or too large Base64 image data (max 16MB).'], 422);
            }
            $tmpToCleanup = tempnam(sys_get_temp_dir(), 'yap_api_img_');
            file_put_contents($tmpToCleanup, $binary);
            $mime = (string) (@mime_content_type($tmpToCleanup) ?: 'application/octet-stream');
            $origName = trim((string) $request->input('filename', '')) ?: ('api-image-' . now()->format('Ymd-His') . '.png');
            $uploaded = new UploadedFile($tmpToCleanup, $origName, $mime, null, true);
        } else {
            return response()->json([
                'ok' => false,
                'error' => 'Provide either multipart "file" or JSON "image_base64".',
            ], 422);
        }

        $options = [];
        if ($request->has('apply_watermark')) {
            $options['apply_watermark'] = $request->boolean('apply_watermark');
        }
        if ($request->has('max_width') && is_numeric($request->input('max_width'))) {
            $options['max_width'] = max(0, min(4096, (int) $request->input('max_width')));
        }
        if ($request->filled('watermark_text')) {
            $options['watermark_text'] = (string) $request->input('watermark_text');
        }

        try {
            $processed = ImagePipeline::processAndStore($uploaded, $options);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        } finally {
            if ($tmpToCleanup) {
                @unlink($tmpToCleanup);
            }
        }

        $media = Media::create([
            'user_id' => $request->user()->id,
            'original_name' => mb_substr($uploaded->getClientOriginalName() ?: 'api-image.png', 0, 250),
            'filename' => $processed['filename'],
            'disk_path' => $processed['disk_path'],
            'mime_type' => $processed['mime_type'],
            'size_bytes' => $processed['size_bytes'],
            'width' => $processed['width'],
            'height' => $processed['height'],
            'alt_text' => $request->input('alt_text'),
            'exif_json' => $processed['exif_json'],
        ]);

        SecurityLog::record('api_media_upload', 'info', [
            'token_id' => $token->id,
            'media_id' => $media->id,
            'resized' => $processed['resized'],
            'watermarked' => $processed['watermarked'],
        ]);

        return response()->json([
            'ok' => true,
            'data' => $this->formatMedia($media),
            'processing' => [
                'resized' => $processed['resized'],
                'watermarked' => $processed['watermarked'],
            ],
        ], 201);
    }

    /**
     * Non-destructive programmatic image editing (rotate / crop / resize / watermark).
     */
    public function transform(Request $request, Media $media)
    {
        $token = $request->attributes->get('api_token');
        $data = $request->validate([
            'rotate' => ['nullable', 'integer', 'in:0,90,180,270,-90'],
            'crop' => ['nullable', 'array'],
            'crop.x' => ['required_with:crop', 'integer', 'min:0'],
            'crop.y' => ['required_with:crop', 'integer', 'min:0'],
            'crop.width' => ['required_with:crop', 'integer', 'min:16'],
            'crop.height' => ['required_with:crop', 'integer', 'min:16'],
            'max_width' => ['nullable', 'integer', 'min:64', 'max:4096'],
            'apply_watermark' => ['nullable', 'boolean'],
            'watermark_text' => ['nullable', 'string', 'max:80'],
            'alt_text' => ['nullable', 'string', 'max:255'],
        ]);

        if (!Storage::disk('public')->exists($media->disk_path)) {
            return response()->json(['ok' => false, 'error' => 'Source media file not found on disk.'], 404);
        }

        $srcPath = Storage::disk('public')->path($media->disk_path);
        $img = match ($media->mime_type) {
            'image/jpeg' => @imagecreatefromjpeg($srcPath),
            'image/png' => @imagecreatefrompng($srcPath),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($srcPath) : false,
            default => false,
        };
        if (!$img) {
            return response()->json(['ok' => false, 'error' => 'This image format cannot be transformed.'], 422);
        }

        // 1. Rotate
        $rotate = (int) ($data['rotate'] ?? 0);
        if ($rotate !== 0 && function_exists('imagerotate')) {
            // imagerotate uses counter-clockwise degrees, invert for intuitive clockwise rotation
            $rotated = @imagerotate($img, -$rotate, 0);
            if ($rotated) {
                imagedestroy($img);
                $img = $rotated;
            }
        }

        // 2. Crop
        if (!empty($data['crop'])) {
            $w = imagesx($img);
            $h = imagesy($img);
            $cx = min($w - 1, (int) $data['crop']['x']);
            $cy = min($h - 1, (int) $data['crop']['y']);
            $cw = min($w - $cx, (int) $data['crop']['width']);
            $ch = min($h - $cy, (int) $data['crop']['height']);
            if ($cw >= 16 && $ch >= 16) {
                $cropped = @imagecrop($img, ['x' => $cx, 'y' => $cy, 'width' => $cw, 'height' => $ch]);
                if ($cropped) {
                    imagedestroy($img);
                    $img = $cropped;
                }
            }
        }

        // Save intermediate PNG and run through ImagePipeline for resize/watermark/safe re-encode
        $tmpFile = tempnam(sys_get_temp_dir(), 'yap_tr_') . '.png';
        imagealphablending($img, false);
        imagesavealpha($img, true);
        imagepng($img, $tmpFile, 6);
        imagedestroy($img);

        $origBase = pathinfo($media->original_name, PATHINFO_FILENAME);
        $newName = Str::limit($origBase, 180, '') . '-edited.png';

        try {
            $uploaded = new UploadedFile($tmpFile, $newName, 'image/png', null, true);
            $options = [
                'apply_watermark' => (bool) ($data['apply_watermark'] ?? false),
            ];
            if (!empty($data['max_width'])) {
                $options['max_width'] = (int) $data['max_width'];
            }
            if (!empty($data['watermark_text'])) {
                $options['watermark_text'] = $data['watermark_text'];
            }
            $processed = ImagePipeline::processAndStore($uploaded, $options);
        } finally {
            @unlink($tmpFile);
        }

        $newMedia = Media::create([
            'user_id' => $request->user()->id,
            'original_name' => $newName,
            'filename' => $processed['filename'],
            'disk_path' => $processed['disk_path'],
            'mime_type' => $processed['mime_type'],
            'size_bytes' => $processed['size_bytes'],
            'width' => $processed['width'],
            'height' => $processed['height'],
            'alt_text' => $data['alt_text'] ?? $media->alt_text,
            'exif_json' => $media->exif_json,
        ]);

        SecurityLog::record('api_media_transform', 'info', [
            'token_id' => $token->id,
            'source_media_id' => $media->id,
            'new_media_id' => $newMedia->id,
        ]);

        return response()->json([
            'ok' => true,
            'data' => $this->formatMedia($newMedia),
        ], 201);
    }

    public function destroy(Request $request, Media $media)
    {
        $token = $request->attributes->get('api_token');
        $id = $media->id;
        Storage::disk('public')->delete($media->disk_path);
        $media->delete();

        SecurityLog::record('api_media_delete', 'warning', [
            'token_id' => $token->id,
            'media_id' => $id,
        ]);

        return response()->json(['ok' => true, 'deleted_id' => $id]);
    }

    private function formatMedia(Media $m): array
    {
        $alt = $m->alt_text ?: pathinfo($m->original_name, PATHINFO_FILENAME);
        return [
            'id' => $m->id,
            'original_name' => $m->original_name,
            'url' => $m->url,
            'full_url' => url($m->url),
            'markdown' => sprintf('![%s](%s)', str_replace(['[', ']'], '', $alt), $m->url),
            'mime_type' => $m->mime_type,
            'size_bytes' => (int) $m->size_bytes,
            'width' => $m->width,
            'height' => $m->height,
            'alt_text' => $m->alt_text,
            'exif' => $m->exif_json,
            'exif_summary' => $m->exifSummary(),
            'created_at' => $m->created_at?->toIso8601String(),
        ];
    }
}
