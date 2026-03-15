<?php
require_once "db.php";
require_login();

$user = current_user($pdo);
$isOwner = (($user["role"] ?? "") === "owner");
$isAdmin = (($user["role"] ?? "") === "admin");

if (!$isOwner && !$isAdmin) { header("Location: home.php"); exit; }

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !csrf_validate()) {
  header("Location: home.php");
  exit;
}

$reviewId = (int)($_POST["review_id"] ?? 0);
$cafeId = (int)($_POST["cafe_id"] ?? 0);
if ($reviewId <= 0 || $cafeId <= 0) { header("Location: home.php"); exit; }

// Ensure owner owns this cafe (admin can report too)
if (!$isAdmin) {
  $st = $pdo->prepare("SELECT owner_user_id FROM cafes WHERE id=?");
  $st->execute([$cafeId]);
  $cafe = $st->fetch();
  if (!$cafe || (int)$cafe["owner_user_id"] !== (int)$user["id"]) {
    header("Location: home.php"); exit;
  }
}

// Insert report (avoid duplicates from same owner)
$chk = $pdo->prepare("SELECT id FROM review_reports WHERE review_id=? AND reporter_user_id=? LIMIT 1");
$chk->execute([$reviewId, (int)$user["id"]]);
if (!$chk->fetch()) {
  $ins = $pdo->prepare("INSERT INTO review_reports (review_id, cafe_id, reporter_user_id, reason)
                        VALUES (?, ?, ?, ?)");
  $ins->execute([$reviewId, $cafeId, (int)$user["id"], "Reported by owner"]);
}

header("Location: cafe_detail.php?id=".$cafeId);
exit;
