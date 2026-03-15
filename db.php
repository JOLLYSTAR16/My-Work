<?php
// db.php
require_once "config.php";

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

// Load helpers
require_once "functions.php";
require_once "auth_helpers.php";

try {
  $pdo = new PDO(
    "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
    DB_USER,
    DB_PASS,
    [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]
  );
} catch (PDOException $e) {
  die("DB Connection Failed: " . $e->getMessage());
}