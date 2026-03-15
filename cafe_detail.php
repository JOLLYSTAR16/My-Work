<?php
require_once "db.php";
require_login();

$user = current_user($pdo);

$cafe_id = (int)($_GET["id"] ?? 0);
if ($cafe_id <= 0) {
  header("Location: home.php");
  exit;
}

// -------- Helpers (Open Now + grade mapping) --------
function nb_parse_time_12h(string $s){
  $s = strtoupper(trim($s));
  $s = preg_replace('/\s+/', '', $s);
  if ($s === '') return null;

  if (preg_match('/^(\d{1,2}):(\d{2})$/', $s, $m)){
    $h = (int)$m[1]; $min = (int)$m[2];
    if ($h < 0 || $h > 23 || $min < 0 || $min > 59) return null;
    return [$h, $min];
  }

  if (!preg_match('/^(\d{1,2})(?::(\d{2}))?(AM|PM)$/', $s, $m)) return null;
  $h = (int)$m[1];
  $min = isset($m[2]) && $m[2] !== '' ? (int)$m[2] : 0;
  $ampm = $m[3];
  if ($h < 1 || $h > 12 || $min < 0 || $min > 59) return null;

  if ($ampm === 'AM') { if ($h === 12) $h = 0; }
  else { if ($h !== 12) $h += 12; }
  return [$h, $min];
}

function nb_open_now(?string $openingHours): array {
  $oh = trim((string)$openingHours);
  if ($oh === '') return [null, 'Hours not set'];
  $u = strtoupper($oh);
  if (strpos($u, '24') !== false && (strpos($u, '7') !== false || strpos($u, 'H') !== false)) return [true, 'Open 24×7'];
  if (strpos($u, 'CLOSED') !== false) return [false, 'Closed'];

  $parts = preg_split('/\s*-\s*/', $oh);
  if (!$parts || count($parts) < 2) return [null, $oh];
  $start = nb_parse_time_12h($parts[0]);
  $end = nb_parse_time_12h($parts[1]);
  if (!$start || !$end) return [null, $oh];

  $now = new DateTime('now');
  $today = $now->format('Y-m-d');
  $startDt = new DateTime($today . sprintf(' %02d:%02d:00', $start[0], $start[1]));
  $endDt = new DateTime($today . sprintf(' %02d:%02d:00', $end[0], $end[1]));

  if ($endDt <= $startDt) {
    $endDt->modify('+1 day');
    if ($now < $startDt) $startDt->modify('-1 day');
  }

  $isOpen = ($now >= $startDt && $now <= $endDt);
  return [$isOpen, $oh];
}

function grade_to_score(string $g): int {
  $g = strtoupper(trim($g));
  return match($g) {
    'A' => 5, 'B' => 4, 'C' => 3, 'D' => 2, 'E' => 1, 'F' => 0,
    default => 0
  };
}

function score_to_grade($n): string {
  $n = (int)$n;
  if ($n >= 5) return 'A';
  if ($n === 4) return 'B';
  if ($n === 3) return 'C';
  if ($n === 2) return 'D';
  if ($n === 1) return 'E';
  return 'F';
}

$msg = "";
$err = "";

// -------- Fetch cafe --------
$stmt = $pdo->prepare("SELECT c.*, u.name AS owner_name FROM cafes c LEFT JOIN users u ON u.id=c.owner_user_id WHERE c.id=?");
$stmt->execute([$cafe_id]);
$cafe = $stmt->fetch();
if (!$cafe) {
  header("Location: home.php");
  exit;
}

$isAdmin = (($user['role'] ?? '') === 'admin');
$isCafeOwner = ((int)($cafe['owner_user_id'] ?? 0) === (int)$user['id']);
$canViewUnapproved = $isAdmin || $isCafeOwner;
if (($cafe['status'] ?? 'pending') !== 'approved' && !$canViewUnapproved) {
  header("Location: home.php");
  exit;
}

$isOwnerOfCafe = $isCafeOwner;

$tagList = array_values(array_filter(array_map('trim', explode(',', (string)($cafe['tags'] ?? '')))));
[$isOpenNow, $hoursLabel] = nb_open_now($cafe['opening_hours'] ?? null);

$mapQuery = trim(($cafe["address"] ?? "") . ", " . ($cafe["locality"] ?? ""));
$mapUrl = "https://www.google.com/maps?q=" . urlencode($mapQuery) . "&output=embed";

// -------- Menu --------
$menuStmt = $pdo->prepare("SELECT * FROM menu_items WHERE cafe_id = ? ORDER BY category, item_name");
$menuStmt->execute([$cafe_id]);
$menu_items = $menuStmt->fetchAll();

// -------- Review submission (customer) --------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['post_review'])) {
  if (!csrf_validate()) {
    $err = "Security check failed. Refresh and try again.";
  } else {
    $rating = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    $coffee = grade_to_score((string)($_POST['coffee_quality'] ?? 'F'));
    $amb = grade_to_score((string)($_POST['ambiance'] ?? 'F'));
    $service = grade_to_score((string)($_POST['service'] ?? 'F'));
    $value = grade_to_score((string)($_POST['value'] ?? 'F'));

    if ($rating < 1 || $rating > 5) {
      $err = "Please choose a rating.";
    } elseif (mb_strlen($comment) < 2) {
      $err = "Please write a small review.";
    } else {
      // One review per user per cafe (uniq_user_review). If it already exists, update it.
      $ins = $pdo->prepare("INSERT INTO reviews (cafe_id, user_id, rating, comment, coffee_quality, ambiance, service, value)
                            VALUES (?,?,?,?,?,?,?,?)
                            ON DUPLICATE KEY UPDATE
                              rating=VALUES(rating),
                              comment=VALUES(comment),
                              coffee_quality=VALUES(coffee_quality),
                              ambiance=VALUES(ambiance),
                              service=VALUES(service),
                              value=VALUES(value),
                              created_at=NOW()");
      $ins->execute([$cafe_id, (int)$user['id'], $rating, $comment, $coffee, $amb, $service, $value]);
      header("Location: cafe_detail.php?id=" . $cafe_id);
      exit;
    }
  }
}

// -------- Owner reply (needs review_replies table) --------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_reply'])) {
  if (!$isOwnerOfCafe) {
    $err = "Only the cafe owner can reply to reviews.";
  } elseif (!csrf_validate()) {
    $err = "Security check failed. Refresh and try again.";
  } else {
    $reviewId = (int)($_POST['review_id'] ?? 0);
    $reply = trim($_POST['reply_text'] ?? '');

    if ($reviewId <= 0) {
      $err = "Invalid review.";
    } elseif (mb_strlen($reply) < 2) {
      $err = "Reply is too short.";
    } else {
      $chk = $pdo->prepare("SELECT id FROM reviews WHERE id=? AND cafe_id=?");
      $chk->execute([$reviewId, $cafe_id]);
      if (!$chk->fetch()) {
        $err = "Invalid review.";
      } else {
        try {
          $up = $pdo->prepare("INSERT INTO review_replies (review_id, cafe_id, owner_user_id, reply_text)
                               VALUES (?,?,?,?)
                               ON DUPLICATE KEY UPDATE reply_text=VALUES(reply_text)");
          $up->execute([$reviewId, $cafe_id, (int)$user['id'], $reply]);
          header("Location: cafe_detail.php?id=" . $cafe_id);
          exit;
        } catch (Exception $e) {
          $err = "Reply system not set up yet. Create the review_replies table first.";
        }
      }
    }
  }
}

// -------- Photos --------
$photoStmt = $pdo->prepare("SELECT * FROM cafe_photos WHERE cafe_id=? AND status='approved' ORDER BY created_at DESC");
$photoStmt->execute([$cafe_id]);
$photos = $photoStmt->fetchAll();

// -------- Reviews + Stats --------
$reviewStmt = $pdo->prepare("SELECT r.*, u.name AS user_name
                             FROM reviews r
                             JOIN users u ON u.id=r.user_id
                             WHERE r.cafe_id=?
                             ORDER BY r.created_at DESC
                             LIMIT 80");
$reviewStmt->execute([$cafe_id]);
$reviews = $reviewStmt->fetchAll();

$statsStmt = $pdo->prepare("SELECT AVG(rating) avg_rating,
                                   COUNT(*) total_reviews,
                                   AVG(coffee_quality) avg_coffee,
                                   AVG(ambiance) avg_ambiance,
                                   AVG(service) avg_service,
                                   AVG(value) avg_value
                            FROM reviews WHERE cafe_id=?");
$statsStmt->execute([$cafe_id]);
$stats = $statsStmt->fetch();

$avgRating = $stats['avg_rating'] !== null ? (float)$stats['avg_rating'] : 0.0;
$totalReviews = (int)($stats['total_reviews'] ?? 0);

// Replies
$replyByReviewId = [];
try {
  $rr = $pdo->prepare("SELECT review_id, reply_text, created_at FROM review_replies WHERE cafe_id=?");
  $rr->execute([$cafe_id]);
  foreach ($rr->fetchAll() as $row) {
    $replyByReviewId[(int)$row['review_id']] = $row;
  }
} catch (Exception $e) {}

$workScore = 0;
if ($totalReviews > 0) {
  $workScore = round(((float)($stats['avg_ambiance'] ?? 0) + (float)($stats['avg_service'] ?? 0) + (float)($stats['avg_value'] ?? 0)) / 3, 1);
}

function safe($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

// Helper function to get photo source
function getPhotoSrc($photo) {
  if (!empty($photo['photo_data'])) {
    return "get_photo.php?id=" . (int)$photo['id'];
  } elseif (!empty($photo['photo_url'])) {
    return safe($photo['photo_url']);
  }
  return '';
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= safe($cafe['name']) ?> - Nearbytes</title>
  <link rel="stylesheet" href="styles.css?v=900">
</head>
<body>

<div class="bg"></div>
<div class="bg-pattern"></div>
<div class="steam"></div>

<div class="container page">
  <div class="topbar">
    <div class="topbar-left">
      <img src="assets/logo.png" alt="Nearbytes">
      <div>
        <b>NEARBYTES</b>
        <div class="small">Cafe details</div>
      </div>
    </div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <a class="btn secondary" href="home.php">Back</a>
      <a class="btn secondary" href="logout.php">Logout</a>
    </div>
  </div>

  <?php if ($err): ?><div class="error" style="margin-top:12px;"><?= safe($err) ?></div><?php endif; ?>
  <?php if ($msg): ?><div class="success" style="margin-top:12px;"><?= safe($msg) ?></div><?php endif; ?>

  <div class="cafe-card" style="margin-top:14px;">
    <div class="cafe-head">
      <div>
        <h1 class="cafe-title-xl">
          <?= safe($cafe['name']) ?>
          <?php if (!empty($cafe['verified'])): ?>
            <span class="pill pill-verify">✅ Owner Verified</span>
          <?php endif; ?>
          <?php if ($isOpenNow === true): ?>
            <span class="pill pill-open">🟢 Open Now</span>
          <?php elseif ($isOpenNow === false): ?>
            <span class="pill pill-closed">🔴 Closed</span>
          <?php endif; ?>
        </h1>
        <div class="small" style="margin-top:6px;">
          📍 <?= safe($cafe['address'] ?: 'Address not set') ?> • <b><?= safe($cafe['locality'] ?? '') ?></b>
        </div>
        <div class="small" style="margin-top:8px;">
          <b>Owner:</b> <?= safe($cafe['owner_name'] ?? '—') ?>
        </div>

        <?php if (!empty($tagList)): ?>
          <div style="margin-top:10px;">
            <?php foreach ($tagList as $t): ?>
              <span class="badge"><?= safe($t) ?></span>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div class="pill-row" style="margin-top:12px;">
          <?php if ($workScore > 0): ?>
            <span class="pill">💼 Work score: <?= safe($workScore) ?>/5</span>
          <?php endif; ?>
          <?php if (!empty($cafe['opening_hours'])): ?>
            <span class="pill">⏱️ <?= safe($cafe['opening_hours']) ?></span>
          <?php endif; ?>
          <?php if (!empty($cafe['contact_phone'])): ?>
            <span class="pill">📞 <?= safe($cafe['contact_phone']) ?></span>
          <?php endif; ?>
        </div>
      </div>

      <div class="rating-bubble">
        <div class="rb-num"><?= number_format($avgRating, 1) ?></div>
        <div class="rb-sub"><?= $totalReviews ?> review(s)</div>
      </div>
    </div>

    <?php if (!empty($cafe['description'])): ?>
      <div class="desc" style="margin-top:14px;">
        <?= nl2br(safe($cafe['description'])) ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="detail-grid" style="margin-top:14px;">

    <div>
      <div class="cafe-card">
        <h3 style="margin-top:0;">More Details</h3>
        <div class="small" style="line-height:1.8;">
          <?php if (!empty($cafe['contact_email'])): ?><div><b>Email:</b> <?= safe($cafe['contact_email']) ?></div><?php endif; ?>
          <?php if (!empty($cafe['website'])): ?><div><b>Website:</b> <a href="<?= safe($cafe['website']) ?>" target="_blank" rel="noopener"><?= safe($cafe['website']) ?></a></div><?php endif; ?>
          <?php if (!empty($cafe['latitude']) && !empty($cafe['longitude'])): ?>
            <div><b>Coordinates:</b> <?= safe($cafe['latitude']) ?>, <?= safe($cafe['longitude']) ?></div>
          <?php endif; ?>
          <?php if (($cafe['status'] ?? '') === 'pending'): ?>
            <div style="margin-top:8px;"><span class="pill pill-hold">⏳ Listing on hold (admin approval)</span></div>
          <?php endif; ?>
        </div>

        <div class="rating-break" style="margin-top:14px;">
          <div class="rb-head">Rating Breakdown (average grade)</div>
          <div class="rb-list">
            <div><span>Coffee</span><b><?= safe(score_to_grade((int)round($stats['avg_coffee'] ?? 0))) ?></b></div>
            <div><span>Ambience</span><b><?= safe(score_to_grade((int)round($stats['avg_ambiance'] ?? 0))) ?></b></div>
            <div><span>Service</span><b><?= safe(score_to_grade((int)round($stats['avg_service'] ?? 0))) ?></b></div>
            <div><span>Value</span><b><?= safe(score_to_grade((int)round($stats['avg_value'] ?? 0))) ?></b></div>
          </div>
        </div>
      </div>

      <div class="cafe-card" style="margin-top:14px;">
        <h3 style="margin-top:0;">Menu</h3>
        <?php if (empty($menu_items)): ?>
          <div class="small">No menu items yet.</div>
        <?php else: ?>
          <?php foreach ($menu_items as $m): ?>
            <div class="menu-item">
              <div>
                <b><?= safe($m['item_name']) ?></b>
                <div class="small"><?= safe($m['category'] ?? 'Item') ?></div>
              </div>
              <b>₹<?= number_format((int)$m['price']) ?></b>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <div class="cafe-card" style="margin-top:14px;">
        <h3 style="margin-top:0;">Leave a Review</h3>
        <form method="POST" class="review-form">
          <input type="hidden" name="csrf" value="<?= safe(csrf_token()) ?>">

          <label class="lbl">Overall Rating</label>
          <div class="star-rating" aria-label="Rating">
            <?php for ($i=5; $i>=1; $i--): ?>
              <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>">
              <label for="star<?= $i ?>" title="<?= $i ?> stars">★</label>
            <?php endfor; ?>
          </div>

          <div class="form-grid" style="margin-top:12px;">
            <?php foreach (['coffee_quality'=>'Coffee','ambiance'=>'Ambience','service'=>'Service','value'=>'Value'] as $k=>$label): ?>
              <div>
                <label class="lbl"><?= $label ?> (A–F)</label>
                <select class="in" name="<?= $k ?>">
                  <?php foreach (['A','B','C','D','E','F'] as $g): ?>
                    <option value="<?= $g ?>"><?= $g ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            <?php endforeach; ?>
          </div>

          <label class="lbl" style="margin-top:12px;">Comment</label>
          <textarea class="in" name="comment" rows="4" placeholder="Tell others what you liked (or what to improve)"></textarea>

          <button class="btn" name="post_review" style="margin-top:12px;">Post Review</button>
        </form>
      </div>

      <div class="cafe-card" style="margin-top:14px;">
        <h3 style="margin-top:0;">Reviews</h3>

        <?php if (empty($reviews)): ?>
          <div class="small">No reviews yet.</div>
        <?php else: ?>
          <?php foreach ($reviews as $r): $rid=(int)$r['id']; ?>
            <div class="review-box">
              <div style="display:flex; justify-content:space-between; gap:10px; align-items:flex-start;">
                <div>
                  <b><?= safe($r['user_name']) ?></b>
                  <div class="small" style="margin-top:4px;">⭐ <?= (int)$r['rating'] ?>/5 • <?= date("M j, Y", strtotime($r['created_at'])) ?></div>
                </div>
                <!-- grade-row removed from the card header (keeps UI clean) -->
              </div>

              <div style="margin-top:10px; line-height:1.7;">
                <?= nl2br(safe($r['comment'])) ?>
              </div>

              <?php if (isset($replyByReviewId[$rid])): ?>
                <div class="owner-reply">
                  <div class="small" style="font-weight:900;">Owner Reply</div>
                  <div class="small" style="margin-top:6px; opacity:.95;">
                    <?= nl2br(safe($replyByReviewId[$rid]['reply_text'])) ?>
                  </div>
                </div>
              <?php endif; ?>

              <?php if ($isOwnerOfCafe): ?>
                <form method="POST" style="margin-top:12px;">
                  <input type="hidden" name="csrf" value="<?= safe(csrf_token()) ?>">
                  <input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>">
                  <label class="lbl">Reply as Owner</label>
                  <textarea class="in" name="reply_text" rows="3" placeholder="Thanks for the review! We'll improve..."><?= safe($replyByReviewId[$rid]['reply_text'] ?? '') ?></textarea>
                  <button class="btn secondary" name="save_reply" style="margin-top:10px;">Post Reply</button>
                </form>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

    </div>

    <div>
      <div class="cafe-card">
        <h3 style="margin-top:0;">Photos</h3>
        <?php if (empty($photos)): ?>
          <div class="small">No approved photos yet.</div>
        <?php else: ?>
          <div class="photo-grid" style="margin-top:10px;">
            <?php foreach ($photos as $p): ?>
              <div class="photo-card">
                <img src="<?= getPhotoSrc($p) ?>" alt="Photo" data-photo-id="<?= (int)$p['id'] ?>">
                <?php if (!empty($p['caption'])): ?>
                  <div class="photo-meta"><span class="small"><?= safe($p['caption']) ?></span></div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="cafe-card" style="margin-top:14px;">
        <h3 style="margin-top:0;">Location</h3>
        <div class="map-wrap">
          <iframe
            src="<?= safe($mapUrl) ?>"
            width="100%"
            height="260"
            style="border:0; display:block;"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>

        <a class="btn secondary" style="margin-top:12px; width:100%; text-align:center; display:inline-block;"
           href="https://www.google.com/maps/search/?api=1&query=<?= urlencode($mapQuery) ?>" target="_blank" rel="noopener">
          Open in Google Maps
        </a>
      </div>
    </div>

  </div>

</div>

<!-- Photo Lightbox (Google Reviews style) -->
<div id="imgModal" class="img-modal" aria-hidden="true">
  <button class="img-close" type="button" aria-label="Close">✕</button>
  <div class="img-stage">
    <img id="imgModalImg" src="" alt="Photo preview">
    <div id="imgModalCap" class="img-cap"></div>
  </div>
</div>

<script>
  (function(){
    const modal = document.getElementById('imgModal');
    const modalImg = document.getElementById('imgModalImg');
    const modalCap = document.getElementById('imgModalCap');
    const closeBtn = modal.querySelector('.img-close');

    function openModal(src, cap){
      modalImg.src = src;
      modalCap.textContent = cap || '';
      modal.classList.add('open');
      modal.setAttribute('aria-hidden','false');
      document.body.style.overflow = 'hidden';
    }
    function closeModal(){
      modal.classList.remove('open');
      modal.setAttribute('aria-hidden','true');
      modalImg.src = '';
      document.body.style.overflow = '';
    }

    document.querySelectorAll('.photo-card img').forEach(img => {
      img.style.cursor = 'zoom-in';
      img.addEventListener('click', () => {
        const cap = img.closest('.photo-card')?.querySelector('.photo-meta .small')?.textContent;
        openModal(img.src, cap);
      });
    });

    closeBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
    window.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(); });
  })();
</script>

</body>
</html>
