<?php
require_once "db.php";
require_admin($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_validate()) {
  header('Location: admin_dashboard.php');
  exit;
}

$photoId = (int)($_POST['photo_id'] ?? 0);
if ($photoId <= 0) {
  header('Location: admin_dashboard.php');
  exit;
}

$pdo->prepare("UPDATE cafe_photos SET status='approved' WHERE id=?")->execute([$photoId]);

header('Location: admin_dashboard.php');
exit;
