<?php
require_once "db.php";
require_owner($pdo);

$user = current_user($pdo);
$error = "";
$ok = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  if (!csrf_validate()) {
    $error = "Security check failed. Refresh and try again.";
  } else {
    $name = trim($_POST["name"] ?? "");
    $locality = trim($_POST["locality"] ?? ($user["locality"] ?? ""));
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
      $error = "Name, locality, and address are required.";
    } else {
      try {
        $st = $pdo->prepare("INSERT INTO cafes
          (name, locality, address, tags, description, opening_hours, contact_phone, contact_email, website, latitude, longitude,
           status, verified, owner_user_id, added_by_user_id)
          VALUES
          (?,?,?,?,?,?,?,?,?,?,?,?,0,?,?)");

        $st->execute([
          $name, $locality, $address, $tags, $desc, $hours, $phone, $email, $website,
          ($lat !== "" ? $lat : null),
          ($lng !== "" ? $lng : null),
          'pending',
          (int)$user["id"],
          (int)$user["id"]
        ]);

        $ok = "Cafe submitted ✅ It is now ON HOLD until admin approval.";
        $_POST = [];
      } catch (PDOException $e) {
        if ((int)$e->getCode() === 23000) {
          $error = "A cafe with the same name + locality + address already exists (duplicate blocked).";
        } else {
          $error = "Error: " . $e->getMessage();
        }
      }
    }
  }
}

function safe($v){ return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8"); }
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Submit Cafe - Nearbytes</title>
  <link rel="stylesheet" href="styles.css?v=9101">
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
        <div class="small">Submit a cafe (Owner)</div>
      </div>
    </div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <a class="btn secondary" href="owner_dashboard.php">Owner Dashboard</a>
      <a class="btn secondary" href="home.php">Home</a>
      <a class="btn secondary" href="logout.php">Logout</a>
    </div>
  </div>

  <?php if ($ok): ?>
    <div class="support-alert success" style="margin-top:14px;"><?= safe($ok) ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div class="support-alert error" style="margin-top:14px;"><?= safe($error) ?></div>
  <?php endif; ?>

  <div class="addcafe-layout">

    <!-- LEFT: FORM -->
    <div class="cafe-card">
      <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px; flex-wrap:wrap;">
        <div>
          <h2 style="margin:0 0 6px;">Submit a Cafe</h2>
          <div class="small">It will be <b>On Hold</b> until the admin verifies it.</div>
        </div>
        <span class="pill">Owner Action</span>
      </div>

      <form method="POST" class="addcafe-form" style="margin-top:14px;">
        <input type="hidden" name="csrf" value="<?= safe(csrf_token()) ?>">

        <div class="addcafe-grid">
          <div>
            <label class="lbl">Cafe Name *</label>
            <input class="in" name="name" required placeholder="Eg: Brew & Bean"
              value="<?= safe($_POST["name"] ?? "") ?>">
          </div>

          <div>
            <label class="lbl">Locality *</label>
            <input class="in" name="locality" required placeholder="Eg: Kothanur"
              value="<?= safe($_POST["locality"] ?? ($user["locality"] ?? "")) ?>">
          </div>

          <div class="addcafe-full">
            <label class="lbl">Address *</label>
            <input class="in" name="address" required placeholder="Eg: Near Metro Gate 2"
              value="<?= safe($_POST["address"] ?? "") ?>">
          </div>

          <div class="addcafe-full">
            <label class="lbl">Tags (comma separated)</label>
            <input class="in" name="tags" placeholder="coffee, work, cozy"
              value="<?= safe($_POST["tags"] ?? "") ?>">
          </div>

          <div class="addcafe-full">
            <label class="lbl">Description</label>
            <textarea class="in" name="description" rows="4" placeholder="Tell what makes this cafe special..."><?= safe($_POST["description"] ?? "") ?></textarea>
          </div>

          <div>
            <label class="lbl">Opening Hours</label>
            <input class="in" name="opening_hours" placeholder="10AM - 10PM"
              value="<?= safe($_POST["opening_hours"] ?? "") ?>">
          </div>

          <div>
            <label class="lbl">Phone</label>
            <input class="in" name="contact_phone" placeholder="+91 XXXXX XXXXX"
              value="<?= safe($_POST["contact_phone"] ?? "") ?>">
          </div>

          <div>
            <label class="lbl">Contact Email</label>
            <input class="in" name="contact_email" placeholder="cafe@email.com"
              value="<?= safe($_POST["contact_email"] ?? "") ?>">
          </div>

          <div>
            <label class="lbl">Website</label>
            <input class="in" name="website" placeholder="https://..."
              value="<?= safe($_POST["website"] ?? "") ?>">
          </div>

          <div>
            <label class="lbl">Latitude</label>
            <input class="in" name="latitude" placeholder="12.9716"
              value="<?= safe($_POST["latitude"] ?? "") ?>">
          </div>

          <div>
            <label class="lbl">Longitude</label>
            <input class="in" name="longitude" placeholder="77.5946"
              value="<?= safe($_POST["longitude"] ?? "") ?>">
          </div>
        </div>

        <div class="addcafe-actions">
          <button class="btn" type="submit">Submit (Hold)</button>
          <a class="btn secondary" href="owner_dashboard.php">Cancel</a>
        </div>
      </form>
    </div>

    <!-- RIGHT: INFO -->
    <div class="addcafe-side">
      <div class="cafe-card">
        <h3 style="margin-top:0;">✅ Verification Rules</h3>
        <div class="small" style="line-height:1.8;">
          To stop fake cafes and duplicates, admin checks:
          <ul style="margin:10px 0 0; padding-left:18px;">
            <li>Name + locality + address duplicates</li>
            <li>Valid location + contact details</li>
            <li>Photos (removes inappropriate images)</li>
            <li>Menu edits (re-check on updates)</li>
          </ul>
        </div>

        <div style="margin-top:12px; display:flex; gap:8px; flex-wrap:wrap;">
          <span class="pill">Status: Pending</span>
          <span class="pill">Visible: No</span>
          <span class="pill">After Approval: Yes</span>
        </div>
      </div>

      <div class="cafe-card" style="margin-top:14px;">
        <h3 style="margin-top:0;">💡 Pro Tips</h3>
        <div class="small" style="line-height:1.8;">
          <ul style="margin:8px 0 0; padding-left:18px;">
            <li>Use a clear address (landmark helps)</li>
            <li>Add tags like “work”, “wifi”, “study”</li>
            <li>Add latitude/longitude for accurate map</li>
          </ul>
        </div>
      </div>
    </div>

  </div>

</div>
</body>
</html>
