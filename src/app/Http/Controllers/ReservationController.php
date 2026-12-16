<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\ReservationService;
use App\Models\SecurityLog;
use App\Models\SiteSetting;
use App\Services\DiscordNotifier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReservationController extends BlogController
{
    public function index(Request $request)
    {
        $services = ReservationService::where('is_active', true)
            ->orderBy('id')
            ->get();

        return view('blog.reserve-index', array_merge($this->sharedViewData($request), [
            'services' => $services,
        ]));
    }

    public function show(Request $request)
    {
        $slug = (string) $request->route('slug');
        $service = ReservationService::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        // Pick first bookable date starting today
        $defaultDate = Carbon::today()->toDateString();
        for ($i = 0; $i <= min(14, (int) $service->advance_days_max); $i++) {
            $cand = Carbon::today()->addDays($i)->toDateString();
            if ($service->isDateBookable($cand)) {
                $defaultDate = $cand;
                break;
            }
        }

        return view('blog.reserve-show', array_merge($this->sharedViewData($request), [
            'service' => $service,
            'defaultDate' => $defaultDate,
            'minDate' => Carbon::today()->toDateString(),
            'maxDate' => Carbon::today()->addDays(max(1, (int) $service->advance_days_max))->toDateString(),
            'initialAvailability' => $service->availabilityForDate($defaultDate),
            'formRenderedAt' => time(),
        ]));
    }

    public function slots(Request $request)
    {
        $slug = (string) $request->route('slug');
        $service = ReservationService::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $date = (string) $request->query('date', Carbon::today()->toDateString());
        return response()->json($service->availabilityForDate($date));
    }

    public function store(Request $request)
    {
        if (SiteSetting::getValue('security_mode', 'normal') !== 'normal') {
            return back()->with('error', '現在、セキュリティ保護モードのため新規予約受付を一時停止しています。');
        }

        // Anti-bot: Honeypot + minimum form dwell time (2 seconds)
        if (trim((string) $request->input('website_hp', '')) !== '') {
            SecurityLog::record('reservation_bot_blocked', 'warning', ['reason' => 'honeypot', 'ip' => $request->ip()]);
            return back()->with('error', '不正な送信が検出されました。');
        }
        $renderedAt = (int) $request->input('_rendered_at', 0);
        if ($renderedAt > 0 && (time() - $renderedAt) < 2) {
            SecurityLog::record('reservation_bot_blocked', 'warning', ['reason' => 'too_fast', 'ip' => $request->ip()]);
            return back()->with('error', '送信が速すぎます。入力内容をご確認のうえ、再度お試しください。');
        }

        $slug = (string) $request->route('slug');
        $service = ReservationService::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $rules = [
            'reserved_date' => ['required', 'date_format:Y-m-d'],
            'time_slot' => ['required', 'string', 'max:16'],
            'party_size' => ['required', 'integer', 'min:1', 'max:' . max(1, (int) $service->capacity_per_slot)],
            'guest_name' => ['required', 'string', 'max:80'],
            'guest_contact' => $service->require_contact ? ['required', 'string', 'max:120'] : ['nullable', 'string', 'max:120'],
            'guest_note' => ['nullable', 'string', 'max:400'],
            'privacy_agree' => ['accepted'],
        ];
        $data = $request->validate($rules);

        if (!$service->isDateBookable($data['reserved_date'])) {
            return back()->withInput()->with('error', '選択された日付は予約受付対象外（休業日または受付期間外）です。');
        }
        if (!in_array($data['time_slot'], $service->slotTimes(), true)) {
            return back()->withInput()->with('error', '選択された時間帯は無効です。');
        }

        $tokenPair = Reservation::generateCancelToken();
        $ipHash = Reservation::hashIp($request->ip());

        try {
            $reservation = DB::transaction(function () use ($service, $data, $tokenPair, $ipHash) {
                // Exclusive row lock on service to eliminate double-booking races
                $lockedSvc = ReservationService::where('id', $service->id)->lockForUpdate()->firstOrFail();
                $used = (int) Reservation::where('service_id', $lockedSvc->id)
                    ->where('reserved_date', $data['reserved_date'])
                    ->where('time_slot', $data['time_slot'])
                    ->whereIn('status', ['confirmed', 'pending'])
                    ->sum('party_size');

                $cap = max(1, (int) $lockedSvc->capacity_per_slot);
                if (($used + (int) $data['party_size']) > $cap) {
                    throw new \RuntimeException('FULL');
                }

                $status = $lockedSvc->auto_confirm ? 'confirmed' : 'pending';

                return Reservation::create([
                    'service_id' => $lockedSvc->id,
                    'reservation_code' => Reservation::generateCode(),
                    'reserved_date' => $data['reserved_date'],
                    'time_slot' => $data['time_slot'],
                    'party_size' => (int) $data['party_size'],
                    'status' => $status,
                    'guest_name_enc' => Reservation::encryptField($data['guest_name']),
                    'guest_contact_enc' => Reservation::encryptField($data['guest_contact'] ?? null),
                    'guest_note_enc' => Reservation::encryptField($data['guest_note'] ?? null),
                    'cancel_token_hash' => $tokenPair['hash'],
                    'ip_hash' => $ipHash,
                    'confirmed_at' => $status === 'confirmed' ? now() : null,
                ]);
            });
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'FULL') {
                return back()->withInput()->with('error', '申し訳ありません。選択された時間枠は直前に満席となりました。別の時間枠をお選びください。');
            }
            throw $e;
        }

        $reservation->setRelation('service', $service);

        SecurityLog::record('reservation_created', 'info', [
            'service_id' => $service->id,
            'reservation_code' => $reservation->reservation_code,
            'date' => $data['reserved_date'],
            'slot' => $data['time_slot'],
            'party_size' => (int) $data['party_size'],
        ]);

        if ($service->notify_discord) {
            app()->terminating(fn () => DiscordNotifier::notifyReservation($reservation, 'created'));
        }

        // Opportunistic auto-shred of past expired PII
        app()->terminating(fn () => Reservation::shredExpired());

        return redirect()
            ->to(($this->sharedViewData($request)['langPrefix'] ?? '') . '/reserve/' . $service->slug)
            ->with('reservation_receipt', [
                'code' => $reservation->reservation_code,
                'cancel_token' => $tokenPair['plain'],
                'service_title' => $service->title,
                'date' => $data['reserved_date'],
                'slot' => $data['time_slot'],
                'party_size' => (int) $data['party_size'],
                'status' => $reservation->status,
                'retention_days' => (int) $service->retention_days,
            ]);
    }

    public function lookupForm(Request $request)
    {
        return view('blog.reserve-lookup', array_merge($this->sharedViewData($request), [
            'found' => null,
            'lookupCode' => (string) $request->query('code', ''),
            'lookupToken' => '',
        ]));
    }

    public function lookup(Request $request)
    {
        $data = $request->validate([
            'reservation_code' => ['required', 'string', 'max:32'],
            'cancel_token' => ['required', 'string', 'max:32'],
        ]);

        $code = strtoupper(trim($data['reservation_code']));
        $token = strtoupper(trim($data['cancel_token']));

        $res = Reservation::with('service')->where('reservation_code', $code)->first();
        if (!$res || !$res->verifyCancelToken($token)) {
            SecurityLog::record('reservation_lookup_failed', 'warning', [
                'code' => $code,
                'ip' => $request->ip(),
            ]);
            return back()->withInput(['reservation_code' => $code])
                ->with('error', '予約コードまたは確認・キャンセル用合言葉が一致しません。');
        }

        return view('blog.reserve-lookup', array_merge($this->sharedViewData($request), [
            'found' => $res,
            'lookupCode' => $code,
            'lookupToken' => $token,
        ]));
    }

    public function cancel(Request $request)
    {
        $data = $request->validate([
            'reservation_code' => ['required', 'string', 'max:32'],
            'cancel_token' => ['required', 'string', 'max:32'],
        ]);

        $code = strtoupper(trim($data['reservation_code']));
        $token = strtoupper(trim($data['cancel_token']));

        $res = Reservation::with('service')->where('reservation_code', $code)->first();
        if (!$res || !$res->verifyCancelToken($token)) {
            return back()->with('error', '予約コードまたはキャンセル用合言葉が一致しません。');
        }

        if ($res->status === 'cancelled') {
            return back()->with('status', 'この予約はすでにキャンセル済みです。');
        }

        $res->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
        ]);

        // Immediately shred PII on self-cancellation for maximum privacy!
        $res->shredPii();

        SecurityLog::record('reservation_cancelled_by_guest', 'info', [
            'reservation_code' => $res->reservation_code,
            'pii_shredded' => true,
        ]);

        if ($res->service && $res->service->notify_discord) {
            app()->terminating(fn () => DiscordNotifier::notifyReservation($res, 'cancelled'));
        }

        return redirect()
            ->to(($this->sharedViewData($request)['langPrefix'] ?? '') . '/reserve/lookup')
            ->with('status', "予約（{$res->reservation_code}）をキャンセルし、お預かりしていた個人情報を即座に完全消去しました。");
    }
}
