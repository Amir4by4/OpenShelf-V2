<?php
// ============================================================
//  OpenShelf v2 — Configuration
//  Edit the four DB_ lines to match your hosting credentials.
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'YOUR_DATABASE_NAME');
define('DB_USER', 'YOUR_DATABASE_USER');
define('DB_PASS', 'YOUR_DATABASE_PASSWORD');

define('SITE_NAME',      'OpenShelf');
define('UPLOAD_DIR',    __DIR__ . '/uploads/');
define('MAX_FILE_SIZE', 50 * 1024 * 1024); // 50 MB

define('ALLOWED_BOOK_TYPES', [
    'application/pdf',
    'application/epub+zip',
    'application/x-mobipocket-ebook',
    'text/plain',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
]);
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);

// ── DB connection (singleton) ────────────────────────────────
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',
                DB_USER, DB_PASS,
                [PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                 PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                 PDO::ATTR_EMULATE_PREPARES   => false]
            );
        } catch (PDOException $e) {
            die('Database connection failed — check config.php.');
        }
    }
    return $pdo;
}

// ── CSRF ─────────────────────────────────────────────────────
function csrf_token(): string {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['csrf_token']))
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function csrf_verify(): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        http_response_code(403); die('Invalid CSRF token.');
    }
}

// ── Admin guard ──────────────────────────────────────────────
function require_admin(): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['admin_logged_in'])) {
        header('Location: login.php'); exit;
    }
}

// ── Misc ─────────────────────────────────────────────────────
function format_size(int $b): string {
    if ($b >= 1_048_576) return round($b / 1_048_576, 1).' MB';
    if ($b >= 1_024)     return round($b / 1_024, 1).' KB';
    return $b.' B';
}

// Category slug → badge colours [bg, text]
function cat_style(string $color): array {
    return match($color) {
        'amber'  => ['#fdf0d8', '#92530a'],
        'teal'   => ['#d9f2ea', '#0e6b53'],
        'blue'   => ['#ddeeff', '#1756a0'],
        'coral'  => ['#fde8e0', '#9b3416'],
        'purple' => ['#ede9fd', '#5040b8'],
        'pink'   => ['#fde4ef', '#9b2e56'],
        'green'  => ['#dff2d8', '#386b15'],
        default  => ['#eeece5', '#5a564f'],
    };
}
