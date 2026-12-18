<?php
require_once __DIR__ . '/config.php'; require_login();
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD']!=='POST') { http_response_code(405); echo json_encode(['message'=>'POST required.']); exit; }
verify_csrf();
$sid=strtoupper(trim($_POST['student_id'] ?? ''));
$status=strtoupper(trim($_POST['status'] ?? ''));
if ($sid==='' || !in_array($status,['ENTRY','EXIT'],true)) { http_response_code(400); echo json_encode(['message'=>'Valid student ID and ENTRY/EXIT status are required.']); exit; }
try {
    $pdo=db(); $pdo->beginTransaction();
    $studentStmt=$pdo->prepare('SELECT student_id FROM students WHERE student_id=? FOR UPDATE');
    $studentStmt->execute([$sid]);
    if (!$studentStmt->fetch()) { $pdo->rollBack(); http_response_code(404); echo json_encode(['message'=>'Student ID not found.']); exit; }
    $lastStmt=$pdo->prepare('SELECT status FROM attendance WHERE student_id=? ORDER BY scanned_at DESC,id DESC LIMIT 1');
    $lastStmt->execute([$sid]); $last=$lastStmt->fetch();
    if (!$last && $status==='EXIT') {
        $pdo->rollBack(); http_response_code(409); echo json_encode(['message'=>'This student has no ENTRY record yet. Record ENTRY first.']); exit;
    }
    if ($last && $last['status']===$status) {
        $pdo->rollBack(); http_response_code(409); echo json_encode(['message'=>'Last recorded status is already '.$status.'. Record '.($status==='ENTRY'?'EXIT':'ENTRY').' first.']); exit;
    }
    $insert=$pdo->prepare('INSERT INTO attendance (student_id,status,scanned_by) VALUES (?,?,?)');
    $insert->execute([$sid,$status,$_SESSION['admin_id']]);
    $time=$pdo->query('SELECT DATE_FORMAT(NOW(), "%Y-%m-%d %H:%i:%s")')->fetchColumn();
    $pdo->commit();
    echo json_encode(['message'=>$sid.' '.$status.' recorded successfully.','scanned_at'=>$time]);
} catch (Throwable $e) {
    if (db()->inTransaction()) db()->rollBack();
    http_response_code(500); echo json_encode(['message'=>'Server error while saving attendance. Check the database connection.']);
}
