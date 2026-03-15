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

// Save cafe edits (set cafe to pending)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_cafe"])) {
  if (!csrf_validate()) {
    $err = "Security check failed.";
  } else {
    $name = trim($_POST["name"] ?? "");
    $locality = trim($_POST["locality"] ?? "");
    $address = trim($_POST["address"] ?? "");
    $tags = trim($_POST["tags"] ?? "");
    $desc = trim($_POST["description"] ?? "");
    $hours = trim($_POST["opening_hours"] ?? "");
    $phone = trim($_POST["contact_phone"] ?? "");
    $email = trim($_POST["contact_email"] ?? "");
    $website = trim($_POST["website"] ?? "");
    $lat = trim($_POST["latitude"] ?? "");
    $lng = trim($_POST["longitude"] ?? "");

    if ($name === "" || $locality === "" || $address === "") {
      $err = "Name, locality, address are required.";
    } else {
      try {
        $up = $pdo->prepare("UPDATE cafes SET
          name=?, locality=?, address=?, tags=?,
          description=?, opening_hours=?, contact_phone=?, contact_email=?, website=?,
          latitude=?, longitude=?,
          status='pending'
          WHERE id=?");
        $up->execute([
          $name, $locality, $address, $tags,
          $desc, $hours, $phone, $email, $website,
          ($lat !== "" ? $lat : null),
          ($lng !== "" ? $lng : null),
          $id
        ]);
        $msg = "Saved ✅ Cafe is now ON HOLD until admin re-approves.";
      } catch (PDOException $e) {
        if ((int)$e->getCode() === 23000) $err = "Duplicate blocked (same name+locality+address).";
        else $err = "Error: " . $e->getMessage();
      }
    }
  }
}

// Add photo (pending)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_photo"])) {
  if (!csrf_validate()) {
    $err = "Security check failed.";
  } else {
    $url = trim($_POST["photo_url"] ?? "");
    $cap = trim($_POST["caption"] ?? "");
    if ($url === "") {
      $err = "Photo URL is required.";
    } else {
      $ins = $pdo->prepare("INSERT INTO cafe_photos (cafe_id, photo_url, caption, status, uploaded_by_user_id)
                            VALUES (?,?,?,'pending',?)");
      $ins->execute([$id, $url, $cap, (int)$user["id"]]);
      $msg = "Photo submitted ✅ It is ON HOLD until admin approves.";
    }
  }
}

$st2 = $pdo->prepare("SELECT * FROM cafes WHERE id=?");
$st2->execute([$id]);
$cafe = $st2->fetch();

$photos = $pdo->prepare("SELECT * FROM cafe_photos WHERE cafe_id=? ORDER BY id DESC");
$photos->execute([$id]);
$photoList = $photos->fetchAll();

$mapUrl = "";
if (!empty($cafe["latitude"]) && !empty($cafe["longitude"])) {
  $mapUrl = "https://www.google.com/maps?q=" . urlencode($cafe["latitude"] . "," . $cafe["longitude"]);
} else {
  $mapUrl = "https://www.google.com/maps/search/?api=1&query=" . urlencode($cafe["name"] . " " . $cafe["address"]);
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Cafe - Nearbytes</title>
  <link rel="stylesheet" href="styles.css?v=501">
</head>
<body>
<div class="container page">

  <div class="topbar">
    <div class="topbar-left">
      <img src="assets/logo.png" alt="Nearbytes">
      <div>
        <div style="font-weight:900; font-size:18px;">EDIT CAFE</div>
        <div class="small"><?= htmlspecialchars($cafe["name"]) ?> • <span class="pill"><?= htmlspecialchars(strtoupper($cafe["status"])) ?></span></div>
      </div>
    </div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <a class="btn secondary" href="cafe_detail.php?id=<?= (int)$id ?>">Open</a>
      <a class="btn secondary" href="<?= htmlspecialchars($mapUrl) ?>" target="_blank" rel="noopener">Maps</a>
      <a class="btn secondary" href="owner_dashboard.php">Dashboard</a>
      <a class="btn secondary" href="logout.php">Logout</a>
    </div>
  </div>

  <?php if ($msg): ?><div class="success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

  <div class="detail-grid">
    <div class="cafe-card">
      <h3 style="margin-top:0;">Cafe Info</h3>

      <form method="POST" class="form-grid">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">

        <div>
          <label class="lbl">Name *</label>
          <input class="in" name="name" required value="<?= htmlspecialchars($cafe["name"]) ?>">
        </div>

        <div>
          <label class="lbl">Locality *</label>
          <input class="in" name="locality" required value="<?= htmlspecialchars($cafe["locality"]) ?>">
        </div>

        <div class="full">
          <label class="lbl">Address *</label>
          <input class="in" name="address" required value="<?= htmlspecialchars($cafe["address"]) ?>">
        </div>

        <div class="full">
          <label class="lbl">Tags</label>
          <input class="in" name="tags" value="<?= htmlspecialchars($cafe["tags"] ?? "") ?>">
        </div>

        <div class="full">
          <label class="lbl">Description</label>
          <textarea class="in" name="description" rows="4"><?= htmlspecialchars($cafe["description"] ?? "") ?></textarea>
        </div>

        <div>
          <label class="lbl">Opening Hours</label>
          <input class="in" name="opening_hours" value="<?= htmlspecialchars($cafe["opening_hours"] ?? "") ?>">
        </div>

        <div>
          <label class="lbl">Phone</label>
          <input class="in" name="contact_phone" value="<?= htmlspecialchars($cafe["contact_phone"] ?? "") ?>">
        </div>

        <div>
          <label class="lbl">Email</label>
          <input class="in" name="contact_email" value="<?= htmlspecialchars($cafe["contact_email"] ?? "") ?>">
        </div>

        <div>
          <label class="lbl">Website</label>
          <input class="in" name="website" value="<?= htmlspecialchars($cafe["website"] ?? "") ?>">
        </div>

        <div>
          <label class="lbl">Latitude</label>
          <input class="in" name="latitude" value="<?= htmlspecialchars($cafe["latitude"] ?? "") ?>">
        </div>

        <div>
          <label class="lbl">Longitude</label>
          <input class="in" name="longitude" value="<?= htmlspecialchars($cafe["longitude"] ?? "") ?>">
        </div>

        <div class="full" style="display:flex; gap:10px; flex-wrap:wrap;">
          <button class="btn" type="submit" name="save_cafe" value="1">Save (Hold)</button>
          <a class="btn secondary" href="owner_menu.php?id=<?= (int)$id ?>">Manage Menu</a>
        </div>
      </form>

      <div class="small" style="margin-top:10px; opacity:.85;">
        Any edit puts the cafe back to <b>pending</b> for verification.
      </div>
    </div>

    <div class="cafe-card">
      <h3 style="margin-top:0;">Submit a Photo (On Hold)</h3>
      <form method="POST" class="form-grid">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
        <div class="full">
          <label class="lbl">Photo URL *</label>
          <input class="in" name="photo_url" placeholder="https://..." required>
        </div>
        <div class="full">
          <label class="lbl">Caption</label>
          <input class="in" name="caption" placeholder="front view / menu board / ambience">
        </div>
        <div class="full">
          <button class="btn" type="submit" name="add_photo" value="1">Submit Photo</button>
        </div>
      </form>

      <h3 style="margin-top:18px;">Photos</h3>
      <?php if(empty($photoList)): ?>
        <div class="small">No photos submitted yet.</div>
      <?php else: ?>
        <div class="photo-grid">
          <?php foreach($photoList as $ph): ?>
            <div class="photo-card">
              <img src="<?= htmlspecialchars($ph["photo_url"]) ?>" alt="photo">
              <div class="photo-meta">
                <div class="small"><?= htmlspecialchars($ph["caption"] ?? "") ?></div>
                <div class="pill"><?= htmlspecialchars($ph["status"]) ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

</div>
</body>
</html>
