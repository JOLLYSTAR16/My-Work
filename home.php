<?php
require_once "db.php";
require_login();


$user = current_user($pdo);
$locality = $user["locality"] ?? "";

$q = trim($_GET["q"] ?? "");

$sql = "SELECT c.*
        FROM cafes c
        WHERE c.status='approved' AND c.locality = ?
        AND (c.name LIKE ? OR c.tags LIKE ? OR c.address LIKE ?)
        ORDER BY c.id DESC";
$like = "%$q%";
$stmt = $pdo->prepare($sql);
$stmt->execute([$locality, $like, $like, $like]);
$cafes = $stmt->fetchAll();

$isOwner = in_array($user["role"], ["owner","admin"], true);
$isAdmin = ($user["role"] === "admin");

// Notifications
$unreadNotifs = 0;
try {
  $stN = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
  $stN->execute([(int)$user['id']]);
  $unreadNotifs = (int)$stN->fetchColumn();
} catch (Exception $e) {
  $unreadNotifs = 0;
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Home - Nearbytes</title>
  <link rel="stylesheet" href="styles.css?v=501">
</head>
<body>
<div class="container page">

  <div class="topbar">
    <div class="topbar-left">
      <img src="assets/logo.png" alt="Nearbytes">
      <div>
        <div style="font-weight:900; font-size:18px;">NEARBYTES</div>
        <div class="small">Locality: <b><?= htmlspecialchars($locality) ?></b></div>
      </div>
    </div>

    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <a class="btn secondary" href="notifications.php">Notifications<?= $unreadNotifs ? " (".(int)$unreadNotifs.")" : "" ?></a>
      <?php if($isOwner): ?>
        <a class="btn secondary" href="owner_dashboard.php">Owner Dashboard</a>
      <?php endif; ?>
      <?php if($isAdmin): ?>
        <a class="btn secondary" href="admin_dashboard.php">Admin Dashboard</a>
      <?php endif; ?>
      <a class="btn secondary" href="logout.php">Logout</a>
    </div>
  </div>

  <div class="hero">
    <div>
      <h1 class="hero-title">Find Cafes Near You ☕</h1>
      <p class="hero-sub">Search cafes in your locality and explore menus.</p>

      <form class="searchbar" method="GET">
        <input type="text" name="q" placeholder="Search by name, tags, address..." value="<?= htmlspecialchars($q) ?>">
        <button class="btn" type="submit">Search</button>
      </form>

      <?php if($isOwner): ?>
        <div style="margin-top:10px;">
          <a class="btn" href="add_cafe.php">+ Add Cafe (Goes On Hold)</a>
        </div>
      <?php endif; ?>
    </div>

    <div class="hero-card">
      <div class="small">Logged in as</div>
      <div style="font-weight:900; font-size:18px;"><?= htmlspecialchars($user["name"]) ?></div>
      <div class="small"><?= htmlspecialchars($user["email"]) ?></div>
      <div class="pill"><?= htmlspecialchars(strtoupper($user["role"])) ?></div>
      <div class="small" style="margin-top:10px; opacity:.85;">
        Only <b>approved</b> cafes show to customers.
      </div>
    </div>
  </div>

  <div class="grid">
    <?php if(empty($cafes)): ?>
      <div class="cafe-card">
        <h3>No cafes found</h3>
        <p class="small">Try a different search, or ask an owner to add cafes.</p>
      </div>
    <?php endif; ?>

    <?php foreach($cafes as $c): ?>
      <a class="cafe-card" href="cafe_detail.php?id=<?= (int)$c["id"] ?>">
        <div class="cafe-title"><?= htmlspecialchars($c["name"]) ?></div>
        <div class="small"><?= htmlspecialchars($c["address"]) ?></div>
        <div class="tags">
          <?php foreach(array_filter(array_map('trim', explode(",", (string)$c["tags"]))) as $t): ?>
            <span class="tag"><?= htmlspecialchars($t) ?></span>
          <?php endforeach; ?>
        </div>
      </a>
    <?php endforeach; ?>
  </div>

</div>
</body>
</html>
