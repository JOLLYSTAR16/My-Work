<?php
require_once "db.php";
require_admin($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_validate()) {
  header('Location: admin_dashboard.php');
  exit;
}

$msgId = (int)($_POST['msg_id'] ?? 0);
$reply = trim($_POST['reply'] ?? '');

if ($msgId <= 0 || $reply === '') {
  header('Location: admin_dashboard.php');
  exit;
}

// Fetch message
$st = $pdo->prepare("SELECT id, user_id, name, email, subject FROM admin_messages WHERE id=?");
$st->execute([$msgId]);
$msg = $st->fetch();

if (!$msg) {
  header('Location: admin_dashboard.php');
  exit;
}

// Save reply
$pdo->prepare("UPDATE admin_messages SET status='replied', admin_reply=?, replied_at=NOW() WHERE id=?")
    ->execute([$reply, $msgId]);

// Notify sender (only if logged in user exists)
$toUserId = (int)($msg['user_id'] ?? 0);
if ($toUserId > 0) {
  $title = 'Admin replied to your message';
  $subj = trim((string)($msg['subject'] ?? ''));
  $body = ($subj ? ("Subject: " . $subj . "\n\n") : '') . "Reply:\n" . $reply;

  $pdo->prepare("INSERT INTO notifications (user_id, type, title, body, link_url, is_read, created_at)
                 VALUES (?, 'admin_reply', ?, ?, 'contact.php', 0, NOW())")
      ->execute([$toUserId, $title, $body]);
}

header('Location: admin_dashboard.php');
exit;
