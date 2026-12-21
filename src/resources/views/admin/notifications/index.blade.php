@extends('layouts.admin')

@section('title', __('通知設定'))
@section('heading', __('🔔 通知設定（メール・Discord・Slack・ntfy・Webhook）'))

@section('content')
<div class="card" style="margin-bottom:18px;">
    <p style="font-size:0.86rem;color:var(--a-muted);line-height:1.7;">
        {{ __('お問い合わせ・新規コメント・Web予約・EC注文・ダウンロード等のイベントを、お使いの通知先へリアルタイム送信できます。Discord をお使いでない方も、メール（SMTP）・Slack / Google Chat・登録不要のスマホプッシュ通知（ntfy）・汎用 Webhook のいずれか（または複数同時）を設定できます。') }}
    </p>
</div>

<form action="{{ route('admin.notifications.update') }}" method="post">
    @csrf

    <div class="card">
        <h2>{{ __('1. 通知するイベントの選択') }}</h2>
        <p style="font-size:0.82rem;color:var(--a-muted);margin-bottom:12px;">
            {{ __('チェックが入っているイベントのみ、下で有効化した通知先へ送信されます（例：お問い合わせと予約だけ通知し、ダウンロード通知はOFFにする等）。') }}
        </p>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:8px;">
            @foreach($events as $ek => $elabel)
                <label style="display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:8px;background:var(--a-bg);border:1px solid var(--a-border);margin:0;cursor:pointer;font-size:0.84rem;color:var(--a-text);">
                    <input type="checkbox" name="notify_enabled_events[]" value="{{ $ek }}" @checked(in_array($ek, $cfg['enabled_events'], true))>
                    <span>{{ __($elabel) }}</span>
                </label>
            @endforeach
        </div>
    </div>

    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
            <h2 style="margin:0;">{{ __('2. 📧 メール通知（SMTP）') }}</h2>
            <span class="badge {{ $cfg['mail_enabled'] ? 'badge-ok' : 'badge-muted' }}">
                {{ $cfg['mail_enabled'] ? __('有効') : __('無効') }}
            </span>
        </div>

        <div class="field">
            <label style="display:inline-flex;align-items:center;gap:8px;color:var(--a-text);cursor:pointer;font-weight:700;">
                <input type="checkbox" name="notify_mail_enabled" value="1" @checked(old('notify_mail_enabled', $cfg['mail_enabled']))>
                {{ __('メール通知を有効にする') }}
            </label>
        </div>

        <div class="field">
            <label>{{ __('送信先メールアドレス（カンマ区切りで複数指定可）') }}</label>
            <input type="text" name="notify_mail_to" class="input"
                   value="{{ old('notify_mail_to', $cfg['mail_to']) }}"
                   placeholder="owner@example.com, staff@example.com">
        </div>

        <div class="grid-3">
            <div class="field">
                <label>{{ __('SMTP ホスト') }}</label>
                <input type="text" name="notify_mail_host" class="input"
                       value="{{ old('notify_mail_host', $cfg['mail_host']) }}"
                       placeholder="smtp.gmail.com / xxx.sakura.ne.jp">
            </div>
            <div class="field">
                <label>{{ __('SMTP ポート') }}</label>
                <input type="number" name="notify_mail_port" class="input" min="1" max="65535"
                       value="{{ old('notify_mail_port', $cfg['mail_port']) }}"
                       placeholder="587">
            </div>
            <div class="field">
                <label>{{ __('暗号化方式') }}</label>
                @php $curEnc = old('notify_mail_encryption', $cfg['mail_encryption']); @endphp
                <select name="notify_mail_encryption">
                    <option value="tls" @selected($curEnc === 'tls')>STARTTLS ({{ __('推奨・ポート 587') }})</option>
                    <option value="ssl" @selected($curEnc === 'ssl')>SSL / SMTPS ({{ __('ポート 465') }})</option>
                    <option value="none" @selected($curEnc === 'none')>{{ __('暗号化なし（非推奨）') }}</option>
                </select>
            </div>
        </div>

        <div class="grid-2">
            <div class="field">
                <label>{{ __('SMTP ユーザー名（ログインID / メールアドレス）') }}</label>
                <input type="text" name="notify_mail_username" class="input" autocomplete="off"
                       value="{{ old('notify_mail_username', $cfg['mail_username']) }}"
                       placeholder="your-account@gmail.com">
            </div>
            <div class="field">
                <label>
                    {{ __('SMTP パスワード（AES-256 暗号化保存）') }}
                    @if($cfg['mail_has_password'])
                        <span class="badge badge-ok" style="margin-left:4px;">{{ __('保存済み') }}</span>
                    @endif
                </label>
                <input type="password" name="notify_mail_password" class="input" autocomplete="new-password"
                       placeholder="{{ $cfg['mail_has_password'] ? __('変更する場合のみ入力') : __('SMTP パスワードまたはアプリパスワード') }}">
                @if($cfg['mail_has_password'])
                    <label style="display:inline-flex;align-items:center;gap:6px;margin-top:6px;font-size:0.78rem;color:var(--a-badge-danger-text);cursor:pointer;">
                        <input type="checkbox" name="clear_mail_password" value="1"> {{ __('保存済みパスワードを削除') }}
                    </label>
                @endif
            </div>
        </div>

        <div class="grid-2">
            <div class="field">
                <label>{{ __('送信元メールアドレス（From・省略時はSMTPユーザー名を使用）') }}</label>
                <input type="email" name="notify_mail_from_address" class="input"
                       value="{{ old('notify_mail_from_address', $cfg['mail_from_address']) }}"
                       placeholder="noreply@yourdomain.com">
            </div>
            <div class="field">
                <label>{{ __('送信元表示名（省略時はサイト名）') }}</label>
                <input type="text" name="notify_mail_from_name" class="input"
                       value="{{ old('notify_mail_from_name', $cfg['mail_from_name']) }}"
                       placeholder="My Business Site">
            </div>
        </div>

        <div style="font-size:0.78rem;color:var(--a-muted);background:var(--a-bg);border:1px solid var(--a-border);border-radius:8px;padding:10px 12px;line-height:1.6;">
            💡 <strong>{{ __('Gmail をお使いの場合:') }}</strong> {{ __('ホスト') }} <code>smtp.gmail.com</code> / {{ __('ポート') }} <code>587</code> / <code>STARTTLS</code> {{ __('を指定し、パスワード欄には Google アカウントの「アプリパスワード（16桁）」を入力してください。レンタルサーバーのメールや独自ドメインSMTPもそのまま利用できます。') }}
        </div>
    </div>

    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
            <h2 style="margin:0;">{{ __('3. 💬 Discord Webhook（任意）') }}</h2>
            <span class="badge {{ $cfg['discord_webhook_url'] !== '' ? 'badge-ok' : 'badge-muted' }}">
                {{ $cfg['discord_webhook_url'] !== '' ? __('設定済み') : __('未設定') }}
            </span>
        </div>
        <div class="field" style="margin-bottom:0;">
            <label>{{ __('Discord Webhook URL（空欄で無効化）') }}</label>
            <input type="url" name="discord_webhook_url" class="input" style="font-family:monospace;"
                   value="{{ old('discord_webhook_url', $cfg['discord_webhook_url']) }}"
                   placeholder="https://discord.com/api/webhooks/...">
        </div>
    </div>

    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
            <h2 style="margin:0;">{{ __('4. 💼 Slack / Google Chat 互換 Webhook（任意）') }}</h2>
            <span class="badge {{ $cfg['slack_webhook_url'] !== '' ? 'badge-ok' : 'badge-muted' }}">
                {{ $cfg['slack_webhook_url'] !== '' ? __('設定済み') : __('未設定') }}
            </span>
        </div>
        <p style="font-size:0.82rem;color:var(--a-muted);margin-bottom:10px;">
            {{ __('Slack（Incoming Webhooks）・Google Chat（スペースの Webhook）・Mattermost 等、{"text": "..."} 形式を受け付けるチャットツールの Webhook URL をそのまま貼るだけで通知できます。') }}
        </p>
        <div class="field" style="margin-bottom:0;">
            <label>{{ __('Webhook URL（HTTPS必須・空欄で無効化）') }}</label>
            <input type="url" name="notify_slack_webhook_url" class="input" style="font-family:monospace;"
                   value="{{ old('notify_slack_webhook_url', $cfg['slack_webhook_url']) }}"
                   placeholder="https://hooks.slack.com/services/... または https://chat.googleapis.com/v1/spaces/...">
        </div>
    </div>

    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
            <h2 style="margin:0;">{{ __('5. 📱 ntfy スマホプッシュ通知（アカウント登録不要・任意）') }}</h2>
            <span class="badge {{ $cfg['ntfy_url'] !== '' ? 'badge-ok' : 'badge-muted' }}">
                {{ $cfg['ntfy_url'] !== '' ? __('設定済み') : __('未設定') }}
            </span>
        </div>
        <p style="font-size:0.82rem;color:var(--a-muted);margin-bottom:10px;">
            {{ __('無料のオープンソース通知アプリ「ntfy」（iOS / Android / Web）で任意の推測されにくいトピック名（例: https://ntfy.sh/yap-myshop-9x8k2m）を購読し、同じURLをここに貼るだけで会員登録なしでスマホへプッシュ通知が届きます。') }}
        </p>
        <div class="field" style="margin-bottom:0;">
            <label>{{ __('ntfy トピック URL（HTTPS必須・空欄で無効化）') }}</label>
            <input type="url" name="notify_ntfy_url" class="input" style="font-family:monospace;"
                   value="{{ old('notify_ntfy_url', $cfg['ntfy_url']) }}"
                   placeholder="https://ntfy.sh/your-secret-topic-name">
        </div>
    </div>

    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
            <h2 style="margin:0;">{{ __('6. 🔗 汎用 JSON Webhook（Zapier / Make / n8n / 自社連携・任意）') }}</h2>
            <span class="badge {{ $cfg['generic_webhook_url'] !== '' ? 'badge-ok' : 'badge-muted' }}">
                {{ $cfg['generic_webhook_url'] !== '' ? __('設定済み') : __('未設定') }}
            </span>
        </div>
        <p style="font-size:0.82rem;color:var(--a-muted);margin-bottom:10px;">
            {{ __('イベント発生時に標準 JSON（event / site_title / headline / title / url / fields / text / timestamp）を POST 送信します。Zapier・Make・n8n・IFTTT・Power Automate 等と自由に連携できます。') }}
        </p>
        <div class="field" style="margin-bottom:0;">
            <label>{{ __('汎用 Webhook URL（HTTPS必須・空欄で無効化）') }}</label>
            <input type="url" name="notify_generic_webhook_url" class="input" style="font-family:monospace;"
                   value="{{ old('notify_generic_webhook_url', $cfg['generic_webhook_url']) }}"
                   placeholder="https://hook.example.com/...">
        </div>
    </div>

    <div style="margin-bottom:22px;">
        <button type="submit" class="btn btn-primary">{{ __('💾 すべての通知設定を保存する') }}</button>
    </div>
</form>

<div class="card">
    <h2>{{ __('🧪 テスト通知の送信（保存後の設定で疎通確認）') }}</h2>
    <p style="font-size:0.82rem;color:var(--a-muted);margin-bottom:12px;">
        {{ __('設定を保存したあと、各チャンネルのテスト送信ボタンを押して正常に届くか確認してください。') }}
    </p>
    <div style="display:flex;flex-wrap:wrap;gap:10px;">
        <form action="{{ route('admin.notifications.test', 'mail') }}" method="post">
            @csrf
            <button type="submit" class="btn btn-blue btn-sm" @disabled(!$cfg['mail_enabled'])>{{ __('📧 メールをテスト送信') }}</button>
        </form>
        <form action="{{ route('admin.notifications.test', 'discord') }}" method="post">
            @csrf
            <button type="submit" class="btn btn-ghost btn-sm" @disabled($cfg['discord_webhook_url'] === '')>{{ __('💬 Discord をテスト送信') }}</button>
        </form>
        <form action="{{ route('admin.notifications.test', 'slack') }}" method="post">
            @csrf
            <button type="submit" class="btn btn-ghost btn-sm" @disabled($cfg['slack_webhook_url'] === '')>{{ __('💼 Slack / Google Chat をテスト送信') }}</button>
        </form>
        <form action="{{ route('admin.notifications.test', 'ntfy') }}" method="post">
            @csrf
            <button type="submit" class="btn btn-ghost btn-sm" @disabled($cfg['ntfy_url'] === '')>{{ __('📱 ntfy をテスト送信') }}</button>
        </form>
        <form action="{{ route('admin.notifications.test', 'generic') }}" method="post">
            @csrf
            <button type="submit" class="btn btn-ghost btn-sm" @disabled($cfg['generic_webhook_url'] === '')>{{ __('🔗 汎用 Webhook をテスト送信') }}</button>
        </form>
    </div>
</div>
@endsection
