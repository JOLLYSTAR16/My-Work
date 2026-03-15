<?php
require_once "db.php";

$LOCALITY = "Andheri";

$check = $pdo->query("SELECT COUNT(*) AS c FROM cafes")->fetch();
if ($check && (int)$check["c"] > 0) {
  echo "<h3>Already seeded.</h3>";
  echo "<p>cafes table already has data. If you want reseed, run init.sql again then run seed.php.</p>";
  exit;
}

// Create admin
$adminEmail = "admin@nearbytes.com";
$adminCheck = $pdo->prepare("SELECT id FROM users WHERE email=?");
$adminCheck->execute([$adminEmail]);
$admin = $adminCheck->fetch();

if (!$admin) {
  $hash = password_hash('admin123', PASSWORD_DEFAULT);
  $stmt = $pdo->prepare("INSERT INTO users (name,email,password_hash,locality,role) VALUES (?,?,?,?,?)");
  $stmt->execute(['Nearbytes Admin', $adminEmail, $hash, $LOCALITY, 'admin']);
  $adminId = (int)$pdo->lastInsertId();
} else {
  $adminId = (int)$admin['id'];
}

// Create demo owner
$ownerEmail = "owner@nearbytes.com";
$ownerCheck = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$ownerCheck->execute([$ownerEmail]);
$owner = $ownerCheck->fetch();

if (!$owner) {
  $hash = password_hash('owner123', PASSWORD_DEFAULT);
  $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, locality, role) VALUES (?, ?, ?, ?, ?)");
  $stmt->execute(['Demo Owner', $ownerEmail, $hash, $LOCALITY, 'owner']);
  $ownerId = (int)$pdo->lastInsertId();
} else {
  $ownerId = (int)$owner['id'];
}

$cafes = [
  ["Brew & Bean", $LOCALITY, "Opp Metro Gate 2", "coffee,work,quiet", $ownerId],
  ["Mocha Mood", $LOCALITY, "Street 8, Andheri West", "dessert,mocha,cozy", $ownerId],
  ["Chai Corner", $LOCALITY, "Near Bus Stop", "chai,budget,snacks", $ownerId],
  ["Latte Lounge", $LOCALITY, "Mall Road", "latte,premium,work", $ownerId],
  ["Cocoa Corner", $LOCALITY, "Near Park Entrance", "chocolate,dessert,date", $ownerId],
];

$stmtCafe = $pdo->prepare("INSERT INTO cafes (name, locality, address, tags, owner_user_id, added_by_user_id, status, verified) VALUES (?, ?, ?, ?, ?, ?, 'approved', 1)");
foreach ($cafes as $c) $stmtCafe->execute([$c[0], $c[1], $c[2], $c[3], $c[4], $c[4]]);

$ids = $pdo->query("SELECT id, name FROM cafes ORDER BY id ASC")->fetchAll();
$map = [];
foreach ($ids as $row) $map[$row["name"]] = (int)$row["id"];

$menu = [
  [$map["Brew & Bean"], "Cappuccino", 180, "Coffee"],
  [$map["Brew & Bean"], "Cold Brew", 220, "Coffee"],
  [$map["Brew & Bean"], "Grilled Sandwich", 160, "Food"],

  [$map["Mocha Mood"], "Hot Chocolate", 240, "Beverage"],
  [$map["Mocha Mood"], "Brownie", 170, "Dessert"],
  [$map["Mocha Mood"], "Waffle", 260, "Dessert"],

  [$map["Chai Corner"], "Masala Chai", 60, "Tea"],
  [$map["Chai Corner"], "Samosa", 40, "Snacks"],
  [$map["Chai Corner"], "Bun Maska", 55, "Snacks"],

  [$map["Latte Lounge"], "Cafe Latte", 210, "Coffee"],
  [$map["Latte Lounge"], "Americano", 170, "Coffee"],
  [$map["Latte Lounge"], "Pasta Alfredo", 280, "Food"],

  [$map["Cocoa Corner"], "Chocolate Shake", 230, "Beverage"],
  [$map["Cocoa Corner"], "Choco Lava Cake", 190, "Dessert"],
];

$stmtMenu = $pdo->prepare("INSERT INTO menu_items (cafe_id, item_name, price, category) VALUES (?, ?, ?, ?)");
foreach ($menu as $m) $stmtMenu->execute($m);

echo "<h2>✅ Seed complete</h2>";
echo "<p>Inserted dummy cafes + menus in locality: <b>" . htmlspecialchars($LOCALITY) . "</b></p>";
echo "<h3>Demo accounts</h3>";
echo "<ul>";
echo "<li><b>Admin</b> — Email: admin@nearbytes.com | Password: admin123</li>";
echo "<li><b>Owner</b> — Email: owner@nearbytes.com | Password: owner123</li>";
echo "</ul>";
echo "<p>Now register with locality = <b>" . htmlspecialchars($LOCALITY) . "</b> to see cafes.</p>";
echo "<a href='register.php'>Go to Register</a> | <a href='login.php'>Go to Login</a>";
?>
