@extends('layouts.admin')

@section('title', $service->exists ? __('予約メニュー編集') : __('新規予約メニュー作成'))
@section('heading', $service->exists ? __('予約メニュー編集') : __('新規予約メニュー作成'))

@section('content')
<div style="margin-bottom:12px;">
    <a href="{{ route('admin.reservations.index') }}" class="btn btn-ghost btn-sm">← {{ __('予約管理へ戻る') }}</a>
</div>

<div class="card" style="max-width:780px;">
    <form action="{{ $service->exists ? route('admin.reservations.services.update', $service) : route('admin.reservations.services.store') }}" method="post">
        @csrf
        @if($service->exists) @method('PUT') @endif

        <div style="display:grid;grid-template-columns:2fr 1fr;gap:12px;">
            <div class="field">
                <label>{{ __('予約メニュー名 *') }}</label>
                <input type="text" name="title" class="input" required value="{{ old('title', $service->title) }}" placeholder="{{ __('例: ランチ席予約 / 個別技術相談 / 初診予約') }}">
            </div>
            <div class="field">
                <label>{{ __('URLスラッグ（半角英数字・ハイフン）') }}</label>
                <input type="text" name="slug" class="input" value="{{ old('slug', $service->slug) }}" placeholder="lunch-table">
            </div>
        </div>

        <div class="field">
            <label>{{ __('ジャンル・カテゴリ') }}</label>
            <select name="category" class="input">
                @foreach(\App\Models\ReservationService::categories() as $ck => $clabel)
                    <option value="{{ $ck }}" @selected(old('category', $service->category) === $ck)>{{ __($clabel) }}</option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label>{{ __('説明文（公開予約ページに表示）') }}</label>
            <textarea name="description" rows="3" class="input" placeholder="{{ __('所要時間、持ち物、キャンセル規定などを入力してください') }}">{{ old('description', $service->description) }}</textarea>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;">
            <div class="field">
                <label>{{ __('所要時間（分） *') }}</label>
                <input type="number" name="duration_minutes" class="input" min="5" max="720" required value="{{ old('duration_minutes', $service->duration_minutes ?? 60) }}">
            </div>
            <div class="field">
                <label>{{ __('1枠あたりの定員（名） *') }}</label>
                <input type="number" name="capacity_per_slot" class="input" min="1" max="500" required value="{{ old('capacity_per_slot', $service->capacity_per_slot ?? 2) }}">
            </div>
            <div class="field">
                <label>{{ __('何日先まで予約可能か *') }}</label>
                <input type="number" name="advance_days_max" class="input" min="1" max="365" required value="{{ old('advance_days_max', $service->advance_days_max ?? 30) }}">
            </div>
            <div class="field">
                <label>{{ __('個人情報自動消去（利用後の日数） *') }}</label>
                <input type="number" name="retention_days" class="input" min="0" max="365" required value="{{ old('retention_days', $service->retention_days ?? 7) }}">
            </div>
        </div>

        <div class="field">
            <label>{{ __('予約受付時間帯（カンマまたは改行区切り、HH:MM形式） *') }}</label>
            <textarea name="slot_times_raw" rows="2" class="input" required>{{ old('slot_times_raw', implode(', ', $service->slotTimes())) }}</textarea>
        </div>

        @php
            $weekdays = [0 => __('日'), 1 => __('月'), 2 => __('火'), 3 => __('水'), 4 => __('木'), 5 => __('金'), 6 => __('土')];
            $closed = old('closed_weekdays', $service->closedWeekdays());
        @endphp
        <div class="field">
            <label>{{ __('定休日（予約不可の曜日）') }}</label>
            <div style="display:flex;gap:12px;flex-wrap:wrap;padding:8px 10px;border-radius:8px;background:var(--a-bg);border:1px solid var(--a-border);">
                @foreach($weekdays as $wNum => $wLabel)
                    <label style="display:inline-flex;align-items:center;gap:5px;margin:0;cursor:pointer;">
                        <input type="checkbox" name="closed_weekdays[]" value="{{ $wNum }}" @checked(in_array($wNum, $closed))>
                        <span>{{ $wLabel }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div style="display:grid;gap:8px;padding:12px;border-radius:8px;background:var(--a-bg);border:1px solid var(--a-border);margin-bottom:16px;">
            <label style="display:flex;align-items:center;gap:8px;margin:0;cursor:pointer;">
                <input type="checkbox" name="require_contact" value="1" @checked(old('require_contact', $service->require_contact))>
                <span>{{ __('連絡先（メールまたは電話番号）を必須にする（OFFにすると完全匿名ニックネーム予約が可能）') }}</span>
            </label>
            <label style="display:flex;align-items:center;gap:8px;margin:0;cursor:pointer;">
                <input type="checkbox" name="auto_confirm" value="1" @checked(old('auto_confirm', $service->auto_confirm))>
                <span>{{ __('即時確定にする（OFFにすると管理者承認制になります）') }}</span>
            </label>
            <label style="display:flex;align-items:center;gap:8px;margin:0;cursor:pointer;">
                <input type="checkbox" name="notify_discord" value="1" @checked(old('notify_discord', $service->notify_discord))>
                <span>{{ __('Discord Webhook へ匿名通知を送る（個人情報は通知に含めません）') }}</span>
            </label>
            <label style="display:flex;align-items:center;gap:8px;margin:0;cursor:pointer;">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $service->is_active))>
                <span>{{ __('この予約メニューを公開・受付中にする') }}</span>
            </label>
        </div>

        <button type="submit" class="btn btn-primary">{{ $service->exists ? __('変更を保存する') : __('予約メニューを作成する') }}</button>
    </form>
</div>
@endsection
