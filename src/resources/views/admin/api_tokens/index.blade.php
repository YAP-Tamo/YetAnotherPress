@extends('layouts.admin')

@section('title', __('API キー管理 (Web API)'))
@section('heading', __('API キー管理（YetAnotherPress Web API / 自律エージェント連携）'))

@section('content')
@if(session('new_plain_token'))
    <div class="card" style="border-color:var(--a-accent);background:rgba(46,229,168,0.08);">
        <h2 style="color:var(--a-accent);margin-bottom:8px;">{{ __('🔑 新しい API キー（1回限りの表示）') }}</h2>
        <p style="font-size:0.84rem;color:var(--a-text);margin-bottom:10px;">
            {{ __('セキュリティ保護のため、このキーは再表示されません。今すぐコピーして安全に保管してください。') }}
        </p>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <input type="text" id="new-token-field" readonly class="input"
                   value="{{ session('new_plain_token') }}"
                   style="flex:1;min-width:280px;font-family:ui-monospace,monospace;font-weight:700;color:var(--a-accent);">
            <button type="button" class="btn btn-primary" onclick="navigator.clipboard.writeText(document.getElementById('new-token-field').value);alert('API キーをコピーしました！');">{{ __('コピー') }}</button>
        </div>
    </div>
@endif

<div class="card">
    <h2>{{ __('新しい API キーを発行') }}</h2>
    <p style="font-size:0.84rem;color:var(--a-muted);margin-bottom:14px;">
        {{ __('外部スクリプトや自律 AI エージェントから') }} <code>/api/v1/*</code> {{ __('を呼び出すためのキーを発行します。最初は') }} <code>posts:write</code>{{ __('（下書き保存のみ）だけ付与し、慣れてから') }} <code>posts:publish</code> {{ __('を付与する運用がおすすめです。') }}
    </p>

    <form action="{{ route('admin.api_tokens.store') }}" method="post">
        @csrf
        <div class="grid-3">
            <div class="field">
                <label>{{ __('キー名 *') }}</label>
                <input type="text" name="name" class="input" required placeholder="{{ __('例: 自律AIブロガー / Python投稿スクリプト') }}">
            </div>
            <div class="field">
                <label>{{ __('有効期限（日数・空欄で無期限）') }}</label>
                <input type="number" name="expires_days" class="input" min="1" max="3650" placeholder="{{ __('例: 365') }}">
            </div>
            <div class="field">
                <label>{{ __('許可 IP アドレス（任意・カンマ区切り）') }}</label>
                <input type="text" name="allowed_ips" class="input" placeholder="{{ __('空欄で全IP許可') }}">
            </div>
        </div>

        <div class="field">
            <label>{{ __('付与する権限スコープ（1つ以上選択）*') }}</label>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:8px;padding:12px;background:var(--a-bg);border:1px solid var(--a-border);border-radius:8px;">
                @foreach($availableScopes as $scope => $desc)
                    <label style="display:flex;align-items:flex-start;gap:8px;margin:0;color:var(--a-text);font-size:0.84rem;cursor:pointer;">
                        <input type="checkbox" name="scopes[]" value="{{ $scope }}" @checked(in_array($scope, ['posts:read', 'posts:write'], true)) style="margin-top:3px;">
                        <span><code style="color:var(--a-accent);">{{ $scope }}</code><br><span style="font-size:0.75rem;color:var(--a-muted);">{{ __($desc) }}</span></span>
                    </label>
                @endforeach
            </div>
        </div>

        <button type="submit" class="btn btn-primary">{{ __('API キーを発行する') }}</button>
    </form>
</div>

<div class="card">
    <h2>{{ __('発行済み API キー一覧') }}</h2>
    <table>
        <thead>
            <tr>
                <th>{{ __('キー名 / プレフィックス') }}</th>
                <th>{{ __('権限スコープ') }}</th>
                <th>{{ __('状態 / 最終利用') }}</th>
                <th>{{ __('操作') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($tokens as $t)
                <tr>
                    <td>
                        <strong>{{ $t->name }}</strong>
                        <div style="font-family:monospace;font-size:0.78rem;color:var(--a-muted);">{{ $t->token_prefix }}</div>
                        @if($t->allowed_ips)
                            <div style="font-size:0.74rem;color:var(--a-blue);">{{ __('IP制限:') }} {{ $t->allowed_ips }}</div>
                        @endif
                    </td>
                    <td>
                        <div style="display:flex;flex-wrap:wrap;gap:4px;">
                            @foreach($t->scopes ?? [] as $sc)
                                <span class="badge badge-muted">{{ $sc }}</span>
                            @endforeach
                        </div>
                    </td>
                    <td style="font-size:0.8rem;">
                        @if($t->revoked_at)
                            <span class="badge badge-danger">{{ __('失効済み') }}</span>
                        @elseif($t->expires_at && $t->expires_at->isPast())
                            <span class="badge badge-warn">{{ __('期限切れ') }}</span>
                        @else
                            <span class="badge badge-ok">{{ __('有効') }}</span>
                        @endif
                        <div style="color:var(--a-muted);margin-top:4px;">
                            {{ __('最終利用:') }} {{ $t->last_used_at ? $t->last_used_at->format('Y-m-d H:i') . ' (' . $t->last_used_ip . ')' : __('未使用') }}
                        </div>
                        @if($t->expires_at)
                            <div style="color:var(--a-muted);">{{ __('期限:') }} {{ $t->expires_at->format('Y-m-d') }}</div>
                        @endif
                    </td>
                    <td style="display:flex;gap:6px;flex-wrap:wrap;">
                        @if(!$t->revoked_at)
                            <form action="{{ route('admin.api_tokens.revoke', $t) }}" method="post" onsubmit="return confirm({{ json_encode(__('この API キーを即時失効しますか？')) }});">
                                @csrf
                                <button type="submit" class="btn btn-warn btn-sm">{{ __('即時失効') }}</button>
                            </form>
                        @endif
                        <form action="{{ route('admin.api_tokens.destroy', $t) }}" method="post" onsubmit="return confirm({{ json_encode(__('この API キーを削除しますか？')) }});">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">{{ __('削除') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" style="color:var(--a-muted);">{{ __('発行済みの API キーはありません。') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <h2>{{ __('OpenAPI 3.1 スキーマ（AI エージェント・n8n・Dify 自動連携用）') }}</h2>
    <p style="font-size:0.84rem;color:var(--a-muted);margin-bottom:10px;">
        {{ __('以下の URL を外部の AI エージェントやワークフローツールへ読み込ませるだけで、全 API エンドポイントを自動認識できます。') }}
    </p>
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
        <input type="text" readonly class="input" value="{{ url('/api/v1/openapi.json') }}" style="flex:1;min-width:260px;font-family:monospace;font-size:0.84rem;">
        <a href="{{ url('/api/v1/openapi.json') }}" target="_blank" class="btn btn-blue btn-sm">{{ __('JSON を開く ↗') }}</a>
        <button type="button" class="btn btn-ghost btn-sm" onclick="navigator.clipboard.writeText('{{ url('/api/v1/openapi.json') }}');alert('OpenAPI URL をコピーしました');">{{ __('URL コピー') }}</button>
    </div>
</div>

<div class="card">
    <h2>{{ __('クイックリファレンス（Phase A〜C 全エンドポイント）') }}</h2>
    <pre style="background:var(--a-bg);border:1px solid var(--a-border);padding:14px;border-radius:8px;overflow:auto;font-size:0.8rem;line-height:1.6;">{{ __('# 1. 接続＆権限確認') }}
curl -H "Authorization: Bearer yap_live_YOUR_KEY" {{ url('/api/v1/me') }}

{{ __('# 2. 記事を新規投稿（下書き: status="draft" / 公開: status="published"）') }}
curl -X POST {{ url('/api/v1/posts') }} \
  -H "Authorization: Bearer yap_live_YOUR_KEY" -H "Content-Type: application/json" \
  {{ __('-d \'{"title":"API投稿テスト","category_slug":"news","content_md":"## 本文","tags":["YetAnotherPress"],"status":"draft"}\'') }}

{{ __('# 3. 画像アップロード＆API画像編集（回転・トリミング・リサイズ・透かし）') }}
curl -X POST {{ url('/api/v1/media') }} -H "Authorization: Bearer yap_live_YOUR_KEY" -F "file=@photo.jpg" -F "apply_watermark=1"
curl -X POST {{ url('/api/v1/media/1/transform') }} -H "Authorization: Bearer yap_live_YOUR_KEY" -H "Content-Type: application/json" -d '{"rotate":90,"max_width":1200,"apply_watermark":true}'

{{ __('# 4. 配布ファイルアップロード') }}
curl -X POST {{ url('/api/v1/downloads') }} -H "Authorization: Bearer yap_live_YOUR_KEY" -F "title=Sample Package" -F "version=v1.0.0" -F "file=@package.zip"

{{ __('# 5. テーマ取得・作成・ロールバック') }}
curl -H "Authorization: Bearer yap_live_YOUR_KEY" {{ url('/api/v1/themes') }}
curl -X POST {{ url('/api/v1/themes') }} -H "Authorization: Bearer yap_live_YOUR_KEY" -H "Content-Type: application/json" -d '{"name":"Custom Emerald","colors":{"primary":"#16a34a"}}'

{{ __('# 6. YAP内蔵 Gemini / Nano Banana API 呼び出し') }}
curl -X POST {{ url('/api/v1/ai/assist-post') }} -H "Authorization: Bearer yap_live_YOUR_KEY" -H "Content-Type: application/json" -d '{"action":"expand","title":"Next-Gen CMS Architecture","content_md":"- Zero plugins"}'
curl -X POST {{ url('/api/v1/ai/generate-image') }} -H "Authorization: Bearer yap_live_YOUR_KEY" -H "Content-Type: application/json" -d '{"prompt":"Minimalist emerald tech workspace","aspect_ratio":"16:9"}'

{{ __('# 7. コメント一覧・承認') }}
curl -H "Authorization: Bearer yap_live_YOUR_KEY" "{{ url('/api/v1/comments?status=pending') }}"
curl -X PATCH {{ url('/api/v1/comments/1') }} -H "Authorization: Bearer yap_live_YOUR_KEY" -H "Content-Type: application/json" -d '{"status":"approved"}'</pre>
</div>
@endsection
