<?php require_once __DIR__.'/../config.php'; require __DIR__.'/_base.php'; 
require_once __DIR__ . '/../api/bootstrap.php';

if(!isset($_SESSION['uuid'])){ header("Location: {$BASE}/public/index.php"); exit; } ?>
<!doctype html><html lang="th"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>เช็คอิน/เช็คเอาท์</title>
<link rel="icon" href="<?= $BASE ?>/public/assets/logo.jpg" type="image/jpeg">
<link rel="stylesheet" href="<?= $BASE ?>/public/style.css">
</head><body>
<header class="appbar"><img class="logo" src="<?= $BASE ?>/public/assets/logo.jpg"><div class="title">เช็คอิน/เช็คเอาท์</div></header>
<div class="container">
  <div class="card">
    <button class="btn" id="btnIn">เช็คเข้า</button>
    <div style="height:8px"></div>
    <button class="btn secondary" id="btnOut">เช็คออก</button>
    <div style="height:10px"></div>
    <div id="log" style="font-size:13px;color:var(--muted)"></div>
  </div>
</div>
<script>
async function getLatLng(){
  return new Promise((resolve,reject)=>{
    navigator.geolocation.getCurrentPosition(
      p=>resolve({lat:p.coords.latitude,lng:p.coords.longitude}),
      err=>reject(err),{enableHighAccuracy:true,timeout:10000}
    );
  });
}
async function call(api,payload){
  const r = await fetch(api,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)});
  return r.json();
}
function show(msg){ document.getElementById('log').innerHTML = `[${new Date().toLocaleTimeString()}] ${msg}<br>` + document.getElementById('log').innerHTML; }
document.getElementById('btnIn').onclick = async ()=>{ try{ const p=await getLatLng(); const res=await call('<?= $BASE ?>/api/attendance/checkin.php',p); show(res.success? 'เช็คเข้าเรียบร้อย':'❗ '+(res.error||'ไม่สำเร็จ')); }catch(e){ show('❗ '+(e.message||e)); } };
document.getElementById('btnOut').onclick = async ()=>{ try{ const p=await getLatLng(); const res=await call('<?= $BASE ?>/api/attendance/checkout.php',p); show(res.success? `เช็คออกแล้ว • ชั่วโมง ${res.hours} | OT ${res.ot}`:'❗ '+(res.error||'ไม่สำเร็จ')); }catch(e){ show('❗ '+(e.message||e)); } };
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
