<?php
require_once __DIR__ . '/config.php'; require_login();
$from=$_GET['from'] ?? date('Y-m-01'); $to=$_GET['to'] ?? date('Y-m-d'); $q=trim($_GET['q'] ?? '');
$sql='SELECT a.id AS Record_ID,a.student_id AS Student_ID,s.full_name AS Student_Name,s.department AS Department,a.status AS Attendance_Status,a.scanned_at AS Date_Time,COALESCE(ad.username,"") AS Recorded_By FROM attendance a JOIN students s ON s.student_id=a.student_id LEFT JOIN admins ad ON ad.id=a.scanned_by WHERE DATE(a.scanned_at) BETWEEN ? AND ?';
$params=[$from,$to];
if ($q!=='') { $sql.=' AND (a.student_id LIKE ? OR s.full_name LIKE ?)'; $params[]='%'.$q.'%'; $params[]='%'.$q.'%'; }
$sql.=' ORDER BY a.scanned_at ASC,a.id ASC';
$stmt=db()->prepare($sql); $stmt->execute($params);
$filename='student_attendance_'.$from.'_to_'.$to.'.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="'.$filename.'"');
header('Pragma: no-cache'); header('Expires: 0');
$out=fopen('php://output','w');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel compatibility
fputcsv($out,['Record ID','Student ID','Student Name','Department','Attendance Status','Date & Time','Recorded By']);
while($row=$stmt->fetch(PDO::FETCH_NUM)) fputcsv($out,$row);
fclose($out); exit;
