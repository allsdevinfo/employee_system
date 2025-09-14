<?php
require_once __DIR__.'/../bootstrap.php';
$uuid = $_SESSION['uuid'] ?? null;
if(!$uuid) json_out(['success'=>false,'error'=>'Unauthenticated'],401);

$pdo = pdo();
$stmt = $pdo->prepare("SELECT e.id AS employee_id FROM employees e WHERE e.line_uuid=?");
$stmt->execute([$uuid]);
$emp = $stmt->fetch();
if(!$emp) json_out(['success'=>true,'items'=>[]]);

$q = $pdo->prepare("SELECT lr.*, lt.name AS leave_type
  FROM leave_requests lr
  JOIN leave_types lt ON lt.id = lr.leave_type_id
  WHERE lr.employee_id = ?
  ORDER BY lr.created_at DESC");
$q->execute([$emp['employee_id']]);
json_out(['success'=>true, 'items'=>$q->fetchAll()]);
