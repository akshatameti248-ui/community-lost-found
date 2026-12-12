<?php
/**
 * User Login Page
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isUserLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$pageTitle = 'Member Login';
$activePage = 'login';
$errors = [];
$email = trim($_POST['email'] ?? '');

// Allow safe local redirect target only
$allowedNext = ['dashboard.php', 'report-lost.php', 'report-found.php', 'my-reports.php', 'browse-items.php'];
$next = $_GET['next'] ?? ($_POST['next'] ?? 'dashboard.php');
if (!in_array($next, $allowedNext, true)) {
    $next = 'dashboard.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security token expired. Please try again.';
    } else {
        $password = $_POST['password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if ($password === '') {
            $errors[] = 'Please enter your password.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                if ($user['status'] !== 'Active') {
                    $errors[] = 'Your account is currently suspended. Please contact an administrator.';
                } else {
                    loginUserSession($user);
                    logActivity($pdo, 'User', (int) $user['user_id'], $user['full_name'], 'User Logged In', 'Signed into member portal');
                    setFlash('success', 'Welcome back, ' . $user['full_name'] . '!');
                    header('Location: ' . $next);
                    exit;
                }
            } else {
                $errors[] = 'Invalid email address or password.';
            }
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="auth-wrapper">
      <div class="panel">
        <div class="panel-header">
          <div>
            <h2>Member Login</h2>
            <p class="field-hint" style="margin:4px 0 0;">Sign in to manage reports, view matches, and track recoveries.</p>
          </div>
          <span class="info-icon" style="margin:0;"><?= icon('lock', 'icon-lg') ?></span>
        </div>

        <?php if (!empty($errors)): ?>
          <div class="alert alert-error">
            <span class="alert-icon"><?= icon('alert-triangle') ?></span>
            <div class="alert-text">
              <?php foreach ($errors as $err): ?>
                <div><?= e($err) ?></div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <form action="login.php" method="post" data-validate="true">
          <?= csrfField() ?>
          <input type="hidden" name="next" value="<?= e($next) ?>">

          <div class="form-group">
            <label for="email">Email Address <span class="req">*</span></label>
            <input type="email" id="email" name="email" required value="<?= e($email) ?>" placeholder="you@college.edu">
          </div>

          <div class="form-group">
            <label for="password">Password <span class="req">*</span></label>
            <input type="password" id="password" name="password" required placeholder="Enter your password">
          </div>

          <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">
            Sign In to Dashboard
          </button>
        </form>

        <div class="demo-box">
          <strong>Demo Member Account:</strong><br>
          Email: <code>aarav@campus.edu</code> &bull; Password: <code>Password@123</code><br>
          <span class="field-hint">Are you an administrator? <a href="admin/login.php"><strong>Go to Admin Login &rarr;</strong></a></span>
        </div>

        <p style="text-align:center; margin:18px 0 0; font-size:0.92rem; color:var(--text-muted);">
          New to Community Lost &amp; Found? <a href="register.php"><strong>Create an account</strong></a>
        </p>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
