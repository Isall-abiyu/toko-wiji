<?php
/*
 * SETUP AKUN ADMIN - dipakai SEKALI.
 * 1. Isi 'setup_key' di config.php dengan kode rahasia Anda.
 * 2. Buka halaman ini di browser, isi kode setup + data admin.
 * 3. Setelah berhasil, berkas ini mencoba menghapus dirinya sendiri.
 *    Bila masih ada, HAPUS manual lewat File Manager / FTP.
 */
$cfg = require __DIR__ . '/config.php';

/* cadangan bila ekstensi mbstring tidak aktif di hosting */
if (!function_exists('mb_strlen')) {
    function mb_strlen($s) { return preg_match_all('/./us', (string)$s); }
}
if (!function_exists('mb_substr')) {
    function mb_substr($s, $start, $len = null)
    {
        $c = preg_split('//u', (string)$s, -1, PREG_SPLIT_NO_EMPTY);
        return implode('', array_slice($c ? $c : [], $start, $len));
    }
}
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function page($body) {
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<title>Setup admin</title><style>body{font:16px/1.5 system-ui,sans-serif;max-width:440px;margin:40px auto;padding:0 16px}'
       . 'label{display:block;margin:12px 0 4px;font-weight:600}input{width:100%;padding:10px;box-sizing:border-box;border:1px solid #999;border-radius:6px}'
       . 'button{margin-top:16px;padding:10px 18px;border:0;border-radius:6px;background:#176B45;color:#fff;font-size:1rem;cursor:pointer}'
       . '.e{color:#b00020}.ok{color:#176B45}</style></head><body>' . $body . '</body></html>';
    exit;
}

$key = (string)($cfg['setup_key'] ?? '');
if ($key === '' || $key === 'GANTI-DENGAN-KODE-RAHASIA' || strlen($key) < 12) {
    page('<h1>Setup admin</h1><p class="e">Isi dulu <b>setup_key</b> di config.php dengan kode rahasia minimal 12 karakter, simpan, lalu muat ulang halaman ini.</p>');
}

try {
    $pdo = new PDO('mysql:host=' . $cfg['db_host'] . ';dbname=' . $cfg['db_name'] . ';charset=utf8mb4', $cfg['db_user'], $cfg['db_pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $has = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
} catch (Throwable $e) {
    page('<h1>Setup admin</h1><p class="e">Tidak dapat terhubung ke database. Periksa db_host, db_name, db_user, db_pass di config.php dan pastikan berkas SQL sudah diimpor.</p>'
        . ($cfg['debug'] ? '<p>' . h($e->getMessage()) . '</p>' : ''));
}

if ($has > 0) {
    @unlink(__FILE__);
    page('<h1>Setup admin</h1><p class="ok">Akun admin sudah ada, jadi setup ditutup.</p><p>Hapus berkas <b>setup_admin.php</b> dari hosting bila masih tersisa.</p>');
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $k  = (string)($_POST['key'] ?? '');
    $nm = trim((string)($_POST['name'] ?? ''));
    $un = strtolower(trim((string)($_POST['username'] ?? '')));
    $pw = (string)($_POST['password'] ?? '');
    if (!hash_equals($key, $k))                         $err = 'Kode setup salah.';
    elseif (mb_strlen($nm) < 3 || mb_strlen($nm) > 100) $err = 'Nama 3-100 karakter.';
    elseif (!preg_match('/^[a-z0-9._]{4,20}$/', $un))   $err = 'Username 4-20 karakter: huruf, angka, titik, garis bawah.';
    elseif (strlen($pw) < 8)                            $err = 'Kata sandi minimal 8 karakter.';
    else {
        $pdo->prepare("INSERT INTO users (name, username, password, role) VALUES (?,?,?, 'admin')")
            ->execute([$nm, $un, password_hash($pw, PASSWORD_DEFAULT)]);
        $gone = @unlink(__FILE__);
        page('<h1>Berhasil</h1><p class="ok">Akun admin <b>' . h($un) . '</b> dibuat.</p>'
            . ($gone ? '<p>Berkas setup sudah dihapus otomatis.</p>' : '<p class="e">Hapus berkas <b>setup_admin.php</b> sekarang lewat File Manager / FTP.</p>')
            . '<p><a href="index.html#admin">Masuk sebagai admin</a></p>');
    }
}

page('<h1>Buat akun admin</h1>' . ($err ? '<p class="e">' . h($err) . '</p>' : '')
   . '<form method="post" autocomplete="off"><label>Kode setup (dari config.php)<input type="password" name="key" required></label>'
   . '<label>Nama<input name="name" required value="' . h($_POST['name'] ?? '') . '"></label>'
   . '<label>Username<input name="username" required value="' . h($_POST['username'] ?? '') . '"></label>'
   . '<label>Kata sandi (min. 8 karakter)<input type="password" name="password" required></label>'
   . '<button>Buat admin</button></form>');
