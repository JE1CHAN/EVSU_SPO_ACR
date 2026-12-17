<?php
require_once '../config/db.php';
require_once '../vendor/autoload.php';
requireAdmin();

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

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

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('ACR Report');

$sheet->setCellValue('A1', 'EVSU-OC Student Publication Office - ACR Monitoring Report');
$sheet->setCellValue('A2', 'Quarter: ' . $quarter['quarter_name'] . ' | Deadline: ' . date('M d, Y h:i A', strtotime($quarter['deadline'])));
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

$headers = ['Full Name', 'Position', 'Department', 'Status', 'Date Submitted', 'Google Drive Link'];
$sheet->fromArray($headers, null, 'A4');
$sheet->getStyle('A4:F4')->getFont()->setBold(true);

$rowNum = 5;
foreach ($rows as $r) {
    $status = computeEffectiveStatus($r['raw_status'], $r['date_submitted'], $quarter['deadline']);
    $sheet->setCellValue("A$rowNum", $r['full_name']);
    $sheet->setCellValue("B$rowNum", $r['position_title']);
    $sheet->setCellValue("C$rowNum", $r['department']);
    $sheet->setCellValue("D$rowNum", $status);
    $sheet->setCellValue("E$rowNum", $r['date_submitted'] ? date('M d, Y h:i A', strtotime($r['date_submitted'])) : 'Not Submitted');
    $sheet->setCellValue("F$rowNum", $r['drive_link'] ?? 'N/A');
    $rowNum++;
}

foreach (range('A', 'F') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

$filename = 'EVSU_SPO_ACR_' . preg_replace('/\s+/', '_', $quarter['quarter_name']) . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
