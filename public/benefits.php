<?php require_once __DIR__.'/../config.php'; require __DIR__.'/_base.php'; 
require_once __DIR__ . '/../api/bootstrap.php';
session_start();
if(!isset($_SESSION['uuid'])){ header("Location: {$BASE}/public/index.php"); exit; } ?>
<!doctype html><html lang="th"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>สิทธิประโยชน์</title>
<link rel="icon" href="<?= $BASE ?>/public/assets/logo.jpg" type="image/jpeg">
<link rel="stylesheet" href="<?= $BASE ?>/public/style.css"></head><body>
<header class="appbar"><img class="logo" src="<?= $BASE ?>/public/assets/logo.jpg"><div class="title">สิทธิประโยชน์</div></header>
<div class="container"><div class="card">
  <table class="table"><thead><tr><th>ประเภท</th><th>ได้</th><th>ใช้</th><th>คงเหลือ</th></tr></thead><tbody id="tb"></tbody></table>
</div></div>
<script>
(async ()=>{
  const r = await fetch('<?= $BASE ?>/api/benefits/summary.php').then(r=>r.json());
  const tb = document.getElementById('tb');
  if(!r.success || r.items.length===0){ tb.innerHTML = '<tr><td colspan="4">ยังไม่มีข้อมูล</td></tr>'; return; }
  tb.innerHTML = r.items.map(x=>`<tr><td>${x.benefit_type}</td><td>${x.total_days}</td><td>${x.used_days}</td><td>${x.remaining_days}</td></tr>`).join('');
})();
</script>
</body></html>
