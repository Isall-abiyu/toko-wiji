@extends('layouts.admin')

@section('title', 'Kelola Pesanan · Admin')

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px">
  <div>
    <h1 style="font-size:1.55rem">Pesanan &amp; Riwayat Transaksi</h1>
    <p style="margin:4px 0 0;color:var(--muted);font-size:0.88rem">Pesanan belum dilihat: <b id="poll-unseen">{{ $unseenCount }}</b></p>
  </div>
</div>

<form method="GET" action="{{ route('admin.orders.index') }}" class="tools">
  <div class="grow">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari kode pesanan, nama, telepon, atau email...">
  </div>
  <select name="status" style="width:auto;min-width:190px" onchange="this.form.submit()">
    <option value="">Semua Status</option>
    @foreach(\App\Models\Order::STATUS_LABELS as $key => $label)
      <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>{{ $label }}</option>
    @endforeach
  </select>
  <button type="submit" class="btn ghost">Filter</button>
</form>

<div class="table-scroll">
  <table class="tbl">
    <thead>
      <tr>
        <th>Nomor</th>
        <th>Waktu</th>
        <th>Pelanggan</th>
        <th>Pengiriman</th>
        <th>Subtotal</th>
        <th>Pajak 0,5%</th>
        <th>Ongkir</th>
        <th>Total</th>
        <th>Status</th>
        <th>Aksi</th>
      </tr>
    </thead>
    <tbody>
      @forelse($orders as $order)
        <tr>
          <td>
            <b class="code-pill">{{ $order->order_number }}</b>
            @if(! $order->admin_seen)
              <span style="background:var(--accent);color:var(--ink);font-size:0.68rem;font-weight:700;padding:1px 7px;border-radius:99px;margin-left:4px">Baru</span>
            @endif
          </td>
          <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
          <td>{{ $order->recipient_name }}<br><small style="color:var(--muted)">{{ $order->recipient_phone }}</small></td>
          <td>{{ $order->delivery_method === 'delivery' ? number_format((float)$order->shipping_distance, 2, ',', '.') . ' km' : 'Pickup' }}</td>
          <td>Rp{{ number_format($order->subtotal, 0, ',', '.') }}</td>
          <td>Rp{{ number_format($order->tax_amount, 0, ',', '.') }}</td>
          <td>Rp{{ number_format($order->shipping_cost, 0, ',', '.') }}</td>
          <td><b>Rp{{ number_format($order->total_amount, 0, ',', '.') }}</b></td>
          <td><x-status-badge :order="$order" /></td>
          <td><a href="{{ route('admin.orders.show', $order->order_number) }}" class="btn ghost sm">Detail</a></td>
        </tr>
      @empty
        <tr><td colspan="10" style="text-align:center;color:var(--muted);padding:28px">Belum ada pesanan yang cocok.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>

<div style="margin-top:16px">
  {{ $orders->links() }}
</div>
@endsection

@push('scripts')
<script>
setInterval(async () => {
  if (document.hidden) return;
  try {
    const res = await fetch("{{ route('admin.orders.poll') }}", { headers: { Accept: "application/json" } });
    const data = await res.json();
    const el = document.getElementById("poll-unseen");
    if (el) el.textContent = data.unseen_count;
  } catch (e) {}
}, 30000);
</script>
@endpush
