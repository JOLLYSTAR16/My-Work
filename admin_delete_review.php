<?php
require_once "db.php";
requireAdmin($pdo);


if ($_SERVER["REQUEST_METHOD"] !== "POST" || !csrf_validate()) {
  header("Location: admin_dashboard.php"); exit;
}

$reviewId = (int)($_POST["review_id"] ?? 0);
$cafeId = (int)($_POST["cafe_id"] ?? 0);
if ($reviewId > 0) {
  $pdo->prepare("DELETE FROM reviews WHERE id=?")->execute([$reviewId]);
}
header("Location: admin_dashboard.php");
exit;
