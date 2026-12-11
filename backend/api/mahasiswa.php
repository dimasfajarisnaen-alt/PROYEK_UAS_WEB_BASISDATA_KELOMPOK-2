<?php
require_once __DIR__ . '/../core/crud.php';

crud_handle([
    'table'  => 'mahasiswa',
    'pk'     => 'id_mahasiswa',
    'alias'  => 'm',
    'select' => 'SELECT m.* FROM mahasiswa m',
    'search' => ['m.nim', 'm.nama', 'm.prodi'],
    'filters'=> ['prodi' => 'm.prodi', 'angkatan' => 'm.angkatan'],
    'order'  => 'm.nama',
    'delete_admin_only' => true,
    'rules'  => [
        'nim'           => 'required|max:15',
        'nama'          => 'required|max:100',
        'prodi'         => 'required|max:60',
        'angkatan'      => 'required|int|min:2000',
        'jenis_kelamin' => 'required|in:L,P',
        'email'         => 'email|max:100',
        'no_hp'         => 'max:20',
    ],
]);
