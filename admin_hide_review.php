<?php
require_once "db.php";
require_login();

$user = current_user($pdo);
if (($user["role"] ?? "") !== "admin") {
  http_response_code(403);
  exit("Forbidden");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !csrf_validate()) {
  http_response_code(400);
  exit("Bad request");
}

$reviewId = (int)($_POST["review_id"] ?? 0);
if ($reviewId <= 0) {
  header("Location: admin_dashboard.php");
  exit;
}

// Your schema has no `status` column in reviews, so "hide" behaves like remove.
$del = $pdo->prepare("DELETE FROM reviews WHERE id=?");
$del->execute([$reviewId]);

header("Location: admin_dashboard.php?msg=review_removed");
exit;
