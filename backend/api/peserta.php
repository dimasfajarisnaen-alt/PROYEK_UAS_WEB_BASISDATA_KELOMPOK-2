<?php
require_once __DIR__ . '/../core/crud.php';

$check = function (array $row) { require_kegiatan_access($row['id_kegiatan']); };

crud_handle([
    'table'  => 'peserta_kegiatan',
    'pk'     => 'id_peserta',
    'alias'  => 'p',
    'select' => 'SELECT p.*, m.nim, m.nama, m.prodi, k.nama_kegiatan
                 FROM peserta_kegiatan p
                 JOIN mahasiswa m ON m.id_mahasiswa = p.id_mahasiswa
                 JOIN kegiatan k  ON k.id_kegiatan  = p.id_kegiatan',
    'search' => ['m.nama', 'm.nim'],
    'filters'=> ['id_kegiatan' => 'p.id_kegiatan', 'peran' => 'p.peran', 'kehadiran' => 'p.kehadiran'],
    'order'  => 'p.peran, m.nama',
    'rules'  => [
        'id_kegiatan'  => 'required|int',
        'id_mahasiswa' => 'required|int',
        'peran'        => 'required|in:panitia,peserta',
        'kehadiran'    => 'required|in:hadir,tidak hadir,belum',
    ],
    'before_save' => function (array $data, ?array $old) use ($check) {
        if ($old) $check($old);
        $k = require_kegiatan_access($data['id_kegiatan']);
        if (in_array($k['status'], ['diajukan', 'ditolak'], true)) {
            fail('Peserta hanya bisa ditambahkan setelah kegiatan disetujui', 422);
        }
        return $data;
    },
    'before_delete' => $check,
]);
