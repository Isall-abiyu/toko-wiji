@extends('layouts.app')

@section('title', 'Detail Pesanan ' . $order->order_number)

@section('content')
<section class="sec">
  <div class="wrap">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px">
      <div>
        <small style="color:var(--muted)">Nomor Pesanan</small>
        <h1 class="code-pill" style="font-size:1.5rem">{{ $order->order_number }}</h1>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <x-status-badge :order="$order" />
        <a href="{{ route('orders.receipt', $order->order_number) }}" class="btn ghost sm">Lihat &amp; Cetak Struk</a>
        <a href="{{ route('tracking.index', $order->order_number) }}" class="btn sm">Lacak Status</a>
      </div>
    </div>

    <div class="checkout-layout">
      <div class="panel">
        <h2 style="font-size:1.1rem;margin-bottom:12px">Informasi Penerima &amp; Pengiriman</h2>
        <div class="row-line"><span>Tanggal</span><span>{{ $order->created_at->format('d M Y, H:i') }} WIB</span></div>
        <div class="row-line"><span>Pelanggan</span><b>{{ $order->recipient_name }} ({{ $order->recipient_phone }})</b></div>
        <div class="row-line"><span>Email</span><span>{{ $order->recipient_email ?: '-' }}</span></div>
        <div class="row-line"><span>Metode Pengiriman</span><b>{{ $order->deliveryLabel() }}</b></div>
        @if($order->delivery_method === 'delivery')
          <div class="row-line"><span>Alamat Tujuan</span><span>{{ $order->delivery_address }}</span></div>
          <div class="row-line"><span>Jarak Pengiriman</span><span>{{ number_format((float) $order->shipping_distance, 3, ',', '.') }} km</span></div>
        @endif
        <div class="row-line"><span>Pembayaran</span><span>{{ $order->paymentLabel() }}</span></div>
        @if($order->note)
          <div class="row-line"><span>Catatan</span><span>{{ $order->note }}</span></div>
        @endif

        <h3 style="font-size:1.05rem;margin:18px 0 8px">Rincian Produk</h3>
        @foreach($order->items as $item)
          <div class="row-line">
            <span>{{ $item->product_name }} × {{ $item->quantity }} <small style="color:var(--muted)">(@ Rp{{ number_format($item->unit_price, 0, ',', '.') }})</small></span>
            <b>Rp{{ number_format($item->subtotal, 0, ',', '.') }}</b>
          </div>
        @endforeach
      </div>

      <div class="panel">
        <h2 style="font-size:1.1rem;margin-bottom:12px">Ringkasan Pembayaran</h2>
        <div class="row-line"><span>Subtotal</span><span>Rp{{ number_format($order->subtotal, 0, ',', '.') }}</span></div>
        <div class="row-line"><span>Diskon</span><span>Rp{{ number_format($order->discount_amount, 0, ',', '.') }}</span></div>
        <div class="row-line"><span>Pajak ({{ number_format((float) $order->tax_rate * 100, 1, ',', '.') }}%)</span><span>Rp{{ number_format($order->tax_amount, 0, ',', '.') }}</span></div>
        <div class="row-line"><span>Ongkos Kirim</span><span>Rp{{ number_format($order->shipping_cost, 0, ',', '.') }}</span></div>
        <div class="total-line"><span>Total Pembayaran</span><span style="color:var(--green)">Rp{{ number_format($order->total_amount, 0, ',', '.') }}</span></div>

        <h3 style="font-size:1.05rem;margin:20px 0 10px">Riwayat Pelacakan</h3>
        <ul class="tl">
          @foreach($order->tracking->reverse() as $track)
            <li>
              <b>{{ $track->note }}</b>
              @if($track->location)<small><svg class="ico-inline" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s7-6.3 7-11a7 7 0 1 0-14 0c0 4.7 7 11 7 11z"/><circle cx="12" cy="10" r="2.6"/></svg>{{ $track->location }}</small>@endif
              <small>{{ $track->created_at->format('d M Y, H:i') }} WIB</small>
            </li>
          @endforeach
        </ul>
      </div>
    </div>
  </div>
</section>
@endsection
