<?php
require_once '../config/db.php';
requireAdmin();

$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_submission') {
        $userId = (int)$_POST['user_id'];
        $quarterId = (int)$_POST['quarter_id'];
        $driveLink = trim($_POST['drive_link']);
        $remarks = trim($_POST['remarks'] ?? '');
        $dateSubmitted = $_POST['date_submitted'] ?: date('Y-m-d H:i:s');

        $qStmt = $conn->prepare("SELECT deadline FROM quarters WHERE id = ?");
        $qStmt->bind_param("i", $quarterId);
        $qStmt->execute();
        $qRow = $qStmt->get_result()->fetch_assoc();

        $status = (new DateTime($dateSubmitted) > new DateTime($qRow['deadline'])) ? 'Late' : 'Submitted';
        if (!empty($_POST['manual_status']) && in_array($_POST['manual_status'], ['Submitted', 'Late'])) {
            $status = $_POST['manual_status'];
        }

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
                    drive_link = VALUES(drive_link),
                    remarks = VALUES(remarks),
                    date_submitted = VALUES(date_submitted),
                    status = VALUES(status)
            ");
            $stmt->bind_param("iissss", $userId, $quarterId, $driveLink, $remarks, $dateSubmitted, $status);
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
            $submissionId = (int)$after['id'];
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

            if ($beforeValues !== $afterValues) {
                recordSubmissionAudit(
                    $conn,
                    $submissionId,
                    $userId,
                    $quarterId,
                    $before ? 'updated' : 'created',
                    $beforeValues,
                    $afterValues
                );
            }
            $conn->commit();
            $flash = "ACR submission record saved successfully.";
        } catch (Throwable $e) {
            $conn->rollback();
            throw $e;
        }
    }

    if ($action === 'delete_submission') {
        $subId = (int)$_POST['submission_id'];
        $beforeStmt = $conn->prepare("
            SELECT id, user_id, quarter_id, drive_link, remarks, date_submitted, status
            FROM submissions
            WHERE id = ?
            LIMIT 1
        ");
        $beforeStmt->bind_param('i', $subId);
        $beforeStmt->execute();
        $before = $beforeStmt->get_result()->fetch_assoc();

        if ($before) {
            $conn->begin_transaction();
            try {
                $stmt = $conn->prepare("DELETE FROM submissions WHERE id = ?");
                $stmt->bind_param("i", $subId);
                $stmt->execute();
                recordSubmissionAudit(
                    $conn,
                    $subId,
                    (int)$before['user_id'],
                    (int)$before['quarter_id'],
                    'deleted',
                    [
                        'drive_link' => $before['drive_link'],
                        'remarks' => $before['remarks'],
                        'date_submitted' => $before['date_submitted'],
                        'status' => $before['status'],
                    ],
                    null
                );
                $conn->commit();
                $flash = "Submission record deleted.";
            } catch (Throwable $e) {
                $conn->rollback();
                throw $e;
            }
        }
    }
}

$quarters = $conn->query("SELECT * FROM quarters ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);
$selectedQuarterId = isset($_GET['quarter_id']) ? (int)$_GET['quarter_id'] : 0;
if ($selectedQuarterId === 0 && !empty($quarters)) {
    foreach ($quarters as $q) {
        if ($q['is_active']) { $selectedQuarterId = (int)$q['id']; break; }
    }
    if ($selectedQuarterId === 0) $selectedQuarterId = (int)$quarters[0]['id'];
}

$activeQuarter = null;
foreach ($quarters as $q) {
    if ((int)$q['id'] === $selectedQuarterId) { $activeQuarter = $q; break; }
}

$filterDept = $_GET['department'] ?? 'ALL';
$filterStatus = $_GET['status'] ?? 'ALL';

$sql = "
    SELECT 
        u.id AS user_id,
        u.full_name,
        u.position_title,
        u.department,
        s.id AS submission_id,
        s.drive_link,
        s.remarks,
        s.date_submitted,
        s.status AS raw_status
    FROM users u
    LEFT JOIN submissions s ON u.id = s.user_id AND s.quarter_id = ?
    WHERE u.is_active = 1 AND u.department != 'Administration'
    ORDER BY u.department ASC, u.full_name ASC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $selectedQuarterId);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$counts = ['Total' => 0, 'Submitted' => 0, 'Late' => 0, 'Pending' => 0, 'Missing' => 0];
$filteredRows = [];

foreach ($rows as $r) {
    $effectiveStatus = $activeQuarter
        ? computeEffectiveStatus($r['raw_status'], $r['date_submitted'], $activeQuarter['deadline'])
        : 'Pending';
    $r['effective_status'] = $effectiveStatus;

    $counts['Total']++;
    $counts[$effectiveStatus]++;

    if ($filterDept !== 'ALL' && $r['department'] !== $filterDept) continue;
    if ($filterStatus !== 'ALL') {
        if ($filterStatus === 'PendingMissing' && !in_array($effectiveStatus, ['Pending', 'Missing'])) continue;
        if ($filterStatus !== 'PendingMissing' && $effectiveStatus !== $filterStatus) continue;
    }
    $filteredRows[] = $r;
}

$allMembers = $conn->query("SELECT id, full_name, department FROM users WHERE is_active = 1 AND department != 'Administration' ORDER BY full_name ASC")->fetch_all(MYSQLI_ASSOC);

include '../includes/header.php';
?>

<div class="dashboard-hero page-heading d-flex flex-wrap justify-content-between align-items-end gap-3">
    <div>
        <div class="page-eyebrow">MONITORING</div>
        <h1 class="page-title">ACR submissions</h1>
        <p class="page-description">Track quarterly reports across the team.</p>
        <?php if ($activeQuarter): ?>
            <div class="quarter-meta">
                <span class="quarter-name"><i class="bi bi-calendar3 me-1"></i><?= htmlspecialchars($activeQuarter['quarter_name']) ?></span>
                <span>Deadline <?= date('M d, Y · h:i A', strtotime($activeQuarter['deadline'])) ?></span>
            </div>
        <?php endif; ?>
    </div>
    <div class="page-actions">
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createModal">
            <i class="bi bi-plus-lg me-1"></i> Add ACR entry
        </button>
        <a href="export_excel.php?quarter_id=<?= $selectedQuarterId ?>&department=<?= urlencode($filterDept) ?>&status=<?= urlencode($filterStatus) ?>" class="btn btn-outline-success btn-sm">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Excel
        </a>
        <a href="export_pdf.php?quarter_id=<?= $selectedQuarterId ?>&department=<?= urlencode($filterDept) ?>&status=<?= urlencode($filterStatus) ?>" class="btn btn-outline-danger btn-sm" target="_blank">
            <i class="bi bi-file-earmark-pdf me-1"></i> PDF
        </a>
    </div>
</div>

<?php if ($flash): ?>
    <div class="alert alert-success alert-dismissible fade show py-2 small">
        <?= htmlspecialchars($flash) ?>
        <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- KPI SUMMARY CARDS -->
<div class="row g-3 mb-4 kpi-grid">
    <div class="col-6 col-lg-3">
        <div class="card kpi-card shadow-sm border-start border-4 border-primary">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="kpi-label">TEAM MEMBERS</div>
                    <div class="kpi-value"><?= $counts['Total'] ?></div>
                </div>
                <span class="kpi-icon kpi-icon-primary"><i class="bi bi-people-fill" aria-hidden="true"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card kpi-card shadow-sm border-start border-4 border-success">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="kpi-label">ON TIME</div>
                    <div class="kpi-value text-success"><?= $counts['Submitted'] ?></div>
                </div>
                <span class="kpi-icon kpi-icon-success"><i class="bi bi-check-circle-fill" aria-hidden="true"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card kpi-card shadow-sm border-start border-4 border-warning">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="kpi-label">LATE</div>
                    <div class="kpi-value text-warning"><?= $counts['Late'] ?></div>
                </div>
                <span class="kpi-icon kpi-icon-warning"><i class="bi bi-clock-fill" aria-hidden="true"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card kpi-card shadow-sm border-start border-4 border-danger">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="kpi-label">NEEDS ATTENTION</div>
                    <div class="kpi-value text-danger"><?= $counts['Pending'] + $counts['Missing'] ?></div>
                    <small class="text-muted"><?= $counts['Pending'] ?> pending · <?= $counts['Missing'] ?> missing</small>
                </div>
                <span class="kpi-icon kpi-icon-danger"><i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i></span>
            </div>
        </div>
    </div>
</div>

<!-- FILTER BAR -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white section-heading"><i class="bi bi-funnel me-2 text-muted"></i>Filter submissions</div>
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Quarter</label>
                <select name="quarter_id" class="form-select form-select-sm">
                    <?php foreach ($quarters as $q): ?>
                        <option value="<?= $q['id'] ?>" <?= $q['id'] == $selectedQuarterId ? 'selected' : '' ?>>
                            <?= htmlspecialchars($q['quarter_name']) ?> <?= $q['is_active'] ? '(Active)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Department</label>
                <select name="department" class="form-select form-select-sm">
                    <option value="ALL">All Departments</option>
                    <option value="Writers Department" <?= $filterDept === 'Writers Department' ? 'selected' : '' ?>>Writers Department</option>
                    <option value="Creatives Department" <?= $filterDept === 'Creatives Department' ? 'selected' : '' ?>>Creatives Department</option>
                    <option value="Media Department" <?= $filterDept === 'Media Department' ? 'selected' : '' ?>>Media Department</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Submission Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="ALL">All Statuses</option>
                    <option value="Submitted" <?= $filterStatus === 'Submitted' ? 'selected' : '' ?>>Submitted (On Time)</option>
                    <option value="Late" <?= $filterStatus === 'Late' ? 'selected' : '' ?>>Late</option>
                    <option value="Pending" <?= $filterStatus === 'Pending' ? 'selected' : '' ?>>Pending (Before Deadline)</option>
                    <option value="Missing" <?= $filterStatus === 'Missing' ? 'selected' : '' ?>>Missing (Past Deadline)</option>
                    <option value="PendingMissing" <?= $filterStatus === 'PendingMissing' ? 'selected' : '' ?>>All Unsubmitted (Pending + Missing)</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-funnel me-1"></i> Filter</button>
                <a href="dashboard.php" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- MONITORING TABLE -->
<div class="card shadow-sm border-0">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="section-heading">Team submission status</span>
        <span class="badge rounded-pill bg-light text-dark border"><?= count($filteredRows) ?> records</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase">
                <tr>
                    <th>Staff / Editorial Board</th>
                    <th>Department</th>
                    <th>Status</th>
                    <th>Date Submitted</th>
                    <th>Google Drive ACR Link</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($filteredRows)): ?>
                <tr><td colspan="6" class="text-center py-4 text-muted">No records match the selected filters.</td></tr>
            <?php else: ?>
                <?php foreach ($filteredRows as $row): ?>
                    <?php
                        $badgeClass = match($row['effective_status']) {
                            'Submitted' => 'bg-success',
                            'Late'      => 'bg-warning text-dark',
                            'Missing'   => 'bg-danger',
                            default     => 'bg-secondary'
                        };
                    ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= htmlspecialchars($row['full_name']) ?></div>
                            <small class="text-muted"><?= htmlspecialchars($row['position_title']) ?></small>
                        </td>
                        <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($row['department']) ?></span></td>
                        <td><span class="badge <?= $badgeClass ?>"><?= $row['effective_status'] ?></span></td>
                        <td class="small">
                            <?= $row['date_submitted'] ? date('M d, Y h:i A', strtotime($row['date_submitted'])) : '<span class="text-muted">—</span>' ?>
                        </td>
                        <td>
                            <?php if ($row['drive_link']): ?>
                                <a href="<?= htmlspecialchars($row['drive_link']) ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-google me-1"></i> Open ACR
                                </a>
                            <?php else: ?>
                                <span class="text-muted small fst-italic">No submission yet</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-secondary"
                                data-bs-toggle="modal"
                                data-bs-target="#editModal<?= $row['user_id'] ?>">
                                <i class="bi bi-pencil-square"></i> Edit
                            </button>
                            <?php if ($row['submission_id']): ?>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Delete this ACR entry?');">
                                    <input type="hidden" name="action" value="delete_submission">
                                    <input type="hidden" name="submission_id" value="<?= $row['submission_id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            <?php endif; ?>
                            <a class="btn btn-sm btn-outline-info"
                               href="submission_history.php?user_id=<?= (int)$row['user_id'] ?>&amp;quarter_id=<?= $selectedQuarterId ?>">
                                <i class="bi bi-clock-history"></i> History
                            </a>
                        </td>
                    </tr>

                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php foreach ($filteredRows as $row): ?>
    <div class="modal fade" id="editModal<?= $row['user_id'] ?>" tabindex="-1" aria-labelledby="editModalLabel<?= $row['user_id'] ?>" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" class="modal-content">
                <div class="modal-header">
                    <h6 class="modal-title fw-bold" id="editModalLabel<?= $row['user_id'] ?>">Update ACR: <?= htmlspecialchars($row['full_name']) ?></h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="save_submission">
                    <input type="hidden" name="user_id" value="<?= $row['user_id'] ?>">
                    <input type="hidden" name="quarter_id" value="<?= $selectedQuarterId ?>">

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Google Drive ACR Link</label>
                        <input type="url" name="drive_link" class="form-control" required
                               value="<?= htmlspecialchars($row['drive_link'] ?? '') ?>"
                               placeholder="https://drive.google.com/...">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Date & Time Submitted</label>
                        <input type="datetime-local" name="date_submitted" class="form-control"
                               value="<?= $row['date_submitted'] ? date('Y-m-d\TH:i', strtotime($row['date_submitted'])) : date('Y-m-d\TH:i') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Status Override (Optional)</label>
                        <select name="manual_status" class="form-select">
                            <option value="">Auto-compute from Deadline</option>
                            <option value="Submitted" <?= $row['raw_status'] === 'Submitted' ? 'selected' : '' ?>>Submitted</option>
                            <option value="Late" <?= $row['raw_status'] === 'Late' ? 'selected' : '' ?>>Late</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Remarks</label>
                        <input type="text" name="remarks" class="form-control" value="<?= htmlspecialchars($row['remarks'] ?? '') ?>">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
<?php endforeach; ?>

<!-- CREATE SUBMISSION MODAL -->
<div class="modal fade" id="createModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Log New ACR Submission</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="action" value="save_submission">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Staff / Editorial Board Member</label>
                    <select name="user_id" class="form-select" required>
                        <option value="">Select Member...</option>
                        <?php foreach ($allMembers as $m): ?>
                            <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['full_name']) ?> (<?= $m['department'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Quarter</label>
                    <select name="quarter_id" class="form-select" required>
                        <?php foreach ($quarters as $q): ?>
                            <option value="<?= $q['id'] ?>" <?= $q['id'] == $selectedQuarterId ? 'selected' : '' ?>>
                                <?= htmlspecialchars($q['quarter_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Google Drive Link</label>
                    <input type="url" name="drive_link" class="form-control" placeholder="https://drive.google.com/..." required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Date Submitted</label>
                    <input type="datetime-local" name="date_submitted" class="form-control" value="<?= date('Y-m-d\TH:i') ?>" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Remarks (Optional)</label>
                    <input type="text" name="remarks" class="form-control" placeholder="e.g., Verified by Associate Editor">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-dark btn-sm">Create Record</button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
