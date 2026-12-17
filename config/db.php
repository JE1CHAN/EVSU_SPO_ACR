<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Manila');

$host = 'localhost';
$db   = 'evsu_spo_acr';
$user = 'root';
$pass = ''; // Update if your MySQL has a password

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = new mysqli($host, $user, $pass, $db);
    $conn->set_charset('utf8mb4');
} catch (Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../auth/login.php");
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if ($_SESSION['role'] !== 'admin') {
        header("Location: ../member/dashboard.php");
        exit;
    }
}

/**
 * Computes real-time monitoring status for a user in a given quarter.
 */
function computeEffectiveStatus($submissionStatus, $dateSubmitted, $deadline) {
    $now = new DateTime();
    $due = new DateTime($deadline);

    if (!empty($submissionStatus)) {
        $subDate = new DateTime($dateSubmitted);
        return ($subDate > $due) ? 'Late' : 'Submitted';
    }
    return ($now > $due) ? 'Missing' : 'Pending';
}
?>
