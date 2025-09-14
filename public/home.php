<?php
require_once __DIR__.'/../config.php'; require __DIR__.'/_base.php';
require_once __DIR__ . '/../api/bootstrap.php';
 if(!isset($_SESSION['uuid'])){ header("Location: {$BASE}/public/index.php"); exit; }
$pdo = pdo();
$me = $pdo->prepare("SELECT * FROM employees WHERE line_uuid=?");
$me->execute([$_SESSION['uuid']]); $me = $me->fetch();
$avatar = $me['avatar_url'] ?: ($BASE.'/public/assets/logo.jpg');
$name   = $me['display_name'] ?: ($me['name'] ?: 'พนักงาน');
?>
<!doctype html><html lang="th"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>หน้าหลัก | เซียนล่าหม่าล่า</title>
<link rel="icon" href="<?= $BASE ?>/public/assets/logo.jpg" type="image/jpeg">
<link rel="stylesheet" href="<?= $BASE ?>/public/style.css">
</head><body>
<header class="appbar">
  <img class="logo" src="<?= $BASE ?>/public/assets/logo.jpg" alt="logo">
  <div class="title">เซียนล่าหม่าล่า • Employee</div>
</header>

<div class="container">
  <div class="card">
    <div class="profile">
      <img class="avatar" src="<?= htmlspecialchars($avatar) ?>" onerror="this.src='<?= $BASE ?>/public/assets/logo.jpg'">
      <div>
        <div class="name"><?= htmlspecialchars($name) ?></div>
        <div class="badges">
          <span class="badge">สถานะ: <?= htmlspecialchars($me['status']) ?></span>
          <?php if($me['position_id']): ?><span class="badge">ตำแหน่ง #<?= (int)$me['position_id'] ?></span><?php endif; ?>
        </div>
      </div>
    </div>

    <div class="menu">
      <a class="tile" href="<?= $BASE ?>/public/checkin.php">
        <div class="ic">
          <svg viewBox="0 0 24 24"><path d="M9 11V8l-5 4 5 4v-3h7v-2H9zM20 3H4c-1.1 0-2 .9-2 2v4h2V5h16v14H4v-4H2v4c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2z"/></svg>
        </div><b>เช็คอิน/เช็คเอาท์</b>
      </a>
      <a class="tile" href="<?= $BASE ?>/public/leave.php">
        <div class="ic">
          <svg viewBox="0 0 24 24"><path d="M6 2h9l5 5v13a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2Zm8 1.5V7h3.5L14 3.5Z"/></svg>
        </div><b>ขอลา</b>
      </a>
      <a class="tile" href="<?= $BASE ?>/public/benefits.php">
        <div class="ic">
          <svg viewBox="0 0 24 24"><path d="M4 4h16v4H4V4Zm0 6h16v10H4V10Zm2 2v6h12v-6H6Z"/></svg>
        </div><b>สิทธิประโยชน์</b>
      </a>
      <a class="tile" href="<?= $BASE ?>/public/mylog.php">
        <div class="ic">
          <svg viewBox="0 0 24 24"><path d="M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 0 0-2 2v13a3 3 0 0 0 3 3h12a3 3 0 0 0 3-3V6a2 2 0 0 0-2-2Zm0 15a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V9h14v10Z"/></svg>
        </div><b>ประวัติ</b>
      </a>
      <a class="tile" href="<?= $BASE ?>/admin/login.php">
        <div class="ic">
          <svg viewBox="0 0 24 24"><path d="M12 12a5 5 0 1 0-5-5 5 5 0 0 0 5 5Zm0 2c-4.33 0-8 2.17-8 5v1h16v-1c0-2.83-3.67-5-8-5Z"/></svg>
        </div><b>เข้าแอดมิน</b>
      </a>
    </div>
  </div>

  <div class="card" style="margin-top:12px">
    <div style="font-weight:600;color:var(--gold);margin-bottom:8px">สรุปสิทธิ์ปีนี้</div>
    <div class="list" id="benefitBox" style="font-size:14px;color:var(--muted)">กำลังโหลด…</div>
  </div>
</div>

<div class="footer">© เซียนล่าหม่าล่า</div>

<script>
(async ()=>{
  try{
    const r = await fetch('<?= $BASE ?>/api/benefits/summary.php').then(r=>r.json());
    const box = document.getElementById('benefitBox');
    if(!r.success || r.items.length===0){ box.textContent='ยังไม่มีข้อมูลสิทธิ์'; return; }
    box.innerHTML = r.items.map(x=>`<div class="kv"><span>${x.benefit_type}</span><b>${x.remaining_days}</b></div>`).join('');
  }catch(e){ document.getElementById('benefitBox').textContent = e.message; }
})();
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
