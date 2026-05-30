<?php
require_once __DIR__.'/config.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { http_response_code(400); die('Invalid request.'); }

$pdo  = getDB();
$stmt = $pdo->prepare('SELECT * FROM books WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$book = $stmt->fetch();

if (!$book) { http_response_code(404); die('Book not found.'); }

$path = UPLOAD_DIR.'books/'.basename($book['file_path']);
if (!file_exists($path)) { http_response_code(404); die('File missing on server.'); }

$pdo->prepare('UPDATE books SET downloads = downloads+1 WHERE id = :id')
    ->execute([':id' => $id]);

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = $finfo->file($path) ?: 'application/octet-stream';

header('Content-Type: '.$mime);
header('Content-Disposition: attachment; filename="'.rawurlencode($book['original_name']).'"');
header('Content-Length: '.filesize($path));
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;
