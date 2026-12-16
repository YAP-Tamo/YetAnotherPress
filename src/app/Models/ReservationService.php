<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class ReservationService extends Model
{
    protected $fillable = [
        'user_id',
        'slug',
        'title',
        'category',
        'description',
        'duration_minutes',
        'capacity_per_slot',
        'slot_times_json',
        'closed_weekdays_json',
        'advance_days_max',
        'retention_days',
        'require_contact',
        'auto_confirm',
        'notify_discord',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'slot_times_json' => 'array',
            'closed_weekdays_json' => 'array',
            'require_contact' => 'boolean',
            'auto_confirm' => 'boolean',
            'notify_discord' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class, 'service_id');
    }

    public function slotTimes(): array
    {
        $slots = $this->slot_times_json;
        if (!is_array($slots) || empty($slots)) {
            return ['10:00', '11:00', '13:00', '14:00', '15:00', '16:00'];
        }
        return array_values(array_unique(array_filter(array_map('trim', $slots))));
    }

    public function closedWeekdays(): array
    {
        $closed = $this->closed_weekdays_json;
        if (!is_array($closed)) {
            return [];
        }
        return array_values(array_unique(array_map('intval', $closed)));
    }

    public function isDateBookable(string $dateStr): bool
    {
        try {
            $d = Carbon::createFromFormat('Y-m-d', $dateStr)->startOfDay();
        } catch (\Throwable) {
            return false;
        }
        $today = Carbon::today();
        $max = $today->copy()->addDays(max(1, (int) $this->advance_days_max));
        if ($d->lt($today) || $d->gt($max)) {
            return false;
        }
        if (in_array($d->dayOfWeek, $this->closedWeekdays(), true)) {
            return false;
        }
        return true;
    }

    /**
     * Return per-slot remaining capacity for a given date.
     */
    public function availabilityForDate(string $dateStr): array
    {
        $bookable = $this->isDateBookable($dateStr);
        $slots = $this->slotTimes();
        $cap = max(1, (int) $this->capacity_per_slot);

        $booked = $this->reservations()
            ->where('reserved_date', $dateStr)
            ->whereIn('status', ['confirmed', 'pending'])
            ->selectRaw('time_slot, SUM(party_size) as total_guests')
            ->groupBy('time_slot')
            ->pluck('total_guests', 'time_slot')
            ->all();

        $out = [];
        foreach ($slots as $t) {
            $used = (int) ($booked[$t] ?? 0);
            $rem = $bookable ? max(0, $cap - $used) : 0;
            $out[] = [
                'time' => $t,
                'capacity' => $cap,
                'booked' => $used,
                'remaining' => $rem,
                'available' => $bookable && $rem > 0,
            ];
        }

        return [
            'date' => $dateStr,
            'bookable' => $bookable,
            'slots' => $out,
        ];
    }

    public static function categories(): array
    {
        return [
            'general' => '一般予約',
            'restaurant' => '飲食・レストラン',
            'clinic' => 'クリニック・医療・サロン',
            'consultation' => '相談・打ち合わせ',
            'event' => 'イベント・体験会',
        ];
    }

    /**
     * Expand [[reserve:ID]] shortcodes inside article/page HTML.
     */
    public static function expandShortcodes(string $html, string $lang = 'ja'): string
    {
        if (!str_contains($html, '[[reserve:') || !Schema::hasTable('reservation_services')) {
            return $html;
        }

        return (string) preg_replace_callback('/(?:<p>\s*)?\[\[reserve:(\d+)\]\](?:\s*<\/p>)?/', function ($m) use ($lang) {
            $svc = static::where('id', (int) $m[1])->where('is_active', true)->first();
            if (!$svc) {
                return '';
            }
            return view('blog.partials.reserve-embed', [
                'service' => $svc,
                'currentLang' => $lang,
            ])->render();
        }, $html);
    }
}
