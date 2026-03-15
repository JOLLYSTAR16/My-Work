<?php
require_once "db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $name = trim($_POST["name"] ?? "");
  $email = trim($_POST["email"] ?? "");
  $locality = trim($_POST["locality"] ?? "");
  $password = $_POST["password"] ?? "";
  $type = ($_POST["account_type"] ?? "customer") === "owner" ? "owner" : "customer";

  if ($name === "" || $email === "" || $locality === "") {
    $error = "Please fill all fields.";
  } elseif (strlen($password) < 6) {
    $error = "Password must be at least 6 characters.";
  } else {
    $check = $pdo->prepare("SELECT id FROM users WHERE email=?");
    $check->execute([$email]);

    if ($check->fetch()) {
      $error = "Email already registered. Please login.";
    } else {
      $hash = password_hash($password, PASSWORD_DEFAULT);
      $stmt = $pdo->prepare("INSERT INTO users (name,email,locality,password_hash,role) VALUES (?,?,?,?,?)");
      $stmt->execute([$name, $email, $locality, $hash, $type]);

      header("Location: login.php");
      exit;
    }
  }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Create Account - Nearbytes</title>
  <link rel="stylesheet" href="styles.css?v=501">
</head>

<body class="auth-page">

  <div class="auth-bg"></div>

  <main class="auth-shell">

    <section class="auth-left">
      <div class="brand-mini">NEARBYTES</div>

      <h1 class="auth-title">Create Your Account</h1>
      <p class="auth-sub">
        Already registered? <a href="login.php">Login</a>
      </p>

      <div class="auth-line"></div>

      <p class="auth-desc">
        Customers can explore cafes and menus. Owners can submit cafes for approval.
      </p>

      <a class="auth-ghost" href="about.php">Learn More</a>
    </section>

    <section class="auth-right">
      <div class="auth-card">
        <h2 class="card-title">Sign Up</h2>

        <?php if($error): ?>
          <div class="auth-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="auth-form">
          <label>Name</label>
          <input type="text" name="name" placeholder="Your name" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">

          <label>Email</label>
          <input type="email" name="email" placeholder="hello@example.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

          <label>Locality</label>
          <input type="text" name="locality" placeholder="Eg: Andheri" required value="<?= htmlspecialchars($_POST['locality'] ?? '') ?>">

          <label>Password</label>
          <input type="password" name="password" placeholder="At least 6 characters" required>

          <label>Account Type</label>
          <select name="account_type" class="input" style="width:100%; padding:14px 16px; border-radius:16px; border:1px solid rgba(255,255,255,.18); background: rgba(255,255,255,.06); color: var(--text);">
            <option value="customer" <?= (($_POST['account_type'] ?? '') !== 'owner') ? 'selected' : '' ?>>Customer</option>
            <option value="owner" <?= (($_POST['account_type'] ?? '') === 'owner') ? 'selected' : '' ?>>Cafe Owner</option>
          </select>

          <button type="submit" class="auth-btn">Create Account</button>

        </form>

        <p class="card-foot">
          By signing up, owners agree their cafe will stay <b>on hold</b> until admin approval.
        </p>
      </div>
    </section>

  </main>

</body>
</html>
