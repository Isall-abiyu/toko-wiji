@extends('layouts.admin')

@section('title', 'Pesanan ' . $order->order_number . ' · Admin')

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px">
  <div>
    <a href="{{ route('admin.orders.index') }}" style="font-size:0.86rem;color:var(--green);font-weight:600;text-decoration:none">← Daftar Pesanan</a>
    <h1 class="code-pill" style="font-size:1.5rem;margin-top:4px">{{ $order->order_number }}</h1>
  </div>
  <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
    <x-status-badge :order="$order" />
    <a href="{{ route('orders.receipt', $order->order_number) }}" target="_blank" class="btn ghost sm">Lihat Struk</a>
  </div>
</div>

<div class="checkout-layout">
  <div class="panel">
    <h2 style="font-size:1.1rem;margin-bottom:12px">Detail Transaksi</h2>
    <div class="row-line"><span>Waktu Pesan</span><span>{{ $order->created_at->format('d M Y, H:i') }} WIB</span></div>
    <div class="row-line"><span>Pelanggan</span><b>{{ $order->recipient_name }} · {{ $order->recipient_phone }}</b></div>
    <div class="row-line"><span>Email</span><span>{{ $order->recipient_email ?: '-' }}</span></div>
    <div class="row-line"><span>Pengiriman</span><b>{{ $order->deliveryLabel() }}</b></div>
    @if($order->delivery_method === 'delivery')
      <div class="row-line"><span>Alamat</span><span>{{ $order->delivery_address }}</span></div>
      <div class="row-line"><span>Koordinat</span><span>{{ $order->customer_lat }}, {{ $order->customer_lng }} ({{ number_format((float)$order->shipping_distance, 3, ',', '.') }} km)</span></div>
    @endif
    <div class="row-line"><span>Pembayaran</span><span>{{ $order->paymentLabel() }}</span></div>
    @if($order->note)<div class="row-line"><span>Catatan</span><span>{{ $order->note }}</span></div>@endif

    <h3 style="font-size:1.05rem;margin:18px 0 8px">Item Produk</h3>
    @foreach($order->items as $item)
      <div class="row-line">
        <span>{{ $item->product_name }} × {{ $item->quantity }} <small style="color:var(--muted)">@ Rp{{ number_format($item->unit_price, 0, ',', '.') }}</small></span>
        <b>Rp{{ number_format($item->subtotal, 0, ',', '.') }}</b>
      </div>
    @endforeach

    <div style="margin-top:12px;padding-top:10px;border-top:2px dashed var(--line)">
      <div class="row-line"><span>Subtotal</span><span>Rp{{ number_format($order->subtotal, 0, ',', '.') }}</span></div>
      <div class="row-line"><span>Diskon</span><span>Rp{{ number_format($order->discount_amount, 0, ',', '.') }}</span></div>
      <div class="row-line"><span>Pajak (0,5%)</span><span>Rp{{ number_format($order->tax_amount, 0, ',', '.') }}</span></div>
      <div class="row-line"><span>Ongkos Kirim</span><span>Rp{{ number_format($order->shipping_cost, 0, ',', '.') }}</span></div>
      <div class="total-line"><span>Total</span><span style="color:var(--green)">Rp{{ number_format($order->total_amount, 0, ',', '.') }}</span></div>
    </div>
  </div>

  <div class="form-grid">
    <div class="panel">
      <h2 style="font-size:1.1rem;margin-bottom:12px">Ubah Status Pesanan</h2>
      @php $nextStatuses = $order->allowedNextStatuses(); @endphp
      @if(empty($nextStatuses))
        <p style="margin:0;color:var(--muted)">Pesanan sudah berada pada status final (<b>{{ $order->statusLabel() }}</b>).</p>
      @else
        <div style="display:flex;gap:8px;flex-wrap:wrap">
          @foreach($nextStatuses as $next)
            <form method="POST" action="{{ route('admin.orders.status', $order->order_number) }}"
                  onsubmit="{{ $next === 'dibatalkan' ? "return confirm('Batalkan pesanan ini dan kembalikan stok?')" : '' }}">
              @csrf @method('PATCH')
              <input type="hidden" name="status" value="{{ $next }}">
              <button type="submit" class="btn {{ $next === 'dibatalkan' ? 'danger-ghost' : '' }}">
                {{ $next === 'dibatalkan' ? 'Batalkan Pesanan' : 'Tandai ' . \App\Models\Order::STATUS_LABELS[$next] }}
              </button>
            </form>
          @endforeach
        </div>
      @endif
    </div>

    <div class="panel">
      <h2 style="font-size:1.1rem;margin-bottom:12px">Pelacakan Pesanan</h2>
      @if(! $order->isFinal())
        <form method="POST" action="{{ route('admin.orders.tracking', $order->order_number) }}" class="form-grid" style="margin-bottom:16px">
          @csrf
          <div class="field">
            <label>Info Pelacakan Baru *</label>
            <input name="note" required placeholder="Misal: Pesanan sedang diantar kurir">
          </div>
          <div class="field">
            <label>Lokasi Terakhir (opsional)</label>
            <input name="location" placeholder="Misal: Jl. Ahmad Yani">
          </div>
          <button type="submit" class="btn ghost sm">Tambah Pelacakan</button>
        </form>
      @endif

      <ul class="tl">
        @foreach($order->tracking->reverse() as $t)
          <li>
            <b>{{ $t->note }}</b>
            @if($t->location)<small>📍 {{ $t->location }}</small>@endif
            <small>{{ $t->created_at->format('d M Y, H:i') }} WIB</small>
          </li>
        @endforeach
      </ul>
    </div>
  </div>
</div>
@endsection
