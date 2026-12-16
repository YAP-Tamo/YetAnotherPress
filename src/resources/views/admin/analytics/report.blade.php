<!DOCTYPE html>
<html lang="{{ \App\Services\AdminLocale::current() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('アクセス解析 経営・社内共有レポート') }} — {{ $siteName }}</title>
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        * { box-sizing: border-box; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        body { margin: 0; font-family: "Segoe UI", "Yu Gothic UI", "Meiryo", system-ui, sans-serif; color: #0f172a; background: #f1f5f9; font-size: 13px; line-height: 1.55; }
        .toolbar { background: #0f172a; color: #f8fafc; padding: 12px 24px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        .toolbar a, .toolbar button { text-decoration: none; border: none; border-radius: 6px; padding: 7px 14px; font-size: 0.84rem; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; }
        .btn-teal { background: #14b8a6; color: #042f2e; }
        .btn-indigo { background: #6366f1; color: #ffffff; }
        .btn-slate { background: #334155; color: #f8fafc; }
        .sheet { max-width: 920px; margin: 22px auto; background: #ffffff; padding: 28px 32px; border-radius: 10px; box-shadow: 0 4px 24px rgba(15,23,42,0.08); }
        .rep-head { border-bottom: 3px solid #0f766e; padding-bottom: 14px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 12px; }
        .rep-head h1 { margin: 0; font-size: 1.45rem; color: #0f172a; }
        .rep-meta { font-size: 0.82rem; color: #475569; text-align: right; }
        .kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 20px; }
        .kpi { border: 1px solid #cbd5e1; border-top: 3px solid #0f766e; border-radius: 8px; padding: 12px 14px; background: #f8fafc; }
        .kpi-lbl { font-size: 0.74rem; color: #64748b; font-weight: 700; }
        .kpi-val { font-size: 1.55rem; font-weight: 900; color: #0f172a; margin-top: 4px; }
        .kpi-sub { font-size: 0.72rem; color: #475569; margin-top: 2px; }
        .sec { margin-bottom: 20px; page-break-inside: avoid; }
        .sec h2 { font-size: 1rem; margin: 0 0 10px; padding-left: 10px; border-left: 4px solid #0f766e; color: #0f172a; }
        .ai-box { background: #f0fdfa; border: 1px solid #99f6e4; border-left: 4px solid #0f766e; border-radius: 8px; padding: 14px 16px; white-space: pre-wrap; font-size: 0.88rem; }
        .two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
        table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
        th, td { padding: 7px 6px; border-bottom: 1px solid #e2e8f0; text-align: left; }
        th { background: #f8fafc; color: #475569; font-weight: 700; }
        .num { text-align: right; font-weight: 700; }
        .bar-bg { height: 7px; background: #e2e8f0; border-radius: 999px; overflow: hidden; margin-top: 3px; }
        .bar-fg { height: 100%; background: #0f766e; border-radius: 999px; }
        .chart-wrap { display: flex; align-items: flex-end; gap: 3px; height: 120px; padding-top: 14px; border-bottom: 1px solid #cbd5e1; }
        .chart-col { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; height: 100%; }
        .chart-bar { width: 100%; max-width: 22px; border-radius: 3px 3px 0 0; }
        .rep-foot { margin-top: 24px; padding-top: 10px; border-top: 1px solid #cbd5e1; display: flex; justify-content: space-between; font-size: 0.75rem; color: #64748b; }
        @media print {
            body { background: #ffffff; }
            .no-print { display: none !important; }
            .sheet { margin: 0; padding: 0; box-shadow: none; max-width: none; border-radius: 0; }
        }
    </style>
</head>
<body>
<div class="toolbar no-print">
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
        <a href="{{ route('admin.analytics.index', ['range' => $range, 'bots' => $includeBots ? 1 : 0]) }}" class="btn-slate">← {{ __('管理画面へ戻る') }}</a>
        @foreach(['7' => __('7日間'), '30' => __('30日間'), '90' => __('90日間'), 'all' => __('全期間')] as $k => $lbl)
            <a href="{{ route('admin.analytics.report', ['range' => $k, 'bots' => $includeBots ? 1 : 0]) }}" class="{{ $range === $k ? 'btn-teal' : 'btn-slate' }}">{{ $lbl }}</a>
        @endforeach
    </div>
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
        @if($hasApiKey)
            <a href="{{ route('admin.analytics.report', ['range' => $range, 'bots' => $includeBots ? 1 : 0, 'ai_summary' => 1]) }}" class="btn-indigo">✨ {{ __('AI総評を自動生成 (Gemini)') }}</a>
        @endif
        <a href="{{ route('admin.analytics.csv', ['range' => $range, 'bots' => $includeBots ? 1 : 0]) }}" class="btn-slate">📥 {{ __('CSV 出力') }}</a>
        <button type="button" class="btn-teal" onclick="window.print()">🖨️ {{ __('印刷 / PDF保存') }}</button>
    </div>
</div>

<div class="sheet">
    <div class="rep-head">
        <div>
            <div style="font-size:0.75rem;font-weight:800;color:#0f766e;letter-spacing:0.06em;">EXECUTIVE ANALYTICS REPORT</div>
            <h1>{{ $siteName }} — {{ __('アクセス解析 経営・社内共有レポート') }}</h1>
        </div>
        <div class="rep-meta">
            <div><strong>{{ __('対象期間:') }}</strong> {{ $range === 'all' ? __('全期間') : ($range . __('日間')) }} ({{ $includeBots ? __('Bot含む') : __('Bot除外') }})</div>
            <div><strong>{{ __('作成日時:') }}</strong> {{ $generatedAt }} · {{ $siteHost }}</div>
        </div>
    </div>

    <div class="kpi-grid">
        <div class="kpi">
            <div class="kpi-lbl">{{ __('合計ページビュー (PV)') }}</div>
            <div class="kpi-val">{{ number_format($totalViews) }}</div>
            <div class="kpi-sub">{{ __('除外済みBot:') }} {{ number_format($botViews) }}</div>
        </div>
        <div class="kpi" style="border-top-color:#2563eb;">
            <div class="kpi-lbl">{{ __('ユニーク訪問者 (UV)') }}</div>
            <div class="kpi-val">{{ number_format($uniqueVisitors) }}</div>
            <div class="kpi-sub">{{ __('Cookie不要・日次匿名ハッシュ') }}</div>
        </div>
        <div class="kpi" style="border-top-color:#7c3aed;">
            <div class="kpi-lbl">{{ __('新規公開記事 / 問い合わせ') }}</div>
            <div class="kpi-val">{{ number_format($newPosts) }} / {{ number_format($newInquiries) }}</div>
            <div class="kpi-sub">{{ __('対象期間内の実績') }}</div>
        </div>
        <div class="kpi" style="border-top-color:#d97706;">
            <div class="kpi-lbl">{{ __('累計ダウンロード数') }}</div>
            <div class="kpi-val">{{ number_format($totalDownloads) }}</div>
            <div class="kpi-sub">{{ __('公式書籍PDF・配布物') }}</div>
        </div>
    </div>

    @if($aiSummary)
        <div class="sec">
            <h2>✨ {{ __('Gemini AI エグゼクティブ総評・改善提案') }}</h2>
            <div class="ai-box">{{ $aiSummary }}</div>
        </div>
    @endif

    <div class="sec">
        <h2>📈 {{ __('日別アクセス推移 (PV)') }}</h2>
        @php $maxPv = max(1, collect($dailySeries)->max('pv')); @endphp
        <div class="chart-wrap">
            @foreach($dailySeries as $pt)
                @php $h = max(2, (int) round(($pt['pv'] / $maxPv) * 98)); @endphp
                <div class="chart-col">
                    @if($pt['pv'] > 0)<span style="font-size:0.62rem;color:#0f766e;font-weight:700;">{{ $pt['pv'] }}</span>@endif
                    <div class="chart-bar" style="height:{{ $h }}px;background:{{ $pt['pv'] > 0 ? '#0f766e' : '#e2e8f0' }};"></div>
                </div>
            @endforeach
        </div>
        <div style="display:flex;justify-content:space-between;font-size:0.7rem;color:#64748b;margin-top:4px;">
            <span>{{ $dailySeries[0]['date'] ?? '' }}</span>
            <span>{{ $dailySeries[count($dailySeries) - 1]['date'] ?? '' }}</span>
        </div>
    </div>

    <div class="two-col sec">
        <div>
            <h2>🌍 {{ __('言語別アクセス内訳（11か国語）') }}</h2>
            @forelse($byLang as $l)
                <div style="margin-bottom:8px;">
                    <div style="display:flex;justify-content:space-between;font-size:0.8rem;">
                        <span><strong>{{ $l['flag'] }} {{ $l['label'] }}</strong> ({{ $l['lang'] }})</span>
                        <span><strong>{{ number_format($l['pv']) }} PV</strong> ({{ $l['pct'] }}%)</span>
                    </div>
                    <div class="bar-bg"><div class="bar-fg" style="width:{{ max(2, $l['pct']) }}%;"></div></div>
                </div>
            @empty
                <p style="color:#94a3b8;">{{ __('まだアクセスデータがありません。') }}</p>
            @endforelse
        </div>
        <div>
            <h2>🔗 {{ __('流入元（リファラ）ランキング') }}</h2>
            <table>
                <thead><tr><th>{{ __('流入元ドメイン') }}</th><th class="num">PV</th></tr></thead>
                <tbody>
                    @forelse($topReferers as $ref)
                        <tr><td><code>{{ $ref->host }}</code></td><td class="num">{{ number_format($ref->pv) }}</td></tr>
                    @empty
                        <tr><td colspan="2" style="color:#94a3b8;">{{ __('データがありません。') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="sec">
        <h2>🏆 {{ __('人気記事ランキング（言語別の内訳つき）') }}</h2>
        <table>
            <thead>
                <tr>
                    <th>{{ __('記事タイトル') }}</th>
                    <th class="num">PV</th>
                    <th class="num">UV</th>
                    <th>{{ __('言語別内訳') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse(array_slice($topPosts, 0, 10) as $p)
                    <tr>
                        <td><strong>{{ $p['title'] }}</strong></td>
                        <td class="num" style="color:#0f766e;">{{ number_format($p['pv']) }}</td>
                        <td class="num">{{ number_format($p['uv']) }}</td>
                        <td>
                            @foreach($p['langs'] as $lg => $cnt)
                                <span style="display:inline-block;padding:1px 6px;border-radius:999px;background:#f1f5f9;border:1px solid #cbd5e1;font-size:0.7rem;margin:1px;">{{ ($langsMeta[$lg]['flag'] ?? '🌐') . ' ' . strtoupper($lg) }}: {{ $cnt }}</span>
                            @endforeach
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="color:#94a3b8;">{{ __('まだ記事アクセスがありません。') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="rep-foot">
        <span>Generated by YetAnotherPress Built-in Privacy Analytics</span>
        <span>{{ $siteHost }} · {{ $generatedAt }}</span>
    </div>
</div>
</body>
</html>
