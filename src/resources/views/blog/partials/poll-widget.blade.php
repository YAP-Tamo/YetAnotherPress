@php
$pLang = $currentLang ?? 'ja';
$pDict = [
    'ja' => ['badge_poll' => '🗳️ 読者投票', 'badge_survey' => '📋 アンケート', 'votes' => '件の回答', 'submit' => '回答を送信する', 'closed' => 'このアンケート・投票は受付を終了しました。', 'voted' => 'ご回答ありがとうございました！', 'name_opt' => 'お名前・部署（任意）', 'text_ph' => 'ご自由にご記入ください...', 'private_note' => '※ 回答結果は管理者のみ集計します（非公開）'],
    'en' => ['badge_poll' => '🗳️ Poll', 'badge_survey' => '📋 Survey', 'votes' => 'responses', 'submit' => 'Submit Response', 'closed' => 'This poll/survey is now closed.', 'voted' => 'Thank you for your response!', 'name_opt' => 'Your Name / Org (Optional)', 'text_ph' => 'Write your answer...', 'private_note' => '* Responses are collected privately by the administrator.'],
    'zh-tw' => ['badge_poll' => '🗳️ 讀者投票', 'badge_survey' => '📋 問卷調查', 'votes' => '筆回覆', 'submit' => '送出回覆', 'closed' => '此問卷／投票已結束。', 'voted' => '感謝您的回覆！', 'name_opt' => '姓名／單位（選填）', 'text_ph' => '請輸入您的意見...', 'private_note' => '※ 回覆結果僅供管理員統計（不公開）'],
    'zh' => ['badge_poll' => '🗳️ 读者投票', 'badge_survey' => '📋 问卷调查', 'votes' => '条回复', 'submit' => '提交回答', 'closed' => '此问卷/投票已结束。', 'voted' => '感谢您的参与！', 'name_opt' => '姓名/部门（选填）', 'text_ph' => '请输入您的回答...', 'private_note' => '※ 回答结果仅由管理员汇总（不公开）'],
    'ko' => ['badge_poll' => '🗳️ 투표', 'badge_survey' => '📋 설문조사', 'votes' => '명 참여', 'submit' => '응답 제출', 'closed' => '이 투표/설문은 마감되었습니다.', 'voted' => '참여해 주셔서 감사합니다!', 'name_opt' => '이름/소속 (선택)', 'text_ph' => '의견을 입력해 주세요...', 'private_note' => '※ 응답 결과는 관리자만 집계합니다(비공개)'],
];
$pt = $pDict[$pLang] ?? $pDict['en'];
$wid = 'yap-poll-' . $poll->id . '-' . \Illuminate\Support\Str::random(4);
$showChartsNow = ($alreadyVoted || !$poll->isOpen()) && $poll->show_results_public;
@endphp
<div id="{{ $wid }}" class="yap-poll-box" style="margin:24px 0;padding:20px 22px;border-radius:14px;border:1px solid var(--t-border,#cbd5e1);background:var(--t-surface,#ffffff);box-shadow:0 2px 10px rgba(15,23,42,0.04);">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
        <span style="display:inline-block;padding:2px 10px;border-radius:999px;font-size:0.75rem;font-weight:800;background:rgba(15,118,110,0.12);color:var(--t-primary,#0f766e);">
            {{ $poll->mode === 'survey' ? $pt['badge_survey'] : $pt['badge_poll'] }}
        </span>
        <span class="yap-poll-total" style="font-size:0.78rem;color:var(--t-muted,#64748b);font-weight:600;">
            {{ number_format($agg['total']) }} {{ $pt['votes'] }}
        </span>
    </div>
    <h3 style="margin:0 0 6px;font-size:1.12rem;color:var(--t-text,#0f172a);">{{ $poll->title }}</h3>
    @if($poll->description)
        <p style="margin:0 0 14px;font-size:0.88rem;color:var(--t-muted,#475569);">{{ $poll->description }}</p>
    @endif

    <div class="yap-poll-msg" style="display:none;margin-bottom:12px;padding:10px 14px;border-radius:8px;background:#ecfdf5;border:1px solid #10b981;color:#065f46;font-size:0.88rem;font-weight:700;"></div>

    @if(!$poll->isOpen())
        <div style="margin-bottom:12px;padding:9px 12px;border-radius:8px;background:#f8fafc;border:1px solid #cbd5e1;color:#475569;font-size:0.85rem;">{{ $pt['closed'] }}</div>
    @elseif($alreadyVoted)
        <div style="margin-bottom:12px;padding:9px 12px;border-radius:8px;background:#ecfdf5;border:1px solid #10b981;color:#065f46;font-size:0.85rem;font-weight:700;">✓ {{ $pt['voted'] }}</div>
    @else
        <form class="yap-poll-form" action="{{ route('polls.vote', $poll) }}" method="post" style="display:grid;gap:14px;">
            @csrf
            <input type="hidden" name="lang" value="{{ $pLang }}">
            @foreach(($poll->questions_json ?? []) as $q)
                @php $qid = $q['id']; $qtype = $q['type'] ?? 'radio'; @endphp
                <div style="padding:12px 14px;border-radius:10px;background:var(--t-surface-alt,#f8fafc);border:1px solid var(--t-border,#e2e8f0);">
                    <div style="font-weight:700;font-size:0.93rem;margin-bottom:8px;color:var(--t-text,#0f172a);">
                        {{ $q['text'] }} @if(!empty($q['required']))<span style="color:#ef4444;">*</span>@endif
                    </div>
                    @if($qtype === 'text')
                        <textarea name="answers[{{ $qid }}]" rows="2" @if(!empty($q['required'])) required @endif placeholder="{{ $pt['text_ph'] }}" style="width:100%;padding:8px 10px;border-radius:8px;border:1px solid var(--t-border,#cbd5e1);background:var(--t-surface,#fff);color:var(--t-text,#0f172a);font-size:0.88rem;"></textarea>
                    @elseif($qtype === 'checkbox')
                        <div style="display:grid;gap:6px;">
                            @foreach(($q['options'] ?? []) as $opt)
                                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:0.9rem;">
                                    <input type="checkbox" name="answers[{{ $qid }}][]" value="{{ $opt }}">
                                    <span>{{ $opt }}</span>
                                </label>
                            @endforeach
                        </div>
                    @else
                        <div style="display:grid;gap:6px;">
                            @foreach(($q['options'] ?? []) as $opt)
                                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:0.9rem;">
                                    <input type="radio" name="answers[{{ $qid }}]" value="{{ $opt }}" @if(!empty($q['required'])) required @endif>
                                    <span>{{ $opt }}</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach

            @if($poll->mode === 'survey')
                <div>
                    <input type="text" name="respondent_name" placeholder="{{ $pt['name_opt'] }}" style="width:100%;max-width:340px;padding:8px 10px;border-radius:8px;border:1px solid var(--t-border,#cbd5e1);background:var(--t-surface,#fff);color:var(--t-text,#0f172a);font-size:0.86rem;">
                </div>
            @endif

            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
                <button type="submit" class="btn-cta" style="border:none;cursor:pointer;padding:9px 20px;border-radius:8px;background:var(--t-primary,#0f766e);color:#fff;font-weight:800;font-size:0.9rem;">
                    {{ $pt['submit'] }}
                </button>
                @if(!$poll->show_results_public)
                    <span style="font-size:0.76rem;color:var(--t-muted,#64748b);">{{ $pt['private_note'] }}</span>
                @endif
            </div>
        </form>
    @endif

    <div class="yap-poll-results" style="display:{{ $showChartsNow ? 'grid' : 'none' }};gap:14px;margin-top:10px;">
        @if($showChartsNow)
            @foreach($agg['questions'] as $rq)
                @if($rq['type'] !== 'text')
                    <div>
                        <div style="font-weight:700;font-size:0.88rem;margin-bottom:6px;">{{ $rq['text'] }}</div>
                        @foreach($rq['options'] as $opt)
                            <div style="margin-bottom:6px;">
                                <div style="display:flex;justify-content:space-between;font-size:0.82rem;margin-bottom:2px;">
                                    <span>{{ $opt['label'] }}</span>
                                    <span><strong>{{ $opt['pct'] }}%</strong> ({{ $opt['count'] }})</span>
                                </div>
                                <div style="height:10px;background:#e2e8f0;border-radius:999px;overflow:hidden;">
                                    <div style="height:100%;width:{{ max(2, $opt['pct']) }}%;background:var(--t-primary,#0f766e);border-radius:999px;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            @endforeach
        @endif
    </div>
</div>
<script>
(function(){
    const box = document.getElementById(@json($wid));
    if (!box) return;
    const form = box.querySelector('.yap-poll-form');
    if (!form) return;
    form.addEventListener('submit', async function(e){
        e.preventDefault();
        const btn = form.querySelector('button[type="submit"]');
        if (btn) btn.disabled = true;
        try {
            const fd = new FormData(form);
            const res = await fetch(form.action, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            });
            const data = await res.json();
            const msgEl = box.querySelector('.yap-poll-msg');
            if (!data.ok) {
                alert(data.message || 'Error');
                if (btn) btn.disabled = false;
                return;
            }
            form.style.display = 'none';
            if (msgEl) {
                msgEl.textContent = '✓ ' + (data.message || 'OK');
                msgEl.style.display = 'block';
            }
            if (data.show_results && data.agg) {
                const totEl = box.querySelector('.yap-poll-total');
                if (totEl) totEl.textContent = data.agg.total + ' ' + @json($pt['votes']);
                const resBox = box.querySelector('.yap-poll-results');
                if (resBox) {
                    resBox.innerHTML = '';
                    (data.agg.questions || []).forEach(function(q){
                        if (q.type === 'text') return;
                        const wrap = document.createElement('div');
                        const h = document.createElement('div');
                        h.style.cssText = 'font-weight:700;font-size:0.88rem;margin-bottom:6px;';
                        h.textContent = q.text;
                        wrap.appendChild(h);
                        (q.options || []).forEach(function(o){
                            const row = document.createElement('div');
                            row.style.marginBottom = '6px';
                            const top = document.createElement('div');
                            top.style.cssText = 'display:flex;justify-content:space-between;font-size:0.82rem;margin-bottom:2px;';
                            const l = document.createElement('span'); l.textContent = o.label;
                            const r = document.createElement('span'); r.innerHTML = '<strong>' + o.pct + '%</strong> (' + o.count + ')';
                            top.appendChild(l); top.appendChild(r);
                            const bg = document.createElement('div');
                            bg.style.cssText = 'height:10px;background:#e2e8f0;border-radius:999px;overflow:hidden;';
                            const fg = document.createElement('div');
                            fg.style.cssText = 'height:100%;width:' + Math.max(2, o.pct) + '%;background:var(--t-primary,#0f766e);border-radius:999px;';
                            bg.appendChild(fg);
                            row.appendChild(top); row.appendChild(bg);
                            wrap.appendChild(row);
                        });
                        resBox.appendChild(wrap);
                    });
                    resBox.style.display = 'grid';
                }
            }
        } catch (err) {
            if (btn) btn.disabled = false;
            alert('Network error');
        }
    });
})();
</script>
