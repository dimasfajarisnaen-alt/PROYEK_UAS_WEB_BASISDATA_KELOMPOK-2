<?php
require_once __DIR__ . '/../core/crud.php';

$check = function (array $row) { require_kegiatan_access($row['id_kegiatan']); };

crud_handle([
    'table'  => 'keuangan',
    'pk'     => 'id_keuangan',
    'alias'  => 'u',
    'select' => 'SELECT u.*, k.nama_kegiatan, o.singkatan AS organisasi
                 FROM keuangan u
                 JOIN kegiatan k   ON k.id_kegiatan   = u.id_kegiatan
                 JOIN organisasi o ON o.id_organisasi = k.id_organisasi',
    'search' => ['u.keterangan', 'k.nama_kegiatan'],
    'filters'=> ['id_kegiatan' => 'u.id_kegiatan', 'jenis' => 'u.jenis'],
    'order'  => 'u.tanggal, u.id_keuangan',
    'rules'  => [
        'id_kegiatan' => 'required|int',
        'jenis'       => 'required|in:pemasukan,pengeluaran',
        'keterangan'  => 'required|max:150',
        'jumlah'      => 'required|num|min:0',
        'tanggal'     => 'required|date',
    ],
    'before_save' => function (array $data, ?array $old) use ($check) {
        if ($old) $check($old);
        $check($data);
        return $data;
    },
    'before_delete' => $check,
]);
