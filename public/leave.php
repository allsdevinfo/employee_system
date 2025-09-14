<?php
require_once __DIR__.'/../config.php'; require __DIR__.'/_base.php';
require_once __DIR__ . '/../api/bootstrap.php';
if(!isset($_SESSION['uuid'])){ header("Location: {$BASE}/public/index.php"); exit; }
$types = pdo()->query("SELECT id,name FROM leave_types ORDER BY id")->fetchAll();
?>
<!doctype html><html lang="th"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>ขอลา</title>
<link rel="icon" href="<?= $BASE ?>/public/assets/logo.jpg" type="image/jpeg">
<link rel="stylesheet" href="<?= $BASE ?>/public/style.css"></head>
<body>
<header class="appbar"><img class="logo" src="<?= $BASE ?>/public/assets/logo.jpg"><div class="title">ขอลา</div></header>
<div class="container"><div class="card">
  <form id="f" enctype="multipart/form-data">
    <label>ประเภท</label>
    <select name="leave_type_id"><?php foreach($types as $t): ?><option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['name']) ?></option><?php endforeach; ?></select>
    <label>วันที่เริ่ม</label><input type="date" name="start_date">
    <label>วันที่สิ้นสุด</label><input type="date" name="end_date">
    <label>เหตุผล</label><textarea name="reason" rows="3" placeholder="ระบุเหตุผล"></textarea>
    <label>ไฟล์แนบ (jpg/png/pdf)</label><input type="file" name="file" accept=".jpg,.jpeg,.png,.pdf">
    <div style="height:12px"></div>
    <button class="btn" type="submit">ส่งคำขอ</button>
  </form>
  <div id="out" style="margin-top:10px;font-size:13px;color:var(--muted)"></div>
</div></div>
<script>
document.getElementById('f').addEventListener('submit', async (e)=>{
  e.preventDefault(); const fd = new FormData(e.target);
  const res = await fetch('<?= $BASE ?>/api/leave/create.php',{ method:'POST', body: fd }).then(r=>r.json());
  document.getElementById('out').textContent = res.success ? 'ส่งคำขอแล้ว' : ('❗ '+(res.error||'ไม่สำเร็จ'));
});
</script>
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
