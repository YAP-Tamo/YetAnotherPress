<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SecurityLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'event_type',
        'severity',
        'ip_address',
        'user_agent',
        'path',
        'user_id',
        'details_json',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'details_json' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function record(
        string $eventType,
        string $severity = 'info',
        array $details = [],
        ?int $userId = null
    ): void {
        try {
            $req = request();
            static::create([
                'event_type' => $eventType,
                'severity' => $severity,
                'ip_address' => $req ? $req->ip() : null,
                'user_agent' => $req ? mb_substr((string) $req->userAgent(), 0, 250) : null,
                'path' => $req ? mb_substr('/' . ltrim($req->path(), '/'), 0, 250) : null,
                'user_id' => $userId ?? auth()->id(),
                'details_json' => $details,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Never break app flow if audit log write fails
        }
    }
}
