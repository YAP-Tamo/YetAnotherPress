@extends('layouts.admin')

@section('title', __('アンケート・投票管理'))
@section('heading', __('🗳️ アンケート・投票管理（ブログパーツ ＆ 企業アンケート）'))

@section('content')
<div class="card" style="margin-bottom:20px;">
    <h2>{{ __('新しいアンケート・投票を作成') }}</h2>
    <p style="font-size:0.84rem;color:var(--a-muted);margin-bottom:14px;">
        {{ __('作成した投票は記事本文に [[poll:ID]] を貼るだけで埋め込めます。企業向け複数設問アンケートとして専用URL（/survey/スラッグ）で公開し、結果を非公開でCSV回収することも可能です。') }}
    </p>
    <form action="{{ route('admin.polls.store') }}" method="post">
        @csrf
        <div class="grid-2">
            <div class="field">
                <label>{{ __('タイトル *') }}</label>
                <input type="text" name="title" class="input" required placeholder="{{ __('例: 次に強化してほしい機能はどれですか？') }}">
            </div>
            <div class="field">
                <label>{{ __('スラッグ（任意・半角英数字とハイフン）') }}</label>
                <input type="text" name="slug" class="input" placeholder="feature-poll-2026">
            </div>
        </div>
        <div class="field">
            <label>{{ __('説明文（任意）') }}</label>
            <input type="text" name="description" class="input" placeholder="{{ __('回答の目安時間や目的を記載...') }}">
        </div>

        <div class="grid-3">
            <div class="field">
                <label>{{ __('モード') }}</label>
                <select name="mode">
                    <option value="blog_poll">{{ __('ブログ投票モード（記事埋め込み向け）') }}</option>
                    <option value="survey">{{ __('企業アンケートモード（複数設問・名前欄あり）') }}</option>
                </select>
            </div>
            <div class="field">
                <label>{{ __('締切日時（任意）') }}</label>
                <input type="datetime-local" name="closes_at" class="input">
            </div>
            <div class="field" style="display:grid;gap:6px;align-content:center;">
                <label style="display:flex;align-items:center;gap:6px;margin:0;cursor:pointer;color:var(--a-text);">
                    <input type="checkbox" name="show_results_public" value="1" checked>
                    {{ __('回答直後にグラフを公開表示する') }}
                </label>
                <label style="display:flex;align-items:center;gap:6px;margin:0;cursor:pointer;color:var(--a-text);">
                    <input type="checkbox" name="notify_discord" value="1">
                    {{ __('回答時に Discord へ通知する') }}
                </label>
            </div>
        </div>

        <div style="margin:14px 0 8px;display:flex;justify-content:space-between;align-items:center;">
            <strong style="font-size:0.92rem;">{{ __('設問リスト（複数追加可能）') }}</strong>
            <button type="button" class="btn btn-ghost btn-sm" onclick="addPollQuestion()">+ {{ __('設問を追加') }}</button>
        </div>

        <div id="poll-questions-wrap" style="display:grid;gap:12px;margin-bottom:16px;">
            <div class="poll-q-item" style="padding:12px;border-radius:8px;background:var(--a-bg);border:1px solid var(--a-border);">
                <div class="grid-2">
                    <div class="field" style="margin-bottom:8px;">
                        <label>{{ __('設問文 *') }}</label>
                        <input type="text" name="q_text[0]" class="input" required placeholder="{{ __('例: 一番気に入っている機能は？') }}">
                    </div>
                    <div class="field" style="margin-bottom:8px;">
                        <label>{{ __('回答形式') }}</label>
                        <select name="q_type[0]">
                            <option value="radio">{{ __('単一選択（ラジオボタン）') }}</option>
                            <option value="checkbox">{{ __('複数選択（チェックボックス）') }}</option>
                            <option value="text">{{ __('自由記述（テキスト入力）') }}</option>
                        </select>
                    </div>
                </div>
                <div class="field" style="margin-bottom:6px;">
                    <label>{{ __('選択肢（1行につき1つ・自由記述の場合は空欄）') }}</label>
                    <textarea name="q_options[0]" rows="3" class="input" placeholder="{{ __('ハイブリッドエディタ&#10;11か国語自動翻訳&#10;内蔵アクセス解析') }}"></textarea>
                </div>
                <label style="display:inline-flex;align-items:center;gap:6px;margin:0;font-size:0.82rem;color:var(--a-text);">
                    <input type="checkbox" name="q_required[0]" value="1" checked> {{ __('必須回答にする') }}
                </label>
            </div>
        </div>

        <button type="submit" class="btn btn-primary">{{ __('アンケート・投票を作成') }}</button>
    </form>
</div>

<div class="card">
    <h2>{{ __('作成済みアンケート・投票一覧') }}</h2>
    <table>
        <thead>
            <tr>
                <th>{{ __('タイトル') }}</th>
                <th>{{ __('埋め込み / URL') }}</th>
                <th>{{ __('モード / 公開') }}</th>
                <th style="text-align:right;">{{ __('回答数') }}</th>
                <th>{{ __('操作') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($polls as $p)
                <tr>
                    <td>
                        <strong>{{ $p->title }}</strong>
                        <div style="font-size:0.75rem;color:var(--a-muted);">{{ count($p->questions_json ?? []) }} {{ __('設問') }}</div>
                    </td>
                    <td>
                        <code style="color:var(--a-accent);">[[poll:{{ $p->id }}]]</code><br>
                        <a href="{{ route('polls.show', $p->slug) }}" target="_blank" style="font-size:0.76rem;">/survey/{{ $p->slug }} ↗</a>
                    </td>
                    <td>
                        <span class="badge badge-muted">{{ $p->mode === 'survey' ? __('企業アンケート') : __('ブログ投票') }}</span>
                        <span class="badge {{ $p->show_results_public ? 'badge-ok' : 'badge-warn' }}">
                            {{ $p->show_results_public ? __('結果公開') : __('結果非公開') }}
                        </span>
                        @if(!$p->is_active)
                            <span class="badge badge-danger">{{ __('停止中') }}</span>
                        @endif
                    </td>
                    <td style="text-align:right;font-weight:800;">{{ number_format($p->responses_count) }}</td>
                    <td style="display:flex;gap:6px;flex-wrap:wrap;">
                        <a href="{{ route('admin.polls.show', $p) }}" class="btn btn-primary btn-sm">{{ __('集計・グラフ') }}</a>
                        <a href="{{ route('admin.polls.csv', $p) }}" class="btn btn-ghost btn-sm">CSV</a>
                        <form action="{{ route('admin.polls.toggle', $p) }}" method="post">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn btn-ghost btn-sm">{{ $p->is_active ? __('締切る') : __('再開') }}</button>
                        </form>
                        <form action="{{ route('admin.polls.destroy', $p) }}" method="post" onsubmit="return confirm({{ json_encode(__('削除しますか？')) }});">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">{{ __('削除') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" style="color:var(--a-muted);">{{ __('まだアンケート・投票がありません。上のフォームから作成してください。') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@push('scripts')
<script>
let pollQIdx = 1;
function addPollQuestion() {
    const wrap = document.getElementById('poll-questions-wrap');
    const idx = pollQIdx++;
    const div = document.createElement('div');
    div.className = 'poll-q-item';
    div.style.cssText = 'padding:12px;border-radius:8px;background:var(--a-bg);border:1px solid var(--a-border);';
    div.innerHTML =
        '<div class="grid-2">' +
        '<div class="field" style="margin-bottom:8px;"><label>' + @json(__('設問文 *')) + '</label><input type="text" name="q_text[' + idx + ']" class="input" required></div>' +
        '<div class="field" style="margin-bottom:8px;"><label>' + @json(__('回答形式')) + '</label><select name="q_type[' + idx + ']"><option value="radio">' + @json(__('単一選択（ラジオボタン）')) + '</option><option value="checkbox">' + @json(__('複数選択（チェックボックス）')) + '</option><option value="text">' + @json(__('自由記述（テキスト入力）')) + '</option></select></div>' +
        '</div>' +
        '<div class="field" style="margin-bottom:6px;"><label>' + @json(__('選択肢（1行につき1つ・自由記述の場合は空欄）')) + '</label><textarea name="q_options[' + idx + ']" rows="3" class="input"></textarea></div>' +
        '<div style="display:flex;justify-content:space-between;align-items:center;">' +
        '<label style="display:inline-flex;align-items:center;gap:6px;margin:0;font-size:0.82rem;color:var(--a-text);"><input type="checkbox" name="q_required[' + idx + ']" value="1" checked> ' + @json(__('必須回答にする')) + '</label>' +
        '<button type="button" class="btn btn-danger btn-sm" onclick="this.closest(\'.poll-q-item\').remove()">' + @json(__('削除')) + '</button>' +
        '</div>';
    wrap.appendChild(div);
}
</script>
@endpush
@endsection
