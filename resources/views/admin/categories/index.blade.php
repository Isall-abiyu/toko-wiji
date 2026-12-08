@extends('layouts.admin')

@section('title', 'Kelola Kategori · Admin')

@section('content')
<h1 style="font-size:1.55rem;margin-bottom:16px">Manajemen Kategori</h1>

<div class="checkout-layout">
  <div class="panel">
    <h2 style="font-size:1.1rem;margin-bottom:12px">Daftar Kategori</h2>
    <div class="table-scroll">
      <table class="tbl">
        <thead>
          <tr><th>Ikon</th><th>Nama Kategori</th><th>Produk</th><th>Aksi</th></tr>
        </thead>
        <tbody>
          @foreach($categories as $category)
            <tr>
              <td>{{ $category->icon ?: '🛒' }}</td>
              <td>
                <form method="POST" action="{{ route('admin.categories.update', $category) }}" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap">
                  @csrf @method('PUT')
                  <input name="icon" value="{{ $category->icon }}" style="width:54px;min-height:36px;padding:4px 8px" aria-label="Ikon">
                  <input name="name" value="{{ $category->name }}" style="min-width:150px;width:auto;min-height:36px;padding:4px 8px" required>
                  <button type="submit" class="btn ghost sm">Simpan</button>
                </form>
              </td>
              <td>{{ $category->products_count }}</td>
              <td>
                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori ini?')">
                  @csrf @method('DELETE')
                  <button type="submit" class="btn danger-ghost sm" {{ $category->products_count > 0 ? 'disabled' : '' }}>Hapus</button>
                </form>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel">
    <h2 style="font-size:1.1rem;margin-bottom:12px">Tambah Kategori Baru</h2>
    <form method="POST" action="{{ route('admin.categories.store') }}" class="form-grid">
      @csrf
      <div class="field">
        <label>Nama Kategori *</label>
        <input name="name" required placeholder="Contoh: Makanan Ringan">
      </div>
      <div class="field">
        <label>Ikon Emoji</label>
        <input name="icon" placeholder="🍪">
      </div>
      <div class="field">
        <label>Deskripsi</label>
        <textarea name="description" rows="2"></textarea>
      </div>
      <button type="submit" class="btn">Tambah Kategori</button>
    </form>
  </div>
</div>
@endsection
