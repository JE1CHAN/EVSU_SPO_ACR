<?php
require_once '../config/db.php';
require_once '../vendor/autoload.php';
requireAdmin();

use Dompdf\Dompdf;

$quarterId = (int)($_GET['quarter_id'] ?? 0);
$qStmt = $conn->prepare("SELECT * FROM quarters WHERE id = ?");
$qStmt->bind_param("i", $quarterId);
$qStmt->execute();
$quarter = $qStmt->get_result()->fetch_assoc();
if (!$quarter) die("Invalid quarter.");

$stmt = $conn->prepare("
    SELECT u.full_name, u.position_title, u.department, s.drive_link, s.date_submitted, s.status AS raw_status
    FROM users u
    LEFT JOIN submissions s ON u.id = s.user_id AND s.quarter_id = ?
    WHERE u.is_active = 1 AND u.department != 'Administration'
    ORDER BY u.department ASC, u.full_name ASC
");
$stmt->bind_param("i", $quarterId);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$html = '
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; }
    h2 { color: #7b1113; margin-bottom: 4px; }
    table { width: 100%; border-collapse: collapse; margin-top: 15px; }
    th, td { border: 1px solid #ccc; padding: 6px; text-align: left; }
    th { background-color: #7b1113; color: #fff; }
    .late { color: #b45309; font-weight: bold; }
    .missing { color: #dc2626; font-weight: bold; }
    .submitted { color: #15803d; font-weight: bold; }
</style>
<h2>EVSU-OC Student Publication Office</h2>
<div><strong>Quarterly Accomplishment Report (ACR) Monitoring</strong></div>
<div>Quarter: ' . htmlspecialchars($quarter['quarter_name']) . ' | Deadline: ' . date('M d, Y h:i A', strtotime($quarter['deadline'])) . '</div>
<table>
    <thead>
        <tr>
            <th>Name</th>
            <th>Position</th>
            <th>Department</th>
            <th>Status</th>
            <th>Date Submitted</th>
            <th>Drive Link</th>
        </tr>
    </thead>
    <tbody>';

foreach ($rows as $r) {
    $status = computeEffectiveStatus($r['raw_status'], $r['date_submitted'], $quarter['deadline']);
    $cls = strtolower($status);
    $dateStr = $r['date_submitted'] ? date('M d, Y h:i A', strtotime($r['date_submitted'])) : '—';
    $linkStr = $r['drive_link'] ? htmlspecialchars($r['drive_link']) : 'No submission';

    $html .= "<tr>
        <td>" . htmlspecialchars($r['full_name']) . "</td>
        <td>" . htmlspecialchars($r['position_title']) . "</td>
        <td>" . htmlspecialchars($r['department']) . "</td>
        <td class='$cls'>$status</td>
        <td>$dateStr</td>
        <td style='word-break:break-all;font-size:9px;'>$linkStr</td>
    </tr>";
}

$html .= '</tbody></table>';

$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream('EVSU_SPO_ACR_' . preg_replace('/\s+/', '_', $quarter['quarter_name']) . '.pdf', ['Attachment' => false]);
exit;
