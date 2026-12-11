<?php
require_once __DIR__ . '/../core/crud.php';

crud_handle([
    'table'  => 'kategori_kegiatan',
    'pk'     => 'id_kategori',
    'alias'  => 'kk',
    'select' => 'SELECT kk.*, (SELECT COUNT(*) FROM kegiatan k WHERE k.id_kategori = kk.id_kategori) AS jumlah_kegiatan
                 FROM kategori_kegiatan kk',
    'search' => ['kk.nama_kategori'],
    'order'  => 'kk.nama_kategori',
    'write_admin_only' => true,
    'rules'  => ['nama_kategori' => 'required|max:50'],
]);
