@extends('layouts.app')

@section('title', 'Tentang Kami · ' . $store['name'])

@section('content')
<section class="sec">
  <div class="wrap">
    <h1 class="sec-title">Tentang {{ $store['name'] }}</h1>
    <p class="sec-sub">Empat komitmen yang kami jaga setiap hari untuk melayani warga sekitar.</p>

    <div class="prod-grid" style="grid-template-columns:repeat(auto-fit,minmax(240px,1fr))">
      <div class="panel">
        <h3 style="color:var(--green);margin-bottom:8px">Stok Jujur</h3>
        <p style="margin:0;color:var(--muted)">Stok yang tampil di katalog terhubung langsung ke catatan persediaan toko.</p>
      </div>
      <div class="panel">
        <h3 style="color:var(--green);margin-bottom:8px">Rincian Transparan</h3>
        <p style="margin:0;color:var(--muted)">Subtotal, pajak 0,5%, dan ongkos kirim berdasarkan jarak dihitung otomatis oleh sistem.</p>
      </div>
      <div class="panel">
        <h3 style="color:var(--green);margin-bottom:8px">Ambil atau Diantar</h3>
        <p style="margin:0;color:var(--muted)">Ambil sendiri gratis Rp0 atau pilih antar untuk jarak 100 meter hingga 7 kilometer.</p>
      </div>
      <div class="panel">
        <h3 style="color:var(--green);margin-bottom:8px">Pelacakan &amp; Struk</h3>
        <p style="margin:0;color:var(--muted)">Setiap pesanan memiliki kode pelacakan unik dan struk resmi yang siap dicetak.</p>
      </div>
    </div>
  </div>
</section>
@endsection
