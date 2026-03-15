<?php
require_once "db.php";

$success = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  // CSRF (only if user has a session; harmless for guests too)
  if (!csrf_validate()) {
    $error = "Security check failed. Please refresh and try again.";
  }

  if (!$error) {
  $name = trim($_POST["name"] ?? "");
  $email = trim($_POST["email"] ?? "");
  $subject = trim($_POST["subject"] ?? "");
  $message = trim($_POST["message"] ?? "");
  $type = $_POST["type"] ?? "general";

  if ($name === "" || $email === "" || $message === "") {
    $error = "Please fill in all required fields.";
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = "Please enter a valid email address.";
  } else {
    // In a real application, you would save this to database or send email
    // For now, we'll just show a success message
    $success = "Thank you for your message! We'll get back to you within 24 hours.";
    
    // Save to admin inbox (admin_messages)
    try {
      $uid = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
      $stmt = $pdo->prepare("INSERT INTO admin_messages (user_id, name, email, subject, message, msg_type, status, created_at)
                             VALUES (?, ?, ?, ?, ?, ?, 'new', NOW())");
      $stmt->execute([$uid, $name, $email, $subject, $message, $type]);
    } catch (Exception $e) {
      // Log error but don't show to user
      error_log("Contact form error: " . $e->getMessage());
    }
    
    // Clear form
    $_POST = [];
  }
  }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Contact Us - Nearbytes</title>
  <link rel="stylesheet" href="styles.css" />
  <link rel="preload" href="assets/bg1.jpg" as="image">
  <link rel="preload" href="assets/bg2.jpg" as="image">
  <link rel="preload" href="assets/bg3.jpg" as="image">
  <style>
    .contact-content {
      max-width: 900px;
      margin: 0 auto;
    }
    .contact-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 40px;
      margin-top: 30px;
    }
    @media (max-width: 768px) {
      .contact-grid {
        grid-template-columns: 1fr;
      }
    }
    .contact-info {
      background: var(--card);
      border-radius: 24px;
      padding: 30px;
      box-shadow: var(--shadow-soft);
    }
    .contact-method {
      display: flex;
      align-items: flex-start;
      gap: 15px;
      margin-bottom: 25px;
      padding-bottom: 25px;
      border-bottom: 1px solid rgba(165, 127, 114, 0.2);
    }
    .contact-method:last-child {
      border-bottom: none;
      margin-bottom: 0;
      padding-bottom: 0;
    }
    .contact-icon {
      width: 50px;
      height: 50px;
      background: linear-gradient(135deg, var(--accent), var(--coffee-mid));
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 20px;
      font-weight: bold;
    }
    .faq-section {
      margin-top: 40px;
    }
    .faq-item {
      background: var(--card);
      border-radius: 16px;
      padding: 20px;
      margin-bottom: 15px;
      box-shadow: var(--shadow-soft);
    }
    .faq-question {
      font-weight: 900;
      color: var(--coffee-dark);
      margin-bottom: 10px;
      cursor: pointer;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .faq-answer {
      color: var(--text-muted);
      line-height: 1.6;
      max-height: 0;
      overflow: hidden;
      transition: max-height 0.3s ease;
    }
    .faq-item.active .faq-answer {
      max-height: 500px;
    }
    .success {
      background: #E8F5E9;
      color: #2E7D32;
      padding: 15px;
      border-radius: 12px;
      margin-bottom: 20px;
      text-align: center;
      font-weight: 600;
    }
  </style>
</head>
<body>
  <div class="bg"></div>
  <div class="bg-pattern"></div>
  <div class="steam"></div>

  <div class="container page">
    <div class="topbar">
      <div class="topbar-left">
        <img src="assets/logo.png" alt="Nearbytes Logo">
        <div>
          <div style="font-weight:900; font-size:18px; letter-spacing:0.2px;">NEARBYTES</div>
          <div class="small">Customer Service</div>
        </div>
      </div>
      <div style="display: flex; gap: 10px;">
        <a class="btn secondary" href="about.php">About</a>
        <?php if (isset($_SESSION["user_id"])): ?>
          <a class="btn secondary" href="logout.php">Logout</a>
        <?php else: ?>
          <a class="btn secondary" href="login.php">Login</a>
        <?php endif; ?>
      </div>
    </div>

    <div class="contact-content">
      <h1 style="color: var(--coffee-dark); margin-bottom: 10px;">Contact Us</h1>
      <p style="color: var(--text-muted); margin-bottom: 30px;">
        Have questions, feedback, or need assistance? We're here to help!
      </p>

      <?php if ($success): ?>
        <div class="success"><?= htmlspecialchars($success) ?></div>
      <?php endif; ?>

      <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <div class="contact-grid">
        <div class="contact-info">
          <h2 style="color: var(--coffee-dark); margin-bottom: 25px;">Get in Touch</h2>
          
          <form method="POST">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
            <div class="field">
              <label>Full Name *</label>
              <input class="input" type="text" name="name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required placeholder="Your name">
            </div>

            <div class="field">
              <label>Email Address *</label>
              <input class="input" type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required placeholder="you@example.com">
            </div>

            <div class="field">
              <label>Subject</label>
              <input class="input" type="text" name="subject" value="<?= htmlspecialchars($_POST['subject'] ?? '') ?>" placeholder="How can we help?">
            </div>

            <div class="field">
              <label>Inquiry Type</label>
              <select class="input" name="type">
                <option value="general" <?= ($_POST['type'] ?? '') === 'general' ? 'selected' : '' ?>>General Inquiry</option>
                <option value="support" <?= ($_POST['type'] ?? '') === 'support' ? 'selected' : '' ?>>Technical Support</option>
                <option value="business" <?= ($_POST['type'] ?? '') === 'business' ? 'selected' : '' ?>>Business Inquiry</option>
                <option value="feedback" <?= ($_POST['type'] ?? '') === 'feedback' ? 'selected' : '' ?>>Feedback</option>
                <option value="report" <?= ($_POST['type'] ?? '') === 'report' ? 'selected' : '' ?>>Report an Issue</option>
              </select>
            </div>

            <div class="field">
              <label>Message *</label>
              <textarea class="input" name="message" rows="5" required placeholder="Tell us how we can help..." style="border-radius: 16px; min-height: 120px;"><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
            </div>

            <div class="form-actions">
              <button class="btn" type="submit">Send Message</button>
            </div>
          </form>
        </div>

        <div class="contact-info">
          <h2 style="color: var(--coffee-dark); margin-bottom: 25px;">Contact Information</h2>
          
          <div class="contact-method">
            <div class="contact-icon">📍</div>
            <div>
              <div style="font-weight: 900; color: var(--coffee-dark);">Visit Us</div>
              <div style="color: var(--text-muted); margin-top: 5px;">
                123 Coffee Street<br>
                Café District<br>
                Mumbai, India 400001
              </div>
            </div>
          </div>

          <div class="contact-method">
            <div class="contact-icon">📧</div>
            <div>
              <div style="font-weight: 900; color: var(--coffee-dark);">Email Us</div>
              <div style="color: var(--text-muted); margin-top: 5px;">
                support@nearbytes.com<br>
                business@nearbytes.com
              </div>
            </div>
          </div>

          <div class="contact-method">
            <div class="contact-icon">📞</div>
            <div>
              <div style="font-weight: 900; color: var(--coffee-dark);">Call Us</div>
              <div style="color: var(--text-muted); margin-top: 5px;">
                +91 98765 43210<br>
                Mon-Fri, 9 AM - 6 PM IST
              </div>
            </div>
          </div>

          <div class="contact-method">
            <div class="contact-icon">💬</div>
            <div>
              <div style="font-weight: 900; color: var(--coffee-dark);">Live Chat</div>
              <div style="color: var(--text-muted); margin-top: 5px;">
                Available 24/7<br>
                Click the chat icon in the corner
              </div>
            </div>
          </div>

          <div style="margin-top: 30px; padding: 20px; background: rgba(165, 127, 114, 0.1); border-radius: 12px;">
            <div style="font-weight: 900; color: var(--coffee-dark); margin-bottom: 10px;">Response Time</div>
            <div style="color: var(--text-muted); font-size: 14px;">
              We typically respond within:<br>
              • Email: 24 hours<br>
              • Live Chat: Instant<br>
              • Phone: During business hours
            </div>
          </div>
        </div>
      </div>

      <div class="faq-section">
        <h2 style="color: var(--coffee-dark); margin-bottom: 25px;">Frequently Asked Questions</h2>
        
        <div class="faq-item">
          <div class="faq-question">
            How do I add my cafe to Nearbytes?
            <span style="font-size: 20px;">+</span>
          </div>
          <div class="faq-answer">
            You can add your cafe by clicking on "Add Your Cafe" in the navigation menu. 
            You'll need to provide basic information about your cafe, location, and menu items. 
            Once submitted, our team will review and approve your listing within 48 hours.
          </div>
        </div>

        <div class="faq-item">
          <div class="faq-question">
            How can I update my cafe's information?
            <span style="font-size: 20px;">+</span>
          </div>
          <div class="faq-answer">
            Cafe owners can update their information by logging into their account and 
            accessing the cafe management dashboard. If you don't have an account yet, 
            please contact our business team at business@nearbytes.com.
          </div>
        </div>

        <div class="faq-item">
          <div class="faq-question">
            Are there any fees for listing my cafe?
            <span style="font-size: 20px;">+</span>
          </div>
          <div class="faq-answer">
            Basic listings on Nearbytes are completely free! We offer premium features 
            for cafes that want enhanced visibility and additional marketing tools. 
            Contact our business team for more information about premium options.
          </div>
        </div>

        <div class="faq-item">
          <div class="faq-question">
            How do reviews work on Nearbytes?
            <span style="font-size: 20px;">+</span>
          </div>
          <div class="faq-answer">
            Any registered user can leave a review for a cafe they've visited. 
            Reviews include ratings for coffee quality, ambiance, service, and value. 
            Cafe owners can respond to reviews to engage with their customers.
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    // FAQ toggle functionality
    document.querySelectorAll('.faq-question').forEach(question => {
      question.addEventListener('click', () => {
        const item = question.parentElement;
        item.classList.toggle('active');
        
        const plus = question.querySelector('span');
        plus.textContent = item.classList.contains('active') ? '−' : '+';
      });
    });
  </script>
</body>
</html>