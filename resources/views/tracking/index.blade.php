@extends('layouts.app')

@section('title', 'Lacak Pesanan · Toko Kelontong Mba Wiji')

@section('content')
<section class="sec">
  <div class="wrap">
    <h1 class="sec-title">Lacak Pesanan</h1>
    <p class="sec-sub">Masukkan nomor pesanan (contoh: MW-{{ date('Ymd') }}-XXXXXX) untuk memantau status terkini.</p>

    <form method="GET" action="{{ route('tracking.index') }}" class="tools" style="max-width:560px">
      <div class="grow">
        <input type="text" name="no" value="{{ $code }}" placeholder="MW-YYYYMMDD-XXXXXX" aria-label="Nomor pesanan" required>
      </div>
      <button type="submit" class="btn">Lacak</button>
    </form>

    @if($notFound)
      <div class="alert alert-error">Kode pesanan <b>{{ $code }}</b> tidak ditemukan. Periksa kembali nomor pesanan Anda.</div>
    @elseif($order)
      @php
        $steps = $order->delivery_method === 'delivery'
          ? ['menunggu' => 'Menunggu', 'diproses' => 'Diproses', 'disiapkan' => 'Disiapkan', 'dalam_pengiriman' => 'Dalam Pengiriman', 'selesai' => 'Selesai']
          : ['menunggu' => 'Menunggu', 'diproses' => 'Diproses', 'disiapkan' => 'Siap Diambil', 'selesai' => 'Selesai'];
        $stepKeys = array_keys($steps);
        $currentIdx = array_search($order->status, $stepKeys, true);
      @endphp

      <div class="panel" style="margin-bottom:18px">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
          <div>
            <small style="color:var(--muted)">Kode Pesanan</small>
            <div class="code-pill" style="font-size:1.3rem">{{ $order->order_number }}</div>
          </div>
          <x-status-badge :order="$order" />
        </div>

        @if($order->status === 'dibatalkan')
          <div class="alert alert-error" style="margin-top:16px;margin-bottom:0">Pesanan ini telah dibatalkan.</div>
        @else
          <ol class="track-steps">
            @foreach($steps as $key => $label)
              @php $i = $loop->index; @endphp
              <li class="{{ $currentIdx !== false && $i < $currentIdx ? 'done' : ($currentIdx === $i ? 'now' : '') }}">
                <i>{{ $currentIdx !== false && $i < $currentIdx ? '✓' : $i + 1 }}</i>
                {{ $label }}
              </li>
            @endforeach
          </ol>
        @endif
      </div>

      <div class="checkout-layout">
        <div class="panel">
          <h2 style="font-size:1.1rem;margin-bottom:12px">Perjalanan Pesanan</h2>
          <ul class="tl">
            @foreach($order->tracking->reverse() as $t)
              <li>
                <b>{{ $t->note }}</b>
                @if($t->location)<small><svg class="ico-inline" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s7-6.3 7-11a7 7 0 1 0-14 0c0 4.7 7 11 7 11z"/><circle cx="12" cy="10" r="2.6"/></svg>{{ $t->location }}</small>@endif
                <small>{{ $t->created_at->format('d M Y, H:i') }} WIB</small>
              </li>
            @endforeach
          </ul>
        </div>

        <div class="panel">
          <h2 style="font-size:1.1rem;margin-bottom:12px">Ringkasan Transaksi</h2>
          <div class="row-line"><span>Penerima</span><b>{{ $order->recipient_name }}</b></div>
          <div class="row-line"><span>Metode</span><span>{{ $order->deliveryLabel() }}</span></div>
          <div class="row-line"><span>Subtotal</span><span>Rp{{ number_format($order->subtotal, 0, ',', '.') }}</span></div>
          <div class="row-line"><span>Pajak (0,5%)</span><span>Rp{{ number_format($order->tax_amount, 0, ',', '.') }}</span></div>
          <div class="row-line"><span>Ongkir</span><span>Rp{{ number_format($order->shipping_cost, 0, ',', '.') }}</span></div>
          <div class="total-line"><span>Total</span><span style="color:var(--green)">Rp{{ number_format($order->total_amount, 0, ',', '.') }}</span></div>
          <div style="margin-top:14px">
            <a href="{{ route('orders.receipt', $order->order_number) }}" class="btn ghost sm">Lihat Struk</a>
          </div>
        </div>
      </div>
    @endif
  </div>
</section>
@endsection
