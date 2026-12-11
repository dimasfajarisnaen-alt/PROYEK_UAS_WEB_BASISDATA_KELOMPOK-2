<?php
/**
 * Export data ke CSV — dipakai sebagai sumber data Google Data Studio (Looker Studio)
 * melalui Google Sheets atau upload file CSV.
 *   GET api/export.php?data=kegiatan | keuangan | peserta
 */
require_once __DIR__ . '/../core/bootstrap.php';
require_login();

$jenis = $_GET['data'] ?? 'kegiatan';
$queries = [
    'kegiatan' => 'SELECT * FROM v_rekap_kegiatan ORDER BY tanggal_mulai',
    'keuangan' => 'SELECT u.id_keuangan, u.tanggal, u.jenis, u.keterangan, u.jumlah,
                          k.nama_kegiatan, o.singkatan AS organisasi, kk.nama_kategori AS kategori
                   FROM keuangan u
                   JOIN kegiatan k ON k.id_kegiatan = u.id_kegiatan
                   JOIN organisasi o ON o.id_organisasi = k.id_organisasi
                   JOIN kategori_kegiatan kk ON kk.id_kategori = k.id_kategori
                   ORDER BY u.tanggal',
    'peserta'  => 'SELECT p.id_peserta, k.nama_kegiatan, k.tanggal_mulai, o.singkatan AS organisasi,
                          m.nim, m.nama, m.prodi, m.angkatan, m.jenis_kelamin, p.peran, p.kehadiran
                   FROM peserta_kegiatan p
                   JOIN kegiatan k ON k.id_kegiatan = p.id_kegiatan
                   JOIN organisasi o ON o.id_organisasi = k.id_organisasi
                   JOIN mahasiswa m ON m.id_mahasiswa = p.id_mahasiswa
                   ORDER BY k.tanggal_mulai, m.nama',
];
if (!isset($queries[$jenis])) fail('Jenis data tidak dikenal');

$rows = db()->query($queries[$jenis])->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="ormawa_' . $jenis . '_' . date('Ymd') . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM agar terbaca benar di Excel
if ($rows) fputcsv($out, array_keys($rows[0]));
foreach ($rows as $r) fputcsv($out, $r);
fclose($out);
