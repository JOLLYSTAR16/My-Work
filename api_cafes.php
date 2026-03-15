<?php
require_once "db.php";
require_login();

$u = current_user($pdo);
$role = $u['role'] ?? 'customer';

$search = trim($_GET['search'] ?? ($_GET['q'] ?? ""));
$filter = trim($_GET['filter'] ?? "all");
$sort = trim($_GET['sort'] ?? "rating");

// Customers: only approved
$where = ["c.status='approved'"];
$params = [];

// Owners: show approved + their own pending/rejected (marked)
if (in_array($role, ['owner','admin'], true)) {
  $where = ["(c.status='approved' OR c.owner_user_id=?)"];
  $params[] = (int)$u['id'];
}

if ($search !== "") {
  $where[] = "(c.name LIKE ? OR c.tags LIKE ? OR c.locality LIKE ? OR c.address LIKE ?)";
  $q = "%$search%";
  array_push($params, $q, $q, $q, $q);
}

// Filters (B,F)
switch ($filter) {
  case 'work':
    $where[] = "(c.wifi_available=1 OR c.sockets_available=1 OR c.work_friendly=1 OR c.tags LIKE '%work%')";
    break;
  case 'budget':
    $where[] = "(c.price_level=1 OR c.tags LIKE '%budget%')";
    break;
  case 'cozy':
    $where[] = "(c.tags LIKE '%cozy%' OR c.tags LIKE '%quiet%')";
    break;
  case 'date':
    $where[] = "(c.tags LIKE '%date%' OR c.tags LIKE '%romantic%')";
    break;
  default:
    break;
}

$whereSql = $where ? ("WHERE " . implode(" AND ", $where)) : "";

// Sorting
$order = "avg_rating DESC";
if ($sort === 'name') $order = "c.name ASC";
if ($sort === 'newest') $order = "c.created_at DESC";
if ($sort === 'work') $order = "work_score DESC";
if ($sort === 'trending') $order = "recent_reviews DESC";

$sql = "
  SELECT
    c.*,
    COALESCE(AVG(r.rating), 0) AS avg_rating,
    COUNT(r.id) AS review_count,
    COALESCE(AVG((r.coffee_quality + r.ambiance + r.service + r.value)/4), 0) AS work_score,
    SUM(CASE WHEN r.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) AS recent_reviews
  FROM cafes c
  LEFT JOIN reviews r ON r.cafe_id = c.id
  $whereSql
  GROUP BY c.id
  ORDER BY $order
  LIMIT 100";

$st = $pdo->prepare($sql);
$st->execute($params);
$cafes = $st->fetchAll();

header('Content-Type: application/json');
echo json_encode([
  "locality" => ($u['locality'] ?? ""),
  "cafes" => $cafes
]);
