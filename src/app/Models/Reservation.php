<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Reservation extends Model
{
    protected $fillable = [
        'service_id',
        'reservation_code',
        'reserved_date',
        'time_slot',
        'party_size',
        'status',
        'guest_name_enc',
        'guest_contact_enc',
        'guest_note_enc',
        'cancel_token_hash',
        'ip_hash',
        'shredded_at',
        'confirmed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'reserved_date' => 'date',
            'shredded_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function service()
    {
        return $this->belongsTo(ReservationService::class, 'service_id');
    }

    public static function generateCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $p1 = '';
            $p2 = '';
            for ($i = 0; $i < 4; $i++) {
                $p1 .= $alphabet[random_int(0, strlen($alphabet) - 1)];
                $p2 .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $code = "YAP-{$p1}-{$p2}";
        } while (static::where('reservation_code', $code)->exists());

        return $code;
    }

    public static function generateCancelToken(): array
    {
        $plain = Str::upper(Str::random(4)) . '-' . Str::upper(Str::random(4)) . '-' . Str::upper(Str::random(4));
        return [
            'plain' => $plain,
            'hash' => hash('sha256', $plain),
        ];
    }

    public function verifyCancelToken(string $plain): bool
    {
        $normalized = strtoupper(trim($plain));
        if ($normalized === '' || !$this->cancel_token_hash) {
            return false;
        }
        return hash_equals($this->cancel_token_hash, hash('sha256', $normalized));
    }

    public static function hashIp(?string $ip): string
    {
        $salt = (string) config('app.key') . '|' . now()->format('Y-m-d');
        return hash('sha256', ($ip ?? 'unknown') . '|' . $salt);
    }

    public static function encryptField(?string $value): ?string
    {
        $v = trim((string) $value);
        if ($v === '') {
            return null;
        }
        return Crypt::encryptString($v);
    }

    public static function decryptField(?string $cipher): ?string
    {
        if (!$cipher) {
            return null;
        }
        try {
            return Crypt::decryptString($cipher);
        } catch (\Throwable) {
            return '[復号不可]';
        }
    }

    public function isShredded(): bool
    {
        return $this->shredded_at !== null;
    }

    public function decryptedName(): string
    {
        if ($this->isShredded()) {
            return '（個人情報消去済み）';
        }
        return self::decryptField($this->guest_name_enc) ?? '（未設定）';
    }

    public function decryptedContact(): string
    {
        if ($this->isShredded()) {
            return '（消去済み）';
        }
        return self::decryptField($this->guest_contact_enc) ?? '（匿名予約）';
    }

    public function decryptedNote(): string
    {
        if ($this->isShredded()) {
            return '';
        }
        return self::decryptField($this->guest_note_enc) ?? '';
    }

    /**
     * Permanently shred encrypted PII while preserving anonymous aggregate statistics.
     */
    public function shredPii(): bool
    {
        if ($this->shredded_at !== null && $this->guest_name_enc === null && $this->guest_contact_enc === null && $this->guest_note_enc === null) {
            return false;
        }

        $this->forceFill([
            'guest_name_enc' => null,
            'guest_contact_enc' => null,
            'guest_note_enc' => null,
            'shredded_at' => now(),
        ])->save();

        return true;
    }

    /**
     * Auto-shred PII for all reservations whose service retention_days have elapsed after reserved_date.
     */
    public static function shredExpired(): int
    {
        if (!Schema::hasTable('reservations') || !Schema::hasTable('reservation_services')) {
            return 0;
        }

        $count = 0;
        $services = ReservationService::all();
        foreach ($services as $svc) {
            $days = max(0, (int) $svc->retention_days);
            $cutoff = Carbon::today()->subDays($days)->toDateString();

            $targets = static::where('service_id', $svc->id)
                ->whereNull('shredded_at')
                ->where(function ($q) use ($cutoff) {
                    $q->where('reserved_date', '<=', $cutoff)
                        ->orWhere(function ($q2) use ($cutoff) {
                            $q2->where('status', 'cancelled')
                                ->where('updated_at', '<=', Carbon::parse($cutoff)->endOfDay());
                        });
                })
                ->get();

            foreach ($targets as $r) {
                if ($r->shredPii()) {
                    $count++;
                }
            }
        }

        if ($count > 0) {
            SecurityLog::record('reservation_pii_shredded', 'info', [
                'shredded_count' => $count,
                'mode' => 'auto_retention',
            ]);
        }

        return $count;
    }
}
