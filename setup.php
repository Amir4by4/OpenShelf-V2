<?php
// ============================================================
//  OpenShelf — First-Time Setup
//  1. Edit DB_ values in config.php first.
//  2. Set your admin credentials below.
//  3. Open this file in your browser once.
//  4. DELETE this file from the server immediately after!
// ============================================================
require_once __DIR__.'/config.php';

$admin_username = 'YOUR_USERNAME';          // ← change this
$admin_password = 'YOUR_PASSWORD';   // ← change this to something strong

$ok = []; $err = [];

try {
    $pdo = getDB();

    // ── Categories ──────────────────────────────────────────
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS categories (
            id    INT AUTO_INCREMENT PRIMARY KEY,
            name  VARCHAR(100) NOT NULL UNIQUE,
            slug  VARCHAR(100) NOT NULL UNIQUE,
            color VARCHAR(20)  NOT NULL DEFAULT 'gray'
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    $ok[] = '✓ Table <code>categories</code> ready.';

    $cats = [
        ['Story',      'story',      'amber'],
        ['Scientific', 'scientific', 'teal'],
        ['Academic',   'academic',   'blue'],
        ['History',    'history',    'coral'],
        ['Technology', 'technology', 'purple'],
        ['Fiction',    'fiction',    'pink'],
        ['Biography',  'biography',  'green'],
        ['Other',      'other',      'gray'],
    ];
    $ins = $pdo->prepare('INSERT IGNORE INTO categories (name,slug,color) VALUES (?,?,?)');
    foreach ($cats as $c) $ins->execute($c);
    $ok[] = '✓ Default categories seeded ('.count($cats).' categories).';

    // ── Books ───────────────────────────────────────────────
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS books (
            id            INT AUTO_INCREMENT PRIMARY KEY,
            title         VARCHAR(255) NOT NULL,
            author        VARCHAR(255) NOT NULL DEFAULT 'Unknown',
            category_id   INT NULL,
            cover_path    VARCHAR(500) DEFAULT NULL,
            file_path     VARCHAR(500) NOT NULL,
            original_name VARCHAR(255) NOT NULL,
            file_size     INT NOT NULL DEFAULT 0,
            downloads     INT NOT NULL DEFAULT 0,
            uploaded_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    $ok[] = '✓ Table <code>books</code> ready.';

    // ── Admins ──────────────────────────────────────────────
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS admins (
            id            INT AUTO_INCREMENT PRIMARY KEY,
            username      VARCHAR(100) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            last_login    TIMESTAMP NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    $stmt = $pdo->prepare('INSERT IGNORE INTO admins (username,password_hash) VALUES (?,?)');
    $stmt->execute([$admin_username, password_hash($admin_password, PASSWORD_BCRYPT, ['cost'=>12])]);
    $ok[] = $stmt->rowCount()
        ? '✓ Admin user <strong>'.htmlspecialchars($admin_username).'</strong> created.'
        : 'ℹ Admin user already exists — password was NOT changed.';

} catch (PDOException $e) {
    $err[] = 'DB error: '.htmlspecialchars($e->getMessage());
}

// Secure uploads folder
$ht = UPLOAD_DIR.'.htaccess';
if (!file_exists($ht)) {
    file_put_contents($ht, "php_flag engine off\nOptions -ExecCGI\n");
    $ok[] = '✓ Uploads folder secured.';
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>OpenShelf Setup</title>
<style>body{font-family:sans-serif;max-width:580px;margin:60px auto;padding:0 20px;color:#1a1108}h1{color:#c9934a;margin-bottom:8px}.box{border-radius:8px;padding:13px 17px;margin:9px 0;font-size:14px;line-height:1.6}.ok{background:#eaf3de;border:1px solid #7ab840;color:#3b6d11}.er{background:#fcebeb;border:1px solid #e24b4a;color:#a32d2d}.warn{background:#faeeda;border:1px solid #ef9f27;color:#7a4600;font-size:15px}ul{margin:8px 0 0;padding-left:20px;line-height:2.1}a{color:#c9934a}</style>
</head><body>
<h1>OpenShelf — Setup</h1>
<?php foreach($ok  as $m): ?><div class="box ok"><?=$m?></div><?php endforeach; ?>
<?php foreach($err as $m): ?><div class="box er"><?=$m?></div><?php endforeach; ?>
<?php if(empty($err)): ?>
<div class="box warn">⚠️ <strong>Important — do these steps right now:</strong><ul>
  <li><strong>Delete <code>setup.php</code></strong> from your server immediately.</li>
  <li>Log in at <a href="admin/login.php">admin/login.php</a></li>
</ul></div><?php endif; ?>
</body></html>
