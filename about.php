<?php
// About page should be accessible without login
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
require_once "db.php";          // keeps $pdo available if you need it later
require_once "auth_helpers.php"; // safe even if not used

$loggedIn = isset($_SESSION["user_id"]) && (int)$_SESSION["user_id"] > 0;
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>About - Nearbytes</title>
  <link rel="stylesheet" href="styles.css?v=9001" />
  <link rel="preload" href="assets/bg1.jpg" as="image">
  <link rel="preload" href="assets/bg2.jpg" as="image">
  <link rel="preload" href="assets/bg3.jpg" as="image">
</head>
<body>
<div class="container page">

  <div class="topbar">
    <div class="topbar-left">
      <img src="assets/logo.png" alt="Nearbytes" />
      <div>
        <div style="font-weight:1000; font-size:18px;">ABOUT</div>
        <div class="small">Know more about Nearbytes</div>
      </div>
    </div>

    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <?php if (!$loggedIn): ?>
        <a class="btn secondary" href="login.php">Login</a>
        <a class="btn secondary" href="register.php">Register</a>
      <?php endif; ?>
      <a class="btn secondary" href="contact.php">Contact</a>
    </div>
  </div>

  <!-- Hero -->
  <div class="hero">
    <div class="cafe-card">
      <div class="pill">NEARBYTES ☕</div>
      <h1 class="hero-title" style="margin-top:10px;">Find cafés near you — faster.</h1>
      <p class="hero-sub">
        Nearbytes is a locality-based cafe tracker. Owners submit cafes, menus and photos —
        and the admin verifies them to prevent duplicates and fake listings.
      </p>

      <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:14px;">
        <?php if ($loggedIn): ?>
          <a class="btn" href="home.php">Explore Cafes</a>
        <?php else: ?>
          <a class="btn" href="register.php">Get Started</a>
          <a class="btn secondary" href="login.php">I already have an account</a>
        <?php endif; ?>
      </div>

      <div class="tags" style="margin-top:14px;">
        <span class="tag">Verified Listings</span>
        <span class="tag">Owner Dashboard</span>
        <span class="tag">Community Reviews</span>
        <span class="tag">Locality Search</span>
      </div>
    </div>

    <div class="hero-card">
      <h3 style="margin-top:0;">Creators</h3>
      <div class="small">
        Built by <b>Rishab</b> & <b>Hrithik</b>.
      </div>
      <div class="small" style="margin-top:10px;">
        We were just having tea and talking about trying new places —
        but we didn’t know any cafés nearby because we were new here.
        So we made Nearbytes to solve that exact problem.
      </div>
      <div style="margin-top:12px;">
        <span class="pill">Simple idea → useful product</span>
      </div>
    </div>
  </div>

  <!-- Story + Why -->
  <div class="detail-grid" style="margin-top:14px;">
    <div class="cafe-card">
      <h3 style="margin-top:0;">Our Story</h3>
      <p class="small">
        Nearbytes started with a simple situation: new place, no clue where to go.
        We wanted something super quick — search by locality, see cafes, check the menu,
        and decide without wasting time.
      </p>
      <p class="small">
        We also noticed a common issue: fake/duplicate listings and random unverified info.
        So we built Nearbytes with verification + roles (customer/owner/admin) from the start.
      </p>
    </div>

    <div class="cafe-card">
      <h3 style="margin-top:0;">What Nearbytes does</h3>
      <ul class="small" style="margin:0; padding-left:18px; line-height:1.8;">
        <li><b>Discover:</b> Search cafes by locality or name.</li>
        <li><b>Decide:</b> Check menus, photos and maps quickly.</li>
        <li><b>Trust:</b> Cafes stay on <b>Hold</b> until verified by admin.</li>
        <li><b>Share:</b> Customers leave reviews to help others.</li>
      </ul>
    </div>
  </div>

  <!-- How verification works -->
  <div class="cafe-card" style="margin-top:14px;">
    <h3 style="margin-top:0;">How verification works (anti-fake system)</h3>
    <div class="detail-grid" style="margin-top:10px;">
      <div>
        <div class="pill">Step 1</div>
        <p class="small" style="margin-top:8px;">
          Owners submit their cafe details + menu/photos.  
          The cafe is stored as <b>ON HOLD</b>.
        </p>
      </div>
      <div>
        <div class="pill">Step 2</div>
        <p class="small" style="margin-top:8px;">
          Admin verifies legitimacy and checks duplicates.  
          Only then it becomes <b>VISIBLE</b> to customers.
        </p>
      </div>
    </div>

    <div class="tags" style="margin-top:12px;">
      <span class="tag">Duplicate protection</span>
      <span class="tag">Photo moderation</span>
      <span class="tag">Menu validation</span>
      <span class="tag">Owner accountability</span>
    </div>
  </div>

  <!-- Roadmap -->
  <div class="detail-grid" style="margin-top:14px;">
    <div class="cafe-card">
      <h3 style="margin-top:0;">What’s next</h3>
      <ul class="small" style="margin:0; padding-left:18px; line-height:1.8;">
        <li>More powerful filters (wifi, work-friendly, budget, etc.)</li>
        <li>Better photo galleries + report system improvements</li>
        <li>Trending cafes in your locality</li>
        <li>Map-first exploration view</li>
      </ul>
    </div>

    <div class="cafe-card">
      <h3 style="margin-top:0;">Contact & Suggestions</h3>
      <p class="small">
        Got a feature idea? Found a wrong listing? Want your cafe listed?
        Message us from the contact page.
      </p>
      <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:10px;">
        <a class="btn" href="contact.php">Contact Us</a>
        <?php if (!$loggedIn): ?>
          <a class="btn secondary" href="register.php">Create Account</a>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div>
</body>
</html>
