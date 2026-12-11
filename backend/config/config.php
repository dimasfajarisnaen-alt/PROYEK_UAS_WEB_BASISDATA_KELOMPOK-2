<?php
/**
 * Konfigurasi aplikasi SIORMAWA.
 * Untuk Laragon: biarkan default (user root, password kosong).
 * Untuk hosting: ganti host, nama database, user dan password sesuai panel hosting.
 */
return [
    'db' => [
        'driver'   => getenv('DB_DRIVER') ?: 'mysql',     // mysql | sqlite (sqlite hanya untuk pengujian)
        'host'     => getenv('DB_HOST')   ?: '127.0.0.1',
        'port'     => getenv('DB_PORT')   ?: '3306',
        'database' => getenv('DB_NAME')   ?: 'db_ormawa',
        'username' => getenv('DB_USER')   ?: 'root',
        'password' => getenv('DB_PASS')   ?: '',
        'sqlite_path' => getenv('DB_SQLITE') ?: __DIR__ . '/../../database/test.sqlite',
    ],

    // Link "embed" laporan Google Data Studio / Looker Studio.
    // Cara dapat: buka laporan di Looker Studio > File > Embed report > salin URL embed.
    // Kosongkan jika belum dibuat; dashboard akan menampilkan petunjuk.
    'datastudio_embed_url' => '',

    'app_name' => 'SIORMAWA',
];
