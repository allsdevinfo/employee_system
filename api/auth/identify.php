<?php
require_once __DIR__ . '/../bootstrap.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

header('Content-Type: application/json; charset=utf-8');

function json_fail($msg, $extra = [], $code = 400) {
  http_response_code($code);
  echo json_encode(array_merge(['success'=>false,'error'=>$msg], $extra));
  exit;
}

$body = json_decode(file_get_contents('php://input'), true);
$idToken     = $body['idToken'] ?? '';
$displayName = $body['displayName'] ?? '';
$pictureUrl  = $body['pictureUrl'] ?? '';
$userId      = $body['userId'] ?? '';

if (!$idToken) json_fail('missing idToken');
$clientId = defined('LINE_CHANNEL_ID') ? LINE_CHANNEL_ID : env('LINE_CHANNEL_ID', '');
if (!$clientId) json_fail('missing LINE_CHANNEL_ID (ใส่ค่าใน config.php)');

// ------ Verify idToken with LINE (POST) ------
$ch = curl_init('https://api.line.me/oauth2/v2.1/verify');
curl_setopt_array($ch, [
  CURLOPT_POST => true,
  CURLOPT_POSTFIELDS => http_build_query([
    'id_token'  => $idToken,
    'client_id' => $clientId,
  ]),
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_CONNECTTIMEOUT => 10,
  CURLOPT_TIMEOUT => 20,
]);
$resp = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err  = curl_error($ch);
curl_close($ch);

if ($resp === false || $http !== 200) {
  json_fail('idToken verify failed', [
    'http_code' => $http,
    'curl_error'=> $err,
    'body'      => $resp,
  ], 401);
}

$verifyJson = json_decode($resp, true);
if (!$verifyJson || isset($verifyJson['error'])) {
  json_fail('idToken verify failed', ['detail'=>$verifyJson], 401);
}

// ------ Upsert employee ------
$pdo = pdo();
$st = $pdo->prepare("SELECT id FROM employees WHERE line_uuid=? OR line_user_id=? LIMIT 1");
$st->execute([$userId, $userId]);
$emp = $st->fetch();

if (!$emp) {
  $st = $pdo->prepare("INSERT INTO employees
    (line_uuid,line_user_id,name,display_name,avatar_url,status,created_at,updated_at)
    VALUES (?,?,?,?,?,'pending',NOW(),NOW())");
  $st->execute([$userId,$userId,$displayName,$displayName,$pictureUrl]);
  $empId = $pdo->lastInsertId();
} else {
  $empId = $emp['id'];
  $st = $pdo->prepare("UPDATE employees SET display_name=?, avatar_url=?, updated_at=NOW() WHERE id=?");
  $st->execute([$displayName,$pictureUrl,$empId]);
}

// ------ Set session & return ------
$_SESSION['uuid'] = $userId;
echo json_encode(['success'=>true]);
