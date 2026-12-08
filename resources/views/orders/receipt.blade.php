@extends('layouts.app')

@section('title', 'Struk ' . $order->order_number . ' · ' . $store['name'])

@section('content')
<section class="sec">
  <div class="wrap" style="max-width:640px">
    <div class="panel">
      <div style="text-align:center;padding-bottom:14px;border-bottom:2px dashed var(--line);margin-bottom:14px">
        <h1 style="font-size:1.35rem;color:var(--green)">{{ $store['name'] }}</h1>
        @if(!empty($store['address']))<p style="margin:4px 0 0;font-size:0.85rem;color:var(--muted)">{{ $store['address'] }}</p>@endif
        @if(!empty($store['phone']) || !empty($store['whatsapp']))
          <p style="margin:2px 0 0;font-size:0.82rem;color:var(--muted)">Telp/WA: {{ $store['whatsapp'] ?: $store['phone'] }}</p>
        @endif
        <p style="margin:8px 0 0;font-weight:700;font-size:0.85rem;letter-spacing:0.06em">STRUK TRANSAKSI</p>
      </div>

      <div class="row-line"><span>No. Transaksi</span><b class="code-pill">{{ $order->order_number }}</b></div>
      <div class="row-line"><span>Tanggal</span><span>{{ $order->created_at->format('d/m/Y H:i') }} WIB</span></div>
      <div class="row-line"><span>Pelanggan</span><span>{{ $order->recipient_name }} ({{ $order->recipient_phone }})</span></div>
      <div class="row-line"><span>Metode</span><span>{{ $order->deliveryLabel() }}</span></div>
      @if($order->delivery_method === 'delivery')
        <div class="row-line"><span>Alamat</span><span>{{ $order->delivery_address }}</span></div>
        <div class="row-line"><span>Jarak Pengiriman</span><span>{{ number_format((float) $order->shipping_distance, 3, ',', '.') }} km</span></div>
      @endif
      <div class="row-line"><span>Pembayaran</span><span>{{ $order->paymentLabel() }}</span></div>
      <div class="row-line"><span>Status</span><x-status-badge :order="$order" /></div>

      <h2 style="font-size:0.95rem;margin:16px 0 6px;text-transform:uppercase;color:var(--muted)">Daftar Barang</h2>
      @foreach($order->items as $item)
        <div class="row-line">
          <span>{{ $item->product_name }} × {{ $item->quantity }} <small style="color:var(--muted)">@ Rp{{ number_format($item->unit_price, 0, ',', '.') }}</small></span>
          <span>Rp{{ number_format($item->subtotal, 0, ',', '.') }}</span>
        </div>
      @endforeach

      <div style="margin-top:12px;padding-top:10px;border-top:2px dashed var(--line)">
        <div class="row-line"><span>Subtotal</span><span>Rp{{ number_format($order->subtotal, 0, ',', '.') }}</span></div>
        <div class="row-line"><span>Diskon</span><span>Rp{{ number_format($order->discount_amount, 0, ',', '.') }}</span></div>
        <div class="row-line"><span>Pajak ({{ number_format((float) $order->tax_rate * 100, 1, ',', '.') }}%)</span><span>Rp{{ number_format($order->tax_amount, 0, ',', '.') }}</span></div>
        <div class="row-line"><span>Ongkos Kirim</span><span>Rp{{ number_format($order->shipping_cost, 0, ',', '.') }}</span></div>
        <div class="total-line"><span>Total Pembayaran</span><span style="color:var(--green)">Rp{{ number_format($order->total_amount, 0, ',', '.') }}</span></div>
      </div>

      <p style="text-align:center;font-size:0.8rem;color:var(--muted);margin:18px 0 0">Terima kasih telah berbelanja di {{ $store['name'] }}!</p>

      <div class="no-print" style="display:flex;gap:10px;flex-wrap:wrap;margin-top:20px">
        <button type="button" onclick="window.print()" class="btn">Cetak / Simpan PDF</button>
        @if($order->recipient_email)
          @php
            $mailBody = "STRUK {$store['name']}\nNo: {$order->order_number}\nTotal: Rp" . number_format($order->total_amount, 0, ',', '.') . "\nStatus: {$order->statusLabel()}";
            $gmailUrl = 'https://mail.google.com/mail/?view=cm&fs=1&to=' . urlencode($order->recipient_email) . '&su=' . urlencode("Struk Pesanan {$order->order_number}") . '&body=' . urlencode($mailBody);
          @endphp
          <a href="{{ $gmailUrl }}" target="_blank" rel="noopener" class="btn ghost">Kirim ke Gmail</a>
        @endif
        <a href="{{ route('orders.show', $order->order_number) }}" class="btn ghost">Kembali</a>
      </div>
    </div>
  </div>
</section>
@endsection
