
<?php
require_once "db.php";
require_admin($pdo);

$pendingCafes = $pdo->query("
  SELECT c.*, u.name AS submitted_by
  FROM cafes c
  LEFT JOIN users u ON u.id=c.added_by_user_id
  WHERE c.status='pending'
  ORDER BY c.id DESC
")->fetchAll();

$pendingPhotos = $pdo->query("
  SELECT p.*, c.name AS cafe_name
  FROM cafe_photos p
  JOIN cafes c ON c.id=p.cafe_id
  WHERE p.status='pending'
  ORDER BY p.id DESC
")->fetchAll();

/* Photo reports (optional table photo_reports) */
$photoReports = [];
try {
  $photoReports = $pdo->query("
    SELECT pr.id AS report_id, pr.created_at AS reported_at, pr.reason,
           p.id AS photo_id, p.photo_url, p.caption, p.status AS photo_status,
           c.id AS cafe_id, c.name AS cafe_name,
           u.name AS reporter_name
    FROM photo_reports pr
    JOIN cafe_photos p ON p.id=pr.photo_id
    JOIN cafes c ON c.id=pr.cafe_id
    JOIN users u ON u.id=pr.reporter_user_id
    ORDER BY pr.id DESC
    LIMIT 80
  ")->fetchAll();
} catch (Exception $e) {
  $photoReports = [];
}

/* Owner reports (from review_reports table) */
$reports = $pdo->query("
  SELECT rr.id AS report_id, rr.created_at AS reported_at, rr.reason,
         r.id AS review_id, r.rating, r.comment, r.created_at,
         c.id AS cafe_id, c.name AS cafe_name,
         u.name AS reviewer_name
  FROM review_reports rr
  JOIN reviews r ON r.id=rr.review_id
  JOIN cafes c ON c.id=rr.cafe_id
  JOIN users u ON u.id=r.user_id
  ORDER BY rr.id DESC
  LIMIT 80
")->fetchAll();

/* Recent reviews (your reviews table has NO status column, so no r.status here) */
$recentReviews = $pdo->query("
  SELECT r.id, r.rating, r.comment, r.created_at,
         c.id AS cafe_id, c.name AS cafe_name,
         u.name AS reviewer_name
  FROM reviews r
  JOIN cafes c ON c.id=r.cafe_id
  JOIN users u ON u.id=r.user_id
  ORDER BY r.id DESC
  LIMIT 80
")->fetchAll();

/* Admin Inbox (messages from Contact page) */
$inbox = [];
try {
  $inbox = $pdo->query("
    SELECT m.*, u.role AS user_role, u.name AS account_name
    FROM admin_messages m
    LEFT JOIN users u ON u.id=m.user_id
    ORDER BY m.id DESC
    LIMIT 80
  ")->fetchAll();
} catch (Exception $e) {
  $inbox = [];
}

function stars($rating){
  $rating = (int)$rating;
  return str_repeat("★", $rating).str_repeat("☆", 5-$rating);
}

function safe($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function dup_hint(PDO $pdo, $cafe){
  $name = trim((string)($cafe['name'] ?? ''));
  $locality = trim((string)($cafe['locality'] ?? ''));
  if($name==='' || $locality==='') return [];

  $st = $pdo->prepare("
    SELECT id, name, address, status
    FROM cafes
    WHERE locality=? AND id<>?
      AND (LOWER(name)=LOWER(?) OR name LIKE ?)
    ORDER BY id DESC
    LIMIT 5
  ");
  $st->execute([$locality, (int)$cafe['id'], $name, $name.'%']);
  return $st->fetchAll();
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Dashboard - Nearbytes</title>
  <link rel="stylesheet" href="styles.css?v=9006">
</head>
<body>

<div class="container page">

  <div class="topbar">
    <div class="topbar-left">
      <img src="assets/logo.png" alt="Nearbytes">
      <div>
        <div style="font-weight:1000; font-size:18px;">ADMIN DASHBOARD</div>
        <div class="small">Approve cafes, moderate photos & reviews.</div>
      </div>
    </div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <a class="btn secondary" href="home.php">Home</a>
      <a class="btn secondary" href="logout.php">Logout</a>
    </div>
  </div>

  <div class="detail-grid" style="margin-top:14px;">

    <div class="cafe-card">
      <h3 style="margin-top:0;">Pending Cafes</h3>
      <?php if(empty($pendingCafes)): ?>
        <div class="small">No pending cafes.</div>
      <?php else: ?>
        <?php foreach($pendingCafes as $c): ?>
          <div class="menu-item" style="align-items:flex-start;">
            <div>
              <div style="font-weight:1000;"><?= htmlspecialchars($c["name"]) ?></div>
              <div class="small"><?= htmlspecialchars($c["locality"]) ?> • <?= htmlspecialchars($c["address"]) ?></div>
              <div class="small">Submitted by: <?= htmlspecialchars($c["submitted_by"] ?? "—") ?></div>

              <?php $dups = dup_hint($pdo, $c); if(!empty($dups)): ?>
                <div class="warn" style="margin-top:10px;">
                  <b>Possible duplicate in <?= htmlspecialchars($c["locality"]) ?>:</b>
                  <?php foreach($dups as $d): ?>
                    <div class="small" style="margin-top:6px;">
                      • <a href="cafe_detail.php?id=<?= (int)$d["id"] ?>"><?= htmlspecialchars($d["name"]) ?></a>
                      <span style="opacity:.8;">(<?= htmlspecialchars($d["status"]) ?>)</span>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>

            <div style="display:flex; gap:10px; flex-wrap:wrap;">
              <form method="POST" action="admin_approve_cafe.php">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="cafe_id" value="<?= (int)$c["id"] ?>">
                <button class="btn" type="submit">Approve</button>
              </form>

              <?php if(!empty($c["owner_user_id"])): ?>
              <form method="POST" action="admin_verify_cafe.php" onsubmit="return confirm('Approve + mark owner verified?');">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="cafe_id" value="<?= (int)$c["id"] ?>">
                <button class="btn" type="submit">Approve + Verify</button>
              </form>
              <?php endif; ?>

              <form method="POST" action="admin_reject_cafe.php" onsubmit="return confirm('Reject this cafe?');">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="cafe_id" value="<?= (int)$c["id"] ?>">
                <button class="btn secondary" type="submit">Reject</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <div class="cafe-card">
      <h3 style="margin-top:0;">Pending Photos</h3>
      <?php if(empty($pendingPhotos)): ?>
        <div class="small">No pending photos.</div>
      <?php else: ?>
        <?php foreach($pendingPhotos as $p): ?>
          <div class="menu-item" style="align-items:flex-start;">
            <div style="min-width:240px;">
              <div style="font-weight:1000;"><?= htmlspecialchars($p["cafe_name"]) ?></div>
              <div class="small">Photo #<?= (int)$p["id"] ?> • <?= htmlspecialchars($p["created_at"]) ?></div>
              <?php if(!empty($p["caption"])): ?>
                <div class="small" style="margin-top:6px;"><?= nl2br(htmlspecialchars($p["caption"])) ?></div>
              <?php endif; ?>
              <div style="margin-top:10px; border-radius:18px; overflow:hidden; border:1px solid rgba(255,255,255,.12);">
                <img src="<?= htmlspecialchars($p["photo_url"]) ?>" alt="Pending photo" style="width:100%; height:150px; object-fit:cover; display:block;">
              </div>
            </div>

            <div style="display:flex; gap:10px; flex-wrap:wrap;">
              <form method="POST" action="admin_approve_photo.php">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="photo_id" value="<?= (int)$p["id"] ?>">
                <button class="btn" type="submit">Approve</button>
              </form>

              <form method="POST" action="admin_delete_photo.php" onsubmit="return confirm('Delete this photo?');">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="photo_id" value="<?= (int)$p["id"] ?>">
                <button class="btn secondary" type="submit">Delete</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

  </div>

  <div class="cafe-card" style="margin-top:14px;">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
      <h3 style="margin:0;">Admin Inbox (Contact Messages)</h3>
      <div class="small">Reply from here → user gets a notification.</div>
    </div>

    <?php if(empty($inbox)): ?>
      <div class="small" style="margin-top:10px;">No messages yet (or admin_messages table not created).</div>
    <?php else: ?>
      <div style="margin-top:12px; display:flex; flex-direction:column; gap:12px;">
        <?php foreach($inbox as $m): ?>
          <div class="review-item">
            <div class="review-top">
              <div style="font-weight:1000;">
                <?= safe($m['subject'] ?: 'No subject') ?>
              </div>
              <span class="pill"><?= safe($m['status'] ?? 'new') ?></span>
            </div>

            <div class="small" style="margin-top:8px; opacity:.85;">
              From: <b><?= safe($m['name']) ?></b> (<?= safe($m['email']) ?>)
              <?php if(!empty($m['account_name'])): ?>
                • Account: <?= safe($m['account_name']) ?> (<?= safe($m['user_role'] ?? '') ?>)
              <?php endif; ?>
              • <?= safe($m['created_at']) ?>
            </div>

            <div style="margin-top:10px; line-height:1.7; white-space:pre-wrap;">
              <?= safe($m['message']) ?>
            </div>

            <?php if(!empty($m['admin_reply'])): ?>
              <div class="warn" style="margin-top:12px;">
                <b>Admin Reply</b>
                <div class="small" style="margin-top:6px; white-space:pre-wrap;"><?= safe($m['admin_reply']) ?></div>
                <?php if(!empty($m['replied_at'])): ?>
                  <div class="small" style="opacity:.75; margin-top:6px;">Replied at: <?= safe($m['replied_at']) ?></div>
                <?php endif; ?>
              </div>
            <?php endif; ?>

            <form method="POST" action="admin_reply_message.php" style="margin-top:12px;">
              <input type="hidden" name="csrf" value="<?= safe(csrf_token()) ?>">
              <input type="hidden" name="msg_id" value="<?= (int)$m['id'] ?>">

              <div class="field" style="margin-bottom:10px;">
                <label style="display:block; margin-bottom:6px; font-weight:900;">Reply</label>
                <textarea class="input" name="reply" rows="3" placeholder="Type your reply..." style="border-radius:16px;"></textarea>
              </div>

              <button class="btn" type="submit">Send Reply</button>
            </form>

          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="detail-grid" style="margin-top:14px;">
    <div class="cafe-card">
      <h3 style="margin-top:0;">Reported Photos</h3>
      <?php if(empty($photoReports)): ?>
        <div class="small">No photo reports (or photo_reports table not created).</div>
      <?php else: ?>
        <?php foreach($photoReports as $pr): ?>
          <div class="review-item">
            <div class="review-top">
              <div style="font-weight:1000;"><?= htmlspecialchars($pr["cafe_name"]) ?> • Photo #<?= (int)$pr["photo_id"] ?></div>
              <span class="pill">Reported</span>
            </div>

            <div class="small" style="margin-top:8px;"><b>Reason:</b> <?= htmlspecialchars($pr["reason"]) ?></div>
            <div class="small" style="margin-top:6px; opacity:.8;">By: <?= htmlspecialchars($pr["reporter_name"]) ?> • <?= htmlspecialchars($pr["reported_at"]) ?></div>

            <div style="margin-top:10px; border-radius:18px; overflow:hidden; border:1px solid rgba(255,255,255,.12);">
              <img src="<?= htmlspecialchars($pr["photo_url"]) ?>" alt="Reported photo" style="width:100%; height:170px; object-fit:cover; display:block;">
            </div>

            <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:10px;">
              <form method="POST" action="admin_delete_photo.php" onsubmit="return confirm('Delete this photo?');">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="photo_id" value="<?= (int)$pr["photo_id"] ?>">
                <button class="btn" type="submit">Delete Photo</button>
              </form>
              <a class="btn secondary" href="cafe_detail.php?id=<?= (int)$pr["cafe_id"] ?>">Open Cafe</a>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <div class="cafe-card">
      <h3 style="margin-top:0;">Quick Tips</h3>
      <div class="small" style="line-height:1.7;">
        • Approve only real cafes (avoid duplicates).<br>
        • Verify owners after checking cafe legitimacy.<br>
        • Delete inappropriate photos and abusive reviews.<br>
        • Use “Open Cafe” to inspect listing details.
      </div>
    </div>
  </div>

  <div class="detail-grid" style="margin-top:14px;">

    <div class="cafe-card">
      <h3 style="margin-top:0;">Owner Reported Reviews</h3>
      <?php if(empty($reports)): ?>
        <div class="small">No reported reviews.</div>
      <?php else: ?>
        <?php foreach($reports as $rp): ?>
          <div class="review-item">
            <div class="review-top">
              <div style="font-weight:1000;">
                <?= htmlspecialchars($rp["cafe_name"]) ?> • Review by <?= htmlspecialchars($rp["reviewer_name"]) ?>
              </div>
              <span class="pill">Reported</span>
            </div>

            <div class="small" style="margin-top:6px;"><b>Rating:</b> <?= (int)$rp["rating"] ?>/5</div>
            <div class="small" style="margin-top:6px;"><?= nl2br(htmlspecialchars($rp["comment"])) ?></div>
            <div class="small" style="margin-top:8px; opacity:.75;">Reported at: <?= htmlspecialchars($rp["reported_at"]) ?></div>

            <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:10px;">
              <!-- Remove = delete (since reviews table has no status column) -->
              <form method="POST" action="admin_hide_review.php" onsubmit="return confirm('Remove this review? (It will be deleted)');">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="review_id" value="<?= (int)$rp["review_id"] ?>">
                <button class="btn" type="submit">Remove</button>
              </form>

              <form method="POST" action="admin_delete_review.php" onsubmit="return confirm('Delete this review permanently?');">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="review_id" value="<?= (int)$rp["review_id"] ?>">
                <input type="hidden" name="cafe_id" value="<?= (int)$rp["cafe_id"] ?>">
                <button class="btn secondary" type="submit">Delete</button>
              </form>

              <a class="btn secondary" href="cafe_detail.php?id=<?= (int)$rp["cafe_id"] ?>">Open Cafe</a>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <div class="cafe-card">
      <h3 style="margin-top:0;">Recent Reviews</h3>
      <?php if(empty($recentReviews)): ?>
        <div class="small">No reviews found.</div>
      <?php else: ?>
        <?php foreach($recentReviews as $rv): ?>
          <div class="review-item">
            <div class="review-top">
              <div style="font-weight:1000;">
                <?= htmlspecialchars($rv["cafe_name"]) ?> • <?= htmlspecialchars($rv["reviewer_name"]) ?>
              </div>
              <span class="pill"><?= htmlspecialchars(date('M j, Y', strtotime($rv['created_at']))) ?></span>
            </div>

            <div class="small" style="margin-top:6px;">
              <b><?= stars($rv["rating"]) ?></b> (<?= (int)$rv["rating"] ?>/5)
            </div>
            <div class="small" style="margin-top:8px;"><?= nl2br(htmlspecialchars($rv["comment"])) ?></div>

            <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:10px;">
              <form method="POST" action="admin_hide_review.php" onsubmit="return confirm('Remove this review?');">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="review_id" value="<?= (int)$rv["id"] ?>">
                <button class="btn" type="submit">Remove</button>
              </form>

              <form method="POST" action="admin_delete_review.php" onsubmit="return confirm('Delete permanently?');">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="review_id" value="<?= (int)$rv["id"] ?>">
                <input type="hidden" name="cafe_id" value="<?= (int)$rv["cafe_id"] ?>">
                <button class="btn secondary" type="submit">Delete</button>
              </form>

              <a class="btn secondary" href="cafe_detail.php?id=<?= (int)$rv["cafe_id"] ?>">Open Cafe</a>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

  </div>

</div>
</body>
</html>
