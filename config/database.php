<?php
// Koneksi database MySQL menggunakan PDO & helper keamanan dasar
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

define('DB_HOST', 'localhost');
define('DB_NAME', 'db_evoting_osis');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Koneksi ke database db_evoting_osis gagal. Pastikan MySQL aktif dan database.sql sudah diimport.');
}

// Escape output untuk mencegah XSS
function e($teks): string {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

// Generator & verifikator token CSRF
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verifikasi_csrf(): bool {
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

// Proteksi halaman berdasarkan role
function wajib_admin(): void {
    if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
        header('Location: ../auth/login.php');
        exit;
    }
}

function wajib_pemilih(): void {
    if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'pemilih') {
        header('Location: ../auth/login.php');
        exit;
    }
}

// Catat log aktivitas
function catat_aktivitas(PDO $pdo, string $keterangan): void {
    $stmt = $pdo->prepare('INSERT INTO aktivitas (keterangan) VALUES (?)');
    $stmt->execute([$keterangan]);
}
