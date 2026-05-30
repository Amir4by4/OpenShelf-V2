-- ============================================================
--  OpenShelf v2 — Full Database Schema
--  Run this manually in phpMyAdmin > SQL tab if needed.
--  setup.php does this automatically, so this is a reference.
-- ============================================================

CREATE TABLE IF NOT EXISTS categories (
    id    INT AUTO_INCREMENT PRIMARY KEY,
    name  VARCHAR(100) NOT NULL UNIQUE,
    slug  VARCHAR(100) NOT NULL UNIQUE,
    color VARCHAR(20)  NOT NULL DEFAULT 'gray'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO categories (name, slug, color) VALUES
    ('Story',      'story',      'amber'),
    ('Scientific', 'scientific', 'teal'),
    ('Academic',   'academic',   'blue'),
    ('History',    'history',    'coral'),
    ('Technology', 'technology', 'purple'),
    ('Fiction',    'fiction',    'pink'),
    ('Biography',  'biography',  'green'),
    ('Other',      'other',      'gray');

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

CREATE TABLE IF NOT EXISTS admins (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    last_login    TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Admin user is created by setup.php with a bcrypt hash.
-- Never store plain text passwords.
