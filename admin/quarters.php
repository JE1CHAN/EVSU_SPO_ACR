<?php
require_once '../config/db.php';
requireAdmin();

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_quarter'])) {
        $qName = trim($_POST['quarter_name']);
        $deadline = $_POST['deadline'];
        $setActive = isset($_POST['is_active']) ? 1 : 0;

        if ($setActive) {
            $conn->query("UPDATE quarters SET is_active = 0");
        }
        $stmt = $conn->prepare("INSERT INTO quarters (quarter_name, deadline, is_active) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $qName, $deadline, $setActive);
        $stmt->execute();
        $msg = "Quarter '$qName' created with deadline set.";
    }

    if (isset($_POST['update_quarter'])) {
        $qId = (int)$_POST['quarter_id'];
        $deadline = $_POST['deadline'];
        $setActive = isset($_POST['is_active']) ? 1 : 0;

        if ($setActive) {
            $conn->query("UPDATE quarters SET is_active = 0");
        }
        $stmt = $conn->prepare("UPDATE quarters SET deadline = ?, is_active = ? WHERE id = ?");
        $stmt->bind_param("sii", $deadline, $setActive, $qId);
        $stmt->execute();
        $msg = "Quarter deadline updated. All submission statuses automatically reflect the new deadline.";
    }
}

$quarters = $conn->query("SELECT * FROM quarters ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);
include '../includes/header.php';
?>

<div class="page-heading">
    <div class="page-eyebrow">REPORT SCHEDULE</div>
    <h1 class="page-title">Quarters & deadlines</h1>
    <p class="page-description">Open submission windows and keep due dates up to date.</p>
</div>
<?php if ($msg): ?>
    <div class="alert alert-success alert-dismissible fade show py-2 small" role="status">
        <?= htmlspecialchars($msg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-md-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white section-heading"><i class="bi bi-calendar-plus me-2 text-muted"></i>New quarter</div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Quarter name</label>
                        <input type="text" name="quarter_name" class="form-control" placeholder="e.g., Q1 2027" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Submission deadline</label>
                        <input type="datetime-local" name="deadline" class="form-control" required>
                        <div class="form-text">After the deadline, submissions are marked late and missing reports are flagged.</div>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_active" id="activeCheck" checked>
                        <label class="form-check-label small" for="activeCheck">Open this quarter for submissions</label>
                    </div>
                    <button type="submit" name="create_quarter" class="btn btn-dark btn-sm w-100">Save Quarter</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="section-heading">Configured quarters</span>
                <span class="badge rounded-pill bg-light text-dark border"><?= count($quarters) ?> quarters</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th>Quarter</th>
                            <th>Deadline</th>
                            <th>Status</th>
                            <th>Update Deadline</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($quarters as $q): ?>
                        <tr>
                            <td class="fw-bold"><?= htmlspecialchars($q['quarter_name']) ?></td>
                            <td><?= date('M d, Y h:i A', strtotime($q['deadline'])) ?></td>
                            <td>
                                <?= $q['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Closed / Past</span>' ?>
                            </td>
                            <td>
                                <form method="POST" class="d-flex gap-2 align-items-center">
                                    <input type="hidden" name="quarter_id" value="<?= $q['id'] ?>">
                                    <input type="datetime-local" name="deadline" class="form-control form-control-sm"
                                           value="<?= date('Y-m-d\TH:i', strtotime($q['deadline'])) ?>" required>
                                    <div class="form-check">
                                        <input type="checkbox" name="is_active" class="form-check-input" <?= $q['is_active'] ? 'checked' : '' ?> title="Active">
                                    </div>
                                    <button type="submit" name="update_quarter" class="btn btn-primary btn-sm">Update</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
