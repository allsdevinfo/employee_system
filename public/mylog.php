<?php
require_once __DIR__.'/../config.php'; require __DIR__.'/_base.php';
require_once __DIR__ . '/../api/bootstrap.php';
if(!isset($_SESSION['uuid'])){ header("Location: {$BASE}/public/index.php"); exit; }
$pdo = pdo();
$emp = $pdo->prepare("SELECT id FROM employees WHERE line_uuid=?"); $emp->execute([$_SESSION['uuid']]); $emp = $emp->fetch();
$logs=$leaves=[];
if($emp){
  $q=$pdo->prepare("SELECT * FROM attendance WHERE employee_id=? ORDER BY date DESC, id DESC LIMIT 100"); $q->execute([$emp['id']]); $logs=$q->fetchAll();
  $q=$pdo->prepare("SELECT lr.*, lt.name AS type_name FROM leave_requests lr JOIN leave_types lt ON lt.id=lr.leave_type_id WHERE lr.employee_id=? ORDER BY lr.created_at DESC LIMIT 100"); $q->execute([$emp['id']]); $leaves=$q->fetchAll();
}
?>
<!doctype html><html lang="th"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>ประวัติ</title>
<link rel="icon" href="<?= $BASE ?>/public/assets/logo.jpg" type="image/jpeg">
<link rel="stylesheet" href="<?= $BASE ?>/public/style.css"></head><body>
<header class="appbar"><img class="logo" src="<?= $BASE ?>/public/assets/logo.jpg"><div class="title">ประวัติการทำงาน</div></header>
<div class="container">
  <div class="card">
    <div style="font-weight:600;color:var(--gold);margin-bottom:8px">เข้า-ออกงาน</div>
    <table class="table"><thead><tr><th>วันที่</th><th>เข้า</th><th>ออก</th><th>ชั่วโมง</th><th>OT</th></tr></thead><tbody>
      <?php foreach($logs as $r): ?>
        <tr><td><?=htmlspecialchars($r['date'])?></td><td><?=htmlspecialchars($r['check_in'])?></td><td><?=htmlspecialchars($r['check_out'])?></td><td><?=htmlspecialchars($r['work_hours'])?></td><td><?=htmlspecialchars($r['overtime_hours'])?></td></tr>
      <?php endforeach; if(!$logs): ?><tr><td colspan="5">ไม่มีข้อมูล</td></tr><?php endif; ?>
    </tbody></table>
  </div>

  <div class="card" style="margin-top:12px">
    <div style="font-weight:600;color:var(--gold);margin-bottom:8px">การลา</div>
    <table class="table"><thead><tr><th>ประเภท</th><th>ช่วง</th><th>วัน</th><th>สถานะ</th></tr></thead><tbody>
      <?php foreach($leaves as $r): ?>
        <tr><td><?=htmlspecialchars($r['type_name'])?></td><td><?=htmlspecialchars($r['start_date'])?> → <?=htmlspecialchars($r['end_date'])?></td><td><?=htmlspecialchars($r['days_requested'])?></td><td><?=htmlspecialchars($r['status'])?></td></tr>
      <?php endforeach; if(!$leaves): ?><tr><td colspan="4">ไม่มีข้อมูล</td></tr><?php endif; ?>
    </tbody></table>
  </div>
</div>
<nav class="bottomnav" data-active="<?= basename($_SERVER['SCRIPT_NAME']) ?>">
  <div class="tabs">
    <a class="tab" href="<?= $BASE ?>/public/home.php" id="tab-home">
      <svg viewBox="0 0 24 24"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg><span>หน้าหลัก</span>
    </a>
    <a class="tab" href="<?= $BASE ?>/public/checkin.php" id="tab-checkin">
      <svg viewBox="0 0 24 24"><path d="M9 11V8l-5 4 5 4v-3h7v-2H9z"/></svg><span>เช็คอิน</span>
    </a>
    <a class="tab" href="<?= $BASE ?>/public/leave.php" id="tab-leave">
      <svg viewBox="0 0 24 24"><path d="M6 2h9l5 5v13a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2Zm8 1.5V7h3.5L14 3.5Z"/></svg><span>ลา</span>
    </a>
    <a class="tab" href="<?= $BASE ?>/public/mylog.php" id="tab-log">
      <svg viewBox="0 0 24 24"><path d="M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 0 0-2 2v13a3 3 0 0 0 3 3h12a3 3 0 0 0 3-3V6a2 2 0 0 0-2-2Zm0 15a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V9h14v10Z"/></svg><span>ประวัติ</span>
    </a>
  </div>
</nav>
<script>
  (function(){
    const map = {
      'home.php':'tab-home',
      'checkin.php':'tab-checkin',
      'leave.php':'tab-leave',
      'benefits.php':'tab-leave', // ใกล้เคียงเมนูลา/สิทธิประโยชน์
      'mylog.php':'tab-log'
    };
    const cur = map[document.querySelector('.bottomnav').dataset.active] || 'tab-home';
    const el = document.getElementById(cur);
    if (el) el.classList.add('active');
  })();
</script>

</body></html>
