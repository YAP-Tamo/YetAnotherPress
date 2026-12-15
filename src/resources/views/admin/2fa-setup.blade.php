@extends('layouts.admin')

@section('title', __('2段階認証 (TOTP)'))
@section('heading', __('2段階認証（TOTP / Google Authenticator 互換）'))

@section('content')
@if(!empty($newRecoveryCodes))
    <div class="card" style="border-color:var(--a-warn);background:rgba(245,158,11,0.08);">
        <h2 style="color:var(--a-warn);">{{ __('リカバリーコード（この画面でのみ表示されます）') }}</h2>
        <p style="font-size:0.86rem;color:var(--a-text);margin-bottom:14px;">
            {{ __('スマートフォンを紛失した場合にログインするための使い捨てコードです。必ずパスワードマネージャー等に保管してください。') }}
        </p>
        <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:8px;font-family:monospace;font-size:0.95rem;background:var(--a-bg);padding:14px;border-radius:8px;border:1px solid var(--a-border);">
            @foreach($newRecoveryCodes as $rc)
                <div>{{ $rc }}</div>
            @endforeach
        </div>
    </div>
@endif

@if($user->totp_enabled)
    <div class="card">
        <h2>{{ __('現在の状態:') }} <span class="badge badge-ok">{{ __('2段階認証 有効') }}</span></h2>
        <p style="font-size:0.88rem;color:var(--a-muted);margin-bottom:14px;">
            {{ __('有効化日時:') }} {{ $user->totp_confirmed_at?->format('Y-m-d H:i') }} {{ __('／ 残りリカバリーコード:') }} <strong>{{ $recoveryCount }}</strong> {{ __('件') }}
        </p>
        <form action="{{ route('admin.2fa.disable') }}" method="post" style="max-width:360px;" onsubmit="return confirm({{ json_encode(__('2段階認証を無効化しますか？')) }});">
            @csrf
            <div class="field">
                <label>{{ __('無効化するには現在のパスワードを入力') }}</label>
                <input type="password" name="password" class="input" required>
            </div>
            <button type="submit" class="btn btn-danger btn-sm">{{ __('2段階認証を無効化する') }}</button>
        </form>
    </div>
@else
    <div class="card">
        <h2>{{ __('現在の状態:') }} <span class="badge badge-warn">{{ __('未設定（有効化を推奨）') }}</span></h2>
        <p style="font-size:0.88rem;color:var(--a-muted);margin-bottom:18px;">
            {{ __('Google Authenticator・1Password・Authy・Bitwarden などの認証アプリに以下のシークレットキーを登録し、表示された 6 桁のコードを入力して有効化してください（シークレットを外部サーバーへ送信しないローカル完結方式です）。') }}
        </p>

        <div class="grid-2">
            <div>
                <div class="field">
                    <label>{{ __('手動登録用シークレットキー（Base32）') }}</label>
                    <div style="display:flex;gap:8px;">
                        <input type="text" class="input" readonly value="{{ $pendingSecret }}" style="font-family:monospace;letter-spacing:0.06em;">
                        <button type="button" class="btn btn-ghost btn-sm" onclick="navigator.clipboard.writeText('{{ $pendingSecret }}');alert('シークレットキーをコピーしました');">{{ __('コピー') }}</button>
                    </div>
                </div>
                <div class="field">
                    <label>{{ __('otpauth URI（対応アプリへ貼り付け可）') }}</label>
                    <div style="display:flex;gap:8px;">
                        <input type="text" class="input" readonly value="{{ $otpUri }}" style="font-family:monospace;font-size:0.78rem;">
                        <button type="button" class="btn btn-ghost btn-sm" onclick="navigator.clipboard.writeText('{{ $otpUri }}');alert('URIをコピーしました');">{{ __('コピー') }}</button>
                    </div>
                </div>
                <div style="font-size:0.8rem;color:var(--a-muted);">
                    {{ __('方式: 時間ベース (TOTP) / SHA-1 / 6桁 / 30秒更新') }}
                </div>
            </div>

            <div>
                <form action="{{ route('admin.2fa.enable') }}" method="post">
                    @csrf
                    <div class="field">
                        <label>{{ __('認証アプリに表示された 6 桁コード *') }}</label>
                        <input type="text" name="code" class="input" required maxlength="6" pattern="\d{6}" placeholder="123456" style="font-family:monospace;font-size:1.2rem;letter-spacing:0.2em;text-align:center;">
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%;">{{ __('確認して 2段階認証を有効化する') }}</button>
                </form>
            </div>
        </div>
    </div>
@endif
@endsection
