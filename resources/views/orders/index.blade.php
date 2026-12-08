@extends('layouts.app')

@section('title', 'Pesanan Saya · Toko Kelontong Mba Wiji')

@section('content')
<section class="sec">
  <div class="wrap">
    <h1 class="sec-title">Riwayat Pesanan Saya</h1>
    <p class="sec-sub">Daftar pesanan yang dibuat dari sesi perangkat ini. Untuk melihat pesanan dari perangkat lain, masukkan kode pesanannya di menu <a href="{{ route('tracking.index') }}" style="color:var(--green);font-weight:600">Lacak</a>.</p>

    @if($orders->isEmpty())
      <div class="panel" style="text-align:center;padding:40px 16px">
        <p style="color:var(--muted);margin:0 0 16px">Belum ada pesanan pada sesi ini.</p>
        <a href="{{ route('products.index') }}" class="btn">Mulai Belanja</a>
      </div>
    @else
      <div class="form-grid">
        @foreach($orders as $order)
          <article class="panel">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap">
              <div>
                <small style="color:var(--muted);display:block">Nomor Pesanan</small>
                <span class="code-pill" style="font-size:1.1rem">{{ $order->order_number }}</span>
                <div style="font-size:0.82rem;color:var(--muted);margin-top:2px">{{ $order->created_at->format('d M Y, H:i') }} WIB · {{ $order->deliveryLabel() }}</div>
              </div>
              <x-status-badge :order="$order" />
            </div>

            <div style="margin:12px 0;font-size:0.9rem;color:var(--muted)">
              {{ $order->items->map(fn ($i) => $i->product_name . ' × ' . $i->quantity)->implode(', ') }}
            </div>

            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;padding-top:10px;border-top:1px solid var(--line)">
              <div>
                <small style="color:var(--muted)">Total (termasuk pajak 0,5% &amp; ongkir):</small>
                <b style="color:var(--green);margin-left:4px">Rp{{ number_format($order->total_amount, 0, ',', '.') }}</b>
              </div>
              <div style="display:flex;gap:8px;flex-wrap:wrap">
                <a href="{{ route('orders.show', $order->order_number) }}" class="btn ghost sm">Detail</a>
                <a href="{{ route('orders.receipt', $order->order_number) }}" class="btn ghost sm">Struk</a>
                <a href="{{ route('tracking.index', $order->order_number) }}" class="btn sm">Lacak</a>
              </div>
            </div>
          </article>
        @endforeach
      </div>
    @endif
  </div>
</section>
@endsection
