<?php
require_once __DIR__ . '/../core/crud.php';

crud_handle([
    'table'  => 'organisasi',
    'pk'     => 'id_organisasi',
    'alias'  => 'o',
    'select' => 'SELECT o.*,
                   (SELECT COUNT(*) FROM anggota_organisasi a WHERE a.id_organisasi = o.id_organisasi AND a.status = \'aktif\') AS jumlah_anggota,
                   (SELECT COUNT(*) FROM kegiatan k WHERE k.id_organisasi = o.id_organisasi) AS jumlah_kegiatan
                 FROM organisasi o',
    'search' => ['o.nama_organisasi', 'o.singkatan', 'o.pembina'],
    'filters'=> ['jenis' => 'o.jenis'],
    'order'  => 'o.jenis, o.nama_organisasi',
    'write_admin_only' => true,
    'rules'  => [
        'nama_organisasi' => 'required|max:100',
        'singkatan'       => 'required|max:20',
        'jenis'           => 'required|in:BEM,DPM,HIMA,UKM',
        'pembina'         => 'max:100',
        'tahun_berdiri'   => 'int|min:1950',
        'deskripsi'       => '',
    ],
]);
