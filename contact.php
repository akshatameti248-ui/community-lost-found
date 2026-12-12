<?php
/**
 * Contact Us Page
 * Saves messages to MySQL `contact_messages` table and displays project support info.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Contact Us';
$activePage = 'contact';
$errors = [];

$name    = trim($_POST['name'] ?? ($_SESSION['user_name'] ?? ''));
$email   = trim($_POST['email'] ?? ($_SESSION['user_email'] ?? ''));
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        if ($name === '' || mb_strlen($name) < 2) {
            $errors[] = 'Please enter your name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if ($subject === '' || mb_strlen($subject) < 3) {
            $errors[] = 'Please enter a subject.';
        }
        if ($message === '' || mb_strlen($message) < 10) {
            $errors[] = 'Please write a message of at least 10 characters.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare(
                'INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$name, $email, $subject, $message]);

            logActivity($pdo, 'User', currentUserId(), $name, 'Contact Message Sent', "Subject: {$subject}");

            setFlash('success', 'Thank you for contacting us! Your message has been received by our support team.');
            header('Location: contact.php');
            exit;
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <h1>Contact &amp; Support</h1>
    <p>Questions about a lost item, verification help, or feedback for our campus &amp; community desk? Reach out below.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="two-col-wide">
      <div class="panel">
        <div class="panel-header">
          <h2>Send Us a Message</h2>
        </div>

        <?php if (!empty($errors)): ?>
          <div class="alert alert-error">
            <span class="alert-icon"><?= icon('alert-triangle') ?></span>
            <div class="alert-text">
              <ul style="margin:0 0 0 18px; padding:0;">
                <?php foreach ($errors as $err): ?>
                  <li><?= e($err) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>
        <?php endif; ?>

        <form action="contact.php" method="post" data-validate="true">
          <?= csrfField() ?>

          <div class="form-grid" style="margin-bottom:16px;">
            <div class="form-group">
              <label for="name">Your Name <span class="req">*</span></label>
              <input type="text" id="name" name="name" required value="<?= e($name) ?>" placeholder="Enter your full name">
            </div>
            <div class="form-group">
              <label for="email">Email Address <span class="req">*</span></label>
              <input type="email" id="email" name="email" required value="<?= e($email) ?>" placeholder="you@example.com">
            </div>
          </div>

          <div class="form-group">
            <label for="subject">Subject <span class="req">*</span></label>
            <input type="text" id="subject" name="subject" required value="<?= e($subject) ?>" placeholder="e.g., Claim verification inquiry or general support">
          </div>

          <div class="form-group">
            <label for="message">Message <span class="req">*</span></label>
            <textarea id="message" name="message" rows="5" required placeholder="Write your message or inquiry here..."><?= e($message) ?></textarea>
          </div>

          <button type="submit" class="btn btn-primary btn-lg"><?= icon('mail', 'icon-sm') ?> Send Message</button>
        </form>
      </div>

      <div style="display:grid; gap:20px; align-content:start;">
        <div class="panel">
          <div class="panel-header">
            <h3>Project &amp; Help Desk Details</h3>
          </div>
          <ul class="item-meta" style="gap:14px; font-size:0.95rem;">
            <li><?= icon('map-pin') ?> <span><strong>Campus Security &amp; Lost-Found Office:</strong><br>Ground Floor, Block A, Main Gate Help Desk</span></li>
            <li><?= icon('mail') ?> <span><strong>Support Email:</strong><br>support@communitylostfound.local</span></li>
            <li><?= icon('phone') ?> <span><strong>Helpline Number:</strong><br>+91 98765 00100</span></li>
            <li><?= icon('clock') ?> <span><strong>Support Hours:</strong><br>Monday – Saturday, 8:00 AM – 8:00 PM</span></li>
          </ul>
        </div>

        <div class="panel" style="background:var(--blue-light); border-color:var(--blue-soft);">
          <h3 style="margin-top:0; color:var(--navy);">Project Information</h3>
          <p style="margin-bottom:0; color:var(--text-muted); font-size:0.92rem;">
            <strong>Community Lost &amp; Found – Find It, Return It.</strong> is a centralized Community Lost and Found Information System built with HTML5, CSS3, JavaScript, PHP, and MySQL (XAMPP) to assist students, staff, security teams, and local residents in recovering misplaced belongings safely.
          </p>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
