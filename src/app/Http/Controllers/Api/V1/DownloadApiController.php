<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Download;
use App\Models\SecurityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DownloadApiController extends Controller
{
    public function index(Request $request)
    {
        $perPage = max(1, min(50, (int) $request->query('per_page', 20)));
        $items = Download::latest('id')->paginate($perPage);

        return response()->json([
            'ok' => true,
            'data' => $items->getCollection()->map(fn (Download $d) => $this->formatDownload($d))->values(),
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

        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:160'],
            'version' => ['nullable', 'string', 'max:40'],
            'category' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_published' => ['nullable', 'boolean'],
            'file' => ['required', 'file', 'max:65536'],
        ]);

        $file = $request->file('file');
        $origName = mb_substr($file->getClientOriginalName(), 0, 220);
        $ext = strtolower($file->getClientOriginalExtension());
        if (in_array($ext, ['php', 'phtml', 'phar', 'sh', 'cgi', 'pl', 'jsp', 'asp', 'aspx'], true)) {
            return response()->json(['ok' => false, 'error' => 'Executable server script extensions are not allowed.'], 422);
        }

        $safeFilename = Str::uuid()->toString() . ($ext ? '.' . $ext : '.bin');
        $diskPath = $file->storeAs('downloads', $safeFilename, 'local');
        $fullPath = Storage::disk('local')->path($diskPath);
        $sha256 = hash_file('sha256', $fullPath);

        $baseSlug = Str::slug($data['slug'] ?? $data['title']) ?: ('file-' . now()->format('Ymd-His'));
        $slug = $baseSlug;
        $i = 2;
        while (Download::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $i++;
        }

        $dl = Download::create([
            'user_id' => $request->user()->id,
            'title' => $data['title'],
            'slug' => $slug,
            'version' => $data['version'] ?? null,
            'category' => $data['category'] ?? 'Game',
            'description' => $data['description'] ?? null,
            'original_name' => $origName,
            'filename' => $safeFilename,
            'disk_path' => $diskPath,
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size_bytes' => $file->getSize(),
            'sha256' => $sha256,
            'download_count' => 0,
            'is_published' => array_key_exists('is_published', $data) ? (bool) $data['is_published'] : true,
        ]);

        SecurityLog::record('api_download_upload', 'info', [
            'token_id' => $token->id,
            'download_id' => $dl->id,
            'slug' => $dl->slug,
            'size_bytes' => $dl->size_bytes,
        ]);

        return response()->json([
            'ok' => true,
            'data' => $this->formatDownload($dl),
        ], 201);
    }

    public function update(Request $request, Download $download)
    {
        $token = $request->attributes->get('api_token');
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:160'],
            'version' => ['sometimes', 'nullable', 'string', 'max:40'],
            'category' => ['sometimes', 'nullable', 'string', 'max:60'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        $download->update($data);

        SecurityLog::record('api_download_update', 'info', [
            'token_id' => $token->id,
            'download_id' => $download->id,
        ]);

        return response()->json([
            'ok' => true,
            'data' => $this->formatDownload($download->fresh()),
        ]);
    }

    public function destroy(Request $request, Download $download)
    {
        $token = $request->attributes->get('api_token');
        $id = $download->id;
        if ($download->disk_path) {
            Storage::disk('local')->delete($download->disk_path);
        }
        $download->delete();

        SecurityLog::record('api_download_delete', 'warning', [
            'token_id' => $token->id,
            'download_id' => $id,
        ]);

        return response()->json(['ok' => true, 'deleted_id' => $id]);
    }

    private function formatDownload(Download $d): array
    {
        $filePath = '/downloads/' . $d->slug . '/file';
        $verSuffix = $d->version ? ' ' . $d->version : '';
        return [
            'id' => $d->id,
            'title' => $d->title,
            'slug' => $d->slug,
            'version' => $d->version,
            'category' => $d->category,
            'description' => $d->description,
            'original_name' => $d->original_name,
            'size_bytes' => (int) $d->size_bytes,
            'size_human' => $d->formattedSize(),
            'sha256' => $d->sha256,
            'download_count' => (int) $d->download_count,
            'is_published' => (bool) $d->is_published,
            'download_url' => url($filePath),
            'markdown_link' => "[{$d->title}{$verSuffix} をダウンロード]({$filePath})",
            'created_at' => $d->created_at?->toIso8601String(),
        ];
    }
}
