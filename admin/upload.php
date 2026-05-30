<?php
require_once __DIR__.'/../config.php';
require_admin();
csrf_verify();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }

function flash(string $type, string $text): never {
    $_SESSION['flash'] = ['type' => $type, 'text' => $text];
    header('Location: index.php'); exit;
}

$title  = trim($_POST['title']  ?? '');
$author = trim($_POST['author'] ?? '') ?: 'Unknown';
$cat_id = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT) ?: null;

if ($title === '') flash('err', 'Title is required.');
if (empty($_FILES['book_file']['name'])) flash('err', 'Please choose a book file.');

$bf = $_FILES['book_file'];
if ($bf['error'] !== UPLOAD_ERR_OK) flash('err', 'Upload error (code '.$bf['error'].').');
if ($bf['size'] > MAX_FILE_SIZE) flash('err', 'File too large — maximum is 50 MB.');

$finfo = new finfo(FILEINFO_MIME_TYPE);
$bmime = $finfo->file($bf['tmp_name']);
if (!in_array($bmime, ALLOWED_BOOK_TYPES, true))
    flash('err', 'Invalid file type: '.htmlspecialchars($bmime).'. Allowed: PDF, EPUB, MOBI, TXT, DOCX.');

$bext   = strtolower(pathinfo($bf['name'], PATHINFO_EXTENSION));
$bstore = bin2hex(random_bytes(16)).'.'.$bext;
$bdest  = UPLOAD_DIR.'books/'.$bstore;
$orig   = basename($bf['name']);

if (!move_uploaded_file($bf['tmp_name'], $bdest))
    flash('err', 'Could not save file. Check folder permissions (uploads/books must be writable).');

// Optional cover
$cstore = null;
if (!empty($_FILES['cover']['name']) && $_FILES['cover']['error'] === UPLOAD_ERR_OK) {
    $cf    = $_FILES['cover'];
    $cmime = $finfo->file($cf['tmp_name']);
    if (!in_array($cmime, ALLOWED_IMAGE_TYPES, true)) { @unlink($bdest); flash('err', 'Invalid cover image type.'); }
    if ($cf['size'] > 5*1024*1024) { @unlink($bdest); flash('err', 'Cover image too large (max 5 MB).'); }
    $cext   = strtolower(pathinfo($cf['name'], PATHINFO_EXTENSION));
    $cstore = bin2hex(random_bytes(16)).'.'.$cext;
    if (!move_uploaded_file($cf['tmp_name'], UPLOAD_DIR.'covers/'.$cstore)) {
        @unlink($bdest); flash('err', 'Could not save cover image.');
    }
}

$pdo = getDB();
$pdo->prepare('
    INSERT INTO books (title,author,category_id,cover_path,file_path,original_name,file_size)
    VALUES (:t,:a,:c,:cv,:f,:o,:s)
')->execute([':t'=>$title,':a'=>$author,':c'=>$cat_id,':cv'=>$cstore,':f'=>$bstore,':o'=>$orig,':s'=>(int)$bf['size']]);

flash('ok', '"'.$title.'" uploaded successfully.');
