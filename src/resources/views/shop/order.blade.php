@extends('layouts.blog')

@section('title', 'ご注文確認 ' . $order->order_number . ' — ' . $siteTitle)

@section('content')
    <article class="prose-card">
        <h1 style="font-size:1.5rem;margin-bottom:10px;">
            {{ $order->payment_status === 'paid' ? '✅ ご注文・お支払いが完了しました' : '⏳ ご注文の決済を確認中です' }}
        </h1>
        <p style="color:var(--t-muted);font-size:0.9rem;margin-bottom:18px;">
            注文番号：<strong>{{ $order->order_number }}</strong> ／ 合計金額：<strong>¥{{ number_format($order->total_jpy) }}</strong>
        </p>

        @if($order->payment_status === 'paid' && $order->hasDigitalItems() && $order->download_token)
            <div style="background:var(--t-surface-alt);border:2px solid var(--t-primary);border-radius:10px;padding:16px;margin-bottom:20px;">
                <h2 style="font-size:1.05rem;margin-bottom:8px;">💾 デジタル商品のダウンロード</h2>
                <p style="font-size:0.82rem;color:var(--t-muted);margin-bottom:10px;">
                    有効期限：{{ $order->download_expires_at?->format('Y-m-d H:i') }} まで
                </p>
                @foreach($order->items as $it)
                    @if($it->product_type === 'digital' && $it->download_id)
                        <div style="margin-bottom:8px;">
                            <a href="{{ route('shop.order.download', ['orderNumber' => $order->order_number, 'downloadId' => $it->download_id, 'token' => $order->download_token]) }}" class="btn-cta">
                                📥 {{ $it->product_name }} をダウンロード
                            </a>
                        </div>
                    @endif
                @endforeach
            </div>
        @endif

        <h3 style="font-size:1rem;margin-bottom:10px;">ご注文明細</h3>
        @foreach($order->items as $it)
            <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--t-border);font-size:0.9rem;">
                <span>{{ $it->product_name }} × {{ $it->quantity }}</span>
                <strong>¥{{ number_format($it->unit_price_jpy * $it->quantity) }}</strong>
            </div>
        @endforeach

        @if($order->tracking_number)
            <div style="margin-top:16px;font-size:0.9rem;">
                📦 配送追跡番号：<code>{{ $order->tracking_number }}</code>
            </div>
        @endif
    </article>
@endsection
