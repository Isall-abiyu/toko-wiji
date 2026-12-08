@extends('layouts.app')

@section('title', 'Keranjang Belanja · Toko Kelontong Mba Wiji')

@section('content')
<section class="sec">
  <div class="wrap">
    <h1 class="sec-title">Keranjang Belanja</h1>
    <p class="sec-sub">Periksa jumlah barang sebelum melanjutkan ke proses checkout.</p>

    @if(empty($items))
      <div class="panel" style="text-align:center;padding:44px 16px">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="width:48px;height:48px;margin:0 auto 10px;display:block;color:#B9AE96"><path d="M4 10h16l-1.6 9H5.6z"/><path d="M8 10V8a4 4 0 0 1 8 0v2"/></svg>
        <h2 style="font-size:1.2rem;margin-bottom:8px">Keranjang Anda masih kosong</h2>
        <p style="color:var(--muted);margin:0 0 18px">Yuk, pilih kebutuhan dapur dan rumah tangga di katalog kami.</p>
        <a href="{{ route('products.index') }}" class="btn">Belanja Sekarang</a>
      </div>
    @else
      <div class="checkout-layout">
        <div class="panel">
          @foreach($items as $item)
            <div class="cart-item" style="grid-template-columns:56px 1fr auto">
              <div class="cart-item-ico" style="width:56px;height:56px">
                @if($item['image_url'])
                  <img src="{{ $item['image_url'] }}" alt="{{ $item['name'] }}">
                @else
                  <span>{{ $item['emoji'] }}</span>
                @endif
              </div>
              <div>
                <div style="font-weight:600">{{ $item['name'] }}</div>
                <div style="font-size:0.84rem;color:var(--muted)">Rp{{ number_format($item['price'], 0, ',', '.') }} / pcs · Subtotal: <b>Rp{{ number_format($item['subtotal'], 0, ',', '.') }}</b></div>
                @if($item['issue'])
                  <div class="err-msg">{{ $item['issue_message'] }}</div>
                @endif
                <div style="display:flex;gap:8px;align-items:center;margin-top:8px;flex-wrap:wrap">
                  <form method="POST" action="{{ route('cart.update', $item['id']) }}" style="display:inline-flex;gap:6px;align-items:center">
                    @csrf @method('PATCH')
                    <input type="hidden" name="quantity" value="{{ max(0, $item['quantity'] - 1) }}">
                    <button type="submit" class="btn ghost sm" aria-label="Kurangi">−</button>
                  </form>
                  <span style="min-width:26px;text-align:center;font-weight:700">{{ $item['quantity'] }}</span>
                  <form method="POST" action="{{ route('cart.update', $item['id']) }}" style="display:inline-flex;gap:6px;align-items:center">
                    @csrf @method('PATCH')
                    <input type="hidden" name="quantity" value="{{ $item['quantity'] + 1 }}">
                    <button type="submit" class="btn ghost sm" aria-label="Tambah">+</button>
                  </form>
                </div>
              </div>
              <form method="POST" action="{{ route('cart.remove', $item['id']) }}">
                @csrf @method('DELETE')
                <button type="submit" class="btn danger-ghost sm">Hapus</button>
              </form>
            </div>
          @endforeach
        </div>

        <div class="panel">
          <h2 style="font-size:1.15rem;margin-bottom:12px">Ringkasan Belanja</h2>
          <div class="row-line"><span>Subtotal ({{ $count }} barang)</span><b>Rp{{ number_format($subtotal, 0, ',', '.') }}</b></div>
          <div class="row-line"><span>Diskon</span><span>Rp{{ number_format($discount_amount, 0, ',', '.') }}</span></div>
          <div class="row-line"><span>Pajak Transaksi (0,5%)</span><span>Rp{{ number_format($tax_amount, 0, ',', '.') }}</span></div>
          <div class="note-box" style="margin:12px 0">Ongkir dihitung pada tahap checkout (Ambil di toko Rp0, atau diantar berdasarkan jarak 100 m – 7 km).</div>
          <div class="total-line">
            <span>Estimasi (sebelum ongkir)</span>
            <span style="color:var(--green)">Rp{{ number_format($subtotal - $discount_amount + $tax_amount, 0, ',', '.') }}</span>
          </div>
          <div style="display:grid;gap:10px;margin-top:16px">
            <a href="{{ route('checkout.show') }}" class="btn {{ $has_issues ? 'disabled' : '' }}">Lanjut ke Checkout</a>
            <a href="{{ route('products.index') }}" class="btn ghost">Tambah Produk Lain</a>
          </div>
        </div>
      </div>
    @endif
  </div>
</section>
@endsection
