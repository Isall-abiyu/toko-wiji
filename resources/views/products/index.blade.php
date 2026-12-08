@extends('layouts.app')

@section('title', (isset($activeCategory) ? $activeCategory->name . ' · ' : 'Katalog Produk · ') . $store['name'])

@section('content')
<section class="sec">
  <div class="wrap">
    <h1 class="sec-title">{{ isset($activeCategory) ? $activeCategory->name : 'Katalog Produk' }}</h1>
    <p class="sec-sub">{{ isset($activeCategory) && $activeCategory->description ? $activeCategory->description : 'Temukan seluruh kebutuhan harian Anda di sini.' }}</p>

    <form method="GET" action="{{ isset($activeCategory) ? route('categories.show', $activeCategory) : route('products.index') }}" class="tools">
      <div class="grow">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama produk..." aria-label="Cari produk">
      </div>
      <div style="min-width:170px">
        <select name="urutkan" aria-label="Urutkan" onchange="this.form.submit()">
          <option value="nama" {{ request('urutkan', 'nama') === 'nama' ? 'selected' : '' }}>Nama A–Z</option>
          <option value="murah" {{ request('urutkan') === 'murah' ? 'selected' : '' }}>Harga terendah</option>
          <option value="mahal" {{ request('urutkan') === 'mahal' ? 'selected' : '' }}>Harga tertinggi</option>
        </select>
      </div>
      @if(!isset($activeCategory) && request('kategori'))
        <input type="hidden" name="kategori" value="{{ request('kategori') }}">
      @endif
      <button type="submit" class="btn">Cari</button>
    </form>

    <div class="chips" role="group" aria-label="Filter kategori">
      <a href="{{ route('products.index', array_filter(['q' => request('q'), 'urutkan' => request('urutkan')])) }}"
         class="chip {{ ! isset($activeCategory) && (! request('kategori') || request('kategori') === 'semua') ? 'active' : '' }}">Semua</a>
      @foreach($categories as $category)
        <a href="{{ route('categories.show', $category) }}"
           class="chip {{ (isset($activeCategory) && $activeCategory->id === $category->id) || request('kategori') === $category->slug ? 'active' : '' }}">
          <svg class="ico-inline" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 12.5L12.5 20 4 11.5V4h7.5z"/><circle cx="8.2" cy="8.2" r="1.3"/></svg>{{ $category->name }}
        </a>
      @endforeach
    </div>

    @if($products->isEmpty())
      <div class="panel" style="text-align:center;padding:36px 16px;color:var(--muted)">
        Belum ada produk yang sesuai pencarian Anda.
      </div>
    @else
      <div class="prod-grid">
        @foreach($products as $product)
          <x-product-card :product="$product" />
        @endforeach
      </div>
    @endif
  </div>
</section>
@endsection
