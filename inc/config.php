<?php
// ===== PENGATURAN =====
// GANTI password admin di bawah sebelum web di-upload!
// (Lebih aman: isi ADMIN_PASSWORD_HASH dengan hasil  echo password_hash('passwordmu', PASSWORD_DEFAULT);
//  lalu kosongkan ADMIN_PASSWORD.)
const ADMIN_PASSWORD      = 'azalea505_@';
const ADMIN_PASSWORD_HASH = '';

const TZ        = 'Asia/Jakarta';              // zona waktu yang dipakai untuk menentukan "hari ini"
const DATA_FILE = __DIR__ . '/../data/ucapan.json';
