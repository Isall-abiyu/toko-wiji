@extends('layouts.app')

@section('title', 'Kontak & Lokasi · ' . $store['name'])

@section('content')
<section class="sec">
  <div class="wrap">
    <h1 class="sec-title">Kontak &amp; Lokasi Toko</h1>
    <p class="sec-sub">Kunjungi langsung toko kami atau hubungi melalui nomor di bawah ini.</p>

    <div class="prod-grid" style="grid-template-columns:repeat(auto-fit,minmax(240px,1fr))">
      <div class="panel">
        <h3 style="color:var(--green);margin-bottom:8px">Alamat Toko</h3>
        <p style="margin:0;color:var(--muted)">{{ $store['address'] ?: 'Belum diatur oleh admin toko.' }}</p>
      </div>
      <div class="panel">
        <h3 style="color:var(--green);margin-bottom:8px">Jam Buka</h3>
        <p style="margin:0;color:var(--muted)">{{ $store['hours'] ?: 'Belum diatur oleh admin toko.' }}</p>
      </div>
      <div class="panel">
        <h3 style="color:var(--green);margin-bottom:8px">WhatsApp / Telepon</h3>
        @php
          $waDigits = preg_replace('/\D/', '', (string) ($store['whatsapp'] ?? ''));
          if (str_starts_with($waDigits, '0')) {
              $waDigits = '62' . substr($waDigits, 1);
          }
        @endphp
        @if($waDigits)
          <p style="margin:0"><a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener" style="color:var(--green);font-weight:600">{{ $store['whatsapp'] }}</a></p>
        @elseif(!empty($store['phone']))
          <p style="margin:0;color:var(--muted)">{{ $store['phone'] }}</p>
        @else
          <p style="margin:0;color:var(--muted)">Belum diatur oleh admin toko.</p>
        @endif
      </div>
    </div>

    <div style="margin-top:24px">
      <a href="{{ route('products.index') }}" class="btn">Mulai Belanja</a>
    </div>
  </div>
</section>
@endsection
