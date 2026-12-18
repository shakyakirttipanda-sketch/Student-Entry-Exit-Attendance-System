<?php
require_once __DIR__ . '/config.php'; require_login();
header('Content-Type: application/json; charset=utf-8');
$id = strtoupper(trim($_GET['id'] ?? ''));
if ($id==='') { http_response_code(400); echo json_encode(['message'=>'Student ID is required.']); exit; }
$stmt=db()->prepare('SELECT student_id,full_name,department,class_name FROM students WHERE student_id=? LIMIT 1');
$stmt->execute([$id]); $student=$stmt->fetch();
if (!$student) { http_response_code(404); echo json_encode(['message'=>'No student found for ID '.$id.'.']); exit; }
echo json_encode(['student'=>$student]);
