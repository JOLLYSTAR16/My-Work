<?php
require_once "db.php";
require_login();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('HTTP/1.0 404 Not Found');
    exit;
}

$stmt = $pdo->prepare("SELECT photo_data, photo_mime FROM cafe_photos WHERE id = ?");
$stmt->execute([$id]);
$photo = $stmt->fetch();

if (!$photo || empty($photo['photo_data'])) {
    header('HTTP/1.0 404 Not Found');
    exit;
}

// Set the correct content type header
header('Content-Type: ' . ($photo['photo_mime'] ?? 'image/jpeg'));
header('Content-Length: ' . strlen($photo['photo_data']));

// Output the image data
echo $photo['photo_data'];
exit;