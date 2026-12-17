<?php
require_once '../config/db.php';
requireAdmin();

$userId = (int)($_GET['user_id'] ?? 0);
$quarterId = (int)($_GET['quarter_id'] ?? 0);
$stmt = $conn->prepare("
    SELECT a.member_name, a.quarter_name,
           COALESCE(NULLIF(a.actor_name, '0'), u.full_name, 'Unknown user') AS actor_display_name,
           a.actor_role, a.action, a.previous_values, a.new_values, a.created_at
    FROM submission_audit a
    LEFT JOIN users u ON u.id = a.actor_user_id
    WHERE a.member_id = ? AND a.quarter_id = ?
    ORDER BY a.created_at DESC, a.id DESC
");
$stmt->bind_param('ii', $userId, $quarterId);
$stmt->execute();
$history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$memberName = $history[0]['member_name'] ?? 'Member #' . $userId;
$quarterName = $history[0]['quarter_name'] ?? 'Quarter #' . $quarterId;
$escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$formatSnapshot = static function (?array $snapshot, string $emptyMessage) use ($escape): string {
    if ($snapshot === null) {
        return '<p class="small text-muted mb-0">' . $escape($emptyMessage) . '</p>';
    }

    $link = trim((string)($snapshot['drive_link'] ?? ''));
    if ($link !== '' && validateDriveUrl($link)) {
        $linkMarkup = '<a href="' . $escape($link) . '" target="_blank" rel="noopener">Open ACR</a>';
    } else {
        $linkMarkup = $link !== '' ? $escape($link) : '<span class="text-muted">Not provided</span>';
    }

    $submittedAt = trim((string)($snapshot['date_submitted'] ?? ''));
    $submittedAt = $submittedAt !== '' && strtotime($submittedAt) !== false
        ? date('M j, Y · g:i A', strtotime($submittedAt))
        : 'Not recorded';
    $status = (string)($snapshot['status'] ?? '');
    $statusClass = match ($status) {
        'Submitted' => 'bg-success',
        'Late' => 'bg-warning text-dark',
        default => 'bg-secondary',
    };
    $statusMarkup = $status !== ''
        ? '<span class="badge ' . $statusClass . '">' . $escape($status) . '</span>'
        : '<span class="text-muted">Not set</span>';
    $remarks = trim((string)($snapshot['remarks'] ?? ''));

    return '<dl class="row small mb-0">'
        . '<dt class="col-sm-4 text-muted">ACR link</dt><dd class="col-sm-8">' . $linkMarkup . '</dd>'
        . '<dt class="col-sm-4 text-muted">Submitted</dt><dd class="col-sm-8">' . $escape($submittedAt) . '</dd>'
        . '<dt class="col-sm-4 text-muted">Status</dt><dd class="col-sm-8">' . $statusMarkup . '</dd>'
        . '<dt class="col-sm-4 text-muted">Remarks</dt><dd class="col-sm-8 mb-0">'
        . ($remarks !== '' ? $escape($remarks) : '<span class="text-muted">None</span>')
        . '</dd></dl>';
};
include '../includes/header.php';
?>

<div class="submission-history-page">
<div class="page-heading d-flex flex-wrap justify-content-between align-items-end gap-3">
    <div>
        <div class="page-eyebrow">RECORD INTEGRITY</div>
        <h1 class="page-title">ACR submission history</h1>
        <p class="page-description"><?= $escape($memberName) ?> · <?= $escape($quarterName) ?></p>
    </div>
    <a class="btn btn-outline-secondary btn-sm" href="dashboard.php?quarter_id=<?= $quarterId ?>">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to monitoring
    </a>
</div>

<?php foreach ($history as $entry): ?>
    <?php
        $before = $entry['previous_values'] ? json_decode($entry['previous_values'], true) : null;
        $after = $entry['new_values'] ? json_decode($entry['new_values'], true) : null;
        $actionLabel = match ($entry['action']) {
            'created' => 'Submission created',
            'updated' => 'Submission updated',
            'deleted' => 'Submission deleted',
            default => 'Submission changed',
        };
        $actionClass = match ($entry['action']) {
            'created' => 'bg-success',
            'deleted' => 'bg-danger',
            default => 'bg-primary',
        };
    ?>
    <article class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <span class="badge <?= $actionClass ?> me-2"><?= $escape($actionLabel) ?></span>
                <span class="small text-muted">
                    By <?= $escape($entry['actor_display_name']) ?> (<?= $escape(ucfirst($entry['actor_role'])) ?>)
                </span>
            </div>
            <time class="small text-muted" datetime="<?= $escape(date('c', strtotime($entry['created_at']))) ?>">
                <?= $escape(date('M j, Y · g:i A', strtotime($entry['created_at']))) ?>
            </time>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <section class="h-100 border rounded p-3 bg-light">
                        <h2 class="h6 mb-3">Before</h2>
                        <?= $formatSnapshot($before, 'No previous submission record.') ?>
                    </section>
                </div>
                <div class="col-md-6">
                    <section class="h-100 border rounded p-3 bg-light">
                        <h2 class="h6 mb-3">After</h2>
                        <?= $formatSnapshot($after, 'This submission was deleted.') ?>
                    </section>
                </div>
            </div>
        </div>
    </article>
<?php endforeach; ?>

<?php if (!$history): ?>
    <div class="card shadow-sm border-0">
        <div class="card-body text-center py-5">
            <i class="bi bi-clock-history fs-2 text-muted" aria-hidden="true"></i>
            <h2 class="h5 mt-3">No history yet</h2>
            <p class="text-muted mb-0">Changes will appear here after this ACR is submitted, edited, or deleted.</p>
        </div>
    </div>
<?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
