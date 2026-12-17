<?php
/**
 * Core Database Connection, Security Middleware, and Shared Domain Helpers
 * EVSU-OC SPO ACR Monitoring System
 */

// Harden session cookie settings before starting session
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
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
    error_log('EVSU_SPO_ACR DB Connection Error: ' . $e->getMessage());
    http_response_code(500);
    die('Unable to connect to the database. Please contact the system administrator.');
}

/**
 * Generates or retrieves the current user's anti-CSRF token.
 */
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Outputs a hidden CSRF input field for HTML forms.
 */
function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Validates the submitted CSRF token on POST requests.
 */
function verifyCsrf(): void {
    $submitted = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submitted)) {
        http_response_code(403);
        die('Invalid or expired security token. Please go back, refresh the page, and try again.');
    }
}

/**
 * Post-Redirect-Get (PRG) Flash Message Setter.
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type'    => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message,
    ];
}

/**
 * Retrieves and clears the current flash message.
 */
function getFlash(): ?array {
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Ensures the user is authenticated and their account is still active.
 */
function requireLogin(): void {
    global $conn;

    if (empty($_SESSION['user_id'])) {
        header('Location: ../auth/login.php');
        exit;
    }

    // Re-verify active status in DB so deactivated accounts are immediately locked out
    $uid = (int)$_SESSION['user_id'];
    $stmt = $conn->prepare('SELECT role, is_active FROM users WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (!$user || (int)$user['is_active'] !== 1) {
        session_unset();
        session_destroy();
        header('Location: ../auth/login.php?error=inactive');
        exit;
    }

    // Keep session role synced with DB in case an admin updated it
    $_SESSION['role'] = $user['role'];
}

/**
 * Ensures the authenticated user holds Admin privileges.
 */
function requireAdmin(): void {
    requireLogin();
    if (($_SESSION['role'] ?? '') !== 'admin') {
        header('Location: ../member/dashboard.php');
        exit;
    }
}

/**
 * Validates that a submitted URL is a safe HTTPS URL (blocks javascript: XSS payloads)
 * and restricts to valid web/Google Drive URLs.
 */
function validateDriveUrl(string $url): bool {
    $url = trim($url);
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }

    $parts = parse_url($url);
    $scheme = strtolower($parts['scheme'] ?? '');
    $host   = strtolower($parts['host'] ?? '');

    if ($scheme !== 'https') {
        return false;
    }

    // Allow Google Drive / Google Docs links (including subdomains)
    $allowedHosts = ['drive.google.com', 'docs.google.com'];
    foreach ($allowedHosts as $allowed) {
        if ($host === $allowed || str_ends_with($host, '.' . $allowed)) {
            return true;
        }
    }

    return false;
}

/**
 * Computes real-time monitoring status for a user in a given quarter.
 * Respects explicit admin manual overrides; otherwise computes from deadline.
 */
function computeEffectiveStatus(?string $submissionStatus, ?string $dateSubmitted, string $deadline, int $isManualOverride = 0): string {
    $now = new DateTime();
    $due = new DateTime($deadline);

    if (!empty($submissionStatus)) {
        if ($isManualOverride === 1 && in_array($submissionStatus, ['Submitted', 'Late'], true)) {
            return $submissionStatus;
        }
        if (!empty($dateSubmitted)) {
            $subDate = new DateTime($dateSubmitted);
            return ($subDate > $due) ? 'Late' : 'Submitted';
        }
        return $submissionStatus;
    }

    return ($now > $due) ? 'Missing' : 'Pending';
}

function recordSubmissionAudit(
    mysqli $conn,
    ?int $submissionId,
    int $memberId,
    int $quarterId,
    string $action,
    ?array $previousValues,
    ?array $newValues
): void {
    $memberStmt = $conn->prepare('SELECT full_name FROM users WHERE id = ? LIMIT 1');
    $memberStmt->bind_param('i', $memberId);
    $memberStmt->execute();
    $member = $memberStmt->get_result()->fetch_assoc();

    $quarterStmt = $conn->prepare('SELECT quarter_name FROM quarters WHERE id = ? LIMIT 1');
    $quarterStmt->bind_param('i', $quarterId);
    $quarterStmt->execute();
    $quarter = $quarterStmt->get_result()->fetch_assoc();

    if (!$member || !$quarter) {
        throw new RuntimeException('Cannot record submission history for an unknown member or quarter.');
    }

    $actorId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    $actorName = (string)($_SESSION['full_name'] ?? 'Unknown user');
    $actorRole = (string)($_SESSION['role'] ?? 'unknown');
    $memberName = $member['full_name'];
    $quarterName = $quarter['quarter_name'];
    $previousJson = $previousValues === null ? null : json_encode($previousValues, JSON_THROW_ON_ERROR);
    $newJson = $newValues === null ? null : json_encode($newValues, JSON_THROW_ON_ERROR);

    $auditStmt = $conn->prepare("
        INSERT INTO submission_audit
            (submission_id, member_id, member_name, quarter_id, quarter_name,
             actor_user_id, actor_name, actor_role, action, previous_values, new_values)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $auditStmt->bind_param(
        'iisisisssss',
        $submissionId,
        $memberId,
        $memberName,
        $quarterId,
        $quarterName,
        $actorId,
        $actorName,
        $actorRole,
        $action,
        $previousJson,
        $newJson
    );
    $auditStmt->execute();
}