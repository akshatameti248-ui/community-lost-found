<?php
/**
 * User Logout Handler
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isUserLoggedIn()) {
    logActivity($pdo, 'User', currentUserId(), $_SESSION['user_name'] ?? 'User', 'User Logged Out', 'Signed out of member session');
}

logoutUserSession();
setFlash('info', 'You have been logged out safely.');
header('Location: index.php');
exit;
