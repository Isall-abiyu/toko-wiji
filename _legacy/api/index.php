<?php
/*
 * API Toko Kelontong Mba Wiji (PHP 7.4+ / MySQL, tanpa framework).
 * Satu pintu masuk: api/index.php?r=<nama>
 *
 * Publik : products, order, track, mine
 * Admin  : me, login, logout, admin/orders, admin/status, admin/track, admin/seen,
 *          admin/stock, admin/store, admin/account, admin/report
 *
 * Prinsip keamanan:
 *  - Harga & stok SELALU dibaca dari database (tidak percaya data dari browser).
 *  - Semua query memakai prepared statement.
 *  - Pesanan dibuat dalam satu transaksi database + penguncian baris (stok tidak bisa minus).
 *  - Admin memakai sesi PHP (httponly), token CSRF, dan pembatasan percobaan login.
 */

$cfg = require __DIR__ . '/../config.php';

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

date_default_timezone_set('Asia/Jakarta');
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

/* ---------- util ---------- */
class UserError extends Exception {}

function out($data, $code = 200)
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function fail($msg, $code = 400)
{
    out(['error' => $msg], $code);
}
function db()
{
    static $pdo = null;
    global $cfg;
    if ($pdo) {
        return $pdo;
    }
    $pdo = new PDO(
        'mysql:host=' . $cfg['db_host'] . ';dbname=' . $cfg['db_name'] . ';charset=utf8mb4',
        $cfg['db_user'],
        $cfg['db_pass'],
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
    try {
        $pdo->exec("SET time_zone = '+07:00'"); // WIB; diabaikan bila hosting menolak
    } catch (Throwable $e) {
    }
    return $pdo;
}
function input()
{
    $raw = file_get_contents('php://input');
    if ($raw === '' || $raw === false || strlen($raw) > 200000) {
        return [];
    }
    $j = json_decode($raw, true);
    return is_array($j) ? $j : [];
}
function s($v, $max = 255)
{
    return mb_substr(trim((string)($v === null ? '' : $v)), 0, $max);
}
function money($v)
{
    $f = (float)$v;
    return $f == floor($f) ? (int)$f : $f;
}
function iso($ts)
{
    return $ts === null ? null : gmdate('Y-m-d\TH:i:s\Z', (int)$ts);
}
function need_post()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        fail('Metode tidak diizinkan.', 405);
    }
}
function client_ip()
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

/* ---------- sesi admin ---------- */
function start_session()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'secure' => $https,
        'httponly' => true, 'samesite' => 'Lax',
    ]);
    session_name('mwsid');
    session_start();
}
function require_admin($write = false)
{
    start_session();
    $id = $_SESSION['admin_id'] ?? 0;
    if (!$id) {
        fail('Sesi admin berakhir. Silakan masuk lagi.', 401);
    }
    $st = db()->prepare("SELECT id, username, name FROM users WHERE id = ? AND role = 'admin'");
    $st->execute([$id]);
    $u = $st->fetch();
    if (!$u) {
        $_SESSION = [];
        fail('Sesi admin berakhir. Silakan masuk lagi.', 401);
    }
    if ($write) {
        need_post();
        $tok = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!is_string($tok) || !isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $tok)) {
            fail('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.', 403);
        }
    }
    return $u;
}

/* ---------- pesanan: bentuk data untuk browser ---------- */
const PAY_LABEL = ['bayar_di_toko' => 'Bayar di toko', 'cod' => 'Bayar di tempat (COD)'];
const NEXT_STATUS = [
    'menunggu_konfirmasi' => ['diproses', 'dibatalkan'],
    'diproses'            => ['siap', 'dibatalkan'],
    'siap'                => ['selesai', 'dibatalkan'],
    'selesai'             => [],
    'dibatalkan'          => [],
];

function fetch_orders($where, $params, $limit = 200)
{
    $limit = (int)$limit;
    $st = db()->prepare(
        "SELECT o.*, UNIX_TIMESTAMP(o.created_at) AS ts FROM orders o $where ORDER BY o.id DESC LIMIT $limit"
    );
    $st->execute($params);
    $rows = $st->fetchAll();
    if (!$rows) {
        return [];
    }
    $ids = array_map(function ($r) { return (int)$r['id']; }, $rows);
    $in = implode(',', array_fill(0, count($ids), '?'));

    $items = [];
    $q = db()->prepare("SELECT order_id, product_id, product_name, unit_price, quantity FROM order_items WHERE order_id IN ($in) ORDER BY id");
    $q->execute($ids);
    foreach ($q as $i) {
        $items[$i['order_id']][] = [
            'id' => (int)$i['product_id'], 'n' => $i['product_name'],
            'p'  => money($i['unit_price']), 'q' => (int)$i['quantity'],
        ];
    }
    $track = [];
    $q = db()->prepare("SELECT order_id, note, location, UNIX_TIMESTAMP(created_at) AS ts FROM order_tracking WHERE order_id IN ($in) ORDER BY created_at, id");
    $q->execute($ids);
    foreach ($q as $t) {
        $track[$t['order_id']][] = ['t' => iso($t['ts']), 'text' => $t['note'], 'loc' => (string)$t['location']];
    }
    $res = [];
    foreach ($rows as $r) {
        $res[] = [
            'no'     => $r['order_number'],
            'nama'   => $r['recipient_name'],
            'tel'    => $r['recipient_phone'],
            'email'  => (string)$r['recipient_email'],
            'met'    => $r['fulfillment_method'],
            'al'     => (string)$r['delivery_address'],
            'bay'    => PAY_LABEL[$r['payment_method']] ?? $r['payment_method'],
            'cat'    => (string)$r['note'],
            'items'  => $items[$r['id']] ?? [],
            'total'  => money($r['total_amount']),
            'status' => $r['status'],
            't'      => iso($r['ts']),
            'seen'   => (bool)$r['admin_seen'],
            'track'  => $track[$r['id']] ?? [],
        ];
    }
    return $res;
}

function valid_code($c)
{
    return (bool)preg_match('/^MW-\d{8}-[A-Z0-9]{4,8}$/', $c);
}
function new_order_code()
{
    $alpha = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // tanpa huruf/angka yang mirip
    do {
        $suffix = '';
        for ($i = 0; $i < 6; $i++) {
            $suffix .= $alpha[random_int(0, strlen($alpha) - 1)];
        }
        $code = 'MW-' . date('Ymd') . '-' . $suffix;
        $st = db()->prepare('SELECT 1 FROM orders WHERE order_number = ?');
        $st->execute([$code]);
    } while ($st->fetch());
    return $code;
}
function store_settings()
{
    $m = ['store_name' => 'name', 'store_address' => 'address', 'store_phone' => 'phone',
          'store_whatsapp' => 'whatsapp', 'opening_hours' => 'hours'];
    $res = ['name' => 'Toko Kelontong Mba Wiji', 'address' => '', 'phone' => '', 'whatsapp' => '', 'hours' => ''];
    foreach (db()->query('SELECT `key`, `value` FROM settings') as $r) {
        if (isset($m[$r['key']]) && $r['value'] !== null && $r['value'] !== '') {
            $res[$m[$r['key']]] = $r['value'];
        }
    }
    return $res;
}
function stock_log($productId, $orderId, $userId, $type, $change, $after, $note)
{
    $st = db()->prepare('INSERT INTO stock_movements (product_id, order_id, user_id, type, quantity_change, stock_after, note) VALUES (?,?,?,?,?,?,?)');
    $st->execute([$productId, $orderId, $userId, $type, $change, $after, $note]);
}

/* ---------- router ---------- */
try {
    $r = (string)($_GET['r'] ?? '');
    $method = $_SERVER['REQUEST_METHOD'];

    switch ($r) {

    /* ===== PUBLIK ===== */
    case 'products': {
        $cats = [];
        foreach (db()->query('SELECT name, icon FROM categories ORDER BY id') as $c) {
            $cats[] = ['n' => $c['name'], 'i' => (string)$c['icon']];
        }
        $prods = [];
        $q = db()->query(
            'SELECT p.id, p.name, p.price, p.stock, p.low_stock_threshold, p.image_path, p.emoji,
                    p.is_active, p.is_featured, c.name AS cat
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.deleted_at IS NULL ORDER BY p.id'
        );
        foreach ($q as $p) {
            $img = (string)$p['image_path'];
            if (!preg_match('#^images/[A-Za-z0-9._-]+$#', $img)) {
                $img = ''; // hanya gambar dari folder images/
            }
            $prods[] = [
                'id' => (int)$p['id'], 'n' => $p['name'], 'c' => $p['cat'], 'p' => money($p['price']),
                's'  => (int)$p['stock'], 'e' => (string)$p['emoji'], 'img' => $img,
                'a'  => (bool)$p['is_active'], 'f' => (bool)$p['is_featured'], 't' => (int)$p['low_stock_threshold'],
            ];
        }
        out(['categories' => $cats, 'products' => $prods, 'store' => store_settings()]);
    }

    case 'order': {
        need_post();
        $in = input();
        $nama  = s($in['nama'] ?? '', 100);
        $tel   = preg_replace('/[\s-]/', '', s($in['tel'] ?? '', 30));
        $email = strtolower(s($in['email'] ?? '', 150));
        $met   = ($in['met'] ?? '') === 'antar' ? 'antar' : 'ambil';
        $bay   = ($in['bay'] ?? '') === 'cod' ? 'cod' : 'bayar_di_toko';
        $al    = s($in['al'] ?? '', 500);
        $cat   = s($in['cat'] ?? '', 500);

        if (mb_strlen($nama) < 3) fail('Isi nama minimal 3 huruf.');
        if (!preg_match('/^(\+62|0)\d{8,13}$/', $tel)) fail('Isi nomor telepon yang valid, mis. 081234567890.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/@gmail\.com$/', $email)) fail('Isi alamat Gmail yang valid, mis. nama@gmail.com.');
        if ($met === 'antar' && mb_strlen($al) < 8) fail('Isi alamat pengantaran dengan lengkap.');
        if ($met === 'ambil') $al = '';

        $want = [];
        foreach ((array)($in['items'] ?? []) as $it) {
            if (!is_array($it)) continue;
            $id = (int)($it['id'] ?? 0);
            $q  = (int)($it['q'] ?? 0);
            if ($id < 1 || $q < 1 || $q > 999) fail('Data keranjang tidak valid.');
            $want[$id] = ($want[$id] ?? 0) + $q;
        }
        if (!$want) fail('Keranjang masih kosong.');
        if (count($want) > 50) fail('Terlalu banyak jenis barang dalam satu pesanan.');

        $pdo = db();
        $code = new_order_code();
        $pdo->beginTransaction();
        try {
            $ids = array_keys($want);
            sort($ids);
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $st = $pdo->prepare("SELECT id, name, price, stock, is_active FROM products WHERE id IN ($ph) AND deleted_at IS NULL ORDER BY id FOR UPDATE");
            $st->execute($ids);
            $rows = [];
            foreach ($st as $p) $rows[(int)$p['id']] = $p;

            $total = 0;
            $lines = [];
            foreach ($ids as $id) {
                if (!isset($rows[$id])) throw new UserError('Ada produk yang sudah tidak tersedia. Muat ulang halaman.');
                $p = $rows[$id];
                $q = $want[$id];
                if (!(int)$p['is_active']) throw new UserError($p['name'] . ' sedang tidak tersedia.');
                if ((int)$p['stock'] < $q) throw new UserError('Stok ' . $p['name'] . ' hanya ' . (int)$p['stock'] . '.');
                $sub = (float)$p['price'] * $q;
                $total += $sub;
                $lines[] = [$id, $p['name'], (float)$p['price'], $q, $sub, (int)$p['stock'] - $q];
            }

            $ins = $pdo->prepare(
                'INSERT INTO orders (order_number, recipient_name, recipient_phone, recipient_email, fulfillment_method,
                                     delivery_address, payment_method, note, status, total_amount, admin_seen)
                 VALUES (?,?,?,?,?,?,?,?,?,?,0)'
            );
            $ins->execute([$code, $nama, $tel, $email, $met, $al === '' ? null : $al, $bay, $cat === '' ? null : $cat, 'menunggu_konfirmasi', $total]);
            $oid = (int)$pdo->lastInsertId();

            $insItem = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, subtotal) VALUES (?,?,?,?,?,?)');
            $upd = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
            foreach ($lines as $l) {
                $insItem->execute([$oid, $l[0], $l[1], $l[2], $l[3], $l[4]]);
                $upd->execute([$l[3], $l[0]]);
                stock_log($l[0], $oid, null, 'keluar_pesanan', -$l[3], $l[5], 'Pesanan ' . $code);
            }
            $pdo->prepare('INSERT INTO order_tracking (order_id, note) VALUES (?,?)')->execute([$oid, 'Pesanan diterima toko']);
            $pdo->commit();
        } catch (UserError $e) {
            $pdo->rollBack();
            fail($e->getMessage(), 409);
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        $o = fetch_orders('WHERE o.id = ?', [$oid], 1);
        out($o[0], 201);
    }

    case 'track': {
        $code = strtoupper(s($_GET['no'] ?? '', 30));
        if (!valid_code($code)) fail('Kode pesanan tidak ditemukan.', 404);
        $o = fetch_orders('WHERE o.order_number = ?', [$code], 1);
        if (!$o) fail('Kode pesanan tidak ditemukan.', 404);
        out($o[0]);
    }

    case 'mine': {
        need_post();
        $codes = [];
        foreach ((array)(input()['codes'] ?? []) as $c) {
            $c = strtoupper(s($c, 30));
            if (valid_code($c)) $codes[$c] = true;
        }
        $codes = array_slice(array_keys($codes), 0, 50);
        if (!$codes) out(['orders' => []]);
        $ph = implode(',', array_fill(0, count($codes), '?'));
        out(['orders' => fetch_orders("WHERE o.order_number IN ($ph)", $codes, 50)]);
    }

    /* ===== AKUN ADMIN ===== */
    case 'me': {
        start_session();
        $id = $_SESSION['admin_id'] ?? 0;
        if ($id) {
            $st = db()->prepare("SELECT username FROM users WHERE id = ? AND role = 'admin'");
            $st->execute([$id]);
            $u = $st->fetch();
            if ($u) out(['admin' => true, 'csrf' => $_SESSION['csrf'], 'user' => $u['username']]);
        }
        out(['admin' => false]);
    }

    case 'login': {
        need_post();
        start_session();
        $in = input();
        $un = strtolower(s($in['un'] ?? '', 30));
        $pw = (string)($in['pw'] ?? '');
        $ip = client_ip();
        $pdo = db();

        $st = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE username = ? AND ip_address = ? AND success = 0 AND created_at > (NOW() - INTERVAL 15 MINUTE)');
        $st->execute([$un, $ip]);
        $byUser = (int)$st->fetchColumn();
        $st = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND success = 0 AND created_at > (NOW() - INTERVAL 15 MINUTE)');
        $st->execute([$ip]);
        $byIp = (int)$st->fetchColumn();
        if ($byUser >= 5 || $byIp >= 20) fail('Terlalu banyak percobaan gagal. Coba lagi dalam 15 menit.', 429);

        $st = $pdo->prepare("SELECT id, username, password FROM users WHERE username = ? AND role = 'admin'");
        $st->execute([$un]);
        $u = $st->fetch();
        // hash palsu agar waktu respons sama baik user ada maupun tidak
        $hash = $u ? $u['password'] : '$2y$10$25ly8xs1IlNby2jlIP2hb./fWz4OthxG68OlrrPnlS/Q38NhyRS8uok';
        $ok = password_verify($pw, $hash) && $u;

        $pdo->prepare('INSERT INTO login_attempts (username, ip_address, success) VALUES (?,?,?)')->execute([$un, $ip, $ok ? 1 : 0]);
        $pdo->exec('DELETE FROM login_attempts WHERE created_at < (NOW() - INTERVAL 1 DAY)');

        if (!$ok) fail('Username atau kata sandi salah.', 401);

        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$u['id'];
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
        $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$u['id']]);
        out(['admin' => true, 'csrf' => $_SESSION['csrf'], 'user' => $u['username']]);
    }

    case 'logout': {
        need_post();
        start_session();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        out(['ok' => true]);
    }

    /* ===== ADMIN ===== */
    case 'admin/orders': {
        require_admin();
        out(['orders' => fetch_orders('', [], 500)]);
    }

    case 'admin/seen': {
        require_admin(true);
        $no = strtoupper(s(input()['no'] ?? '', 30));
        db()->prepare('UPDATE orders SET admin_seen = 1 WHERE order_number = ?')->execute([$no]);
        out(['ok' => true]);
    }

    case 'admin/status': {
        $adm = require_admin(true);
        $in = input();
        $no = strtoupper(s($in['no'] ?? '', 30));
        $new = s($in['s'] ?? '', 30);
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT id, status, fulfillment_method FROM orders WHERE order_number = ? FOR UPDATE');
            $st->execute([$no]);
            $o = $st->fetch();
            if (!$o) throw new UserError('Pesanan tidak ditemukan.');
            if (!in_array($new, NEXT_STATUS[$o['status']], true)) throw new UserError('Perubahan status tidak diizinkan dari status saat ini.');
            $oid = (int)$o['id'];

            if ($new === 'dibatalkan') {
                $it = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ? ORDER BY product_id');
                $it->execute([$oid]);
                $lock = $pdo->prepare('SELECT stock FROM products WHERE id = ? FOR UPDATE');
                $add = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
                foreach ($it->fetchAll() as $row) {
                    $lock->execute([$row['product_id']]);
                    $cur = (int)$lock->fetchColumn();
                    $add->execute([$row['quantity'], $row['product_id']]);
                    stock_log((int)$row['product_id'], $oid, (int)$adm['id'], 'kembali_batal', (int)$row['quantity'], $cur + (int)$row['quantity'], 'Pesanan ' . $no . ' dibatalkan');
                }
            }
            $extra = $new === 'selesai' ? ', completed_at = NOW()' : ($new === 'dibatalkan' ? ', cancelled_at = NOW()' : '');
            $pdo->prepare("UPDATE orders SET status = ?, admin_seen = 1 $extra WHERE id = ?")->execute([$new, $oid]);

            $text = [
                'diproses'   => 'Pesanan sedang disiapkan',
                'siap'       => $o['fulfillment_method'] === 'antar' ? 'Pesanan dalam pengiriman' : 'Pesanan siap diambil di toko',
                'selesai'    => 'Pesanan selesai',
                'dibatalkan' => 'Pesanan dibatalkan, stok dikembalikan',
            ][$new];
            $pdo->prepare('INSERT INTO order_tracking (order_id, note, created_by) VALUES (?,?,?)')->execute([$oid, $text, $adm['id']]);
            $pdo->commit();
        } catch (UserError $e) {
            $pdo->rollBack();
            fail($e->getMessage(), 409);
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        $res = fetch_orders('WHERE o.order_number = ?', [$no], 1);
        out($res[0]);
    }

    case 'admin/track': {
        $adm = require_admin(true);
        $in = input();
        $no = strtoupper(s($in['no'] ?? '', 30));
        $tx = s($in['tx'] ?? '', 255);
        $lc = s($in['lc'] ?? '', 255);
        if (mb_strlen($tx) < 3) fail('Isi info pelacakan minimal 3 huruf.');
        $st = db()->prepare('SELECT id, status FROM orders WHERE order_number = ?');
        $st->execute([$no]);
        $o = $st->fetch();
        if (!$o) fail('Pesanan tidak ditemukan.', 404);
        if (!NEXT_STATUS[$o['status']]) fail('Pesanan sudah final, pelacakan tidak bisa ditambah.', 409);
        db()->prepare('INSERT INTO order_tracking (order_id, note, location, created_by) VALUES (?,?,?,?)')
            ->execute([$o['id'], $tx, $lc === '' ? null : $lc, $adm['id']]);
        $res = fetch_orders('WHERE o.order_number = ?', [$no], 1);
        out($res[0]);
    }

    case 'admin/stock': {
        $adm = require_admin(true);
        $in = input();
        $id = (int)($in['id'] ?? 0);
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT id, stock, is_active FROM products WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
            $st->execute([$id]);
            $p = $st->fetch();
            if (!$p) throw new UserError('Produk tidak ditemukan.');
            $stock = (int)$p['stock'];
            $active = (bool)$p['is_active'];
            if (array_key_exists('stock', $in)) {
                $new = (int)$in['stock'];
                if ($new < 0 || $new > 1000000) throw new UserError('Stok harus antara 0 dan 1.000.000.');
                if ($new !== $stock) {
                    $pdo->prepare('UPDATE products SET stock = ? WHERE id = ?')->execute([$new, $id]);
                    stock_log($id, null, (int)$adm['id'], 'penyesuaian', $new - $stock, $new, 'Penyesuaian stok oleh admin');
                    $stock = $new;
                }
            }
            if (array_key_exists('active', $in)) {
                $active = (bool)$in['active'];
                $pdo->prepare('UPDATE products SET is_active = ? WHERE id = ?')->execute([$active ? 1 : 0, $id]);
            }
            $pdo->commit();
        } catch (UserError $e) {
            $pdo->rollBack();
            fail($e->getMessage(), 422);
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        out(['id' => $id, 'stock' => $stock, 'active' => $active]);
    }

    case 'admin/store': {
        require_admin(true);
        $in = input();
        $map = ['address' => 'store_address', 'phone' => 'store_phone', 'whatsapp' => 'store_whatsapp', 'hours' => 'opening_hours'];
        $st = db()->prepare('INSERT INTO settings (`key`, `value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)');
        foreach ($map as $field => $key) {
            if (array_key_exists($field, $in)) {
                $st->execute([$key, s($in[$field], 255)]);
            }
        }
        out(['store' => store_settings()]);
    }

    case 'admin/account': {
        $adm = require_admin(true);
        $in = input();
        $un  = strtolower(s($in['un'] ?? '', 30));
        $cur = (string)($in['cur'] ?? '');
        $nw  = (string)($in['nw'] ?? '');
        if (!preg_match('/^[a-z0-9._]{4,20}$/', $un)) fail('Username 4-20 karakter: huruf, angka, titik, atau garis bawah.');
        if ($nw !== '' && strlen($nw) < 8) fail('Kata sandi baru minimal 8 karakter.');
        $st = db()->prepare('SELECT password FROM users WHERE id = ?');
        $st->execute([$adm['id']]);
        if (!password_verify($cur, (string)$st->fetchColumn())) fail('Kata sandi saat ini salah.', 403);
        $st = db()->prepare('SELECT id FROM users WHERE username = ? AND id <> ?');
        $st->execute([$un, $adm['id']]);
        if ($st->fetch()) fail('Username sudah dipakai.', 409);
        if ($nw !== '') {
            db()->prepare('UPDATE users SET username = ?, password = ? WHERE id = ?')->execute([$un, password_hash($nw, PASSWORD_DEFAULT), $adm['id']]);
        } else {
            db()->prepare('UPDATE users SET username = ? WHERE id = ?')->execute([$un, $adm['id']]);
        }
        out(['user' => $un]);
    }

    case 'admin/report': {
        require_admin();
        $from = (string)($_GET['from'] ?? '');
        $to   = (string)($_GET['to'] ?? '');
        $re = '/^\d{4}-\d{2}-\d{2}$/';
        $w = "WHERE status = 'selesai'";
        $p = [];
        if ($from !== '') { if (!preg_match($re, $from)) fail('Tanggal awal tidak valid.'); $w .= ' AND DATE(completed_at) >= ?'; $p[] = $from; }
        if ($to !== '')   { if (!preg_match($re, $to))   fail('Tanggal akhir tidak valid.'); $w .= ' AND DATE(completed_at) <= ?'; $p[] = $to; }
        $st = db()->prepare("SELECT order_number, recipient_name, total_amount, UNIX_TIMESTAMP(completed_at) AS ts FROM orders $w ORDER BY completed_at DESC, id DESC LIMIT 1000");
        $st->execute($p);
        $rows = [];
        foreach ($st as $o) {
            $rows[] = ['no' => $o['order_number'], 'nama' => $o['recipient_name'], 'total' => money($o['total_amount']), 't' => iso($o['ts'])];
        }
        out(['rows' => $rows]);
    }

    default:
        fail('Endpoint tidak ditemukan.', 404);
    }
} catch (Throwable $e) {
    error_log('[toko-mba-wiji] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    fail($cfg['debug'] ? $e->getMessage() : 'Terjadi kesalahan pada server. Coba lagi nanti.', 500);
}
