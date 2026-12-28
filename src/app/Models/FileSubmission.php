<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FileSubmission extends Model
{
    public const CATEGORIES = [
        'software' => 'ソフトウェア / ゲーム / ツール',
        'archive' => 'アーカイブ / パッケージ',
        'image' => '画像 / イラスト / アセット',
        'document' => 'ドキュメント / 資料',
        'other' => 'その他',
    ];

    protected $fillable = [
        'submitter_name',
        'submitter_email',
        'title',
        'description',
        'category',
        'version',
        'original_name',
        'stored_path',
        'mime_type',
        'size_bytes',
        'sha256',
        'scan_status',
        'scan_score',
        'scan_report_json',
        'status',
        'published_download_id',
        'admin_note',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'scan_report_json' => 'array',
        ];
    }

    public function publishedDownload(): BelongsTo
    {
        return $this->belongsTo(Download::class, 'published_download_id');
    }

    public function formattedSize(): string
    {
        $bytes = (int) $this->size_bytes;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }

    public function canApprove(): bool
    {
        return $this->scan_status !== 'ng' && $this->status !== 'approved';
    }
}
