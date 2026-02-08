<?php
require_once '../config.php';
requireLogin();

// Check if user is a teacher
if ($_SESSION['role'] !== 'guru') {
    header('Location: ../index.php');
    exit;
}

$kelas_id = $_GET['kelas'] ?? null;
$start_date = $_GET['start'] ?? null;
$end_date = $_GET['end'] ?? null;

if (!$kelas_id || !$start_date || !$end_date) {
    die('Parameter tidak lengkap');
}

// Get class name
$stmt = $pdo->prepare("SELECT nama FROM kelas WHERE id = ?");
$stmt->execute([$kelas_id]);
$kelas = $stmt->fetch();

if (!$kelas) {
    die('Kelas tidak ditemukan');
}

// Get attendance records
$stmt = $pdo->prepare("
    SELECT u.full_name, s.nis, a.date, a.status
    FROM attendances a
    JOIN students s ON a.student_id = s.id
    JOIN users u ON s.user_id = u.id
    WHERE s.kelas_id = ? AND a.date BETWEEN ? AND ?
    ORDER BY u.full_name, a.date
");
$stmt->execute([$kelas_id, $start_date, $end_date]);
$records = $stmt->fetchAll();

// Get all students in class
$stmt = $pdo->prepare("
    SELECT u.full_name, s.id, s.nis
    FROM students s
    JOIN users u ON s.user_id = u.id
    WHERE s.kelas_id = ?
    ORDER BY u.full_name
");
$stmt->execute([$kelas_id]);
$students = $stmt->fetchAll();

// Generate CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="presensi_' . $kelas['nama'] . '_' . $start_date . '_to_' . $end_date . '.csv"');

$output = fopen('php://output', 'w');

// Add BOM for proper UTF-8 encoding in Excel
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Header
fputcsv($output, ['LAPORAN PRESENSI SISWA'], ';');
fputcsv($output, ['Kelas: ' . $kelas['nama']], ';');
fputcsv($output, ['Periode: ' . date('d-m-Y', strtotime($start_date)) . ' s/d ' . date('d-m-Y', strtotime($end_date))], ';');
fputcsv($output, [], ';');

// Get all unique dates
$dates = [];
foreach ($records as $record) {
    if (!in_array($record['date'], $dates)) {
        $dates[] = $record['date'];
    }
}
sort($dates);

// Column headers
$headers = ['No.', 'NIS', 'Nama Siswa'];
foreach ($dates as $date) {
    $headers[] = date('d-m', strtotime($date));
}
$headers[] = 'Hadir';
$headers[] = 'Izin';
$headers[] = 'Sakit';
$headers[] = 'Alpha';

fputcsv($output, $headers, ';');

// Data rows
$no = 1;
foreach ($students as $student) {
    $row = [$no++, $student['nis'], $student['full_name']];
    
    $hadir = $izin = $sakit = $alpha = 0;
    
    foreach ($dates as $date) {
        $status = '';
        // Find status for this student on this date
        foreach ($records as $record) {
            if ($record['id'] == $student['id'] && $record['date'] == $date) {
                $status = $record['status'];
                break;
            }
        }
        
        // Map status to display value
        if ($status == 'H') {
            $row[] = 'H';
            $hadir++;
        } elseif ($status == 'I') {
            $row[] = 'I';
            $izin++;
        } elseif ($status == 'S') {
            $row[] = 'S';
            $sakit++;
        } elseif ($status == 'A') {
            $row[] = 'A';
            $alpha++;
        } else {
            $row[] = '';
        }
    }
    
    $row[] = $hadir;
    $row[] = $izin;
    $row[] = $sakit;
    $row[] = $alpha;
    
    fputcsv($output, $row, ';');
}

// Summary row
$totalDates = count($dates);
fputcsv($output, [], ';');
$summary = ['', '', 'TOTAL', '', '', '', '', '', ''];
fputcsv($output, $summary, ';');

fclose($output);
exit;
