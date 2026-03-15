<?php
session_start();
require_once "db.php";
requireOwner($pdo);

$user = current_user($pdo);
$isAdmin = ($user["role"] === "admin");

$id = (int)($_GET["id"] ?? 0);
if ($id <= 0) { header("Location: owner_dashboard.php"); exit; }

$st = $pdo->prepare("SELECT * FROM cafes WHERE id=?");
$st->execute([$id]);
$cafe = $st->fetch();
if (!$cafe) { header("Location: owner_dashboard.php"); exit; }

if (!$isAdmin && (int)$cafe["owner_user_id"] !== (int)$user["id"]) {
  header("Location: owner_dashboard.php");
  exit;
}

$msg = "";
$err = "";

// add item
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_item"])) {
  if (!csrf_validate()) {
    $err = "Security check failed.";
  } else {
    $name = trim($_POST["item_name"] ?? "");
    $price = (int)($_POST["price"] ?? 0);
    $cat = trim($_POST["category"] ?? "Other");

    if ($name === "" || $price <= 0) {
      $err = "Item name and valid price required.";
    } else {
      $ins = $pdo->prepare("INSERT INTO menu_items (cafe_id, item_name, price, category) VALUES (?,?,?,?)");
      $ins->execute([$id, $name, $price, $cat]);

      // put cafe pending (admin must re-approve updates)
      $pdo->prepare("UPDATE cafes SET status='pending' WHERE id=?")->execute([$id]);

      $msg = "Menu item added ✅ Cafe is now ON HOLD until admin approves updates.";
    }
  }
}

// delete item
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_item"])) {
  if (!csrf_validate()) {
    $err = "Security check failed.";
  } else {
    $mid = (int)($_POST["menu_id"] ?? 0);
    if ($mid > 0) {
      $pdo->prepare("DELETE FROM menu_items WHERE id=? AND cafe_id=?")->execute([$mid, $id]);
      $pdo->prepare("UPDATE cafes SET status='pending' WHERE id=?")->execute([$id]);
      $msg = "Menu item deleted ✅ Cafe is now ON HOLD until admin approves updates.";
    }
  }
}

$items = $pdo->prepare("SELECT * FROM menu_items WHERE cafe_id=? ORDER BY category, item_name");
$items->execute([$id]);
$list = $items->fetchAll();
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Manage Menu - Nearbytes</title>
  <link rel="stylesheet" href="styles.css?v=501">
</head>
<body>
<div class="container page">

  <div class="topbar">
    <div class="topbar-left">
      <img src="assets/logo.png" alt="Nearbytes">
      <div>
        <div style="font-weight:900; font-size:18px;">MANAGE MENU</div>
        <div class="small"><?= htmlspecialchars($cafe["name"]) ?> • <span class="pill"><?= htmlspecialchars(strtoupper($cafe["status"])) ?></span></div>
      </div>
    </div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <a class="btn secondary" href="owner_edit_cafe.php?id=<?= (int)$id ?>">Back to Edit</a>
      <a class="btn secondary" href="cafe_detail.php?id=<?= (int)$id ?>">Open Cafe</a>
      <a class="btn secondary" href="owner_dashboard.php">Dashboard</a>
      <a class="btn secondary" href="logout.php">Logout</a>
    </div>
  </div>

  <?php if ($msg): ?><div class="success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

  <div class="detail-grid">
    <div class="cafe-card">
      <h3 style="margin-top:0;">Add Item (On Hold)</h3>
      <form method="POST" class="form-grid">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">

        <div class="full">
          <label class="lbl">Item Name</label>
          <input class="in" name="item_name" required>
        </div>

        <div>
          <label class="lbl">Price (₹)</label>
          <input class="in" name="price" type="number" min="1" required>
        </div>

        <div>
          <label class="lbl">Category</label>
          <input class="in" name="category" placeholder="Coffee / Tea / Snacks / Dessert" value="Other">
        </div>

        <div class="full">
          <button class="btn" type="submit" name="add_item" value="1">Add</button>
        </div>
      </form>

      <div class="small" style="margin-top:10px; opacity:.85;">
        Any menu update sets cafe to <b>pending</b> for admin verification.
      </div>
    </div>

    <div class="cafe-card">
      <h3 style="margin-top:0;">Menu Items</h3>
      <?php if(empty($list)): ?>
        <div class="small">No items yet.</div>
      <?php else: ?>
        <?php foreach($list as $it): ?>
          <div class="menu-item">
            <div>
              <b><?= htmlspecialchars($it["item_name"]) ?></b>
              <div class="small"><?= htmlspecialchars($it["category"]) ?></div>
            </div>

            <div style="display:flex; gap:10px; align-items:center;">
              <b>₹<?= (int)$it["price"] ?></b>
              <form method="POST" onsubmit="return confirm('Delete this item?');">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="menu_id" value="<?= (int)$it["id"] ?>">
                <button class="btn secondary" type="submit" name="delete_item" value="1">Delete</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

</div>
</body>
</html>
