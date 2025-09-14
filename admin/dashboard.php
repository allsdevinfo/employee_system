<?php
require_once __DIR__.'/_guard.php'; require_admin();
$pdo = admin_pdo(); $me = current_admin();

// สถิติย่อ
$totalEmployees = (int)$pdo->query("SELECT COUNT(*) FROM employees")->fetchColumn();
$todayCheckins  = (int)$pdo->query("SELECT COUNT(*) FROM attendance WHERE DATE(check_in)=CURDATE()")->fetchColumn();
$pendingLeaves  = (int)$pdo->query("SELECT COUNT(*) FROM leave_requests WHERE status='pending'")->fetchColumn();
?>
<!doctype html><html lang="th"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard | Admin</title>
<link rel="icon" href="<?= $BASE ?>/public/assets/logo.jpg" type="image/jpeg">
<link rel="stylesheet" href="<?= $BASE ?>/public/style.css">
</head><body>
<header class="appbar">
  <img class="logo" src="<?= $BASE ?>/public/assets/logo.jpg" alt="logo">
  <div class="title">เซียนล่าหม่าล่า • Admin Panel</div>
  <div style="margin-left:auto;font-size:13px;color:var(--muted);display:flex;gap:10px;align-items:center">
    <span><?= htmlspecialchars($me['name']) ?> (<?= htmlspecialchars($me['role']) ?>)</span>
    <a class="btn secondary" style="padding:6px 12px" href="<?= $BASE ?>/admin/logout.php">Logout</a>
  </div>
</header>

<div class="container">
  <div class="grid">
    <div class="card"><div class="kv"><span>พนักงานทั้งหมด</span><b><?= $totalEmployees ?></b></div></div>
    <div class="card"><div class="kv"><span>เช็คอินวันนี้</span><b><?= $todayCheckins ?></b></div></div>
  </div>
  <div class="grid" style="margin-top:12px">
    <div class="card"><div class="kv"><span>ใบลารออนุมัติ</span><b><?= $pendingLeaves ?></b></div></div>
  </div>

  <div class="card" style="margin-top:12px">
    <div style="font-weight:600;color:var(--gold);margin-bottom:8px">เมนูจัดการ</div>
    <div class="menu">
      <a class="tile" href="<?= $BASE ?>/admin/employees.php"><b>พนักงาน</b></a>
      <a class="tile" href="<?= $BASE ?>/admin/attendance.php"><b>การเข้าออกงาน</b></a>
      <a class="tile" href="<?= $BASE ?>/admin/leaves.php"><b>ใบลา</b></a>
    </div>
  </div>
</div>
</body></html>
