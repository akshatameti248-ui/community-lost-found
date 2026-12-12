<?php
/**
 * User Registration Page
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isUserLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$pageTitle = 'Create Account';
$activePage = 'register';
$errors = [];

$fullName      = trim($_POST['full_name'] ?? '');
$email         = trim($_POST['email'] ?? '');
$phone         = trim($_POST['phone'] ?? '');
$communityName = trim($_POST['community_name'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security token mismatch. Please try again.';
    } else {
        $password        = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($fullName === '' || mb_strlen($fullName) < 2) {
            $errors[] = 'Full Name must be at least 2 characters.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid Email Address.';
        }
        if ($phone === '' || !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
            $errors[] = 'Please enter a valid Phone Number (7–20 digits).';
        }
        if ($communityName === '' || mb_strlen($communityName) < 2) {
            $errors[] = 'Please enter your Community or College Name.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters long.';
        }
        if ($password !== $confirmPassword) {
            $errors[] = 'Password and Confirm Password do not match.';
        }

        if (empty($errors)) {
            $check = $pdo->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
            $check->execute([$email]);
            if ($check->fetch()) {
                $errors[] = 'An account with this email address already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare(
                    'INSERT INTO users (full_name, email, phone, password_hash, community_name, status)
                     VALUES (?, ?, ?, ?, ?, "Active")'
                );
                $stmt->execute([$fullName, $email, $phone, $hash, $communityName]);
                $newUserId = (int) $pdo->lastInsertId();

                logActivity($pdo, 'User', $newUserId, $fullName, 'User Registered', "New account created ({$communityName})");

                loginUserSession([
                    'user_id'        => $newUserId,
                    'full_name'      => $fullName,
                    'email'          => $email,
                    'phone'          => $phone,
                    'community_name' => $communityName,
                ]);

                setFlash('success', 'Welcome to Community Lost & Found, ' . $fullName . '! Your account is ready.');
                header('Location: dashboard.php');
                exit;
            }
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="auth-wrapper" style="max-width:600px;">
      <div class="panel">
        <div class="panel-header">
          <div>
            <h2>Create Community Account</h2>
            <p class="field-hint" style="margin:4px 0 0;">Join students, staff, security teams, and neighbors to report &amp; recover items.</p>
          </div>
          <span class="info-icon" style="margin:0;"><?= icon('user', 'icon-lg') ?></span>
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

        <form action="register.php" method="post" data-validate="true">
          <?= csrfField() ?>

          <div class="form-grid" style="margin-bottom:16px;">
            <div class="form-group">
              <label for="full_name">Full Name <span class="req">*</span></label>
              <input type="text" id="full_name" name="full_name" required value="<?= e($fullName) ?>" placeholder="e.g., Aarav Sharma">
            </div>

            <div class="form-group">
              <label for="email">Email Address <span class="req">*</span></label>
              <input type="email" id="email" name="email" required value="<?= e($email) ?>" placeholder="you@college.edu">
            </div>

            <div class="form-group">
              <label for="phone">Phone Number <span class="req">*</span></label>
              <input type="tel" id="phone" name="phone" required value="<?= e($phone) ?>" placeholder="e.g., 9876543210">
            </div>

            <div class="form-group">
              <label for="community_name">Community / College Name <span class="req">*</span></label>
              <input type="text" id="community_name" name="community_name" required value="<?= e($communityName) ?>" placeholder="e.g., Greenfield Engineering College">
            </div>

            <div class="form-group">
              <label for="password">Password <span class="req">*</span></label>
              <input type="password" id="password" name="password" required data-min-len="6" placeholder="Minimum 6 characters">
            </div>

            <div class="form-group">
              <label for="confirm_password">Confirm Password <span class="req">*</span></label>
              <input type="password" id="confirm_password" name="confirm_password" required placeholder="Re-enter password">
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">
            <?= icon('check-circle', 'icon-sm') ?> Register Account
          </button>
        </form>

        <p style="text-align:center; margin:18px 0 0; font-size:0.92rem; color:var(--text-muted);">
          Already have an account? <a href="login.php"><strong>Log in here</strong></a>
        </p>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
