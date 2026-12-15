@extends('layouts.admin')

@section('title', __('配布ファイル管理'))
@section('heading', __('配布ファイル管理（自作ゲーム・ツール・ディスクイメージ）'))

@section('content')
<div class="card">
    <h2>{{ __('新規配布ファイルをアップロード（最大 64MB）') }}</h2>
    <p style="font-size:0.84rem;color:var(--a-muted);margin-bottom:14px;">
        {{ __('対応形式:') }} <code>.zip</code> <code>.7z</code> <code>.tar.gz</code> <code>.lzh</code> <code>.pdf</code> <code>.txt</code> <code>.d88</code> <code>.fdi</code> <code>.hdi</code> <code>.xdf</code> <code>.dim</code> <code>.rom</code> <code>.bin</code> <code>.exe</code> <code>.msi</code>。<br>
        {{ __('ファイルは公開ディレクトリ外の安全な領域へ保存され、SHA-256 ハッシュを自動計算します。記事内にダウンロードリンクを貼ることもできます。') }}
    </p>
    <form action="{{ route('admin.downloads.store') }}" method="post" enctype="multipart/form-data" style="display:grid;gap:12px;">
        @csrf
        <div class="grid-3">
            <div class="field" style="margin:0;">
                <label>{{ __('タイトル（ソフト名・ゲーム名）*') }}</label>
                <input type="text" name="title" class="input" required placeholder="{{ __('例: TAMO-3 Star Defender (PC-98/Win)') }}">
            </div>
            <div class="field" style="margin:0;">
                <label>{{ __('バージョン') }}</label>
                <input type="text" name="version" class="input" value="1.0.0" placeholder="1.0.0">
            </div>
            <div class="field" style="margin:0;">
                <label>{{ __('種別') }}</label>
                <select name="category">
                    <option value="Game">{{ __('Game（自作ゲーム）') }}</option>
                    <option value="Tool">{{ __('Tool（ユーティリティ）') }}</option>
                    <option value="Disk/ROM">{{ __('Disk/ROM（レトロPCイメージ）') }}</option>
                    <option value="Document">{{ __('Document（PDF・資料）') }}</option>
                </select>
            </div>
        </div>
        <div class="field" style="margin:0;">
            <label>{{ __('説明・動作環境・操作方法など') }}</label>
            <textarea name="description" rows="2" placeholder="{{ __('対応機種や遊び方、更新内容などを記入...') }}"></textarea>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:14px;align-items:center;">
            <input type="file" name="file" required class="input" style="max-width:380px;">
            <label style="display:inline-flex;align-items:center;gap:6px;font-size:0.86rem;color:var(--a-text);">
                <input type="checkbox" name="is_published" value="1" checked> {{ __('すぐにダウンロードページへ公開する') }}
            </label>
            <button type="submit" class="btn btn-primary">{{ __('アップロードして登録') }}</button>
        </div>
    </form>
</div>

<div class="card">
    <h2>{{ __('登録済み配布ファイル一覧') }}</h2>
    <table>
        <thead>
        <tr>
            <th>{{ __('タイトル / ファイル') }}</th>
            <th>{{ __('Ver / サイズ') }}</th>
            <th>{{ __('DL数 / 状態') }}</th>
            <th>{{ __('操作・記事埋め込み') }}</th>
        </tr>
        </thead>
        <tbody>
        @forelse($downloads as $dl)
            <tr>
                <td>
                    <strong>{{ $dl->title }}</strong> <span class="badge badge-muted">{{ __($dl->category) }}</span>
                    <div style="font-size:0.78rem;color:var(--a-muted);font-family:monospace;">{{ $dl->original_name }}</div>
                    <div style="font-size:0.7rem;color:var(--a-muted);font-family:monospace;">SHA-256: {{ substr($dl->sha256, 0, 24) }}...</div>
                </td>
                <td>
                    v{{ $dl->version }}
                    <div style="font-size:0.78rem;color:var(--a-muted);">{{ $dl->formattedSize() }}</div>
                </td>
                <td>
                    <strong>{{ number_format($dl->download_count) }}</strong> {{ __('回') }}<br>
                    <span class="badge {{ $dl->is_published ? 'badge-ok' : 'badge-muted' }}">{{ $dl->is_published ? __('公開中') : __('非公開') }}</span>
                </td>
                <td style="display:flex;flex-wrap:wrap;gap:6px;">
                    @php $mdLink = "[{$dl->title} v{$dl->version} をダウンロード](/downloads/{$dl->slug}/file)"; @endphp
                    <button type="button" class="btn btn-blue btn-sm" onclick="navigator.clipboard.writeText(@js($mdLink));alert('記事用 Markdown リンクをコピーしました！');">{{ __('記事用リンクコピー') }}</button>
                    <form action="{{ route('admin.downloads.toggle', $dl) }}" method="post">
                        @csrf
                        <button type="submit" class="btn btn-ghost btn-sm">{{ $dl->is_published ? __('非公開にする') : __('公開する') }}</button>
                    </form>
                    <form action="{{ route('admin.downloads.destroy', $dl) }}" method="post" onsubmit="return confirm({{ json_encode(__('この配布ファイルを削除しますか？')) }});">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">{{ __('削除') }}</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" style="color:var(--a-muted);">{{ __('配布ファイルはまだ登録されていません。') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
