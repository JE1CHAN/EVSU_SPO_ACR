<?php
/**
 * Root Entry Router
 * Redirects authenticated users to their role-specific workspace.
 */
require_once __DIR__ . '/config/db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit;
}

if (($_SESSION['role'] ?? '') === 'admin') {
    header('Location: admin/dashboard.php');
} else {
    header('Location: member/dashboard.php');
}
exit;