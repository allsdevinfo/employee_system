<?php
require_once __DIR__.'/../bootstrap.php';
$uuid = $_SESSION['uuid'] ?? null;
if(!$uuid) json_out(['success'=>false,'error'=>'Unauthenticated'],401);

$body = json_decode(file_get_contents('php://input'), true);
$lat = (float)($body['lat'] ?? 0);
$lng = (float)($body['lng'] ?? 0);

$pdo = pdo(); $pdo->beginTransaction();
try{
  $emp = $pdo->prepare("SELECT * FROM employees WHERE line_uuid=? AND status='active'");
  $emp->execute([$uuid]);
  $employee = $emp->fetch();
  if(!$employee) throw new Exception('ยังไม่ถูกอนุมัติ');

  $today = date('Y-m-d');
  $stmt = $pdo->prepare("SELECT * FROM attendance WHERE employee_id=? AND date=? LIMIT 1");
  $stmt->execute([$employee['id'], $today]);
  $row = $stmt->fetch();
  if(!$row || !$row['check_in']) throw new Exception('ยังไม่ได้เช็คเข้า');

  $checkIn = new DateTime($row['check_in']);
  $now = new DateTime();
  $interval = $checkIn->diff($now);
  $hours = $interval->days*24 + $interval->h + ($interval->i/60);
  $ot = max(0, $hours - 8);

  $pdo->prepare("UPDATE attendance
        SET check_out=NOW(), check_out_lat=?, check_out_lng=?,
            work_hours=?, overtime_hours=?
        WHERE id=?")
      ->execute([$lat,$lng,round($hours,2), round($ot,2), $row['id']]);

  $pdo->commit();
  json_out(['success'=>true,'hours'=>round($hours,2), 'ot'=>round($ot,2)]);
}catch(Exception $e){
  $pdo->rollBack();
  json_out(['success'=>false,'error'=>$e->getMessage()],400);
}
