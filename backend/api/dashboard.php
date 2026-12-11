<?php
/**
 * Data statistik untuk dashboard & grafik.
 *   GET api/dashboard.php?tahun=2026&id_organisasi=3
 */
require_once __DIR__ . '/../core/bootstrap.php';
require_login();

$tahun = (int)($_GET['tahun'] ?? date('Y'));
$org   = $_GET['id_organisasi'] ?? '';

$yearExpr = is_sqlite() ? "CAST(strftime('%Y', k.tanggal_mulai) AS INTEGER)" : 'YEAR(k.tanggal_mulai)';
$w = "$yearExpr = ?";
$p = [$tahun];
if ($org !== '') { $w .= ' AND k.id_organisasi = ?'; $p[] = (int)$org; }

function q(string $sql, array $params = []): array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}
function one(string $sql, array $params = [])
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchColumn();
}

$ringkasan = [
    'organisasi'      => (int)one('SELECT COUNT(*) FROM organisasi'),
    'mahasiswa'       => (int)one('SELECT COUNT(*) FROM mahasiswa'),
    'kegiatan'        => (int)one("SELECT COUNT(*) FROM kegiatan k WHERE $w", $p),
    'selesai'         => (int)one("SELECT COUNT(*) FROM kegiatan k WHERE $w AND k.status = 'selesai'", $p),
    'menunggu'        => (int)one("SELECT COUNT(*) FROM kegiatan k WHERE $w AND k.status = 'diajukan'", $p),
    'anggaran'        => (float)one("SELECT COALESCE(SUM(k.anggaran),0) FROM kegiatan k WHERE $w AND k.status <> 'ditolak'", $p),
    'pemasukan'       => (float)one("SELECT COALESCE(SUM(u.jumlah),0) FROM keuangan u JOIN kegiatan k ON k.id_kegiatan=u.id_kegiatan WHERE $w AND u.jenis='pemasukan'", $p),
    'pengeluaran'     => (float)one("SELECT COALESCE(SUM(u.jumlah),0) FROM keuangan u JOIN kegiatan k ON k.id_kegiatan=u.id_kegiatan WHERE $w AND u.jenis='pengeluaran'", $p),
    'peserta'         => (int)one("SELECT COUNT(*) FROM peserta_kegiatan pk JOIN kegiatan k ON k.id_kegiatan=pk.id_kegiatan WHERE $w", $p),
];

$bulan = q('SELECT ' . sql_month('k.tanggal_mulai') . " AS bulan, COUNT(*) AS total FROM kegiatan k WHERE $w GROUP BY bulan ORDER BY bulan", $p);
$perBulan = array_fill(1, 12, 0);
foreach ($bulan as $b) $perBulan[(int)substr($b['bulan'], 5, 2)] = (int)$b['total'];

$keu = q('SELECT ' . sql_month('k.tanggal_mulai') . " AS bulan, u.jenis, SUM(u.jumlah) AS total
          FROM keuangan u JOIN kegiatan k ON k.id_kegiatan = u.id_kegiatan
          WHERE $w GROUP BY bulan, u.jenis ORDER BY bulan", $p);
$keuBulan = ['pemasukan' => array_fill(1, 12, 0), 'pengeluaran' => array_fill(1, 12, 0)];
foreach ($keu as $r) $keuBulan[$r['jenis']][(int)substr($r['bulan'], 5, 2)] = (float)$r['total'];

json_out([
    'success' => true,
    'data' => [
        'tahun'      => $tahun,
        'ringkasan'  => $ringkasan,
        'per_bulan'  => array_values($perBulan),
        'keuangan_bulanan' => ['pemasukan' => array_values($keuBulan['pemasukan']), 'pengeluaran' => array_values($keuBulan['pengeluaran'])],
        'per_status' => q("SELECT k.status AS label, COUNT(*) AS total FROM kegiatan k WHERE $w GROUP BY k.status", $p),
        'per_organisasi' => q("SELECT o.singkatan AS label, COUNT(k.id_kegiatan) AS total
                               FROM organisasi o LEFT JOIN kegiatan k ON k.id_organisasi = o.id_organisasi AND $w
                               GROUP BY o.id_organisasi, o.singkatan ORDER BY total DESC", $p),
        'per_kategori' => q("SELECT kk.nama_kategori AS label, COUNT(*) AS total
                             FROM kegiatan k JOIN kategori_kegiatan kk ON kk.id_kategori = k.id_kategori
                             WHERE $w GROUP BY kk.id_kategori, kk.nama_kategori ORDER BY total DESC", $p),
        'kehadiran' => q("SELECT o.singkatan AS label,
                            SUM(CASE WHEN pk.kehadiran = 'hadir' THEN 1 ELSE 0 END) AS hadir,
                            SUM(CASE WHEN pk.kehadiran = 'tidak hadir' THEN 1 ELSE 0 END) AS tidak_hadir
                          FROM peserta_kegiatan pk
                          JOIN kegiatan k   ON k.id_kegiatan = pk.id_kegiatan
                          JOIN organisasi o ON o.id_organisasi = k.id_organisasi
                          WHERE $w AND k.status = 'selesai'
                          GROUP BY o.id_organisasi, o.singkatan ORDER BY o.singkatan", $p),
        'akan_datang' => q("SELECT k.id_kegiatan, k.nama_kegiatan, k.tanggal_mulai, k.lokasi, k.status, o.singkatan AS organisasi
                            FROM kegiatan k JOIN organisasi o ON o.id_organisasi = k.id_organisasi
                            WHERE k.tanggal_mulai >= ? AND k.status IN ('disetujui','diajukan','berjalan')
                            ORDER BY k.tanggal_mulai LIMIT 5", [date('Y-m-d')]),
        'datastudio_embed_url' => $GLOBALS['CONFIG']['datastudio_embed_url'],
    ],
]);
