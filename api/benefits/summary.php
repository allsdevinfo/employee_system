<?php
require_once __DIR__.'/../bootstrap.php';
$uuid = $_SESSION['uuid'] ?? null;
if(!$uuid) json_out(['success'=>false,'error'=>'Unauthenticated'],401);

$year = (int)($_GET['year'] ?? date('Y'));
$pdo = pdo();

$emp = $pdo->prepare("SELECT id FROM employees WHERE line_uuid=?");
$emp->execute([$uuid]);
$e = $emp->fetch();
if(!$e) json_out(['success'=>true,'items'=>[]]);

$stmt = $pdo->prepare("SELECT benefit_type, total_days, used_days, remaining_days, year
                       FROM benefits WHERE employee_id=? AND year=?");
$stmt->execute([$e['id'], $year]);
json_out(['success'=>true, 'items'=>$stmt->fetchAll()]);
