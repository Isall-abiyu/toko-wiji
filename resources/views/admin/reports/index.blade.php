@extends('layouts.admin')

@section('title', 'Laporan Penjualan · Admin')

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px">
  <div>
    <h1 style="font-size:1.55rem">Laporan Penjualan</h1>
    <p style="margin:4px 0 0;color:var(--muted);font-size:0.88rem">Menghitung transaksi berstatus <b>Selesai</b> beserta rincian pajak 0,5% dan ongkir.</p>
  </div>
  <a href="{{ route('admin.reports.csv', ['from' => $from, 'to' => $to]) }}" class="btn">Ekspor CSV</a>
</div>

<form method="GET" action="{{ route('admin.reports.index') }}" class="tools">
  <div class="field" style="width:auto">
    <label>Dari Tanggal</label>
    <input type="date" name="from" value="{{ $from }}">
  </div>
  <div class="field" style="width:auto">
    <label>Sampai Tanggal</label>
    <input type="date" name="to" value="{{ $to }}">
  </div>
  <button type="submit" class="btn ghost">Terapkan Filter</button>
</form>

<div class="stat-grid">
  <div class="stat-card"><span>Transaksi Selesai</span><b>{{ $summary['count'] }}</b></div>
  <div class="stat-card"><span>Total Subtotal</span><b>Rp{{ number_format($summary['subtotal'], 0, ',', '.') }}</b></div>
  <div class="stat-card"><span>Total Pajak (0,5%)</span><b>Rp{{ number_format($summary['tax'], 0, ',', '.') }}</b></div>
  <div class="stat-card hot"><span>Total Omzet</span><b>Rp{{ number_format($summary['total'], 0, ',', '.') }}</b></div>
</div>

<div class="table-scroll">
  <table class="tbl">
    <thead>
      <tr>
        <th>Nomor</th>
        <th>Tanggal Selesai</th>
        <th>Pelanggan</th>
        <th>Subtotal</th>
        <th>Diskon</th>
        <th>Pajak 0,5%</th>
        <th>Ongkir</th>
        <th>Total</th>
      </tr>
    </thead>
    <tbody>
      @forelse($orders as $order)
        <tr>
          <td><a href="{{ route('admin.orders.show', $order->order_number) }}" class="code-pill" style="text-decoration:none">{{ $order->order_number }}</a></td>
          <td>{{ $order->completed_at?->format('d/m/Y H:i') ?? '-' }}</td>
          <td>{{ $order->recipient_name }}</td>
          <td>Rp{{ number_format($order->subtotal, 0, ',', '.') }}</td>
          <td>Rp{{ number_format($order->discount_amount, 0, ',', '.') }}</td>
          <td>Rp{{ number_format($order->tax_amount, 0, ',', '.') }}</td>
          <td>Rp{{ number_format($order->shipping_cost, 0, ',', '.') }}</td>
          <td><b>Rp{{ number_format($order->total_amount, 0, ',', '.') }}</b></td>
        </tr>
      @empty
        <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:28px">Belum ada pesanan selesai pada rentang tanggal ini.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
@endsection
