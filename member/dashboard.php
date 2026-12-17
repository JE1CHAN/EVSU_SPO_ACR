<?php
require_once '../config/db.php';
requireLogin();

$userId = (int)$_SESSION['user_id'];
$error = '';
$msg = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_acr'])) {
    $driveLink = trim($_POST['drive_link'] ?? '');
    $remarks = trim($_POST['remarks'] ?? '');
    $quarter = $conn->query("SELECT id, deadline FROM quarters WHERE is_active = 1 LIMIT 1")->fetch_assoc();

    if (!$quarter || (int)($_POST['quarter_id'] ?? 0) !== (int)$quarter['id']) {
        $error = "That quarter is no longer open.";
    } elseif (!preg_match('#^https://(drive|docs)\.google\.com/#', $driveLink)) {
        $error = "Please paste a Google Drive or Google Docs link.";
    } else {
        $quarterId = (int)$quarter['id'];
        $nowStr = date('Y-m-d H:i:s');
        $status = (new DateTime($nowStr) > new DateTime($quarter['deadline'])) ? 'Late' : 'Submitted';

        $conn->begin_transaction();
        try {
            $beforeStmt = $conn->prepare("
                SELECT id, drive_link, remarks, date_submitted, status
                FROM submissions
                WHERE user_id = ? AND quarter_id = ?
                FOR UPDATE
            ");
            $beforeStmt->bind_param('ii', $userId, $quarterId);
            $beforeStmt->execute();
            $before = $beforeStmt->get_result()->fetch_assoc();

            $stmt = $conn->prepare("
                INSERT INTO submissions (user_id, quarter_id, drive_link, remarks, date_submitted, status)
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    drive_link = VALUES(drive_link), remarks = VALUES(remarks),
                    date_submitted = VALUES(date_submitted), status = VALUES(status)
            ");
            $stmt->bind_param("iissss", $userId, $quarterId, $driveLink, $remarks, $nowStr, $status);
            $stmt->execute();

            $afterStmt = $conn->prepare("
                SELECT id, drive_link, remarks, date_submitted, status
                FROM submissions
                WHERE user_id = ? AND quarter_id = ?
                LIMIT 1
            ");
            $afterStmt->bind_param('ii', $userId, $quarterId);
            $afterStmt->execute();
            $after = $afterStmt->get_result()->fetch_assoc();
            $afterValues = [
                'drive_link' => $after['drive_link'],
                'remarks' => $after['remarks'],
                'date_submitted' => $after['date_submitted'],
                'status' => $after['status'],
            ];
            $beforeValues = $before ? [
                'drive_link' => $before['drive_link'],
                'remarks' => $before['remarks'],
                'date_submitted' => $before['date_submitted'],
                'status' => $before['status'],
            ] : null;

            recordSubmissionAudit(
                $conn,
                (int)$after['id'],
                $userId,
                $quarterId,
                $before ? 'updated' : 'created',
                $beforeValues,
                $afterValues
            );
            $conn->commit();
        } catch (Throwable $e) {
            $conn->rollback();
            throw $e;
        }

        $_SESSION['flash'] = "Your ACR link was logged as $status.";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

$stmt = $conn->prepare("
    SELECT q.id AS quarter_id, q.quarter_name, q.deadline, q.is_active,
           s.drive_link, s.remarks, s.date_submitted, s.status AS raw_status
    FROM quarters q
    LEFT JOIN submissions s ON q.id = s.quarter_id AND s.user_id = ?
    ORDER BY q.id DESC
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$currentSubmission = null;
foreach ($history as $h) {
    if ($h['is_active']) { $currentSubmission = $h; break; }
}

$activeQuarter = $conn->query("SELECT * FROM quarters WHERE is_active = 1 LIMIT 1")->fetch_assoc();

$stmt = $conn->prepare("
    SELECT q.id AS quarter_id, q.quarter_name, q.deadline, q.is_active,
           s.drive_link, s.remarks, s.date_submitted, s.status AS raw_status
    FROM quarters q
    LEFT JOIN submissions s ON q.id = s.quarter_id AND s.user_id = ?
    ORDER BY q.id DESC
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$currentSubmission = null;
foreach ($history as $h) {
    if ($h['is_active']) { $currentSubmission = $h; break; }
}

include '../includes/header.php';
?>

<?php
$statusStyle = fn($s) => match($s) {
    'Submitted' => ['text-success', 'bi-check-circle-fill'],
    'Late'      => ['text-warning-emphasis', 'bi-clock-fill'],
    'Missing'   => ['text-danger', 'bi-x-circle-fill'],
    default     => ['text-secondary', 'bi-hourglass-split'],
};
?>

<?php if ($msg): ?>
<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1085">
    <div class="toast app-toast fade" role="status" data-bs-autohide="true" data-bs-delay="6000">
        <div class="d-flex align-items-center">
            <div class="toast-body"><?= htmlspecialchars($msg) ?></div>
            <button type="button" class="btn-close me-3 ms-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="member-dashboard">
    <div class="dashboard-hero mb-4">
        <h1 class="page-title">My ACR</h1>
        <?php if ($activeQuarter): ?>
        <div class="quarter-meta">
            <span class="quarter-name"><i class="bi bi-calendar3" aria-hidden="true"></i><?= htmlspecialchars($activeQuarter['quarter_name']) ?></span>
            <span>Deadline <?= date('M d, Y · h:i A', strtotime($activeQuarter['deadline'])) ?></span>
        </div>
        <?php endif; ?>
    </div>

    <?php
    $cards = [
        ['My status', $activeQuarter ? computeEffectiveStatus($currentSubmission['raw_status'] ?? null, $currentSubmission['date_submitted'] ?? null, $activeQuarter['deadline']) : '—', 'bi-check-circle-fill'],
        ['Days left', $activeQuarter ? max(0, (int)ceil((strtotime($activeQuarter['deadline']) - time()) / 86400)) : '—', 'bi-clock-fill'],
        ['Reports submitted', count(array_filter($history, fn($h) => !empty($h['date_submitted']))), 'bi-file-earmark-check-fill'],
    ];
    ?>
    <div class="row g-3 mb-4">
        <?php foreach ($cards as [$label, $value, $cardIcon]): ?>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-label"><?= $label ?></div>
                        <div class="kpi-value"><?= $value ?></div>
                    </div>
                    <span class="kpi-icon"><i class="bi <?= $cardIcon ?>" aria-hidden="true"></i></span>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card">
                <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <?php if ($activeQuarter): ?>
                    <?php
                        $myStatus = computeEffectiveStatus($currentSubmission['raw_status'] ?? null, $currentSubmission['date_submitted'] ?? null, $activeQuarter['deadline']);
                        [$color, $icon] = $statusStyle($myStatus);
                    ?>
                    <h2 class="section-heading mb-3">Submit report</h2>

                    <form method="POST">
                        <input type="hidden" name="quarter_id" value="<?= (int)$activeQuarter['id'] ?>">
                        <div class="mb-3">
                            <label class="form-label" for="drive_link">Google Drive link</label>
                            <input type="url" id="drive_link" name="drive_link" class="form-control" required
                                   value="<?= htmlspecialchars($_POST['drive_link'] ?? $currentSubmission['drive_link'] ?? '') ?>"
                                   placeholder="https://drive.google.com/...">
                            <div class="form-text">Set access to “Anyone with the link can view.”</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="remarks">Remarks (optional)</label>
                            <input type="text" id="remarks" name="remarks" class="form-control"
                                   value="<?= htmlspecialchars($_POST['remarks'] ?? $currentSubmission['remarks'] ?? '') ?>">
                        </div>
                        <button type="submit" name="submit_acr" class="btn btn-primary w-100">
                            <?= !empty($currentSubmission['drive_link']) ? 'Update link' : 'Submit report' ?>
                        </button>
                    </form>
                <?php else: ?>
                    <p class="mb-0 text-muted">No quarter is open for submission right now.</p>
                <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><h2 class="section-heading mb-0">Submission history</h2></div>
                <div class="table-responsive">
                    <table class="table text-nowrap">
                        <thead>
                            <tr><th>Quarter</th><th>Deadline</th><th>Status</th><th>Submitted</th><th>Link</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($history as $h): ?>
                            <?php
                                $st = computeEffectiveStatus($h['raw_status'], $h['date_submitted'], $h['deadline']);
                                [$color, $icon] = $statusStyle($st);
                            ?>
                            <tr>
                                <td class="fw-bold"><?= htmlspecialchars($h['quarter_name']) ?></td>
                                <td class="small"><?= date('M d, Y', strtotime($h['deadline'])) ?></td>
                                <td class="small fw-bold <?= $color ?>"><i class="bi <?= $icon ?> me-1" aria-hidden="true"></i><?= $st ?></td>
                                <td class="small"><?= $h['date_submitted'] ? date('M d, Y', strtotime($h['date_submitted'])) : '—' ?></td>
                                <td>
                                    <?php if ($h['drive_link']): ?>
                                        <a href="<?= htmlspecialchars($h['drive_link']) ?>" target="_blank" rel="noopener">View</a>
                                    <?php else: ?>—<?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$history): ?>
                            <tr><td colspan="5" class="text-muted">No quarters yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>