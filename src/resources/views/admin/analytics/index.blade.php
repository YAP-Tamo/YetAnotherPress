@extends('layouts.admin')

@section('title', __('アクセス解析（言語別）'))

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
    <div>
        <h1 style="margin:0;font-size:1.5rem;">📊 {{ __('内蔵アクセス解析（11か国語対応）') }}</h1>
        <p style="margin:4px 0 0;color:#64748b;font-size:0.9rem;">
            {{ __('Cookie不要・IP非保存のプライバシー配慮型解析。どの言語の記事が読まれているかをリアルタイム集計します。') }}
        </p>
    </div>
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
        @foreach(['7' => __('7日間'), '30' => __('30日間'), '90' => __('90日間'), 'all' => __('全期間')] as $k => $lbl)
            <a href="{{ route('admin.analytics.index', ['range' => $k, 'bots' => $includeBots ? 1 : 0]) }}"
               class="btn {{ $range === $k ? 'btn-primary' : 'btn-secondary' }}"
               style="padding:6px 12px;font-size:0.85rem;">{{ $lbl }}</a>
        @endforeach
        <a href="{{ route('admin.analytics.index', ['range' => $range, 'bots' => $includeBots ? 0 : 1]) }}"
           class="btn btn-secondary" style="padding:6px 12px;font-size:0.85rem;">
            🤖 {{ $includeBots ? (__('Bot含む')) : (__('Bot除外中')) }}
        </a>
        <a href="{{ route('admin.analytics.report', ['range' => $range, 'bots' => $includeBots ? 1 : 0]) }}"
           target="_blank" class="btn btn-primary" style="padding:6px 12px;font-size:0.85rem;background:#0f766e;">
            📄 {{ __('アクセス解析レポート (PDF/印刷)') }}
        </a>
        <a href="{{ route('admin.analytics.csv', ['range' => $range, 'bots' => $includeBots ? 1 : 0]) }}"
           class="btn btn-secondary" style="padding:6px 12px;font-size:0.85rem;">
            📥 {{ __('CSV 出力') }}
        </a>
        <form method="POST" action="{{ route('admin.analytics.digest') }}" style="margin:0;">
            @csrf
            <input type="hidden" name="range" value="{{ $range }}">
            <button type="submit" class="btn btn-primary" style="padding:6px 12px;font-size:0.85rem;background:#4f46e5;">
                📣 {{ __('Discordへサマリー送信') }}
            </button>
        </form>
    </div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;margin-bottom:22px;">
    <div class="card" style="padding:16px;border-left:4px solid #0f766e;">
        <div style="font-size:0.8rem;color:var(--a-muted);font-weight:600;">{{ __('合計ページビュー (PV)') }}</div>
        <div style="font-size:1.8rem;font-weight:800;color:var(--a-text);margin-top:4px;">{{ number_format($totalViews) }}</div>
        <div style="font-size:0.75rem;color:var(--a-muted);margin-top:2px;">{{ __('除外済みBot:') }} {{ number_format($botViews) }}</div>
    </div>
    <div class="card" style="padding:16px;border-left:4px solid #2563eb;">
        <div style="font-size:0.8rem;color:var(--a-muted);font-weight:600;">{{ __('ユニーク訪問者 (UV)') }}</div>
        <div style="font-size:1.8rem;font-weight:800;color:var(--a-text);margin-top:4px;">{{ number_format($uniqueVisitors) }}</div>
        <div style="font-size:0.75rem;color:var(--a-muted);margin-top:2px;">{{ __('Cookie不要・日次匿名ハッシュ') }}</div>
    </div>
    <div class="card" style="padding:16px;border-left:4px solid #7c3aed;">
        <div style="font-size:0.8rem;color:var(--a-muted);font-weight:600;">{{ __('最も読まれている言語') }}</div>
        @if(!empty($byLang))
            <div style="font-size:1.45rem;font-weight:800;color:var(--a-text);margin-top:6px;">{{ $byLang[0]['flag'] }} {{ $byLang[0]['label'] }}</div>
            <div style="font-size:0.75rem;color:var(--a-muted);margin-top:2px;">{{ number_format($byLang[0]['pv']) }} PV ({{ $byLang[0]['pct'] }}%)</div>
        @else
            <div style="font-size:1.3rem;font-weight:700;color:var(--a-muted);margin-top:6px;">—</div>
        @endif
    </div>
    <div class="card" style="padding:16px;border-left:4px solid #d97706;">
        <div style="font-size:0.8rem;color:var(--a-muted);font-weight:600;">{{ __('累計ダウンロード数') }}</div>
        <div style="font-size:1.8rem;font-weight:800;color:var(--a-text);margin-top:4px;">{{ number_format($totalDownloads) }}</div>
        <div style="font-size:0.75rem;color:var(--a-muted);margin-top:2px;">{{ __('公式書籍PDF・配布物') }}</div>
    </div>
</div>

<div class="card" style="padding:18px;margin-bottom:20px;">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
        <h2 style="margin:0;font-size:1.05rem;">📈 {{ __('日別アクセス推移 (PV)') }}</h2>
        <span style="font-size:0.76rem;color:var(--a-muted);">🕒 {{ $displayTz ?? 'UTC' }} (UTC{{ $displayTzOffset ?? '+00:00' }})</span>
    </div>
    @php $maxPv = max(1, collect($dailySeries)->max('pv')); @endphp
    <div style="display:flex;align-items:flex-end;gap:4px;height:150px;padding:10px 4px 0;border-bottom:1px solid var(--a-border);overflow-x:auto;">
        @foreach($dailySeries as $pt)
            @php $h = max(2, (int) round(($pt['pv'] / $maxPv) * 125)); @endphp
            <div style="flex:1;min-width:14px;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;" title="{{ $pt['date'] }}: {{ $pt['pv'] }} PV / {{ $pt['uv'] }} UV">
                @if($pt['pv'] > 0)
                    <span style="font-size:0.65rem;color:var(--a-accent);font-weight:700;margin-bottom:2px;">{{ $pt['pv'] }}</span>
                @endif
                <div style="width:100%;max-width:26px;height:{{ $h }}px;background:{{ $pt['pv'] > 0 ? 'linear-gradient(180deg,#14b8a6,#0f766e)' : 'var(--a-border)' }};border-radius:4px 4px 0 0;"></div>
            </div>
        @endforeach
    </div>
    <div style="display:flex;justify-content:space-between;font-size:0.72rem;color:var(--a-muted);margin-top:6px;">
        <span>{{ $dailySeries[0]['date'] ?? '' }}</span>
        <span>{{ $dailySeries[count($dailySeries) - 1]['date'] ?? '' }}</span>
    </div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:18px;margin-bottom:20px;">
    <div class="card" style="padding:18px;">
        <h2 style="margin:0 0 14px;font-size:1.05rem;">🌍 {{ __('言語別アクセス内訳（11か国語）') }}</h2>
        @forelse($byLang as $l)
            <div style="margin-bottom:10px;">
                <div style="display:flex;justify-content:space-between;font-size:0.86rem;margin-bottom:3px;color:var(--a-text);">
                    <span><strong>{{ $l['flag'] }} {{ $l['label'] }}</strong> <code style="font-size:0.75rem;color:var(--a-muted);">{{ $l['lang'] }}</code></span>
                    <span><strong>{{ number_format($l['pv']) }} PV</strong> <span style="color:var(--a-muted);">({{ $l['pct'] }}% · {{ number_format($l['uv']) }} UV)</span></span>
                </div>
                <div style="height:8px;background:var(--a-bg);border:1px solid var(--a-border);border-radius:999px;overflow:hidden;">
                    <div style="height:100%;width:{{ max(2, $l['pct']) }}%;background:var(--a-accent);border-radius:999px;"></div>
                </div>
            </div>
        @empty
            <p style="color:var(--a-muted);font-size:0.9rem;">{{ __('まだアクセスデータがありません。') }}</p>
        @endforelse
    </div>

    <div class="card" style="padding:18px;">
        <h2 style="margin:0 0 14px;font-size:1.05rem;">🔗 {{ __('流入元（リファラ）ランキング') }}</h2>
        <table style="width:100%;border-collapse:collapse;font-size:0.86rem;">
            <thead>
                <tr style="border-bottom:1px solid var(--a-border);text-align:left;color:var(--a-muted);">
                    <th style="padding:6px 4px;">{{ __('流入元ドメイン') }}</th>
                    <th style="padding:6px 4px;text-align:right;">PV</th>
                </tr>
            </thead>
            <tbody>
                @forelse($topReferers as $ref)
                    <tr style="border-bottom:1px solid var(--a-border);">
                        <td style="padding:7px 4px;color:var(--a-text);"><code>{{ $ref->host }}</code></td>
                        <td style="padding:7px 4px;text-align:right;font-weight:700;color:var(--a-text);">{{ number_format($ref->pv) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="2" style="padding:10px 4px;color:var(--a-muted);">{{ __('データがありません。') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card" style="padding:18px;margin-bottom:20px;">
    <h2 style="margin:0 0 14px;font-size:1.05rem;">🏆 {{ __('人気記事ランキング（言語別の内訳つき）') }}</h2>
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;font-size:0.86rem;">
            <thead>
                <tr style="border-bottom:2px solid var(--a-border);text-align:left;color:var(--a-muted);">
                    <th style="padding:8px 6px;">{{ __('記事タイトル') }}</th>
                    <th style="padding:8px 6px;text-align:right;">PV</th>
                    <th style="padding:8px 6px;text-align:right;">UV</th>
                    <th style="padding:8px 6px;">{{ __('言語別内訳') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($topPosts as $p)
                    <tr style="border-bottom:1px solid var(--a-border);">
                        <td style="padding:9px 6px;">
                            <div style="font-weight:700;color:var(--a-text);">{{ $p['title'] }}</div>
                            <div style="font-size:0.75rem;color:var(--a-muted);">/{{ $p['type'] === 'page' ? 'page' : 'post' }}/{{ $p['slug'] }}</div>
                        </td>
                        <td style="padding:9px 6px;text-align:right;font-weight:800;color:var(--a-accent);">{{ number_format($p['pv']) }}</td>
                        <td style="padding:9px 6px;text-align:right;color:var(--a-muted);">{{ number_format($p['uv']) }}</td>
                        <td style="padding:9px 6px;">
                            <div style="display:flex;flex-wrap:wrap;gap:5px;">
                                @foreach($p['langs'] as $lg => $cnt)
                                    @php $flag = $langsMeta[$lg]['flag'] ?? '🌐'; @endphp
                                    <span style="display:inline-flex;align-items:center;gap:3px;padding:3px 8px;border-radius:999px;background:var(--a-bg);border:1px solid var(--a-border);color:var(--a-text);font-size:0.75rem;font-weight:700;">
                                        {{ $flag }} {{ strtoupper($lg) }}: {{ $cnt }}
                                    </span>
                                @endforeach
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="padding:12px 6px;color:var(--a-muted);">{{ __('まだ記事アクセスがありません。') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card" style="padding:18px;">
    <h2 style="margin:0 0 12px;font-size:1.05rem;">🧭 {{ __('アクセス上位URL一覧') }}</h2>
    <table style="width:100%;border-collapse:collapse;font-size:0.85rem;">
        <thead>
            <tr style="border-bottom:1px solid var(--a-border);text-align:left;color:var(--a-muted);">
                <th style="padding:6px 4px;">URL</th>
                <th style="padding:6px 4px;">{{ __('言語') }}</th>
                <th style="padding:6px 4px;text-align:right;">PV</th>
            </tr>
        </thead>
        <tbody>
            @forelse($topPaths as $tp)
                <tr style="border-bottom:1px solid var(--a-border);">
                    <td style="padding:6px 4px;color:var(--a-text);"><code>{{ $tp->path }}</code></td>
                    <td style="padding:6px 4px;color:var(--a-text);">{{ ($langsMeta[$tp->lang]['flag'] ?? '🌐') . ' ' . strtoupper($tp->lang) }}</td>
                    <td style="padding:6px 4px;text-align:right;font-weight:700;color:var(--a-text);">{{ number_format($tp->pv) }}</td>
                </tr>
            @empty
                <tr><td colspan="3" style="padding:10px 4px;color:var(--a-muted);">—</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
