<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Admin · Toko Kelontong Mba Wiji')</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@php
  $unseenOrders = \App\Models\Order::query()->where('admin_seen', false)->count();
@endphp
<div class="admin-shell">
  <aside class="admin-sidebar no-print" aria-label="Menu admin">
    <a class="logo" href="{{ route('admin.dashboard') }}">
      <svg class="mark" viewBox="0 0 40 40" aria-hidden="true">
        <rect width="40" height="40" rx="10" fill="#176B45"/>
        <path d="M9 17 H31 L28.5 30 H11.5Z" fill="#F4C95D"/>
      </svg>
      <span>Mba Wiji<small>Panel Admin</small></span>
    </a>

    <nav class="admin-nav">
      <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a>
      <a href="{{ route('admin.orders.index') }}" class="{{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
        Pesanan @if($unseenOrders > 0)<span id="admin-unseen-badge" style="background:var(--accent);color:var(--ink);border-radius:99px;padding:1px 7px;font-size:0.72rem;font-weight:700;margin-left:4px">{{ $unseenOrders }}</span>@endif
      </a>
      <a href="{{ route('admin.products.index') }}" class="{{ request()->routeIs('admin.products.*') ? 'active' : '' }}">Produk</a>
      <a href="{{ route('admin.categories.index') }}" class="{{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">Kategori</a>
      <a href="{{ route('admin.stock.index') }}" class="{{ request()->routeIs('admin.stock.*') ? 'active' : '' }}">Stok &amp; Mutasi</a>
      <a href="{{ route('admin.reports.index') }}" class="{{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">Laporan</a>
      <a href="{{ route('admin.settings') }}" class="{{ request()->routeIs('admin.settings*') ? 'active' : '' }}">Pengaturan</a>
    </nav>

    <div style="margin-top:auto;display:grid;gap:8px;padding-top:12px;border-top:1px solid rgba(255,255,255,0.14)">
      <div style="font-size:0.78rem;color:#A6D0BA">Masuk sebagai <b>{{ auth()->user()->username ?? auth()->user()->name }}</b></div>
      <a href="{{ route('home') }}" class="btn ghost sm" style="width:100%">Lihat Toko</a>
      <form method="POST" action="{{ route('admin.logout') }}">
        @csrf
        <button type="submit" class="btn acc sm" style="width:100%">Keluar</button>
      </form>
    </div>
  </aside>

  <main class="admin-main">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('warning'))<div class="alert alert-warning">{{ session('warning') }}</div>@endif
    @if(session('error'))<div class="alert alert-error">{{ session('error') }}</div>@endif
    @if($errors->any())
      <div class="alert alert-error">
        @foreach($errors->all() as $err)
          <div>{{ $err }}</div>
        @endforeach
      </div>
    @endif

    @yield('content')
  </main>
</div>

<div class="toast" id="toast" role="status"></div>
<script src="{{ asset('js/app.js') }}" defer></script>
@stack('scripts')
</body>
</html>
