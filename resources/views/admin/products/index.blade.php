@extends('layouts.admin')

@section('title', 'Kelola Produk · Admin')

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px">
  <h1 style="font-size:1.55rem">Manajemen Produk</h1>
  <a href="{{ route('admin.stock.index') }}" class="btn ghost sm">Riwayat Mutasi Stok</a>
</div>

<div class="panel" style="margin-bottom:20px">
  <h2 style="font-size:1.1rem;margin-bottom:12px">Tambah Produk Baru</h2>
  <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;align-items:end">
    @csrf
    <div class="field">
      <label>Nama Produk *</label>
      <input name="name" required placeholder="Contoh: Gula Jawa 500 gr">
    </div>
    <div class="field">
      <label>Kategori *</label>
      <select name="category_id" required>
        @foreach($categories as $c)
          <option value="{{ $c->id }}">{{ $c->name }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label>Harga (Rp) *</label>
      <input type="number" name="price" min="0" required placeholder="15000">
    </div>
    <div class="field">
      <label>Stok Awal *</label>
      <input type="number" name="stock" min="0" value="10" required>
    </div>
    <div class="field">
      <label>Emoji</label>
      <input name="emoji" placeholder="🛒">
    </div>
    <div class="field">
      <label>Foto Produk (opsional)</label>
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp" style="padding:7px">
    </div>
    <label style="display:flex;gap:8px;align-items:center;font-size:0.86rem">
      <input type="checkbox" name="is_active" value="1" checked style="width:auto;min-height:0"> Aktif
    </label>
    <label style="display:flex;gap:8px;align-items:center;font-size:0.86rem">
      <input type="checkbox" name="is_featured" value="1" style="width:auto;min-height:0"> Produk Unggulan
    </label>
    <button type="submit" class="btn">+ Tambah Produk</button>
  </form>
</div>

<form method="GET" action="{{ route('admin.products.index') }}" class="tools">
  <div class="grow"><input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama produk..."></div>
  <select name="category_id" style="width:auto;min-width:180px">
    <option value="">Semua Kategori</option>
    @foreach($categories as $c)
      <option value="{{ $c->id }}" {{ (string) request('category_id') === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
    @endforeach
  </select>
  <button type="submit" class="btn ghost">Filter</button>
</form>

<div class="table-scroll">
  <table class="tbl">
    <thead>
      <tr>
        <th>Produk</th>
        <th>Kategori</th>
        <th>Harga (Rp)</th>
        <th>Stok</th>
        <th>Status</th>
        <th>Aksi</th>
      </tr>
    </thead>
    <tbody>
      @foreach($products as $product)
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:10px">
              @if($product->safeImageUrl())
                <img src="{{ $product->safeImageUrl() }}" alt="{{ $product->name }}" style="width:40px;height:40px;object-fit:cover;border-radius:8px;border:1px solid var(--line);flex-shrink:0">
              @else
                <span style="width:40px;height:40px;border-radius:8px;background:var(--tint);display:grid;place-items:center;font-size:1.3rem;flex-shrink:0">{{ $product->emoji ?: '🛒' }}</span>
              @endif
              <div>
                <b>{{ $product->name }}</b>
                @if($product->is_featured)<span class="bd bd-selesai" style="margin-left:4px">Unggulan</span>@endif
              </div>
            </div>
          </td>
          <td>{{ $product->category?->name }}</td>
          <td>
            <form method="POST" action="{{ route('admin.stock.update', $product) }}" style="display:flex;gap:6px;align-items:center">
              @csrf @method('PATCH')
              <input type="number" name="price" value="{{ (int) $product->price }}" min="0" style="width:110px;min-height:36px;padding:4px 8px" aria-label="Harga">
              <input type="number" name="stock" value="{{ $product->stock }}" min="0" style="width:80px;min-height:36px;padding:4px 8px" aria-label="Stok">
              <label style="display:flex;align-items:center;gap:4px;font-size:0.8rem">
                <input type="checkbox" name="is_active" value="1" {{ $product->is_active ? 'checked' : '' }} style="width:auto;min-height:0"> Aktif
              </label>
              <button type="submit" class="btn ghost sm">Simpan</button>
            </form>
          </td>
          <td><b>{{ $product->stock }}</b></td>
          <td>
            @if(! $product->is_active)
              <span class="stock-out">Nonaktif</span>
            @elseif($product->stock <= $product->low_stock_threshold)
              <span class="stock-low">Menipis</span>
            @else
              <span style="color:var(--green);font-weight:600;font-size:0.8rem">Aman</span>
            @endif
          </td>
          <td>
            <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap">
              <button type="button" class="btn ghost sm"
                      data-product='{{ json_encode([
                        "id" => $product->id,
                        "action" => route("admin.products.update", $product),
                        "name" => $product->name,
                        "category_id" => $product->category_id,
                        "price" => (int) $product->price,
                        "low_stock_threshold" => $product->low_stock_threshold,
                        "emoji" => $product->emoji ?? "",
                        "description" => $product->description ?? "",
                        "is_active" => (bool) $product->is_active,
                        "is_featured" => (bool) $product->is_featured,
                      ]) }}'
                      onclick="openProductEdit(JSON.parse(this.dataset.product))">Edit</button>
              <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Arsipkan produk ini?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn danger-ghost sm">Hapus</button>
              </form>
            </div>
          </td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>

<dialog id="edit-product-dialog" style="border:1px solid var(--line);border-radius:14px;padding:0;max-width:520px;width:calc(100% - 24px);box-shadow:0 20px 50px rgba(0,0,0,0.25)">
  <form id="edit-product-form" method="POST" enctype="multipart/form-data" class="panel" style="border:0;box-shadow:none">
    @csrf @method('PUT')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
      <h2 style="font-size:1.15rem">Edit Detail Produk</h2>
      <button type="button" class="btn ghost sm" onclick="document.getElementById('edit-product-dialog').close()">✕</button>
    </div>
    <div class="form-grid">
      <div class="field">
        <label>Nama Produk *</label>
        <input id="ep-name" name="name" required>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
        <div class="field">
          <label>Kategori *</label>
          <select id="ep-cat" name="category_id" required>
            @foreach($categories as $c)
              <option value="{{ $c->id }}">{{ $c->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="field">
          <label>Harga (Rp) *</label>
          <input id="ep-price" type="number" name="price" min="0" required>
        </div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
        <div class="field">
          <label>Batas Stok Menipis</label>
          <input id="ep-threshold" type="number" name="low_stock_threshold" min="0">
        </div>
        <div class="field">
          <label>Emoji</label>
          <input id="ep-emoji" name="emoji" placeholder="🛒">
        </div>
      </div>
      <div class="field">
        <label>Deskripsi</label>
        <textarea id="ep-desc" name="description" rows="2"></textarea>
      </div>
      <div class="field">
        <label>Ganti Foto Produk (opsional)</label>
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" style="padding:7px">
      </div>
      <div style="display:flex;gap:16px;flex-wrap:wrap">
        <label style="display:flex;gap:8px;align-items:center;font-size:0.86rem">
          <input id="ep-active" type="checkbox" name="is_active" value="1" style="width:auto;min-height:0"> Aktif
        </label>
        <label style="display:flex;gap:8px;align-items:center;font-size:0.86rem">
          <input id="ep-featured" type="checkbox" name="is_featured" value="1" style="width:auto;min-height:0"> Produk Unggulan
        </label>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:6px">
        <button type="button" class="btn ghost" onclick="document.getElementById('edit-product-dialog').close()">Batal</button>
        <button type="submit" class="btn">Simpan Perubahan</button>
      </div>
    </div>
  </form>
</dialog>
@endsection

@push('scripts')
<script>
window.openProductEdit = (p) => {
  const dlg = document.getElementById("edit-product-dialog");
  const f = document.getElementById("edit-product-form");
  if (!dlg || !f) return;
  f.action = p.action;
  document.getElementById("ep-name").value = p.name || "";
  document.getElementById("ep-cat").value = p.category_id || "";
  document.getElementById("ep-price").value = p.price ?? 0;
  document.getElementById("ep-threshold").value = p.low_stock_threshold ?? 5;
  document.getElementById("ep-emoji").value = p.emoji || "";
  document.getElementById("ep-desc").value = p.description || "";
  document.getElementById("ep-active").checked = !!p.is_active;
  document.getElementById("ep-featured").checked = !!p.is_featured;
  dlg.showModal();
};
</script>
@endpush
