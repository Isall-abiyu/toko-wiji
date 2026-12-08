@extends('layouts.app')

@section('title', $store['name'] . ' — Belanja Kebutuhan Harian')

@section('content')
<section class="hero">
  <div class="wrap hero-grid">
    <div>
      <div class="kick">TOKO KELONTONG KELUARGA</div>
      <h1>Belanja harian lebih praktis, dekat dari rumah.</h1>
      <p>Kebutuhan dapur, sembako, minuman, dan perlengkapan rumah tangga dari Toko Kelontong Mba Wiji. Bisa ambil di toko (Rp0) atau diantar ke rumah.</p>
      <div class="hero-cta">
        <a href="#katalog" class="btn acc">Mulai Belanja</a>
        <a href="{{ route('tracking.index') }}" class="btn ghost">Lacak Pesanan</a>
      </div>
      <div class="pills">
        <span class="pill">Ambil di toko Rp0</span>
        <span class="pill">Antar radius 100 m – 7 km</span>
        <span class="pill">Pajak transaksi 0,5%</span>
      </div>
    </div>
    <div class="hero-art">
      @if(file_exists(public_path('images/hero-toko.jpg')))
        <img src="{{ asset('images/hero-toko.jpg') }}" alt="Keranjang belanja Toko Kelontong Mba Wiji" style="width:100%;height:100%;object-fit:cover;border-radius:var(--radius-lg)">
      @else
        <svg viewBox="0 0 24 24" fill="none" stroke="#B9AE96" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="width:38%;max-width:150px"><path d="M4 10h16l-1.6 9H5.6z"/><path d="M8 10V8a4 4 0 0 1 8 0v2"/></svg>
      @endif
    </div>
  </div>
</section>

<section class="strip">
  <div class="wrap strip-grid">
    <div class="strip-item">
      <div class="strip-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h10v9H3z"/><path d="M13 9h4l4 4v2h-8z"/><circle cx="7" cy="18" r="1.7"/><circle cx="17.5" cy="18" r="1.7"/></svg></div>
      <div><strong>Ambil atau Diantar</strong><span>Pickup gratis Rp0 atau ongkir transparan per km</span></div>
    </div>
    <div class="strip-item">
      <div class="strip-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l8 4.5v9L12 21l-8-4.5v-9z"/><path d="M4 7.5l8 4.5 8-4.5"/><path d="M12 12v9"/></svg></div>
      <div><strong>Stok Diperbarui Langsung</strong><span>Setiap transaksi memverifikasi stok secara real-time</span></div>
    </div>
    <div class="strip-item">
      <div class="strip-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s7-6.3 7-11a7 7 0 1 0-14 0c0 4.7 7 11 7 11z"/><circle cx="12" cy="10" r="2.6"/></svg></div>
      <div><strong>Lacak &amp; Struk Resmi</strong><span>Pantau status pesanan dan cetak struk belanja</span></div>
    </div>
  </div>
</section>

<section class="sec" id="kategori" style="padding-bottom:12px">
  <div class="wrap">
    <h2 class="sec-title">Kategori Produk</h2>
    <p class="sec-sub">Pilih kategori untuk melihat produk kebutuhan Anda dengan cepat.</p>
    <div class="cat-tiles">
      @foreach($categories as $category)
        @php $catPhoto = $category->products->first()?->safeImageUrl(); @endphp
        <a href="{{ route('categories.show', $category) }}" class="cat-tile">
          <div class="cat-thumb">
            @if($catPhoto)
              <img src="{{ $catPhoto }}" alt="{{ $category->name }}" loading="lazy">
            @else
              <span class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 12.5L12.5 20 4 11.5V4h7.5z"/><circle cx="8.2" cy="8.2" r="1.3"/></svg></span>
            @endif
          </div>
          <b>{{ $category->name }}</b>
          <small>{{ $category->products_count }} produk</small>
        </a>
      @endforeach
    </div>
  </div>
</section>

@if($featuredProducts->isNotEmpty())
<section class="sec" style="padding-bottom:12px">
  <div class="wrap">
    <h2 class="sec-title">Produk Unggulan</h2>
    <p class="sec-sub">Pilihan paling sering dibeli pelanggan setiap hari.</p>
    <div class="prod-grid">
      @foreach($featuredProducts as $product)
        <x-product-card :product="$product" />
      @endforeach
    </div>
  </div>
</section>
@endif

<section class="sec" id="katalog">
  <div class="wrap">
    <h2 class="sec-title">Katalog Produk</h2>
    <p class="sec-sub">Cari nama barang, filter kategori, atau urutkan harga.</p>

    <form method="GET" action="{{ route('home') }}#katalog" class="tools">
      <div class="grow">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama produk..." aria-label="Cari nama produk">
      </div>
      <div style="min-width:170px">
        <select name="urutkan" aria-label="Urutkan produk" onchange="this.form.submit()">
          <option value="nama" {{ request('urutkan', 'nama') === 'nama' ? 'selected' : '' }}>Nama A–Z</option>
          <option value="murah" {{ request('urutkan') === 'murah' ? 'selected' : '' }}>Harga terendah</option>
          <option value="mahal" {{ request('urutkan') === 'mahal' ? 'selected' : '' }}>Harga tertinggi</option>
        </select>
      </div>
      @if(request('kategori'))
        <input type="hidden" name="kategori" value="{{ request('kategori') }}">
      @endif
      <button type="submit" class="btn">Cari</button>
    </form>

    <div class="chips" role="group" aria-label="Filter kategori">
      <a href="{{ route('home', array_filter(['q' => request('q'), 'urutkan' => request('urutkan')])) }}#katalog"
         class="chip {{ ! request('kategori') || request('kategori') === 'semua' ? 'active' : '' }}">Semua</a>
      @foreach($categories as $category)
        <a href="{{ route('home', array_filter(['kategori' => $category->slug, 'q' => request('q'), 'urutkan' => request('urutkan')])) }}#katalog"
           class="chip {{ request('kategori') === $category->slug ? 'active' : '' }}">
          <svg class="ico-inline" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 12.5L12.5 20 4 11.5V4h7.5z"/><circle cx="8.2" cy="8.2" r="1.3"/></svg>{{ $category->name }}
        </a>
      @endforeach
    </div>

    @if($products->isEmpty())
      <div class="panel" style="text-align:center;padding:36px 16px;color:var(--muted)">
        Produk tidak ditemukan. <a href="{{ route('home') }}#katalog" style="color:var(--green);font-weight:600">Tampilkan semua produk</a>.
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
