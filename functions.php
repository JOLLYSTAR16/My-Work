<?php
// functions.php
// General helper functions + CSRF

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

if (!function_exists('is_logged_in')) {
  function is_logged_in(): bool {
    return isset($_SESSION["user_id"]) && (int)$_SESSION["user_id"] > 0;
  }
}

/**
 * Current user (returns array or null)
 */
if (!function_exists('current_user')) {
  function current_user(PDO $pdo): ?array {
    if (!is_logged_in()) return null;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
    $stmt->execute([(int)$_SESSION["user_id"]]);
    $u = $stmt->fetch(PDO::FETCH_ASSOC);
    return $u ?: null;
  }
}

/**
 * Stars rendering (★★★★★ / ☆☆☆☆☆)
 */
if (!function_exists('render_stars')) {
  function render_stars(int $rating): string {
    $rating = max(0, min(5, $rating));
    $stars = "";
    for ($i = 1; $i <= 5; $i++) {
      $stars .= ($i <= $rating) ? "★" : "☆";
    }
    return $stars;
  }
}

/* ---------------- CSRF helpers ---------------- */
if (!function_exists('csrf_token')) {
  function csrf_token(): string {
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || strlen($_SESSION['csrf_token']) < 20) {
      $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
  }
}

if (!function_exists('csrf_validate')) {
  function csrf_validate(): bool {
    $token = $_POST['csrf'] ?? '';
    return is_string($token)
      && isset($_SESSION['csrf_token'])
      && is_string($_SESSION['csrf_token'])
      && hash_equals($_SESSION['csrf_token'], $token);
  }
}