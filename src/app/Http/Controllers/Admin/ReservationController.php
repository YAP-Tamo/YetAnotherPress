<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\ReservationService;
use App\Models\SecurityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ReservationController extends Controller
{
    public function index(Request $request)
    {
        $services = ReservationService::withCount([
            'reservations',
            'reservations as upcoming_count' => fn ($q) => $q->whereDate('reserved_date', '>=', today())->whereIn('status', ['confirmed', 'pending']),
        ])->orderByDesc('id')->get();

        $serviceId = $request->integer('service_id') ?: null;
        $statusFilter = trim((string) $request->query('status', ''));

        $reservations = Reservation::with('service')
            ->when($serviceId, fn ($q) => $q->where('service_id', $serviceId))
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->orderByDesc('reserved_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $stats = [
            'active_services' => ReservationService::where('is_active', true)->count(),
            'upcoming' => Reservation::whereDate('reserved_date', '>=', today())->whereIn('status', ['confirmed', 'pending'])->count(),
            'pending' => Reservation::where('status', 'pending')->count(),
            'encrypted_pii' => Reservation::whereNull('shredded_at')->count(),
            'shredded_pii' => Reservation::whereNotNull('shredded_at')->count(),
        ];

        return view('admin.reservations.index', compact(
            'services',
            'reservations',
            'stats',
            'serviceId',
            'statusFilter'
        ));
    }

    public function createService()
    {
        $service = new ReservationService([
            'category' => 'general',
            'duration_minutes' => 60,
            'capacity_per_slot' => 2,
            'slot_times_json' => ['10:00', '11:00', '13:00', '14:00', '15:00', '16:00'],
            'closed_weekdays_json' => [],
            'advance_days_max' => 30,
            'retention_days' => 7,
            'require_contact' => true,
            'auto_confirm' => true,
            'notify_discord' => true,
            'is_active' => true,
        ]);

        return view('admin.reservations.service-form', compact('service'));
    }

    public function storeService(Request $request)
    {
        $data = $this->validateService($request);
        $data['user_id'] = auth()->id();

        $svc = ReservationService::create($data);
        SecurityLog::record('reservation_service_created', 'info', ['service_id' => $svc->id, 'slug' => $svc->slug]);

        return redirect()->route('admin.reservations.index')
            ->with('status', __('予約メニュー「:title」を作成しました。', ['title' => $svc->title]));
    }

    public function editService(ReservationService $service)
    {
        return view('admin.reservations.service-form', compact('service'));
    }

    public function updateService(Request $request, ReservationService $service)
    {
        $data = $this->validateService($request, $service->id);
        $service->update($data);

        SecurityLog::record('reservation_service_updated', 'info', ['service_id' => $service->id, 'slug' => $service->slug]);

        return redirect()->route('admin.reservations.index')
            ->with('status', __('予約メニュー「:title」を更新しました。', ['title' => $service->title]));
    }

    public function destroyService(ReservationService $service)
    {
        $title = $service->title;
        $service->delete();
        SecurityLog::record('reservation_service_deleted', 'warning', ['title' => $title]);

        return redirect()->route('admin.reservations.index')
            ->with('status', __('予約メニュー「:title」を削除しました。', ['title' => $title]));
    }

    /**
     * Audited PII decryption endpoint (records SecurityLog every time an admin views guest PII).
     */
    public function revealPii(Reservation $reservation)
    {
        SecurityLog::record('reservation_pii_viewed', 'info', [
            'reservation_id' => $reservation->id,
            'reservation_code' => $reservation->reservation_code,
            'admin_user_id' => auth()->id(),
            'is_shredded' => $reservation->isShredded(),
        ]);

        return response()->json([
            'ok' => true,
            'code' => $reservation->reservation_code,
            'shredded' => $reservation->isShredded(),
            'shredded_at' => $reservation->shredded_at?->format('Y-m-d H:i'),
            'name' => $reservation->decryptedName(),
            'contact' => $reservation->decryptedContact(),
            'note' => $reservation->decryptedNote(),
        ]);
    }

    public function updateStatus(Request $request, Reservation $reservation)
    {
        $data = $request->validate([
            'status' => ['required', 'in:confirmed,pending,completed,cancelled'],
        ]);

        $updates = ['status' => $data['status']];
        if ($data['status'] === 'confirmed' && !$reservation->confirmed_at) {
            $updates['confirmed_at'] = now();
        }
        if ($data['status'] === 'cancelled' && !$reservation->cancelled_at) {
            $updates['cancelled_at'] = now();
        }

        $reservation->update($updates);
        SecurityLog::record('reservation_status_changed', 'info', [
            'reservation_code' => $reservation->reservation_code,
            'status' => $data['status'],
        ]);

        return back()->with('status', __('予約 :code のステータスを更新しました。', ['code' => $reservation->reservation_code]));
    }

    public function shredOne(Reservation $reservation)
    {
        $done = $reservation->shredPii();
        SecurityLog::record('reservation_pii_shredded', 'info', [
            'reservation_code' => $reservation->reservation_code,
            'mode' => 'manual_single',
            'admin_user_id' => auth()->id(),
        ]);

        return back()->with('status', $done
            ? __('予約 :code の暗号化個人情報を完全に消去しました。', ['code' => $reservation->reservation_code])
            : __('予約 :code の個人情報はすでに消去済みです。', ['code' => $reservation->reservation_code]));
    }

    public function shredExpired()
    {
        $count = Reservation::shredExpired();

        return back()->with('status', __('保持期限を過ぎた :count 件の個人情報を完全消去（シュレッダー処理）しました。', ['count' => $count]));
    }

    private function validateService(Request $request, ?int $ignoreId = null): array
    {
        $rawSlug = trim((string) $request->input('slug', ''));
        if ($rawSlug === '') {
            $rawSlug = Str::slug((string) $request->input('title', '')) ?: ('service-' . strtolower(Str::random(6)));
        }
        $request->merge(['slug' => $rawSlug]);

        $uniqueSlug = 'unique:reservation_services,slug' . ($ignoreId ? ',' . $ignoreId : '');
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9\-]+$/', $uniqueSlug],
            'category' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:2000'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:720'],
            'capacity_per_slot' => ['required', 'integer', 'min:1', 'max:500'],
            'slot_times_raw' => ['required', 'string', 'max:1000'],
            'closed_weekdays' => ['nullable', 'array'],
            'closed_weekdays.*' => ['integer', 'min:0', 'max:6'],
            'advance_days_max' => ['required', 'integer', 'min:1', 'max:365'],
            'retention_days' => ['required', 'integer', 'min:0', 'max:365'],
        ]);

        $slots = preg_split('/[\r\n,、]+/u', $validated['slot_times_raw']) ?: [];
        $cleanSlots = [];
        foreach ($slots as $s) {
            $s = trim($s);
            if ($s !== '' && preg_match('/^\d{1,2}:\d{2}$/', $s)) {
                $cleanSlots[] = $s;
            }
        }
        if (empty($cleanSlots)) {
            $cleanSlots = ['10:00', '11:00', '13:00', '14:00', '15:00', '16:00'];
        }

        return [
            'title' => $validated['title'],
            'slug' => $validated['slug'],
            'category' => $validated['category'],
            'description' => $validated['description'] ?? null,
            'duration_minutes' => (int) $validated['duration_minutes'],
            'capacity_per_slot' => (int) $validated['capacity_per_slot'],
            'slot_times_json' => array_values(array_unique($cleanSlots)),
            'closed_weekdays_json' => array_values(array_unique(array_map('intval', $validated['closed_weekdays'] ?? []))),
            'advance_days_max' => (int) $validated['advance_days_max'],
            'retention_days' => (int) $validated['retention_days'],
            'require_contact' => $request->boolean('require_contact'),
            'auto_confirm' => $request->boolean('auto_confirm'),
            'notify_discord' => $request->boolean('notify_discord'),
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
