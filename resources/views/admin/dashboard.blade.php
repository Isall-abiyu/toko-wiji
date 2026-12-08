@extends('layouts.admin')

@section('title', 'Dashboard Admin · Toko Kelontong Mba Wiji')

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:20px">
  <div>
    <h1 style="font-size:1.6rem">Dashboard Toko</h1>
    <p style="margin:4px 0 0;color:var(--muted);font-size:0.9rem">Ringkasan penjualan, pajak 0,5%, ongkir, dan status persediaan.</p>
  </div>
  <a href="{{ route('admin.orders.index') }}" class="btn sm">Kelola Pesanan</a>
</div>

@if(! $storeConfigured)
  <div class="warn-box" style="margin-bottom:18px">
    Koordinat toko (<code>STORE_LOCATION_LAT</code> &amp; <code>STORE_LOCATION_LNG</code>) belum diisi. Pengiriman jarak otomatis dinonaktifkan sementara hingga diisi di <a href="{{ route('admin.settings') }}" style="color:var(--green);font-weight:700">Pengaturan Toko</a>.
  </div>
@endif

<div class="stat-grid">
  <div class="stat-card {{ $stats['unseen_orders'] > 0 ? 'hot' : '' }}">
    <span>Pesanan Baru</span>
    <b>{{ $stats['unseen_orders'] }}</b>
  </div>
  <div class="stat-card {{ $stats['waiting_orders'] > 0 ? 'hot' : '' }}">
    <span>Menunggu Konfirmasi</span>
    <b>{{ $stats['waiting_orders'] }}</b>
  </div>
  <div class="stat-card">
    <span>Total Pesanan</span>
    <b>{{ $stats['total_orders'] }}</b>
  </div>
  <div class="stat-card">
    <span>Omzet Selesai</span>
    <b>Rp{{ number_format($stats['completed_revenue'], 0, ',', '.') }}</b>
  </div>
  <div class="stat-card">
    <span>Total Pajak 0,5% (Selesai)</span>
    <b>Rp{{ number_format($stats['completed_tax'], 0, ',', '.') }}</b>
  </div>
  <div class="stat-card">
    <span>Total Ongkir (Selesai)</span>
    <b>Rp{{ number_format($stats['completed_shipping'], 0, ',', '.') }}</b>
  </div>
  <div class="stat-card">
    <span>Produk Tersedia</span>
    <b>{{ $stats['active_products'] }} / {{ $stats['total_products'] }}</b>
  </div>
  <div class="stat-card">
    <span>Kategori</span>
    <b>{{ $stats['total_categories'] }}</b>
  </div>
</div>

<div class="checkout-layout">
  <div class="panel">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
      <h2 style="font-size:1.1rem">Pesanan Terbaru</h2>
      <a href="{{ route('admin.orders.index') }}" style="font-size:0.85rem;color:var(--green);font-weight:600;text-decoration:none">Lihat semua →</a>
    </div>
    <div class="table-scroll">
      <table class="tbl">
        <thead>
          <tr><th>Nomor</th><th>Pelanggan</th><th>Total</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
          @forelse($recentOrders as $order)
            <tr>
              <td><b class="code-pill">{{ $order->order_number }}</b></td>
              <td>{{ $order->recipient_name }}</td>
              <td>Rp{{ number_format($order->total_amount, 0, ',', '.') }}</td>
              <td><x-status-badge :order="$order" /></td>
              <td><a href="{{ route('admin.orders.show', $order->order_number) }}" class="btn ghost sm">Detail</a></td>
            </tr>
          @empty
            <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:24px">Belum ada pesanan masuk.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
      <h2 style="font-size:1.1rem">Stok Menipis &amp; Nonaktif</h2>
      <a href="{{ route('admin.stock.index') }}" style="font-size:0.85rem;color:var(--green);font-weight:600;text-decoration:none">Kelola stok →</a>
    </div>
    @forelse($lowStockProducts as $prod)
      <div class="row-line">
        <span>{{ $prod->emoji ?: '🛒' }} {{ $prod->name }}</span>
        @if(! $prod->is_active)
          <span class="stock-out">Nonaktif</span>
        @elseif($prod->stock <= 0)
          <span class="stock-out">Habis</span>
        @else
          <span class="stock-low">Sisa {{ $prod->stock }}</span>
        @endif
      </div>
    @empty
      <p style="margin:0;color:var(--muted);font-size:0.9rem">Seluruh produk berada pada stok aman.</p>
    @endforelse
  </div>
</div>
@endsection
