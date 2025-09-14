<?php
require_once __DIR__.'/../bootstrap.php';

$uuid = $_SESSION['uuid'] ?? null;
if(!$uuid) json_out(['success'=>false,'error'=>'Unauthenticated'],401);

$body = json_decode(file_get_contents('php://input'), true);
$lat = (float)($body['lat'] ?? 0);
$lng = (float)($body['lng'] ?? 0);

$pdo = pdo();

$restLat = (float)setting('restaurant_lat');
$restLng = (float)setting('restaurant_lng');
$radiusM = (float)setting('check_in_radius');
$stmt = $pdo->prepare("SELECT haversine_km(?,?,?,?) * 1000 AS dist_m");
$stmt->execute([$restLat,$restLng,$lat,$lng]);
$distM = (float)$stmt->fetchColumn();

if($distM > $radiusM){
  json_out(['success'=>false,'error'=>'อยู่นอกพื้นที่เช็คอิน ~'.round($distM).' m'],400);
}

$pdo->beginTransaction();
try{
  $emp = $pdo->prepare("SELECT * FROM employees WHERE line_uuid=? AND status='active'");
  $emp->execute([$uuid]);
  $employee = $emp->fetch();
  if(!$employee) throw new Exception('ยังไม่ถูกอนุมัติการทำงาน');

  $today = date('Y-m-d');
  $stmt = $pdo->prepare("SELECT * FROM attendance WHERE employee_id=? AND date=? LIMIT 1");
  $stmt->execute([$employee['id'], $today]);
  $row = $stmt->fetch();

  if($row && $row['check_in']){
    throw new Exception('เช็คเข้าแล้ว');
  }

  if(!$row){
    $pdo->prepare("INSERT INTO attendance (employee_id, date, check_in, check_in_lat, check_in_lng)
                   VALUES (?,?, NOW(), ?, ?)")->execute([$employee['id'], $today, $lat, $lng]);
  }else{
    $pdo->prepare("UPDATE attendance SET check_in=NOW(), check_in_lat=?, check_in_lng=? WHERE id=?")
        ->execute([$lat,$lng,$row['id']]);
  }

  $pdo->commit();
  json_out(['success'=>true]);
}catch(Exception $e){
  $pdo->rollBack();
  json_out(['success'=>false,'error'=>$e->getMessage()],400);
}
