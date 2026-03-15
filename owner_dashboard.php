<?php
session_start();
require_once "db.php";
requireOwner($pdo);

$user = current_user($pdo);
$isAdmin = ($user["role"] === "admin");

if ($isAdmin) {
  // admin can see all owner cafes too (optional)
  $st = $pdo->prepare("SELECT c.*,
                      (SELECT COUNT(*) FROM menu_items m WHERE m.cafe_id=c.id) AS menu_count,
                      (SELECT COUNT(*) FROM cafe_photos p WHERE p.cafe_id=c.id) AS photo_count
                      FROM cafes c
                      ORDER BY c.id DESC");
  $st->execute();
} else {
  $st = $pdo->prepare("SELECT c.*,
                      (SELECT COUNT(*) FROM menu_items m WHERE m.cafe_id=c.id) AS menu_count,
                      (SELECT COUNT(*) FROM cafe_photos p WHERE p.cafe_id=c.id) AS photo_count
                      FROM cafes c
                      WHERE c.owner_user_id=?
                      ORDER BY c.id DESC");
  $st->execute([(int)$user["id"]]);
}
$cafes = $st->fetchAll();
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Owner Dashboard - Nearbytes</title>
  <link rel="stylesheet" href="styles.css?v=501">
</head>
<body>
<div class="container page">

  <div class="topbar">
    <div class="topbar-left">
      <img src="assets/logo.png" alt="Nearbytes">
      <div>
        <div style="font-weight:900; font-size:18px;">OWNER DASHBOARD</div>
        <div class="small">Hi <?= htmlspecialchars($user["name"]) ?> • <span class="pill"><?= htmlspecialchars(strtoupper($user["role"])) ?></span></div>
      </div>
    </div>

    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <?php if($isAdmin): ?><a class="btn secondary" href="admin_dashboard.php">Admin</a><?php endif; ?>
      <a class="btn secondary" href="home.php">Home</a>
      <a class="btn" href="add_cafe.php">+ Add Cafe</a>
      <a class="btn secondary" href="logout.php">Logout</a>
    </div>
  </div>

  <div class="cafe-card">
    <h3 style="margin-top:0;">Your Cafes</h3>
    <div class="small" style="opacity:.85;">
      Cafes and photos stay <b>ON HOLD</b> until admin approval to prevent fake/duplicate entries.
    </div>
  </div>

  <div class="grid" style="margin-top:12px;">
    <?php if(empty($cafes)): ?>
      <div class="cafe-card">
        <h3>No cafes yet</h3>
        <p class="small">Click “Add Cafe” to submit your cafe for approval.</p>
      </div>
    <?php endif; ?>

    <?php foreach($cafes as $c): ?>
      <div class="cafe-card">
        <div class="cafe-title"><?= htmlspecialchars($c["name"]) ?></div>
        <div class="small"><?= htmlspecialchars($c["locality"]) ?> • <?= htmlspecialchars($c["address"]) ?></div>

        <div style="margin-top:8px; display:flex; gap:8px; flex-wrap:wrap;">
          <span class="pill"><?= htmlspecialchars(strtoupper($c["status"])) ?></span>
          <span class="pill">Menu: <?= (int)$c["menu_count"] ?></span>
          <span class="pill">Photos: <?= (int)$c["photo_count"] ?></span>
        </div>

        <div style="margin-top:12px; display:flex; gap:10px; flex-wrap:wrap;">
          <a class="btn secondary" href="cafe_detail.php?id=<?= (int)$c["id"] ?>">Open</a>
          <?php if($isAdmin || (int)$c["owner_user_id"] === (int)$user["id"]): ?>
            <a class="btn secondary" href="owner_edit_cafe.php?id=<?= (int)$c["id"] ?>">Edit</a>
            <a class="btn secondary" href="owner_menu.php?id=<?= (int)$c["id"] ?>">Menu</a>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

</div>
</body>
</html>
