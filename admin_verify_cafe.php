<?php
require_once "db.php";
requireAdmin($pdo);


if ($_SERVER["REQUEST_METHOD"] !== "POST" || !csrf_validate()) {
  http_response_code(400);
  exit("Bad request");
}

$cafeId = (int)($_POST["cafe_id"] ?? 0);
if ($cafeId <= 0) {
  header("Location: admin_dashboard.php");
  exit;
}

// Approve + verify
$st = $pdo->prepare("UPDATE cafes SET status='approved', verified=1 WHERE id=?");
$st->execute([$cafeId]);

header("Location: admin_dashboard.php");
exit;
