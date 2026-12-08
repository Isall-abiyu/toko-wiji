@extends('layouts.app')

@section('title', 'Checkout Bertahap · Toko Kelontong Mba Wiji')

@section('content')
<section class="sec">
  <div class="wrap">
    <h1 class="sec-title">Checkout Pesanan</h1>
    <p class="sec-sub">Lengkapi 6 langkah berikut. Total, pajak 0,5%, dan ongkir divalidasi langsung oleh server.</p>

    <div class="stepper" aria-label="Tahapan checkout">
      <div class="step-pill active"><b>1</b><span>Keranjang</span></div>
      <div class="step-pill"><b>2</b><span>Pelanggan</span></div>
      <div class="step-pill"><b>3</b><span>Alamat</span></div>
      <div class="step-pill"><b>4</b><span>Pengiriman</span></div>
      <div class="step-pill"><b>5</b><span>Pembayaran</span></div>
      <div class="step-pill"><b>6</b><span>Konfirmasi</span></div>
    </div>

    <div class="checkout-layout">
      <form method="POST" action="{{ route('checkout.store') }}" data-quote-url="{{ route('checkout.quote') }}" id="multi-checkout-form" class="panel" novalidate>
        @csrf
        <input type="hidden" name="idempotency_token" value="{{ $idempotencyToken }}">

        <!-- Tahap 1: Ringkasan Keranjang -->
        <div class="step-pane active">
          <h2 style="font-size:1.2rem;margin-bottom:12px">1. Ringkasan Keranjang</h2>
          @foreach($summary['items'] as $item)
            <div class="row-line">
              <span>{{ $item['name'] }} × {{ $item['quantity'] }}</span>
              <b>Rp{{ number_format($item['subtotal'], 0, ',', '.') }}</b>
            </div>
          @endforeach
          <div class="note-box" style="margin-top:14px">
            Ingin mengubah jumlah barang? <a href="{{ route('cart.index') }}" style="color:var(--green);font-weight:600">Kembali ke halaman keranjang</a>.
          </div>
        </div>

        <!-- Tahap 2: Data Pelanggan -->
        <div class="step-pane">
          <h2 style="font-size:1.2rem;margin-bottom:12px">2. Data Pelanggan</h2>
          <div class="form-grid">
            <div class="field">
              <label for="co-name">Nama Lengkap Penerima *</label>
              <input id="co-name" name="recipient_name" value="{{ old('recipient_name') }}" autocomplete="name" required placeholder="Contoh: Siti Aminah">
              <span class="err" data-err="recipient_name"></span>
            </div>
            <div class="field">
              <label for="co-phone">Nomor Telepon / WhatsApp *</label>
              <input id="co-phone" name="recipient_phone" value="{{ old('recipient_phone') }}" inputmode="tel" autocomplete="tel" required placeholder="Contoh: 081234567890">
              <span class="err" data-err="recipient_phone"></span>
            </div>
            <div class="field">
              <label for="co-email">Email (opsional, untuk riwayat/struk)</label>
              <input id="co-email" type="email" name="recipient_email" value="{{ old('recipient_email') }}" autocomplete="email" placeholder="nama@gmail.com">
              <span class="err" data-err="recipient_email"></span>
            </div>
          </div>
        </div>

        <!-- Tahap 3: Alamat & Lokasi Pengiriman -->
        <div class="step-pane">
          <h2 style="font-size:1.2rem;margin-bottom:12px">3. Lokasi &amp; Alamat Pengiriman</h2>
          <div class="form-grid">
            <div class="field">
              <label>Pilih Pemenuhan Pesanan *</label>
              <label style="display:flex;align-items:center;gap:10px;padding:12px;border:1px solid var(--line);border-radius:10px;font-weight:500">
                <input type="radio" name="delivery_method" value="pickup" checked style="width:auto;min-height:0">
                <span><strong>Ambil Sendiri di Toko (Pickup)</strong> — Gratis Ongkir Rp0</span>
              </label>
              <label style="display:flex;align-items:center;gap:10px;padding:12px;border:1px solid {{ $storeConfigured ? 'var(--line)' : '#FCD34D' }};border-radius:10px;font-weight:500;opacity:{{ $storeConfigured ? '1' : '0.7' }}">
                <input type="radio" name="delivery_method" value="delivery" {{ $storeConfigured ? '' : 'disabled' }} style="width:auto;min-height:0">
                <span><strong>Diantar ke Alamat</strong> — Radius 100 m – 7 km (Rp{{ number_format($shippingRate, 0, ',', '.') }}/km)</span>
              </label>
            </div>

            @if(! $storeConfigured)
              <div class="warn-box">
                Pengiriman berbasis jarak belum aktif karena koordinat lokasi toko belum diatur oleh admin. Anda tetap dapat menggunakan metode <strong>Ambil di Toko (Rp0)</strong>.
              </div>
            @endif

            <div id="delivery-fields" hidden class="form-grid">
              <div class="field">
                <label for="co-address">Alamat Lengkap Pengantaran *</label>
                <textarea id="co-address" name="delivery_address" rows="2" placeholder="Nama jalan, nomor rumah, RT/RW, patokan">{{ old('delivery_address') }}</textarea>
                <span class="err" data-err="delivery_address"></span>
              </div>

              <div class="panel" style="background:var(--bg)">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:10px">
                  <strong style="font-size:0.9rem">Koordinat Lokasi Pelanggan</strong>
                  <button type="button" id="btn-geolocation" class="btn ghost sm"><svg class="ico-inline" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s7-6.3 7-11a7 7 0 1 0-14 0c0 4.7 7 11 7 11z"/><circle cx="12" cy="10" r="2.6"/></svg>Gunakan Lokasi Saya</button>
                </div>
                <p id="geo-status" class="hint" style="margin:0 0 10px">Klik tombol di atas untuk mendeteksi GPS otomatis, atau masukkan Latitude &amp; Longitude secara manual.</p>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                  <div class="field">
                    <label for="co-lat">Latitude</label>
                    <input id="co-lat" name="customer_lat" type="number" step="any" placeholder="-7.xxxxxx">
                  </div>
                  <div class="field">
                    <label for="co-lng">Longitude</label>
                    <input id="co-lng" name="customer_lng" type="number" step="any" placeholder="110.xxxxxx">
                  </div>
                </div>
                <span class="err" data-err="customer_lat"></span>
              </div>
            </div>
          </div>
        </div>

        <!-- Tahap 4: Metode & Biaya Pengiriman -->
        <div class="step-pane">
          <h2 style="font-size:1.2rem;margin-bottom:12px">4. Rincian Pengiriman &amp; Jarak</h2>
          <div class="form-grid">
            <div class="row-line"><span>Lokasi Toko</span><span>{{ $store['address'] ?: 'Toko Kelontong Mba Wiji' }} @if($storeConfigured)({{ $store['lat'] }}, {{ $store['lng'] }})@endif</span></div>
            <div class="row-line"><span>Tarif Pengiriman</span><span>Rp{{ number_format($shippingRate, 0, ',', '.') }} / km (dibulatkan ke atas kelipatan Rp500)</span></div>
            <div id="shipping-quote-box">
              <div class="note-box">Memuat rincian pengiriman...</div>
            </div>
            <p class="hint" style="margin:0">Catatan: Jarak dihitung menggunakan garis lurus (Haversine) antara koordinat toko dan titik lokasi Anda, bukan jarak rute jalan.</p>
          </div>
        </div>

        <!-- Tahap 5: Rincian Pembayaran -->
        <div class="step-pane">
          <h2 style="font-size:1.2rem;margin-bottom:12px">5. Rincian Pembayaran</h2>
          <div class="form-grid">
            <div class="field">
              <label for="co-pay">Metode Pembayaran *</label>
              <select id="co-pay" name="payment_method">
                <option value="bayar_di_toko">Bayar di Toko</option>
                <option value="cod">Bayar di Tempat (COD)</option>
              </select>
            </div>
            <div class="field">
              <label for="co-note">Catatan untuk Toko (opsional)</label>
              <textarea id="co-note" name="note" rows="2" placeholder="Misal: pilih telur yang besar, antar sore, dll.">{{ old('note') }}</textarea>
            </div>
            <div class="panel" style="background:var(--bg)">
              <div class="row-line"><span>Subtotal Produk</span><span id="pay-subtotal">Rp{{ number_format($summary['subtotal'], 0, ',', '.') }}</span></div>
              <div class="row-line"><span>Diskon</span><span id="pay-discount">Rp0</span></div>
              <div class="row-line"><span>Pajak Transaksi (0,5%)</span><span id="pay-tax">Rp{{ number_format($summary['tax_amount'], 0, ',', '.') }}</span></div>
              <div class="row-line"><span>Ongkos Kirim</span><span id="pay-shipping">Rp0</span></div>
              <div class="total-line"><span>Total Pembayaran</span><span id="pay-total" style="color:var(--green)">Rp{{ number_format($summary['subtotal'] + $summary['tax_amount'], 0, ',', '.') }}</span></div>
            </div>
          </div>
        </div>

        <!-- Tahap 6: Konfirmasi Pesanan -->
        <div class="step-pane">
          <h2 style="font-size:1.2rem;margin-bottom:12px">6. Konfirmasi Pesanan</h2>
          <p class="sec-sub" style="margin:0 0 14px">Pastikan seluruh data sudah benar sebelum mengirim pesanan ke toko.</p>
          <div id="confirm-summary-box" class="panel" style="background:var(--bg)"></div>
        </div>

        <div style="display:flex;justify-content:space-between;gap:10px;margin-top:20px;padding-top:16px;border-top:1px solid var(--line)">
          <button type="button" id="co-prev" class="btn ghost" hidden>← Kembali</button>
          <div style="margin-left:auto;display:flex;gap:10px">
            <button type="button" id="co-next" class="btn">Lanjut →</button>
            <button type="submit" id="co-submit" class="btn acc" hidden>Konfirmasi &amp; Buat Pesanan</button>
          </div>
        </div>
      </form>

      <aside class="panel">
        <h3 style="font-size:1.05rem;margin-bottom:10px">Ringkasan Biaya</h3>
        <div class="row-line"><span>Subtotal ({{ $summary['count'] }} item)</span><b id="sum-subtotal">Rp{{ number_format($summary['subtotal'], 0, ',', '.') }}</b></div>
        <div class="row-line"><span>Diskon</span><span id="sum-discount">Rp0</span></div>
        <div class="row-line"><span>Pajak (0,5%)</span><span id="sum-tax">Rp{{ number_format($summary['tax_amount'], 0, ',', '.') }}</span></div>
        <div class="row-line"><span>Ongkir</span><span id="sum-shipping">Rp0</span></div>
        <div class="total-line"><span>Total Bayar</span><span id="sum-total" style="color:var(--green)">Rp{{ number_format($summary['subtotal'] + $summary['tax_amount'], 0, ',', '.') }}</span></div>
        <div class="note-box" style="margin-top:14px">
          Pajak 0,5% dihitung dari total subtotal barang setelah diskon (tidak termasuk ongkir).
        </div>
      </aside>
    </div>
  </div>
</section>
@endsection
