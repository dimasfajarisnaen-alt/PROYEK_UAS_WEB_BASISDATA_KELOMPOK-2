<?php
/**
 * Autentikasi.
 *   POST api/auth.php?action=login   {email, password}
 *   POST api/auth.php?action=logout
 *   GET  api/auth.php?action=me
 */
require_once __DIR__ . '/../core/bootstrap.php';

$action = $_GET['action'] ?? 'me';

if ($action === 'login' && method() === 'POST') {
    $in = validate(body(), ['email' => 'required|email', 'password' => 'required']);
    $st = db()->prepare(
        'SELECT u.*, o.singkatan AS organisasi FROM users u
         LEFT JOIN organisasi o ON o.id_organisasi = u.id_organisasi
         WHERE u.email = ?'
    );
    $st->execute([$in['email']]);
    $u = $st->fetch();
    if (!$u || !password_verify((string)$in['password'], $u['password'])) {
        fail('Email atau password salah', 401);
    }
    session_regenerate_id(true);
    unset($u['password']);
    $_SESSION['user'] = $u;
    json_out(['success' => true, 'message' => 'Login berhasil', 'data' => $u]);
}

if ($action === 'logout') {
    $_SESSION = [];
    session_destroy();
    json_out(['success' => true, 'message' => 'Logout berhasil']);
}

if ($action === 'me') {
    json_out(['success' => true, 'data' => require_login()]);
}

fail('Aksi tidak dikenal', 404);
