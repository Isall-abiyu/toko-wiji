<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Setup Admin Awal · Toko Kelontong Mba Wiji</title>
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body style="display:grid;place-items:center;min-height:100vh;padding:16px">
  <div class="panel" style="width:min(460px,100%)">
    <a href="{{ route('admin.login') }}" style="font-size:0.84rem;color:var(--green);text-decoration:none;font-weight:600">← Ke Login Admin</a>
    <h1 style="font-size:1.45rem;margin-top:8px">Setup Akun Admin Pertama</h1>
    <p style="color:var(--muted);font-size:0.88rem;margin:6px 0 16px">Halaman ini otomatis tertutup setelah 1 akun admin dibuat.</p>

    @if($errors->any())
      <div class="alert alert-error">
        @foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach
      </div>
    @endif

    @if(! $setupKeyConfigured)
      <div class="warn-box">
        Atur terlebih dahulu <code>ADMIN_SETUP_KEY</code> (minimal 12 karakter) di file <code>.env</code>, atau buat akun admin via CLI: <code>php artisan app:create-admin</code>.
      </div>
    @else
      <form method="POST" action="{{ route('admin.setup.submit') }}" class="form-grid" autocomplete="off">
        @csrf
        <div class="field">
          <label>Kode Setup (dari .env ADMIN_SETUP_KEY)</label>
          <input type="password" name="setup_key" required>
        </div>
        <div class="field">
          <label>Nama Lengkap</label>
          <input name="name" value="{{ old('name', 'Mba Wiji / Administrator') }}" required>
        </div>
        <div class="field">
          <label>Username (4-20 karakter: huruf kecil, angka, titik, _)</label>
          <input name="username" value="{{ old('username') }}" required>
        </div>
        <div class="field">
          <label>Email</label>
          <input type="email" name="email" value="{{ old('email') }}" required>
        </div>
        <div class="field">
          <label>Kata Sandi (min. 8 karakter)</label>
          <input type="password" name="password" required>
        </div>
        <div class="field">
          <label>Konfirmasi Kata Sandi</label>
          <input type="password" name="password_confirmation" required>
        </div>
        <button type="submit" class="btn">Buat Akun Admin</button>
      </form>
    @endif
  </div>
</body>
</html>
