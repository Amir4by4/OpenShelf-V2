<?php
require_once __DIR__.'/../config.php';
require_admin();
csrf_verify();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) { $_SESSION['flash']=['type'=>'err','text'=>'Invalid ID.']; header('Location: index.php'); exit; }

$pdo  = getDB();
$stmt = $pdo->prepare('SELECT * FROM books WHERE id=:id LIMIT 1');
$stmt->execute([':id'=>$id]);
$book = $stmt->fetch();

if ($book) {
    @unlink(UPLOAD_DIR.'books/'.basename($book['file_path']));
    if ($book['cover_path']) @unlink(UPLOAD_DIR.'covers/'.basename($book['cover_path']));
    $pdo->prepare('DELETE FROM books WHERE id=:id')->execute([':id'=>$id]);
    $_SESSION['flash'] = ['type'=>'ok','text'=>'"'.$book['title'].'" deleted.'];
} else {
    $_SESSION['flash'] = ['type'=>'err','text'=>'Book not found.'];
}
header('Location: index.php'); exit;
