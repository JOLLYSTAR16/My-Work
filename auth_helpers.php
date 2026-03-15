<?php
// auth_helpers.php
// Role + access control helpers (NO CSRF here)

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

/**
 * Fetch role for a user id.
 */
if (!function_exists('get_user_role')) {
  function get_user_role(PDO $pdo, int $user_id): string {
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row && isset($row['role']) ? (string)$row['role'] : 'customer';
  }
}

if (!function_exists('is_owner')) {
  function is_owner(PDO $pdo, int $user_id): bool {
    $role = get_user_role($pdo, $user_id);
    return in_array($role, ['owner', 'admin'], true);
  }
}

if (!function_exists('is_admin')) {
  function is_admin(PDO $pdo, int $user_id): bool {
    return get_user_role($pdo, $user_id) === 'admin';
  }
}

/**
 * Require user to be logged in.
 */
if (!function_exists('require_login')) {
  function require_login(): void {
    if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
      header("Location: login.php");
      exit;
    }
  }
}

/**
 * Require Owner or Admin.
 */
if (!function_exists('require_owner')) {
  function require_owner(PDO $pdo): void {
    require_login();
    if (!is_owner($pdo, (int)$_SESSION['user_id'])) {
      header("Location: home.php");
      exit;
    }
  }
}

/**
 * Require Admin.
 */
if (!function_exists('require_admin')) {
  function require_admin(PDO $pdo): void {
    require_login();
    if (!is_admin($pdo, (int)$_SESSION['user_id'])) {
      header("Location: home.php");
      exit;
    }
  }
}

/* Optional aliases (if some pages use camelCase) */
if (!function_exists('requireLogin')) {
  function requireLogin(): void { require_login(); }
}
if (!function_exists('requireOwner')) {
  function requireOwner(PDO $pdo): void { require_owner($pdo); }
}
if (!function_exists('requireAdmin')) {
  function requireAdmin(PDO $pdo): void { require_admin($pdo); }
}