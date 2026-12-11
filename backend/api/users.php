<?php
require_once __DIR__ . '/../core/crud.php';

require_admin();

crud_handle([
    'table'  => 'users',
    'pk'     => 'id_user',
    'alias'  => 'u',
    'select' => 'SELECT u.id_user, u.nama, u.email, u.role, u.id_organisasi, u.created_at, o.singkatan AS organisasi
                 FROM users u LEFT JOIN organisasi o ON o.id_organisasi = u.id_organisasi',
    'search' => ['u.nama', 'u.email'],
    'filters'=> ['role' => 'u.role'],
    'order'  => 'u.role, u.nama',
    'write_admin_only' => true,
    'rules'  => [
        'nama'          => 'required|max:100',
        'email'         => 'required|email|max:100',
        'password'      => 'required',
        'role'          => 'required|in:admin,pengurus',
        'id_organisasi' => 'int',
    ],
    'rules_update' => [
        'nama'          => 'required|max:100',
        'email'         => 'required|email|max:100',
        'password'      => '',
        'role'          => 'required|in:admin,pengurus',
        'id_organisasi' => 'int',
    ],
    'before_save' => function (array $data, ?array $old) {
        if ($data['role'] === 'pengurus' && empty($data['id_organisasi'])) {
            fail('Pengurus wajib memiliki organisasi', 422, ['errors' => ['id_organisasi' => 'wajib untuk pengurus']]);
        }
        if ($data['role'] === 'admin') $data['id_organisasi'] = null;
        if (!empty($data['password'])) {
            if (strlen($data['password']) < 6) fail('Password minimal 6 karakter', 422, ['errors' => ['password' => 'minimal 6 karakter']]);
            $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
        } else {
            unset($data['password']); // update tanpa ganti password
        }
        return $data;
    },
    'before_delete' => function (array $row) {
        if ((int)$row['id_user'] === (int)current_user()['id_user']) fail('Tidak bisa menghapus akun sendiri', 422);
    },
]);
