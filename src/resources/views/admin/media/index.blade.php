@extends('layouts.admin')

@section('title', __('メディアライブラリ'))
@section('heading', __('メディアライブラリ（自動最適化・EXIF抽出・透かし対応）'))

@section('content')
<div class="card">
    <h2>{{ __('画像をアップロード（JPEG / PNG / GIF / WebP・最大 16MB）') }}</h2>
    <p style="font-size:0.84rem;color:var(--a-muted);margin-bottom:14px;">
        {{ __('アップロード時に自動で') }} <strong>{{ __('リサイズ・EXIF 情報抽出（GPS 位置情報は完全除去）・透かし合成') }}</strong> {{ __('を行います。記事編集画面からは') }} <code>Ctrl+V</code> {{ __('貼り付けやドラッグ＆ドロップでも直接利用できます。') }}
    </p>
    <form action="{{ route('admin.media.store') }}" method="post" enctype="multipart/form-data" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
        @csrf
        <input type="file" name="file" accept="image/jpeg,image/png,image/gif,image/webp" required class="input" style="max-width:320px;">
        <input type="text" name="alt_text" class="input" placeholder="{{ __('代替テキスト (alt・任意)') }}" style="max-width:240px;">
        <label style="display:inline-flex;align-items:center;gap:6px;font-size:0.86rem;margin:0;cursor:pointer;">
            <input type="hidden" name="apply_watermark" value="0">
            <input type="checkbox" name="apply_watermark" value="1" @checked($imageSettings['watermark_enabled'])>
            {{ __('透かしを入れる') }}
        </label>
        <button type="submit" class="btn btn-primary">{{ __('アップロード') }}</button>
    </form>
</div>

<div class="card">
    <h2>{{ __('画像自動処理パイプライン設定') }}</h2>
    <form action="{{ route('admin.media.settings') }}" method="post" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;align-items:end;">
        @csrf
        <div class="field" style="margin:0;">
            <label>{{ __('最大サイズ（長辺 px・0で無制限）') }}</label>
            <input type="number" name="media_max_width" min="0" max="4096" step="100" class="input" value="{{ $imageSettings['max_width'] }}">
        </div>
        <div class="field" style="margin:0;">
            <label>{{ __('圧縮画質（50〜98）') }}</label>
            <input type="number" name="media_quality" min="50" max="98" class="input" value="{{ $imageSettings['quality'] }}">
        </div>
        <div class="field" style="margin:0;">
            <label>{{ __('透かしテキスト（英数字推奨）') }}</label>
            <input type="text" name="media_watermark_text" maxlength="80" class="input" value="{{ $imageSettings['watermark_text'] }}" placeholder="© RetroPC Lab TAMO-3">
        </div>
        <div class="field" style="margin:0;">
            <label>{{ __('透かしの位置') }}</label>
            <select name="media_watermark_position">
                <option value="bottom-right" @selected($imageSettings['watermark_position'] === 'bottom-right')>{{ __('右下') }}</option>
                <option value="bottom-left" @selected($imageSettings['watermark_position'] === 'bottom-left')>{{ __('左下') }}</option>
                <option value="top-right" @selected($imageSettings['watermark_position'] === 'top-right')>{{ __('右上') }}</option>
                <option value="top-left" @selected($imageSettings['watermark_position'] === 'top-left')>{{ __('左上') }}</option>
            </select>
        </div>
        <div class="field" style="margin:0;display:flex;align-items:center;gap:12px;">
            <label style="display:inline-flex;align-items:center;gap:6px;margin:0;font-size:0.86rem;cursor:pointer;">
                <input type="checkbox" name="media_watermark_enabled" value="1" @checked($imageSettings['watermark_enabled'])>
                {{ __('デフォルトで透かしON') }}
            </label>
            <button type="submit" class="btn btn-blue btn-sm">{{ __('設定を保存') }}</button>
        </div>
    </form>
</div>

<div class="grid-4">
    @forelse($items as $item)
        @php $exifText = $item->exifSummary(); @endphp
        <div class="card" style="padding:12px;margin-bottom:0;display:flex;flex-direction:column;">
            <img src="{{ $item->url }}" alt="{{ $item->alt_text ?: $item->original_name }}"
                 style="width:100%;aspect-ratio:16/10;object-fit:cover;border-radius:8px;margin-bottom:10px;border:1px solid var(--a-border);">
            <div style="font-size:0.82rem;font-weight:700;word-break:break-all;margin-bottom:4px;">{{ $item->original_name }}</div>
            <div style="font-size:0.74rem;color:var(--a-muted);margin-bottom:6px;">
                {{ $item->width }}×{{ $item->height }} / {{ number_format($item->size_bytes / 1024, 1) }} KB
            </div>
            @if($exifText)
                <div style="font-size:0.72rem;color:var(--a-blue);background:var(--a-bg);padding:5px 7px;border-radius:6px;margin-bottom:10px;border:1px solid var(--a-border);">
                    📷 {{ $exifText }}
                </div>
            @endif
            <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:auto;">
                <button type="button" class="btn btn-ghost btn-sm" onclick="copyText('{{ $item->url }}', {{ json_encode(__('URL をコピーしました')) }})">URL</button>
                <button type="button" class="btn btn-ghost btn-sm" onclick="copyText('![{{ addslashes($item->alt_text ?: $item->original_name) }}]({{ $item->url }})', {{ json_encode(__('Markdown をコピーしました')) }})">MD</button>
                <form action="{{ route('admin.media.destroy', $item) }}" method="post" onsubmit="return confirm({{ json_encode(__('削除しますか？')) }});">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm">{{ __('削除') }}</button>
                </form>
            </div>
        </div>
    @empty
        <div class="card" style="grid-column:1/-1;color:var(--a-muted);">{{ __('アップロード済みの画像はありません。') }}</div>
    @endforelse
</div>

@if($items->hasPages())
    <div style="margin-top:18px;">{{ $items->links() }}</div>
@endif
@endsection

@push('scripts')
<script>
function copyText(text, msg) {
    navigator.clipboard.writeText(text).then(() => alert(msg + ': ' + text));
}
</script>
@endpush
