<?php
/**
 * Bootstrap backend: koneksi database (PDO), session, helper JSON & otorisasi.
 * Di-include oleh setiap file di folder api/.
 */
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');
date_default_timezone_set('Asia/Jakarta');

session_name('SIORMAWA');
session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$CONFIG = require __DIR__ . '/../config/config.php';

/** Koneksi PDO tunggal. */
function db(): PDO
{
    static $pdo = null;
    global $CONFIG;
    if ($pdo) return $pdo;
    $c = $CONFIG['db'];
    if ($c['driver'] === 'sqlite') {
        $pdo = new PDO('sqlite:' . $c['sqlite_path']);
        $pdo->exec('PRAGMA foreign_keys = ON');
    } else {
        $dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['database']};charset=utf8mb4";
        $pdo = new PDO($dsn, $c['username'], $c['password']);
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    return $pdo;
}

function is_sqlite(): bool
{
    global $CONFIG;
    return $CONFIG['db']['driver'] === 'sqlite';
}

/** Ekspresi SQL "YYYY-MM" dari kolom tanggal (beda sintaks MySQL vs SQLite). */
function sql_month(string $col): string
{
    return is_sqlite() ? "strftime('%Y-%m', $col)" : "DATE_FORMAT($col, '%Y-%m')";
}

/** Kirim respons JSON lalu berhenti. */
function json_out($data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function fail(string $msg, int $code = 400, array $extra = []): void
{
    json_out(['success' => false, 'message' => $msg] + $extra, $code);
}

/** Ambil body request (JSON atau form). */
function body(): array
{
    static $b = null;
    if ($b !== null) return $b;
    $raw = file_get_contents('php://input');
    $b = json_decode($raw ?: '', true);
    if (!is_array($b)) $b = $_POST ?: [];
    return $b;
}

function method(): string
{
    return $_SERVER['REQUEST_METHOD'] ?? 'GET';
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) fail('Silakan login terlebih dahulu', 401);
    return $u;
}

function require_admin(): array
{
    $u = require_login();
    if ($u['role'] !== 'admin') fail('Hanya admin yang boleh melakukan aksi ini', 403);
    return $u;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

/** Pastikan pengurus hanya mengelola data organisasinya sendiri. */
function require_org_access($id_organisasi): void
{
    $u = require_login();
    if ($u['role'] === 'admin') return;
    if ((int)$u['id_organisasi'] !== (int)$id_organisasi) {
        fail('Anda hanya boleh mengelola data organisasi Anda sendiri', 403);
    }
}

/** Cek akses berdasarkan id_kegiatan (untuk peserta & keuangan). */
function require_kegiatan_access($id_kegiatan): array
{
    $st = db()->prepare('SELECT * FROM kegiatan WHERE id_kegiatan = ?');
    $st->execute([$id_kegiatan]);
    $k = $st->fetch();
    if (!$k) fail('Kegiatan tidak ditemukan', 404);
    require_org_access($k['id_organisasi']);
    return $k;
}

/**
 * Validasi sederhana.
 * $rules = ['nama' => 'required|max:100', 'email' => 'email', 'angkatan' => 'required|int', ...]
 */
function validate(array $data, array $rules): array
{
    $errors = [];
    $clean = [];
    foreach ($rules as $field => $ruleStr) {
        $rules_ = explode('|', $ruleStr);
        $val = $data[$field] ?? null;
        if (is_string($val)) $val = trim($val);
        $empty = ($val === null || $val === '');
        if (in_array('required', $rules_, true) && $empty) {
            $errors[$field] = 'wajib diisi';
            continue;
        }
        if ($empty) { $clean[$field] = null; continue; }
        foreach ($rules_ as $r) {
            [$name, $arg] = array_pad(explode(':', $r, 2), 2, null);
            switch ($name) {
                case 'int':
                    if (filter_var($val, FILTER_VALIDATE_INT) === false) $errors[$field] = 'harus berupa angka bulat';
                    else $val = (int)$val;
                    break;
                case 'num':
                    if (!is_numeric($val)) $errors[$field] = 'harus berupa angka';
                    else $val = (float)$val;
                    break;
                case 'min':
                    if (is_numeric($val) && $val < (float)$arg) $errors[$field] = "minimal $arg";
                    break;
                case 'max':
                    if (is_string($val) && mb_strlen($val) > (int)$arg) $errors[$field] = "maksimal $arg karakter";
                    break;
                case 'email':
                    if (!filter_var($val, FILTER_VALIDATE_EMAIL)) $errors[$field] = 'format email tidak valid';
                    break;
                case 'date':
                    $d = DateTime::createFromFormat('Y-m-d', (string)$val);
                    if (!$d || $d->format('Y-m-d') !== $val) $errors[$field] = 'format tanggal harus YYYY-MM-DD';
                    break;
                case 'in':
                    if (!in_array((string)$val, explode(',', $arg), true)) $errors[$field] = 'pilihan tidak valid';
                    break;
            }
        }
        $clean[$field] = $val;
    }
    if ($errors) fail('Data yang diisi belum valid', 422, ['errors' => $errors]);
    return $clean;
}

/** Jalankan aksi database dengan pesan error yang ramah (duplikat, relasi). */
function db_try(callable $fn)
{
    try {
        return $fn();
    } catch (PDOException $e) {
        $m = $e->getMessage();
        if (stripos($m, 'Duplicate') !== false || stripos($m, 'UNIQUE') !== false) {
            fail('Data sudah ada (duplikat). Periksa kembali isian yang harus unik.', 409);
        }
        if (stripos($m, 'foreign key') !== false || stripos($m, 'FOREIGN KEY') !== false) {
            fail('Data tidak bisa diproses karena masih berelasi dengan data lain.', 409);
        }
        if (stripos($m, 'CHECK') !== false || stripos($m, 'chk_') !== false) {
            fail('Data melanggar aturan validasi (misal tanggal selesai sebelum tanggal mulai).', 422);
        }
        fail('Kesalahan database: ' . $m, 500);
    }
}

set_exception_handler(function (Throwable $e) {
    if ($e instanceof PDOException && str_contains($e->getMessage(), 'Unknown database')) {
        fail('Database db_ormawa belum dibuat. Import file database/db_ormawa.sql terlebih dahulu.', 500);
    }
    fail('Terjadi kesalahan server: ' . $e->getMessage(), 500);
});
