<?php
/**
 * Kegiatan organisasi.
 * Alur status: diajukan -> (admin) disetujui / ditolak -> berjalan -> selesai
 *   POST api/kegiatan.php?action=verifikasi&id=1  {status: disetujui|ditolak, catatan_admin}
 */
require_once __DIR__ . '/../core/crud.php';

// ----- Verifikasi oleh admin kemahasiswaan -----
if (($_GET['action'] ?? '') === 'verifikasi' && method() === 'POST') {
    require_admin();
    $id = $_GET['id'] ?? fail('Parameter id wajib');
    $k = find_row('kegiatan', 'id_kegiatan', $id);
    if ($k['status'] !== 'diajukan') fail('Hanya kegiatan berstatus "diajukan" yang bisa diverifikasi');
    $in = validate(body(), ['status' => 'required|in:disetujui,ditolak', 'catatan_admin' => 'max:255']);
    if ($in['status'] === 'ditolak' && empty($in['catatan_admin'])) fail('Alasan penolakan wajib diisi', 422, ['errors' => ['catatan_admin' => 'wajib diisi jika ditolak']]);
    db()->prepare('UPDATE kegiatan SET status = ?, catatan_admin = ? WHERE id_kegiatan = ?')
        ->execute([$in['status'], $in['catatan_admin'], $id]);
    json_out(['success' => true, 'message' => 'Kegiatan ' . $in['status']]);
}

$check = function (array $row) { require_org_access($row['id_organisasi']); };

crud_handle([
    'table'  => 'kegiatan',
    'pk'     => 'id_kegiatan',
    'alias'  => 'k',
    'select' => 'SELECT k.*, o.singkatan AS organisasi, o.nama_organisasi, kk.nama_kategori AS kategori,
                   m.nama AS ketua, u.nama AS pengaju,
                   (SELECT COUNT(*) FROM peserta_kegiatan p WHERE p.id_kegiatan = k.id_kegiatan) AS jumlah_peserta,
                   COALESCE((SELECT SUM(jumlah) FROM keuangan x WHERE x.id_kegiatan = k.id_kegiatan AND x.jenis = \'pemasukan\'), 0)   AS total_pemasukan,
                   COALESCE((SELECT SUM(jumlah) FROM keuangan x WHERE x.id_kegiatan = k.id_kegiatan AND x.jenis = \'pengeluaran\'), 0) AS total_pengeluaran
                 FROM kegiatan k
                 JOIN organisasi o         ON o.id_organisasi = k.id_organisasi
                 JOIN kategori_kegiatan kk ON kk.id_kategori  = k.id_kategori
                 LEFT JOIN mahasiswa m     ON m.id_mahasiswa  = k.id_ketua
                 LEFT JOIN users u         ON u.id_user       = k.dibuat_oleh',
    'search' => ['k.nama_kegiatan', 'k.lokasi', 'o.singkatan', 'kk.nama_kategori'],
    'filters'=> ['id_organisasi' => 'k.id_organisasi', 'status' => 'k.status', 'id_kategori' => 'k.id_kategori'],
    'order'  => 'k.tanggal_mulai DESC',
    'rules'  => [
        'id_organisasi'   => 'int',
        'id_kategori'     => 'required|int',
        'nama_kegiatan'   => 'required|max:150',
        'deskripsi'       => '',
        'lokasi'          => 'max:100',
        'tanggal_mulai'   => 'required|date',
        'tanggal_selesai' => 'required|date',
        'anggaran'        => 'required|num|min:0',
        'target_peserta'  => 'int|min:0',
        'status'          => 'in:diajukan,disetujui,ditolak,berjalan,selesai',
        'id_ketua'        => 'int',
    ],
    'before_save' => function (array $data, ?array $old) use ($check) {
        $u = current_user();
        if ($data['tanggal_selesai'] < $data['tanggal_mulai']) {
            fail('Tanggal selesai tidak boleh sebelum tanggal mulai', 422, ['errors' => ['tanggal_selesai' => 'harus setelah tanggal mulai']]);
        }
        if ($data['target_peserta'] === null) $data['target_peserta'] = 0;

        if ($u['role'] === 'pengurus') {
            // Pengurus hanya untuk organisasinya sendiri
            $data['id_organisasi'] = (int)$u['id_organisasi'];
            if ($old) {
                $check($old);
                // Pengurus tidak boleh menyetujui/menolak sendiri
                $allowed = match ($old['status']) {
                    'disetujui' => ['disetujui', 'berjalan', 'selesai'],
                    'berjalan'  => ['berjalan', 'selesai'],
                    'selesai'   => ['selesai'],
                    default     => [$old['status']],
                };
                $data['status'] = $data['status'] ?? $old['status'];
                if (!in_array($data['status'], $allowed, true)) {
                    fail('Status "' . $data['status'] . '" tidak bisa dipilih. Kegiatan harus disetujui admin terlebih dahulu.', 403);
                }
                // Jika kegiatan yang ditolak direvisi, ajukan ulang
                if ($old['status'] === 'ditolak') { $data['status'] = 'diajukan'; $data['catatan_admin'] = null; }
            } else {
                $data['status'] = 'diajukan';
            }
        } else {
            if (empty($data['id_organisasi'])) fail('Organisasi wajib dipilih', 422, ['errors' => ['id_organisasi' => 'wajib diisi']]);
            $data['status'] = $data['status'] ?? ($old['status'] ?? 'disetujui');
        }
        if (!$old) $data['dibuat_oleh'] = (int)$u['id_user'];
        return $data;
    },
    'before_delete' => function (array $row) use ($check) {
        $check($row);
        if (!is_admin() && !in_array($row['status'], ['diajukan', 'ditolak'], true)) {
            fail('Kegiatan yang sudah disetujui hanya bisa dihapus oleh admin', 403);
        }
    },
]);
