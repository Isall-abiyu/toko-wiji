<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="theme-color" content="#176B45">
  <title>@yield('title', 'Toko Kelontong Mba Wiji')</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'%3E%3Crect width='40' height='40' rx='10' fill='%23176B45'/%3E%3Cpath d='M9 17H31L28.5 30H11.5Z' fill='%23F4C95D'/%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="store">
@php
  $storeInfo = \App\Models\Setting::storeProfile();
  $cartCount = array_sum(session('cart', []));
@endphp
<header class="site-header">
  <div class="wrap nav-bar">
    <a class="logo" href="{{ route('home') }}">
      <svg class="mark" viewBox="0 0 40 40" aria-hidden="true">
        <rect width="40" height="40" rx="10" fill="#176B45"/>
        <path d="M13 17 L16 10 M27 17 L24 10" stroke="#F4C95D" stroke-width="2" stroke-linecap="round"/>
        <path d="M9 17 H31 L28.5 30 H11.5Z" fill="#F4C95D"/>
        <path d="M16 21 V26 M20 21 V26 M24 21 V26" stroke="#176B45" stroke-width="1.8" stroke-linecap="round"/>
      </svg>
      <span>Mba Wiji<small>Toko Kelontong</small></span>
    </a>

    <div class="nav-actions">
      <button type="button" class="cart-btn" id="open-cart-drawer" aria-label="Buka keranjang belanja">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M3 4h2l2.4 11h10.2L20 7H6.2"/><circle cx="9" cy="19" r="1.4"/><circle cx="17" cy="19" r="1.4"/>
        </svg>
        <span>Keranjang</span>
        <span class="cart-badge" id="cart-count-badge">{{ $cartCount }}</span>
      </button>
      <button type="button" class="menu-toggle" id="menu-toggle" aria-expanded="false" aria-label="Buka menu navigasi"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
    </div>

    <nav class="nav-links" id="nav-links" aria-label="Navigasi utama">
      <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">Beranda</a>
      <a href="{{ route('products.index') }}" class="{{ request()->routeIs('products.*', 'categories.*') ? 'active' : '' }}">Katalog</a>
      <a href="{{ route('home') }}#kategori">Kategori</a>
      <a href="{{ route('cart.index') }}" class="{{ request()->routeIs('cart.*') ? 'active' : '' }}">Keranjang</a>
      <a href="{{ route('orders.index') }}" class="{{ request()->routeIs('orders.*') ? 'active' : '' }}">Pesanan Saya</a>
      <a href="{{ route('tracking.index') }}" class="{{ request()->routeIs('tracking.*') ? 'active' : '' }}">Lacak</a>
      <a href="{{ route('contact') }}" class="{{ request()->routeIs('contact') ? 'active' : '' }}">Kontak</a>
    </nav>
  </div>
</header>

<main>
  @if(session('success') || session('error') || session('warning'))
    <div class="wrap" style="margin-top:16px">
      @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
      @if(session('warning'))<div class="alert alert-warning">{{ session('warning') }}</div>@endif
      @if(session('error'))<div class="alert alert-error">{{ session('error') }}</div>@endif
    </div>
  @endif

  @yield('content')
</main>

<footer class="site-footer">
  <div class="wrap">
    <div class="footer-grid">
      <div>
        <a class="logo" href="{{ route('home') }}">
          <svg class="mark" viewBox="0 0 40 40" aria-hidden="true">
            <rect width="40" height="40" rx="10" fill="#176B45"/>
            <path d="M9 17 H31 L28.5 30 H11.5Z" fill="#F4C95D"/>
          </svg>
          <span>Mba Wiji<small>Toko Kelontong</small></span>
        </a>
        <p style="font-size:0.88rem;margin:12px 0 0;max-width:40ch">Kebutuhan dapur dan rumah tangga sehari-hari. Bisa ambil di toko (Rp0) atau diantar ke rumah.</p>
      </div>
      <div>
        <h4>Jelajahi Toko</h4>
        <a href="{{ route('home') }}">Beranda</a>
        <a href="{{ route('products.index') }}">Katalog Produk</a>
        <a href="{{ route('orders.index') }}">Pesanan Saya</a>
        <a href="{{ route('tracking.index') }}">Lacak Pesanan</a>
        <a href="{{ route('about') }}">Tentang Kami</a>
      </div>
      <div>
        <h4>Mampir &amp; Hubungi Kami</h4>
        <a href="{{ route('contact') }}">{{ $storeInfo['address'] ?: 'Alamat toko belum diatur' }}</a>
        <a href="{{ route('contact') }}">{{ $storeInfo['hours'] ?: 'Jam buka belum diatur' }}</a>
        <a href="{{ route('contact') }}">{{ $storeInfo['whatsapp'] ?: ($storeInfo['phone'] ?: 'Kontak toko belum diatur') }}</a>
        <a href="{{ route('admin.login') }}" style="margin-top:8px;opacity:0.75">Login Admin</a>
      </div>
    </div>
    <div class="copy">© {{ date('Y') }} {{ $storeInfo['name'] }}. Harga dalam Rupiah. Pajak transaksi 0,5%.</div>
  </div>
</footer>

<div class="overlay" id="drawer-overlay"></div>
<aside class="drawer" id="cart-drawer" aria-label="Keranjang belanja" aria-hidden="true">
  <div class="drawer-head">
    <h2 style="font-size:1.15rem">Keranjang Belanja</h2>
    <button type="button" class="btn ghost sm" id="close-cart-drawer" aria-label="Tutup keranjang"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
  </div>
  <div class="drawer-body" id="drawer-items">
    <div style="text-align:center;padding:32px 12px;color:var(--muted)">Memuat keranjang...</div>
  </div>
  <div class="drawer-foot">
    <div class="row-line" style="padding:4px 0"><span>Subtotal Produk</span><b id="drawer-subtotal">Rp0</b></div>
    <div class="row-line" style="padding:4px 0;font-size:0.84rem;color:var(--muted)"><span>Estimasi Pajak (0,5%)</span><span id="drawer-tax">Rp0</span></div>
    <div style="display:grid;grid-template-columns:1fr 1.3fr;gap:8px;margin-top:12px">
      <a href="{{ route('cart.index') }}" class="btn ghost">Lihat Keranjang</a>
      <a href="{{ route('checkout.show') }}" id="drawer-checkout-btn" class="btn">Checkout</a>
    </div>
  </div>
</aside>

<div class="lane no-print" aria-hidden="false">
  <button type="button" class="walker" id="store-cat" aria-label="Kucing penjaga toko, klik untuk menyapa">
    <span class="bubble" id="cat-bubble">Meong!</span>
    <span class="flip">
      <svg class="cat" viewBox="0 0 64 40" aria-hidden="true">
        <path class="tail" d="M8 24 C-2 22 -2 8 6 6 C2 12 4 18 12 20Z"/>
        <rect class="leg b" x="14" y="26" width="5" height="13" rx="2.5"/><rect class="leg" x="20" y="26" width="5" height="13" rx="2.5"/>
        <ellipse cx="28" cy="22" rx="20" ry="10"/>
        <rect class="leg" x="34" y="26" width="5" height="13" rx="2.5"/><rect class="leg b" x="40" y="26" width="5" height="13" rx="2.5"/>
        <circle cx="49" cy="14" r="9"/><path d="M42 8 L43 -1 L49 5Z M50 5 L56 -1 L57 8Z"/>
        <rect x="44" y="21" width="10" height="2.4" rx="1.2" fill="#F4C95D"/>
        <ellipse class="eye" cx="46" cy="13" rx="1.4" ry="1.8"/><ellipse class="eye" cx="53" cy="13" rx="1.4" ry="1.8"/>
      </svg>
    </span>
  </button>
</div>

<div class="loader" id="loader" role="status" aria-live="polite" hidden>
  <div class="ld-box">
    <div class="ld-track">
      <div class="ld-cat" id="loader-cat">
        <svg class="cat" viewBox="0 0 64 40" aria-hidden="true">
          <path class="tail" d="M8 24 C-2 22 -2 8 6 6 C2 12 4 18 12 20Z"/>
          <rect class="leg b" x="14" y="26" width="5" height="13" rx="2.5"/><rect class="leg" x="20" y="26" width="5" height="13" rx="2.5"/>
          <ellipse cx="28" cy="22" rx="20" ry="10"/>
          <rect class="leg" x="34" y="26" width="5" height="13" rx="2.5"/><rect class="leg b" x="40" y="26" width="5" height="13" rx="2.5"/>
          <circle cx="49" cy="14" r="9"/><path d="M42 8 L43 -1 L49 5Z M50 5 L56 -1 L57 8Z"/>
          <rect x="44" y="21" width="10" height="2.4" rx="1.2" fill="#F4C95D"/>
          <ellipse class="eye" cx="46" cy="13" rx="1.4" ry="1.8"/><ellipse class="eye" cx="53" cy="13" rx="1.4" ry="1.8"/>
        </svg>
      </div>
    </div>
    <p id="loader-text" style="margin:0;color:var(--ink);font-weight:600;font-size:0.95rem">Memuat halaman…</p>
    <small style="color:var(--muted);display:block;margin-top:4px">Toko Kelontong Mba Wiji</small>
  </div>
</div>

<div class="cart-bubble-toast" id="cart-bubble-toast" role="status" aria-live="polite">
  <div class="cbt-thumb" id="cbt-thumb"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 7h12l-1.2 12H7.2z"/><path d="M9 7V5.5a3 3 0 0 1 6 0V7"/></svg></div>
  <div class="cbt-info">
    <strong id="cbt-title">Masuk keranjang!</strong>
    <span id="cbt-sub">Subtotal diperbarui</span>
  </div>
  <button type="button" class="btn acc sm" id="cbt-open-cart">Keranjang</button>
</div>

<div class="toast" id="toast" role="status"></div>
<script src="{{ asset('js/app.js') }}" defer></script>
@stack('scripts')
</body>
</html>
