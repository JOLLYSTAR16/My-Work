<?php
session_start();
require_once "db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {
        $error = "Please enter email and password.";
    } else {
        $st = $pdo->prepare("SELECT id, name, email, password_hash, role FROM users WHERE email = ? LIMIT 1");
        $st->execute([$email]);
        $u = $st->fetch(PDO::FETCH_ASSOC);

        if (!$u || !password_verify($password, $u["password_hash"])) {
            $error = "Invalid email or password.";
        } else {
            $_SESSION["user_id"] = (int)$u["id"];
            $_SESSION["name"] = $u["name"];
            $_SESSION["email"] = $u["email"];
            $_SESSION["role"] = $u["role"];

            if ($u["role"] === "admin") {
                header("Location: admin_dashboard.php");
                exit;
            } elseif ($u["role"] === "owner") {
                header("Location: owner_dashboard.php");
                exit;
            } else {
                header("Location: home.php");
                exit;
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Nearbytes</title>
    <link rel="stylesheet" href="styles.css?v=501">
</head>

<body class="auth-page">

    <div class="auth-bg"></div>

    <main class="auth-shell">

        <section class="auth-left">
            <div class="brand-mini">NEARBYTES</div>

            <h1 class="auth-title">Welcome Back</h1>
            <p class="auth-sub">
                New here? <a href="register.php">Create an account</a>
            </p>

            <div class="auth-line"></div>

            <p class="auth-desc">
                Track cafes near you, explore menus, and find the best spot in your locality.
            </p>

            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <a class="auth-ghost" href="about.php">About</a>
                <a class="auth-ghost" href="contact.php">Contact</a>
            </div>
        </section>

        <section class="auth-right">
            <div class="auth-card">
                <h2 class="card-title">Login</h2>

                <?php if ($error): ?>
                    <div class="auth-error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST" class="auth-form">
                    <label for="email">Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="hello@example.com"
                        required
                        value="<?= htmlspecialchars($_POST["email"] ?? "") ?>"
                    >

                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Your password"
                        required
                    >

                    <button type="submit" class="auth-btn">Login</button>
                </form>

                <p class="card-foot">
                    Owners: Your cafe stays <b>on hold</b> until admin approval.
                </p>
            </div>
        </section>

    </main>

</body>
</html>