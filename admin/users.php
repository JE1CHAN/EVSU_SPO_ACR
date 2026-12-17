<?php
require_once '../config/db.php';
requireAdmin();

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $pos = trim($_POST['position_title']);
    $role = $_POST['role'];
    $dept = $_POST['department'];
    $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO users (full_name, email, password_hash, position_title, role, department) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $name, $email, $hash, $pos, $role, $dept);
    $stmt->execute();
    $msg = "Account created for $name.";
}

$users = $conn->query("SELECT * FROM users ORDER BY role ASC, department ASC, full_name ASC")->fetch_all(MYSQLI_ASSOC);
include '../includes/header.php';
?>

<div class="page-heading">
    <div class="page-eyebrow">PEOPLE & ACCESS</div>
    <h1 class="page-title">Team directory</h1>
    <p class="page-description">Create accounts and manage team access.</p>
</div>
<?php if ($msg): ?><div class="alert alert-success alert-dismissible fade show py-2 small" role="status"><?= htmlspecialchars($msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div><?php endif; ?>

<div class="row g-4">
    <div class="col-md-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white section-heading"><i class="bi bi-person-plus me-2 text-muted"></i>Create account</div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Full Name</label>
                        <input type="text" name="full_name" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">EVSU Email</label>
                        <input type="email" name="email" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Position Title</label>
                        <input type="text" name="position_title" class="form-control form-control-sm" placeholder="e.g., News Editor (Editorial Board)" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Department</label>
                        <select name="department" class="form-select form-select-sm" required>
                            <option value="Writers Department">Writers Department</option>
                            <option value="Creatives Department">Creatives Department</option>
                            <option value="Media Department">Media Department</option>
                            <option value="Administration">Administration (SPO Adviser)</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">System Access Level</label>
                        <select name="role" class="form-select form-select-sm" required>
                            <option value="member">Member (Editorial Board / Staff - Submit Only)</option>
                            <option value="admin">Admin (SPO Adviser / Top Editorial Board - Full CRUD)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Initial Password</label>
                        <input type="text" name="password" class="form-control form-control-sm" value="evsu2026" required>
                    </div>
                    <button type="submit" name="add_user" class="btn btn-dark btn-sm w-100">Create Account</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card shadow-sm border-0 team-directory-card">
            <div class="card-header bg-white team-directory-heading d-flex justify-content-between align-items-center">
                <div class="team-directory-title">
                    <span class="team-directory-icon"><i class="bi bi-people-fill" aria-hidden="true"></i></span>
                    <span>
                        <span class="team-directory-title-text">Team accounts</span>
                        <span class="team-directory-subtitle">Staff and editorial access overview</span>
                    </span>
                </div>
                <span class="team-directory-count"><i class="bi bi-people me-1" aria-hidden="true"></i><?= count($users) ?> users</span>
            </div>
            <div class="table-responsive">
                <table class="table team-directory-table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Name & Email</th>
                            <th>Position</th>
                            <th>Department</th>
                            <th>Access</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>
                                <div class="team-member-name"><?= htmlspecialchars($u['full_name']) ?></div>
                                <div class="team-member-email"><?= htmlspecialchars($u['email']) ?></div>
                            </td>
                            <td class="team-position"><?= htmlspecialchars($u['position_title']) ?></td>
                            <td>
                                <span class="team-department"><i class="bi bi-diagram-3-fill" aria-hidden="true"></i><?= htmlspecialchars($u['department']) ?></span>
                            </td>
                            <td>
                                <?php if ($u['role'] === 'admin'): ?>
                                    <span class="team-access-badge team-access-admin"><i class="bi bi-shield-lock-fill" aria-hidden="true"></i>Admin</span>
                                <?php else: ?>
                                    <span class="team-access-badge team-access-member"><i class="bi bi-person-fill" aria-hidden="true"></i>Member</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ((int)$u['is_active'] === 1): ?>
                                    <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle">
                                        <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>Active
                                    </span>
                                <?php else: ?>
                                    <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle">
                                        <i class="bi bi-pause-circle-fill me-1" aria-hidden="true"></i>Inactive
                                    </span>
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

<?php include '../includes/footer.php'; ?>
