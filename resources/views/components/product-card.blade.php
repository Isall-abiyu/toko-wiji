@props(['product'])
@php
  $available = $product->isAvailable();
  $lowStock = $product->isLowStock();
  $imgUrl = $product->safeImageUrl();
@endphp
<article class="card{{ $available ? '' : ' off' }}">
  <a href="{{ route('products.show', $product) }}" class="card-thumb" aria-label="{{ $product->name }}">
    @if($imgUrl)
      <img src="{{ $imgUrl }}" alt="{{ $product->name }}" loading="lazy">
    @else
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 7h12l-1.2 12H7.2z"/><path d="M9 7V5.5a3 3 0 0 1 6 0V7"/></svg>
    @endif
    @if($lowStock)
      <span class="card-rib">Stok menipis</span>
    @elseif($product->is_featured && $available)
      <span class="card-rib" style="background:var(--green);color:#fff">Unggulan</span>
    @endif
  </a>
  <div class="card-body">
    <span class="card-cat">{{ $product->category?->name ?? 'Umum' }}</span>
    <h3 class="card-title"><a href="{{ route('products.show', $product) }}">{{ $product->name }}</a></h3>
    <div class="card-price">Rp{{ number_format($product->price, 0, ',', '.') }}</div>
    <div class="card-foot">
      @if(! $product->is_active)
        <span class="stock-out">Tidak tersedia</span>
      @elseif($product->stock <= 0)
        <span class="stock-out">Stok habis</span>
      @elseif($lowStock)
        <span class="stock-low">Sisa {{ $product->stock }}</span>
      @else
        <span class="stock-ok">Stok {{ $product->stock }}</span>
      @endif

      <form method="POST" action="{{ route('cart.add') }}" data-ajax-cart data-product-name="{{ $product->name }}" data-product-img="{{ $imgUrl ?? '' }}" data-product-emoji="{{ $product->emoji ?: '' }}">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">
        <input type="hidden" name="quantity" value="1">
        <button type="submit" class="btn sm" style="width:100%" {{ $available ? '' : 'disabled' }}>
          {{ $available ? '+ Keranjang' : ($product->is_active ? 'Stok Habis' : 'Nonaktif') }}
        </button>
      </form>
    </div>
  </div>
</article>
