<?php
require __DIR__ . '/../inc/store.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();

function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function flash(string $type, string $msg): void { $_SESSION['flash'] = [$type, $msg]; }
function back(string $q = ''): never { header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?') . $q); exit; }
function valid_date(string $s): bool { $d = DateTime::createFromFormat('Y-m-d', $s); return $d && $d->format('Y-m-d') === $s; }

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf'];
$login = !empty($_SESSION['ok']);

// ---------- AKSI (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';

    if ($act === 'login') {
        $pw = (string) ($_POST['password'] ?? '');
        $ok = ADMIN_PASSWORD_HASH !== '' ? password_verify($pw, ADMIN_PASSWORD_HASH)
                                         : hash_equals(ADMIN_PASSWORD, $pw);
        if ($ok) { session_regenerate_id(true); $_SESSION['ok'] = true; $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
        else { sleep(1); flash('err', 'Password salah.'); }
        back();
    }

    if (!$login || !hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) { http_response_code(403); exit('Sesi tidak valid. Muat ulang halaman.'); }

    if ($act === 'logout') { $_SESSION = []; session_destroy(); back(); }

    if ($act === 'delete') {
        $list = array_filter(ucapan_load(), fn($u) => $u['id'] !== ($_POST['id'] ?? ''));
        ucapan_save($list) ? flash('ok', 'Ucapan dihapus.') : flash('err', 'Gagal menyimpan. Cek izin tulis folder data/.');
        back();
    }

    if ($act === 'save') {
        $id     = trim((string) ($_POST['id'] ?? ''));
        $mulai  = trim((string) ($_POST['mulai'] ?? ''));
        $sampai = trim((string) ($_POST['sampai'] ?? ''));
        $judul  = trim((string) ($_POST['judul'] ?? ''));
        $pesan  = trim((string) ($_POST['pesan'] ?? ''));
        $emoji  = trim((string) ($_POST['emoji'] ?? ''));
        $tombol = trim((string) ($_POST['tombol'] ?? ''));
        $ulang  = !empty($_POST['ulang']);

        $err = '';
        if (!valid_date($mulai)) $err = 'Tanggal tidak valid.';
        elseif ($sampai !== '' && !valid_date($sampai)) $err = 'Tanggal "sampai" tidak valid.';
        elseif ($sampai !== '' && $sampai < $mulai && !$ulang) $err = 'Tanggal "sampai" tidak boleh sebelum tanggal mulai.';
        elseif ($judul === '' || mb_strlen($judul) > 80) $err = 'Judul wajib diisi (maks. 80 karakter).';
        elseif ($pesan === '' || mb_strlen($pesan) > 400) $err = 'Deskripsi wajib diisi (maks. 400 karakter).';
        elseif (mb_strlen($emoji) > 8) $err = 'Emoji terlalu panjang.';
        elseif (mb_strlen($tombol) > 40) $err = 'Teks tombol maks. 40 karakter.';

        if ($err) { flash('err', $err); back($id ? '?edit=' . urlencode($id) : ''); }

        $list = ucapan_load();
        $item = ['id' => $id ?: bin2hex(random_bytes(4)), 'mulai' => $mulai, 'sampai' => $sampai, 'ulang' => $ulang,
                 'emoji' => $emoji, 'judul' => $judul, 'pesan' => $pesan, 'tombol' => $tombol, 'diubah' => (string) time()];
        $found = false;
        foreach ($list as $i => $u) if ($u['id'] === $item['id']) { $list[$i] = $item; $found = true; }
        if (!$found) $list[] = $item;
        ucapan_save($list) ? flash('ok', $found ? 'Perubahan disimpan.' : 'Ucapan ditambahkan.') : flash('err', 'Gagal menyimpan. Cek izin tulis folder data/.');
        back();
    }
    back();
}

// ---------- TAMPILAN ----------
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
$list  = $login ? ucapan_load() : [];
usort($list, fn($a, $b) => strcmp(substr($a['mulai'], 5), substr($b['mulai'], 5)));
$today = new DateTimeImmutable('today', new DateTimeZone(TZ));
$edit  = null;
if ($login && isset($_GET['edit'])) foreach ($list as $u) if ($u['id'] === $_GET['edit']) $edit = $u;
$v = $edit ?: ['id' => '', 'mulai' => '', 'sampai' => '', 'ulang' => true, 'emoji' => '', 'judul' => '', 'pesan' => '', 'tombol' => ''];
$bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
function tgl(string $s): string { global $bulan; [$y, $m, $d] = explode('-', $s); return (int) $d . ' ' . $bulan[(int) $m] . ' ' . $y; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Admin Ucapan — UT PRIDE</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700;800&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
<style>
  :root{--blue:#1E5FE8;--pink:#D936C4;--navy:#041537;--ink:#17243B;--muted:#5B6A82;--soft:#F4F8FF;--line:#E5ECF6}
  *{box-sizing:border-box}body{margin:0;font-family:"DM Sans",sans-serif;color:var(--ink);background:var(--soft);line-height:1.55}
  h1,h2{font-family:"Plus Jakarta Sans",sans-serif;letter-spacing:-.6px;color:var(--navy);margin:0}
  .top{height:6px;background:linear-gradient(90deg,var(--blue) 0 48%,var(--pink) 48% 76%,#9DB7FF 76%)}
  .wrap{width:min(1000px,calc(100% - 32px));margin:28px auto 60px}
  header.bar{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:22px;flex-wrap:wrap}
  .card{background:#fff;border:1px solid var(--line);border-radius:20px;padding:24px;box-shadow:0 8px 28px #173D7710;margin-bottom:22px}
  label{display:block;font-weight:700;font-size:13px;margin:14px 0 6px}label small{font-weight:500;color:var(--muted)}
  input[type=text],input[type=date],input[type=password],textarea{width:100%;padding:12px 14px;border:1px solid #D7E4F8;border-radius:12px;font:inherit;background:#fff}
  input:focus,textarea:focus{outline:3px solid #9DB7FF88;border-color:var(--blue)}
  textarea{min-height:96px;resize:vertical}
  .row{display:grid;grid-template-columns:1fr 1fr;gap:14px}.row3{display:grid;grid-template-columns:110px 1fr;gap:14px}
  .chk{display:flex;gap:10px;align-items:flex-start;font-weight:500;margin-top:16px}.chk input{margin-top:4px;width:18px;height:18px}
  .btn{display:inline-flex;align-items:center;gap:8px;border:0;border-radius:12px;padding:12px 20px;background:var(--blue);color:#fff;font:800 14px "DM Sans";cursor:pointer;text-decoration:none}
  .btn:hover{background:#1649B8}.btn.o{background:#fff;color:var(--blue);border:1px solid #D7E4F8}.btn.o:hover{background:#EDF4FF}
  .btn.d{background:#fff;color:#c0262d;border:1px solid #f1c7ca}.btn.d:hover{background:#fdecec}.btn.s{padding:8px 13px;font-size:12px}
  .flash{padding:13px 16px;border-radius:12px;margin-bottom:18px;font-weight:700;font-size:14px}
  .flash.ok{background:#EAF8F0;color:#176a3b}.flash.err{background:#fdecec;color:#a11d24}
  table{width:100%;border-collapse:collapse}th{text-align:left;font-size:12px;color:var(--muted);padding:0 10px 10px}td{padding:13px 10px;border-top:1px solid var(--line);vertical-align:top;font-size:14px}
  .em{font-size:26px}.tag{display:inline-block;font-size:11px;font-weight:800;padding:3px 9px;border-radius:99px;background:#E7F0FF;color:var(--blue);margin-top:4px}
  .tag.on{background:#EAF8F0;color:#176a3b}.acts{display:flex;gap:6px;flex-wrap:wrap}.acts form{margin:0}
  .login{max-width:400px;margin:12vh auto}.muted{color:var(--muted);font-size:13px}
  @media(max-width:700px){.row,.row3{grid-template-columns:1fr}table,tbody,tr,td{display:block}th,thead{display:none}tr{padding:12px 0;border-top:1px solid var(--line)}td{border:0;padding:4px 0}}
</style>
</head>
<body>
<div class="top"></div>
<div class="wrap">
<?php if (!$login): ?>
  <div class="card login">
    <h1>Admin UT PRIDE</h1>
    <p class="muted">Masuk untuk mengatur pop up ucapan.</p>
    <?php if ($flash): ?><div class="flash <?= e($flash[0]) ?>"><?= e($flash[1]) ?></div><?php endif; ?>
    <form method="post">
      <input type="hidden" name="act" value="login">
      <label for="pw">Password</label>
      <input id="pw" type="password" name="password" required autofocus autocomplete="current-password">
      <p><button class="btn" type="submit">Masuk</button></p>
    </form>
  </div>
<?php else: ?>
  <header class="bar">
    <div><h1>Pop up ucapan</h1><div class="muted">Hari ini: <?= e(tgl($today->format('Y-m-d'))) ?> · zona waktu <?= e(TZ) ?></div></div>
    <div class="acts">
      <a class="btn o" href="../index.html" target="_blank" rel="noopener">Lihat web ↗</a>
      <form method="post"><input type="hidden" name="act" value="logout"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><button class="btn o" type="submit">Keluar</button></form>
    </div>
  </header>

  <?php if ($flash): ?><div class="flash <?= e($flash[0]) ?>"><?= e($flash[1]) ?></div><?php endif; ?>

  <div class="card">
    <h2><?= $edit ? 'Ubah ucapan' : 'Tambah ucapan' ?></h2>
    <form method="post">
      <input type="hidden" name="act" value="save">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="id" value="<?= e($v['id']) ?>">
      <div class="row">
        <div><label for="mulai">Tanggal</label><input id="mulai" type="date" name="mulai" value="<?= e($v['mulai']) ?>" required></div>
        <div><label for="sampai">Sampai tanggal <small>(opsional, kalau tampil beberapa hari)</small></label><input id="sampai" type="date" name="sampai" value="<?= e($v['sampai']) ?>"></div>
      </div>
      <label class="chk"><input type="checkbox" name="ulang" value="1" <?= $v['ulang'] ? 'checked' : '' ?>><span>Ulangi setiap tahun <span class="muted">(cocok untuk Hari Ibu, 17 Agustus, dll. Matikan untuk hari raya yang tanggalnya berubah tiap tahun.)</span></span></label>
      <div class="row3">
        <div><label for="emoji">Emoji</label><input id="emoji" type="text" name="emoji" value="<?= e($v['emoji']) ?>" placeholder="💐" maxlength="8"></div>
        <div><label for="judul">Judul</label><input id="judul" type="text" name="judul" value="<?= e($v['judul']) ?>" placeholder="Selamat Hari Ibu!" maxlength="80" required></div>
      </div>
      <label for="pesan">Deskripsi / isi ucapan</label>
      <textarea id="pesan" name="pesan" maxlength="400" required placeholder="Tulis ucapan di sini..."><?= e($v['pesan']) ?></textarea>
      <label for="tombol">Teks tombol <small>(opsional, bawaan "Terima kasih")</small></label>
      <input id="tombol" type="text" name="tombol" value="<?= e($v['tombol']) ?>" maxlength="40" placeholder="Aamiin, terima kasih">
      <p style="margin-top:20px;display:flex;gap:10px;flex-wrap:wrap">
        <button class="btn" type="submit"><?= $edit ? 'Simpan perubahan' : 'Tambah ucapan' ?></button>
        <?php if ($edit): ?><a class="btn o" href="./">Batal</a><?php endif; ?>
      </p>
    </form>
  </div>

  <div class="card">
    <h2 style="margin-bottom:14px">Daftar ucapan (<?= count($list) ?>)</h2>
    <?php if (!$list): ?><p class="muted">Belum ada ucapan.</p><?php else: ?>
    <table>
      <thead><tr><th></th><th>Ucapan</th><th>Tanggal</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($list as $u): $on = ucapan_aktif($u, $today) !== null; ?>
        <tr>
          <td class="em"><?= e($u['emoji'] ?: '🎉') ?></td>
          <td><strong><?= e($u['judul']) ?></strong><br><span class="muted"><?= e(mb_strimwidth($u['pesan'], 0, 90, '…')) ?></span></td>
          <td><?= e(tgl($u['mulai'])) ?><?= $u['sampai'] ? ' – ' . e(tgl($u['sampai'])) : '' ?><br>
            <span class="tag"><?= $u['ulang'] ? 'Tiap tahun' : 'Sekali' ?></span>
            <?php if ($on): ?><span class="tag on">Aktif hari ini</span><?php endif; ?></td>
          <td><div class="acts">
            <a class="btn o s" href="../index.html?popup=<?= e(urlencode($u['id'])) ?>" target="_blank" rel="noopener">Pratinjau</a>
            <a class="btn o s" href="?edit=<?= e(urlencode($u['id'])) ?>">Ubah</a>
            <form method="post" onsubmit="return confirm('Hapus ucapan ini?')"><input type="hidden" name="act" value="delete"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id" value="<?= e($u['id']) ?>"><button class="btn d s" type="submit">Hapus</button></form>
          </div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
<?php endif; ?>
</div>
</body>
</html>
