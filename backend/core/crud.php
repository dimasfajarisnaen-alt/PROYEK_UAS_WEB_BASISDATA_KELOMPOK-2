<?php
/**
 * Handler CRUD generik (Create, Read, Update, Delete) berbasis REST.
 *
 *   GET    api/xxx.php            -> daftar data (mendukung ?q= pencarian & filter)
 *   GET    api/xxx.php?id=1       -> detail satu data
 *   POST   api/xxx.php            -> tambah data
 *   PUT    api/xxx.php?id=1       -> ubah data
 *   DELETE api/xxx.php?id=1       -> hapus data
 *
 * Setiap file api/ cukup mendefinisikan konfigurasi tabelnya lalu memanggil crud_handle().
 */
require_once __DIR__ . '/bootstrap.php';

function crud_handle(array $cfg): void
{
    $table = $cfg['table'];
    $pk    = $cfg['pk'];
    $alias = $cfg['alias'] ?? $table;
    $id    = $_GET['id'] ?? null;
    $m     = method();

    // ---------- READ ----------
    if ($m === 'GET') {
        require_login();
        $where = [];
        $params = [];
        if ($id !== null) {
            $where[] = "$alias.$pk = ?";
            $params[] = $id;
        }
        foreach (($cfg['filters'] ?? []) as $param => $col) {
            if (isset($_GET[$param]) && $_GET[$param] !== '') {
                $where[] = "$col = ?";
                $params[] = $_GET[$param];
            }
        }
        if (!empty($_GET['q']) && !empty($cfg['search'])) {
            $like = [];
            foreach ($cfg['search'] as $col) {
                $like[] = "$col LIKE ?";
                $params[] = '%' . $_GET['q'] . '%';
            }
            $where[] = '(' . implode(' OR ', $like) . ')';
        }
        $sql = $cfg['select'] . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
        if (!empty($cfg['order'])) $sql .= ' ORDER BY ' . $cfg['order'];
        $st = db()->prepare($sql);
        $st->execute($params);
        if ($id !== null) {
            $row = $st->fetch();
            if (!$row) fail('Data tidak ditemukan', 404);
            json_out(['success' => true, 'data' => $row]);
        }
        json_out(['success' => true, 'data' => $st->fetchAll()]);
    }

    // ---------- CREATE / UPDATE ----------
    if ($m === 'POST' || $m === 'PUT') {
        ($cfg['write_admin_only'] ?? false) ? require_admin() : require_login();
        $old = null;
        if ($m === 'PUT') {
            if ($id === null) fail('Parameter id wajib untuk update');
            $old = find_row($table, $pk, $id);
        }
        $rules = $cfg['rules'];
        if ($m === 'PUT' && isset($cfg['rules_update'])) $rules = $cfg['rules_update'];
        $data = validate(body(), $rules);
        if (isset($cfg['before_save'])) $data = $cfg['before_save']($data, $old);

        db_try(function () use ($m, $table, $pk, $id, $data) {
            $cols = array_keys($data);
            if ($m === 'POST') {
                $sql = "INSERT INTO $table (" . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
                db()->prepare($sql)->execute(array_values($data));
                json_out(['success' => true, 'message' => 'Data berhasil ditambahkan', 'id' => (int)db()->lastInsertId()], 201);
            }
            $set = implode(', ', array_map(fn($c) => "$c = ?", $cols));
            db()->prepare("UPDATE $table SET $set WHERE $pk = ?")->execute([...array_values($data), $id]);
            json_out(['success' => true, 'message' => 'Data berhasil diperbarui']);
        });
    }

    // ---------- DELETE ----------
    if ($m === 'DELETE') {
        ($cfg['delete_admin_only'] ?? $cfg['write_admin_only'] ?? false) ? require_admin() : require_login();
        if ($id === null) fail('Parameter id wajib untuk hapus');
        $old = find_row($table, $pk, $id);
        if (isset($cfg['before_delete'])) $cfg['before_delete']($old);
        db_try(function () use ($table, $pk, $id) {
            db()->prepare("DELETE FROM $table WHERE $pk = ?")->execute([$id]);
            json_out(['success' => true, 'message' => 'Data berhasil dihapus']);
        });
    }

    fail('Method tidak didukung', 405);
}

function find_row(string $table, string $pk, $id): array
{
    $st = db()->prepare("SELECT * FROM $table WHERE $pk = ?");
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) fail('Data tidak ditemukan', 404);
    return $row;
}
