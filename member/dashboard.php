<?php
require_once '../config/db.php';
requireLogin();

$userId = (int)$_SESSION['user_id'];
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_acr'])) {
    $quarterId = (int)$_POST['quarter_id'];
    $driveLink = trim($_POST['drive_link']);
    $remarks = trim($_POST['remarks'] ?? '');
    $nowStr = date('Y-m-d H:i:s');

    $qStmt = $conn->prepare("SELECT deadline FROM quarters WHERE id = ?");
    $qStmt->bind_param("i", $quarterId);
    $qStmt->execute();
    $quarter = $qStmt->get_result()->fetch_assoc();

    $status = (new DateTime($nowStr) > new DateTime($quarter['deadline'])) ? 'Late' : 'Submitted';

    $stmt = $conn->prepare("
        INSERT INTO submissions (user_id, quarter_id, drive_link, remarks, date_submitted, status)
        VALUES (?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            drive_link = VALUES(drive_link),
            remarks = VALUES(remarks),
            date_submitted = VALUES(date_submitted),
            status = VALUES(status)
    ");
    $stmt->bind_param("iissss", $userId, $quarterId, $driveLink, $remarks, $nowStr, $status);
    $stmt->execute();
    $msg = "Your ACR link has been submitted and logged as '$status'.";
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

<div class="member-dashboard">
<?php if ($msg): ?>
    <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1085">
        <div class="toast app-toast fade" role="status" aria-live="polite" aria-atomic="true" data-bs-autohide="true" data-bs-delay="6000">
            <div class="toast-header">
                <span class="toast-mark"><i class="bi bi-check-lg" aria-hidden="true"></i></span>
                <strong class="me-auto">ACR submission saved</strong>
                <small class="text-muted">Just now</small>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
            <div class="toast-body"><?= htmlspecialchars($msg) ?></div>
        </div>
    </div>
<?php endif; ?>

<div class="page-heading">
    <div class="page-eyebrow">MY WORKSPACE</div>
    <h1 class="page-title">My ACR</h1>
    <p class="page-description">Submit your quarterly report and track its status.</p>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-dark text-white fw-bold">
                <i class="bi bi-calendar2-check me-2"></i> Current quarter
            </div>
            <div class="card-body">
                <?php if ($activeQuarter): ?>
                    <?php
                        $myStatus = computeEffectiveStatus(
                            $currentSubmission['raw_status'] ?? null,
                            $currentSubmission['date_submitted'] ?? null,
                            $activeQuarter['deadline']
                        );
                        $myStatusIcon = match($myStatus) {
                            'Submitted' => 'bi-check-circle-fill',
                            'Late'      => 'bi-clock-fill',
                            'Missing'   => 'bi-x-circle-fill',
                            default     => 'bi-hourglass-split'
                        };
                    ?>
                    <div class="active-quarter-panel mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-bold"><?= htmlspecialchars($activeQuarter['quarter_name']) ?></span>
                            <span class="badge <?= $myStatus === 'Submitted' ? 'bg-success' : ($myStatus === 'Late' ? 'bg-warning text-dark' : 'bg-danger') ?>">
                                <i class="bi <?= $myStatusIcon ?> me-1" aria-hidden="true"></i><?= $myStatus ?>
                            </span>
                        </div>
                        <div class="small text-muted">
                            <span><?= htmlspecialchars($_SESSION['department']) ?></span><br>
                            Due <?= date('M d, Y · h:i A', strtotime($activeQuarter['deadline'])) ?>
                        </div>
                    </div>

                    <form method="POST">
                        <input type="hidden" name="quarter_id" value="<?= $activeQuarter['id'] ?>">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold"><i class="bi bi-link-45deg me-1 text-muted" aria-hidden="true"></i>Google Drive link</label>
                            <input type="url" name="drive_link" class="form-control" required
                                   value="<?= htmlspecialchars($currentSubmission['drive_link'] ?? '') ?>"
                                   placeholder="https://drive.google.com/file/d/...">
                            <div class="form-text"><i class="bi bi-info-circle me-1"></i>Set access to “Anyone with the link can view.”</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold"><i class="bi bi-sticky me-1 text-muted" aria-hidden="true"></i>Notes / remarks (optional)</label>
                            <input type="text" name="remarks" class="form-control"
                                   value="<?= htmlspecialchars($currentSubmission['remarks'] ?? '') ?>"
                                   placeholder="e.g., Covered Intramurals & Foundation Day">
                        </div>
                        <button type="submit" name="submit_acr" class="btn btn-primary w-100 fw-semibold">
                            <i class="bi bi-send me-1"></i><?= !empty($currentSubmission['drive_link']) ? 'Update report link' : 'Submit report' ?>
                        </button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-warning mb-0">No active quarter submission window is currently open.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="section-heading"><i class="bi bi-clock-history me-2" aria-hidden="true"></i>Submission history</span>
                <span class="badge rounded-pill bg-light text-dark border"><?= count($history) ?> <?= count($history) === 1 ? 'quarter' : 'quarters' ?></span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th>Quarter</th>
                            <th>Deadline</th>
                            <th>Status</th>
                            <th>Submitted On</th>
                            <th>Link</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($history as $h): ?>
                        <?php
                            $st = computeEffectiveStatus($h['raw_status'], $h['date_submitted'], $h['deadline']);
                            $badge = match($st) {
                                'Submitted' => 'bg-success',
                                'Late'      => 'bg-warning text-dark',
                                'Missing'   => 'bg-danger',
                                default     => 'bg-secondary'
                            };
                            $statusIcon = match($st) {
                                'Submitted' => 'bi-check-circle-fill',
                                'Late'      => 'bi-clock-fill',
                                'Missing'   => 'bi-x-circle-fill',
                                default     => 'bi-hourglass-split'
                            };
                        ?>
                        <tr>
                            <td class="fw-bold"><?= htmlspecialchars($h['quarter_name']) ?></td>
                            <td class="small"><?= date('M d, Y h:i A', strtotime($h['deadline'])) ?></td>
                            <td><span class="badge <?= $badge ?>"><i class="bi <?= $statusIcon ?> me-1" aria-hidden="true"></i><?= $st ?></span></td>
                            <td class="small"><?= $h['date_submitted'] ? date('M d, Y h:i A', strtotime($h['date_submitted'])) : '—' ?></td>
                            <td>
                                <?php if ($h['drive_link']): ?>
                                    <a href="<?= htmlspecialchars($h['drive_link']) ?>" target="_blank" class="btn btn-outline-primary btn-sm">View</a>
                                <?php else: ?>
                                    <span class="text-muted small">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</div>

<?php include '../includes/footer.php'; ?>
