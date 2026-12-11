<?php
require_once __DIR__ . '/../core/crud.php';

$check = function (array $row) { require_org_access($row['id_organisasi']); };

crud_handle([
    'table'  => 'anggota_organisasi',
    'pk'     => 'id_anggota',
    'alias'  => 'a',
    'select' => 'SELECT a.*, m.nim, m.nama, m.prodi, o.singkatan AS organisasi
                 FROM anggota_organisasi a
                 JOIN mahasiswa m  ON m.id_mahasiswa  = a.id_mahasiswa
                 JOIN organisasi o ON o.id_organisasi = a.id_organisasi',
    'search' => ['m.nama', 'm.nim', 'a.jabatan', 'o.singkatan'],
    'filters'=> ['id_organisasi' => 'a.id_organisasi', 'status' => 'a.status', 'periode' => 'a.periode'],
    'order'  => "o.singkatan, CASE a.jabatan WHEN 'Ketua' THEN 1 WHEN 'Wakil Ketua' THEN 2 WHEN 'Sekretaris' THEN 3 WHEN 'Bendahara' THEN 4 ELSE 5 END, m.nama",
    'rules'  => [
        'id_organisasi' => 'required|int',
        'id_mahasiswa'  => 'required|int',
        'jabatan'       => 'required|max:50',
        'periode'       => 'required|max:9',
        'status'        => 'required|in:aktif,nonaktif',
    ],
    'before_save' => function (array $data, ?array $old) use ($check) {
        if ($old) $check($old);
        $check($data);
        return $data;
    },
    'before_delete' => $check,
]);
