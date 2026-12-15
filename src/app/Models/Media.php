<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    protected $table = 'media';

    protected $fillable = [
        'user_id',
        'original_name',
        'filename',
        'disk_path',
        'mime_type',
        'size_bytes',
        'width',
        'height',
        'alt_text',
        'exif_json',
    ];

    protected function casts(): array
    {
        return [
            'exif_json' => 'array',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getUrlAttribute(): string
    {
        return '/storage/' . ltrim($this->disk_path, '/');
    }

    public function exifSummary(): ?string
    {
        $exif = $this->exif_json;
        if (!is_array($exif) || empty($exif)) {
            return null;
        }
        $parts = [];
        if (!empty($exif['camera'])) {
            $parts[] = $exif['camera'];
        }
        if (!empty($exif['taken_at'])) {
            $parts[] = $exif['taken_at'];
        }
        $specs = [];
        if (!empty($exif['focal_length'])) {
            $specs[] = $exif['focal_length'];
        }
        if (!empty($exif['aperture'])) {
            $specs[] = $exif['aperture'];
        }
        if (!empty($exif['shutter'])) {
            $specs[] = $exif['shutter'];
        }
        if (!empty($exif['iso'])) {
            $specs[] = 'ISO ' . $exif['iso'];
        }
        if (!empty($specs)) {
            $parts[] = implode(' / ', $specs);
        }

        return empty($parts) ? null : implode(' ・ ', $parts);
    }
}
