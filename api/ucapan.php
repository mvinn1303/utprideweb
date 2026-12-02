<?php
// Dipanggil oleh index.html untuk menanyakan: "hari ini ada ucapan?"
require __DIR__ . '/../inc/store.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$today = new DateTimeImmutable('today', new DateTimeZone(TZ));
$list  = ucapan_load();
$hit = null; $tahun = (int) $today->format('Y');

if (isset($_GET['preview'])) {                      // mode tes: ?preview=ID, abaikan tanggal
    foreach ($list as $u) if (($u['id'] ?? '') === $_GET['preview']) { $hit = $u; break; }
} else {
    foreach ($list as $u) {
        $yr = ucapan_aktif($u, $today);
        if ($yr !== null) { $hit = $u; $tahun = $yr; break; }
    }
}

if (!$hit) { echo json_encode(['ucapan' => null]); exit; }

echo json_encode([
    'tahun'  => $tahun,
    'ucapan' => [
        'id'     => $hit['id'],
        'rev'    => $hit['diubah'] ?? '',
        'emoji'  => $hit['emoji'] ?: '🎉',
        'judul'  => $hit['judul'],
        'pesan'  => $hit['pesan'],
        'tombol' => $hit['tombol'] ?: 'Terima kasih',
    ],
], JSON_UNESCAPED_UNICODE);
