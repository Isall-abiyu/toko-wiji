@extends('layouts.app')

@section('title', $product->name . ' · Toko Kelontong Mba Wiji')

@section('content')
<section class="sec">
  <div class="wrap">
    <p style="margin:0 0 16px;font-size:0.88rem;color:var(--muted)">
      <a href="{{ route('products.index') }}" style="text-decoration:none;color:var(--green)">Katalog</a> /
      <a href="{{ route('categories.show', $product->category) }}" style="text-decoration:none;color:var(--green)">{{ $product->category->name }}</a> /
      <span>{{ $product->name }}</span>
    </p>

    <div class="panel" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:24px;align-items:center">
      <div class="card-thumb" style="border-radius:var(--radius-lg)">
        @if($product->safeImageUrl())
          <img src="{{ $product->safeImageUrl() }}" alt="{{ $product->name }}">
        @else
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="width:34%;max-width:120px"><path d="M6 7h12l-1.2 12H7.2z"/><path d="M9 7V5.5a3 3 0 0 1 6 0V7"/></svg>
        @endif
      </div>

      <div>
        <span class="card-cat">{{ $product->category->name }}</span>
        <h1 style="font-size:clamp(1.5rem,3vw,2rem);margin:6px 0 10px">{{ $product->name }}</h1>
        <div class="card-price" style="font-size:1.5rem;margin-bottom:12px">Rp{{ number_format($product->price, 0, ',', '.') }}</div>
        <p style="color:var(--muted);margin:0 0 16px">{{ $product->description ?: 'Produk kebutuhan harian berkualitas dari Toko Kelontong Mba Wiji.' }}</p>
        <p style="margin:0 0 18px;font-weight:600">
          Status Stok:
          @if(! $product->is_active)
            <span class="stock-out">Tidak tersedia</span>
          @elseif($product->stock <= 0)
            <span class="stock-out">Stok habis</span>
          @else
            <span style="color:var(--green)">Tersedia ({{ $product->stock }} pcs)</span>
          @endif
        </p>

        <form method="POST" action="{{ route('cart.add') }}" data-ajax-cart data-product-name="{{ $product->name }}" data-product-img="{{ $product->safeImageUrl() ?? '' }}" data-product-emoji="{{ $product->emoji ?: '' }}" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
          @csrf
          <input type="hidden" name="product_id" value="{{ $product->id }}">
          <input type="number" name="quantity" value="1" min="1" max="{{ max(1, $product->stock) }}" style="width:90px" aria-label="Jumlah beli">
          <button type="submit" class="btn" {{ $product->isAvailable() ? '' : 'disabled' }}>
            {{ $product->isAvailable() ? 'Tambah ke Keranjang' : 'Tidak Tersedia' }}
          </button>
          <a href="{{ route('cart.index') }}" class="btn ghost">Lihat Keranjang</a>
        </form>
      </div>
    </div>

    @if($related->isNotEmpty())
      <h2 class="sec-title" style="margin-top:36px">Produk Serupa</h2>
      <p class="sec-sub">Produk lain dalam kategori {{ $product->category->name }}.</p>
      <div class="prod-grid">
        @foreach($related as $item)
          <x-product-card :product="$item" />
        @endforeach
      </div>
    @endif
  </div>
</section>
@endsection
