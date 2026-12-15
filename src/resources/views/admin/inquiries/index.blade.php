@extends('layouts.admin')

@section('title', 'お問い合わせ・リード管理')
@section('heading', 'お問い合わせ管理 ＆ 資料ダウンロードリード一覧')

@section('actions')
    <a href="{{ route('admin.inquiries.index') }}" class="btn btn-ghost btn-sm">すべて</a>
    <a href="{{ route('admin.inquiries.index', ['status' => 'new']) }}" class="btn btn-warn btn-sm">未対応</a>
    <a href="{{ route('admin.inquiries.index', ['status' => 'in_progress']) }}" class="btn btn-blue btn-sm">対応中</a>
    <a href="{{ route('admin.inquiries.index', ['status' => 'done']) }}" class="btn btn-primary btn-sm">完了</a>
    <a href="{{ route('admin.inquiries.csv') }}" class="btn btn-ghost btn-sm">📥 CSV 出力</a>
@endsection

@section('content')
<div class="card">
    <h2>📩 お問い合わせ一覧（<a href="{{ url('/contact') }}" target="_blank">/contact を開く ↗</a>）</h2>
    <table>
        <thead>
            <tr><th>送信者 / 日時</th><th>種別 / 件名・本文</th><th>対応状況・社内メモ</th><th>削除</th></tr>
        </thead>
        <tbody>
            @forelse($inquiries as $inq)
                <tr>
                    <td style="font-size:0.82rem;">
                        @if($inq->company)<div><strong>{{ $inq->company }}</strong></div>@endif
                        <div>{{ $inq->name }}</div>
                        <div style="color:var(--a-blue);">{{ $inq->email }}</div>
                        @if($inq->phone)<div style="color:var(--a-muted);">{{ $inq->phone }}</div>@endif
                        <div style="font-size:0.74rem;color:var(--a-muted);">{{ $inq->created_at->format('Y-m-d H:i') }}</div>
                    </td>
                    <td>
                        <span class="badge badge-muted">{{ $categories[$inq->category] ?? $inq->category }}</span>
                        <div style="font-weight:700;margin:4px 0;">{{ $inq->subject }}</div>
                        <div style="white-space:pre-wrap;font-size:0.84rem;color:var(--a-muted);">{{ $inq->message }}</div>
                    </td>
                    <td style="min-width:220px;">
                        <form action="{{ route('admin.inquiries.update', $inq) }}" method="post" style="display:grid;gap:6px;">
                            @csrf @method('PATCH')
                            <select name="status" style="padding:5px 8px;font-size:0.8rem;">
                                @foreach($statuses as $sk => $sl)
                                    <option value="{{ $sk }}" @selected($inq->status === $sk)>{{ $sl }}</option>
                                @endforeach
                            </select>
                            <textarea name="admin_note" rows="2" placeholder="社内対応メモ..." style="font-size:0.78rem;padding:5px 8px;">{{ $inq->admin_note }}</textarea>
                            <button type="submit" class="btn btn-primary btn-sm">更新</button>
                        </form>
                    </td>
                    <td>
                        <form action="{{ route('admin.inquiries.destroy', $inq) }}" method="post" onsubmit="return confirm('削除しますか？');">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">削除</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" style="color:var(--a-muted);">お問い合わせはまだありません。</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <h2>📄 資料ダウンロード・リード獲得履歴（最新 50 件）</h2>
    <table>
        <thead><tr><th>日時</th><th>ダウンロード資料</th><th>会社名 / お名前</th><th>メールアドレス</th></tr></thead>
        <tbody>
            @forelse($leads as $ld)
                <tr>
                    <td style="color:var(--a-muted);font-size:0.8rem;">{{ $ld->created_at?->format('Y-m-d H:i') }}</td>
                    <td><strong>{{ $ld->download?->title ?? '削除済み' }}</strong></td>
                    <td>{{ trim(($ld->company ? $ld->company . ' / ' : '') . $ld->name) }}</td>
                    <td style="color:var(--a-blue);">{{ $ld->email }}</td>
                </tr>
            @empty
                <tr><td colspan="4" style="color:var(--a-muted);">リード獲得履歴はまだありません（配布ファイルで「リード入力必須」を有効にすると記録されます）。</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
