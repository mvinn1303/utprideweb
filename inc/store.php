<?php
require_once __DIR__ . '/config.php';
date_default_timezone_set(TZ);

/** Baca semua ucapan dari data/ucapan.json */
function ucapan_load(): array {
    if (!is_file(DATA_FILE)) return [];
    $j = json_decode((string) file_get_contents(DATA_FILE), true);
    return is_array($j) ? array_values($j) : [];
}

/** Simpan ucapan (tulis ke file sementara lalu ganti, supaya aman) */
function ucapan_save(array $data): bool {
    $json = json_encode(array_values($data), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    $tmp  = DATA_FILE . '.tmp';
    if (file_put_contents($tmp, $json, LOCK_EX) === false) return false;
    return rename($tmp, DATA_FILE);
}

/**
 * Apakah ucapan $u berlaku pada $today?
 * Mengembalikan tahun periodenya (untuk penanda "sudah dilihat"), atau null jika tidak berlaku.
 * 'ulang' = true  -> berulang tiap tahun (hanya bulan & tanggal yang dipakai)
 */
function ucapan_aktif(array $u, DateTimeImmutable $today): ?int {
    $tz = $today->getTimezone();
    try {
        $mulai  = new DateTimeImmutable($u['mulai'], $tz);
        $sampai = new DateTimeImmutable(!empty($u['sampai']) ? $u['sampai'] : $u['mulai'], $tz);
    } catch (Exception $e) { return null; }

    if (empty($u['ulang'])) {
        return ($today >= $mulai && $today <= $sampai) ? (int) $mulai->format('Y') : null;
    }
    $y = (int) $today->format('Y');
    foreach ([$y - 1, $y] as $yr) {            // dua tahun supaya rentang lintas tahun baru tetap terbaca
        $a = new DateTimeImmutable(sprintf('%04d-%s', $yr, $mulai->format('m-d')), $tz);
        $b = new DateTimeImmutable(sprintf('%04d-%s', $yr, $sampai->format('m-d')), $tz);
        if ($b < $a) $b = $b->modify('+1 year');
        if ($today >= $a && $today <= $b) return $yr;
    }
    return null;
}
