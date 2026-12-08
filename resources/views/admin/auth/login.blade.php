<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login Admin · Toko Kelontong Mba Wiji</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body style="display:grid;place-items:center;min-height:100vh;padding:16px">
  <div class="panel" style="width:min(440px,100%)">
    <div style="margin-bottom:18px">
      <a href="{{ route('home') }}" style="font-size:0.84rem;color:var(--green);text-decoration:none;font-weight:600">← Kembali ke Toko</a>
      <h1 style="font-size:1.5rem;margin-top:8px">Masuk Panel Admin</h1>
      <p style="margin:4px 0 0;color:var(--muted);font-size:0.9rem">Toko Kelontong Mba Wiji</p>
    </div>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('info'))<div class="alert alert-warning">{{ session('info') }}</div>@endif
    @if($errors->any())
      <div class="alert alert-error">{{ $errors->first() }}</div>
    @endif

    @if(! $hasAdmin)
      <div class="warn-box" style="margin-bottom:16px">
        Belum ada akun admin. Jalankan <code>php artisan app:create-admin</code> atau buka <a href="{{ route('admin.setup') }}" style="color:var(--green);font-weight:700">halaman setup admin</a>.
      </div>
    @endif

    <form method="POST" action="{{ route('admin.login.submit') }}" class="form-grid">
      @csrf
      <div class="field">
        <label for="username">Username</label>
        <input id="username" name="username" value="{{ old('username') }}" autocomplete="username" required autofocus>
      </div>
      <div class="field">
        <label for="password">Kata Sandi</label>
        <input id="password" type="password" name="password" autocomplete="current-password" required>
      </div>
      <label style="display:flex;align-items:center;gap:8px;font-size:0.88rem">
        <input type="checkbox" name="remember" value="1" style="width:auto;min-height:0"> Ingat sesi saya
      </label>
      <button type="submit" class="btn" style="width:100%">Masuk</button>
    </form>
  </div>
</body>
</html>
