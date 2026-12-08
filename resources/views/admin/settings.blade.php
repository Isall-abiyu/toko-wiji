@extends('layouts.admin')

@section('title', 'Pengaturan Toko & Akun · Admin')

@section('content')
<h1 style="font-size:1.55rem;margin-bottom:16px">Pengaturan Toko, Ongkir &amp; Akun</h1>

<div class="checkout-layout">
  <div class="panel">
    <h2 style="font-size:1.15rem;margin-bottom:12px">Profil Toko &amp; Koordinat Pengiriman</h2>
    @if(! $storeConfigured)
      <div class="warn-box" style="margin-bottom:14px">
        Koordinat toko belum diisi. Masukkan koordinat asli toko (dari Google Maps) untuk mengaktifkan ongkir berbasis jarak (100 m – 7 km).
      </div>
    @endif

    <form method="POST" action="{{ route('admin.settings.store') }}" class="form-grid">
      @csrf @method('PUT')
      <div class="field">
        <label>Nama Toko *</label>
        <input name="store_name" value="{{ old('store_name', $store['name']) }}" required>
      </div>
      <div class="field">
        <label>Alamat Toko</label>
        <input name="store_address" value="{{ old('store_address', $store['address']) }}" placeholder="Jl. Contoh No. 12">
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
        <div class="field">
          <label>Telepon</label>
          <input name="store_phone" value="{{ old('store_phone', $store['phone']) }}">
        </div>
        <div class="field">
          <label>WhatsApp</label>
          <input name="store_whatsapp" value="{{ old('store_whatsapp', $store['whatsapp']) }}" placeholder="081234567890">
        </div>
      </div>
      <div class="field">
        <label>Jam Buka</label>
        <input name="opening_hours" value="{{ old('opening_hours', $store['hours']) }}" placeholder="Setiap hari 06.00 - 21.00">
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
        <div class="field">
          <label>Latitude Toko (opsional)</label>
          <input type="number" step="any" name="store_lat" value="{{ old('store_lat', $store['lat']) }}" placeholder="-7.xxxxxx">
        </div>
        <div class="field">
          <label>Longitude Toko (opsional)</label>
          <input type="number" step="any" name="store_lng" value="{{ old('store_lng', $store['lng']) }}" placeholder="110.xxxxxx">
        </div>
      </div>
      <div class="field">
        <label>Tarif Ongkir per Kilometer (Rp) *</label>
        <input type="number" name="ongkir_per_km" min="0" value="{{ old('ongkir_per_km', $store['ongkir_per_km']) }}" required>
        <span class="hint">Dibulatkan ke atas ke kelipatan Rp500 terdekat. Pickup selalu Rp0.</span>
      </div>
      <button type="submit" class="btn">Simpan Pengaturan Toko</button>
    </form>
  </div>

  <div class="panel">
    <h2 style="font-size:1.15rem;margin-bottom:12px">Akun Admin</h2>
    <form method="POST" action="{{ route('admin.settings.account') }}" class="form-grid">
      @csrf @method('PUT')
      <div class="field">
        <label>Nama Tampilan *</label>
        <input name="name" value="{{ old('name', auth()->user()->name) }}" required>
      </div>
      <div class="field">
        <label>Username Login *</label>
        <input name="username" value="{{ old('username', auth()->user()->username) }}" required>
      </div>
      <div class="field">
        <label>Kata Sandi Saat Ini *</label>
        <input type="password" name="current_password" required autocomplete="current-password">
      </div>
      <div class="field">
        <label>Kata Sandi Baru (opsional, min. 8 karakter)</label>
        <input type="password" name="new_password" autocomplete="new-password">
      </div>
      <div class="field">
        <label>Konfirmasi Kata Sandi Baru</label>
        <input type="password" name="new_password_confirmation" autocomplete="new-password">
      </div>
      <button type="submit" class="btn ghost">Perbarui Akun Admin</button>
    </form>
  </div>
</div>
@endsection
