<?php
require_once "db.php";
require_admin($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_validate()) {
  header('Location: admin_dashboard.php');
  exit;
}

$cafeId = (int)($_POST['cafe_id'] ?? 0);
if ($cafeId <= 0) {
  header('Location: admin_dashboard.php');
  exit;
}

$pdo->prepare("UPDATE cafes SET status='rejected' WHERE id=?")->execute([$cafeId]);

header('Location: admin_dashboard.php');
exit;
