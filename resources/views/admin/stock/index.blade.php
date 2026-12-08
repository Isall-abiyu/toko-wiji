@extends('layouts.admin')

@section('title', 'Manajemen Stok · Admin')

@section('content')
<h1 style="font-size:1.55rem;margin-bottom:16px">Manajemen Stok &amp; Riwayat Mutasi</h1>

<div class="checkout-layout">
  <div class="panel">
    <h2 style="font-size:1.1rem;margin-bottom:12px">Penyesuaian Stok Cepat</h2>
    <div class="table-scroll">
      <table class="tbl">
        <thead><tr><th>Produk</th><th>Stok</th><th>Ubah Stok &amp; Catatan</th></tr></thead>
        <tbody>
          @foreach($products as $product)
            <tr>
              <td>{{ $product->emoji ?: '🛒' }} <b>{{ $product->name }}</b></td>
              <td><b>{{ $product->stock }}</b></td>
              <td>
                <form method="POST" action="{{ route('admin.stock.update', $product) }}" style="display:flex;gap:6px;align-items:center">
                  @csrf @method('PATCH')
                  <input type="hidden" name="is_active" value="{{ $product->is_active ? 1 : 0 }}">
                  <input type="number" name="stock" value="{{ $product->stock }}" min="0" style="width:82px;min-height:36px;padding:4px 8px">
                  <input name="note" placeholder="Catatan penyesuaian" style="min-width:140px;min-height:36px;padding:4px 8px">
                  <button type="submit" class="btn ghost sm">Update</button>
                </form>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel">
    <h2 style="font-size:1.1rem;margin-bottom:12px">Log Pergerakan Stok (30 Terbaru)</h2>
    <div class="table-scroll">
      <table class="tbl">
        <thead><tr><th>Waktu</th><th>Produk</th><th>Perubahan</th><th>Sisa</th><th>Keterangan</th></tr></thead>
        <tbody>
          @forelse($movements as $mv)
            <tr>
              <td>{{ $mv->created_at->format('d/m H:i') }}</td>
              <td>{{ $mv->product?->name ?? '-' }}</td>
              <td style="font-weight:700;color:{{ $mv->quantity_change >= 0 ? 'var(--green)' : 'var(--danger)' }}">
                {{ $mv->quantity_change >= 0 ? '+' . $mv->quantity_change : $mv->quantity_change }}
              </td>
              <td>{{ $mv->stock_after }}</td>
              <td>{{ $mv->note }}</td>
            </tr>
          @empty
            <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:20px">Belum ada mutasi stok.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection
