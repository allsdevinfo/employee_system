<?php
// employee_system/api/bootstrap.php
require_once __DIR__ . '/../config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

/** ส่ง JSON + สถานะ */
function json_out($data, $status = 200) {
  http_response_code($status);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode($data);
  exit;
}

/** อ่านค่าใน system_settings โดย cache ใน process */
function setting($key, $default = null) {
  static $cache = [];
  if (array_key_exists($key, $cache)) return $cache[$key];
  try {
    $pdo = pdo();
    $st = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key=? LIMIT 1");
    $st->execute([$key]);
    $val = $st->fetchColumn();
    if ($val === false) $val = $default;
    return $cache[$key] = $val;
  } catch (Exception $e) {
    return $default;
  }
}

/** ดึง employee ปัจจุบันจาก session */
function current_employee() {
  if (empty($_SESSION['uuid'])) return null;
  $pdo = pdo();
  $st = $pdo->prepare("SELECT * FROM employees WHERE line_uuid=? OR line_user_id=? LIMIT 1");
  $st->execute([$_SESSION['uuid'], $_SESSION['uuid']]);
  return $st->fetch();
}

/** บังคับต้องล็อกอิน */
function require_auth() {
  if (empty($_SESSION['uuid'])) {
    json_out(['success'=>false,'error'=>'unauthorized'], 401);
  }
}

/** ระยะทาง Haversine (เมตร) */
function haversine_m($lat1,$lng1,$lat2,$lng2){
  $R=6371000.0;
  $phi1=deg2rad($lat1); $phi2=deg2rad($lat2);
  $dphi=deg2rad($lat2-$lat1); $dl=deg2rad($lng2-$lng1);
  $a=sin($dphi/2)**2 + cos($phi1)*cos($phi2)*sin($dl/2)**2;
  return (int)round($R*2*asin(min(1,sqrt($a))));
}

/** แก้กรณี lat/lng สลับกันโดยฮิวริสติกสำหรับไทย */
function normalize_latlng($lat,$lng){
  if (($lat > 50 && $lng < 50) || (abs($lng-13) < 5 && abs($lat-100) < 5)) {
    $t=$lat; $lat=$lng; $lng=$t;
  }
  return [(float)$lat,(float)$lng];
}
