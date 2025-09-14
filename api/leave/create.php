<?php
require_once __DIR__.'/../bootstrap.php';
$uuid = $_SESSION['uuid'] ?? null;
if(!$uuid) json_out(['success'=>false,'error'=>'Unauthenticated'],401);

$pdo = pdo();
$emp = $pdo->prepare("SELECT id FROM employees WHERE line_uuid=? AND status='active'");
$emp->execute([$uuid]);
$employee = $emp->fetch();
if(!$employee) json_out(['success'=>false,'error'=>'not active'],403);

$leave_type_id = (int)($_POST['leave_type_id'] ?? 0);
$start = $_POST['start_date'] ?? null;
$end   = $_POST['end_date'] ?? null;
$reason= trim($_POST['reason'] ?? '');

if(!$leave_type_id || !$start || !$end) json_out(['success'=>false,'error'=>'ข้อมูลไม่ครบ'],400);

$days = (new DateTime($start))->diff(new DateTime($end))->days + 1;

$filePath = null;
if(!empty($_FILES['file']['name'])){
  $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
  if(!in_array($ext,['jpg','jpeg','png','pdf'])) json_out(['success'=>false,'error'=>'ชนิดไฟล์ไม่รองรับ'],400);
  $fname = 'leave_'.time().'_'.bin2hex(random_bytes(4)).'.'.$ext;
  $dest = __DIR__.'/../../uploads/'.$fname;
  if(!is_dir(__DIR__.'/../../uploads')) mkdir(__DIR__.'/../../uploads',0777,true);
  move_uploaded_file($_FILES['file']['tmp_name'], $dest);
  $filePath = '/uploads/'.$fname;
}

$stmt = $pdo->prepare("INSERT INTO leave_requests
  (employee_id, leave_type_id, start_date, end_date, days_requested, reason, status, file_attachment)
  VALUES (?,?,?,?,?,?, 'pending', ?)");
$stmt->execute([$employee['id'], $leave_type_id, $start, $end, $days, $reason, $filePath]);

json_out(['success'=>true, 'request_id'=>$pdo->lastInsertId()]);
