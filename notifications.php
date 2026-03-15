<?php
require_once "db.php";
require_login();

$user = current_user($pdo);
$uid = (int)$user['id'];

// Mark single notification as read
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_validate()) {
    header('Location: notifications.php');
    exit;
  }

  $id = (int)($_POST['id'] ?? 0);
  if ($id > 0) {
    $st = $pdo->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?");
    $st->execute([$id, $uid]);
  } else {
    // Mark all
    $pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$uid]);
  }
  header('Location: notifications.php');
  exit;
}

$items = [];
try {
  $st = $pdo->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 100");
  $st->execute([$uid]);
  $items = $st->fetchAll();
} catch (Exception $e) {
  $items = [];
}

function safe($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Notifications - Nearbytes</title>
  <link rel="stylesheet" href="styles.css?v=9102">
</head>
<body>
<div class="bg"></div>
<div class="bg-pattern"></div>

<div class="container page">

  <div class="topbar">
    <div class="topbar-left">
      <img src="assets/logo.png" alt="Nearbytes">
      <div>
        <div style="font-weight:1000; font-size:18px;">NEARBYTES</div>
        <div class="small">Your notifications</div>
      </div>
    </div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <a class="btn secondary" href="home.php">Home</a>
      <a class="btn secondary" href="logout.php">Logout</a>
    </div>
  </div>

  <div class="cafe-card" style="margin-top:14px;">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
      <h2 style="margin:0;">Notifications</h2>
      <form method="POST" style="margin:0;">
        <input type="hidden" name="csrf" value="<?= safe(csrf_token()) ?>">
        <button class="btn secondary" type="submit" name="mark_all" value="1">Mark all read</button>
      </form>
    </div>

    <?php if (empty($items)): ?>
      <div class="small" style="margin-top:10px;">No notifications yet.</div>
    <?php else: ?>
      <div style="margin-top:12px; display:flex; flex-direction:column; gap:10px;">
        <?php foreach($items as $n): ?>
          <div class="review-item" style="border-color: <?= ((int)$n['is_read']===0) ? 'rgba(37,99,235,.35)' : 'rgba(255,255,255,.10)' ?>;">
            <div class="review-top">
              <div style="font-weight:1000;"><?= safe($n['title'] ?: 'Update') ?></div>
              <?php if((int)$n['is_read']===0): ?>
                <span class="pill">New</span>
              <?php endif; ?>
            </div>
            <div class="small" style="margin-top:8px; line-height:1.6;"><?= nl2br(safe($n['body'])) ?></div>
            <div class="small" style="opacity:.75; margin-top:6px;"><?= safe($n['created_at']) ?></div>

            <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:10px;">
              <?php if(!empty($n['link_url'])): ?>
                <a class="btn" href="<?= safe($n['link_url']) ?>">Open</a>
              <?php endif; ?>
              <?php if((int)$n['is_read']===0): ?>
                <form method="POST" style="margin:0;">
                  <input type="hidden" name="csrf" value="<?= safe(csrf_token()) ?>">
                  <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                  <button class="btn secondary" type="submit">Mark read</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  </div>

</div>
</body>
</html>
