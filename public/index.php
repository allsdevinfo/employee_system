<?php require_once __DIR__.'/../config.php'; require __DIR__.'/_base.php'; ?>
<!doctype html><html lang="th">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>เข้าสู่ระบบผ่าน LINE</title>
<link rel="icon" href="<?= $BASE ?>/public/assets/logo.jpg" type="image/jpeg">
<link rel="stylesheet" href="<?= $BASE ?>/public/style.css">
<script src="https://static.line-scdn.net/liff/edge/2/sdk.js"></script>
</head><body>
<header class="appbar">
  <img class="logo" src="<?= $BASE ?>/public/assets/logo.jpg" alt="logo">
  <div class="title">เซียนล่าหม่าล่า • Employee</div>
</header>
<div class="container"><div class="card">กำลังตรวจสอบบัญชี LINE…</div></div>
<script src="https://static.line-scdn.net/liff/edge/2/sdk.js"></script>
<script>
const BASE   = '<?= $BASE ?>';
const LIFFID = '<?= LIFF_ID ?>';

// กล่องแสดงสถานะบนจอ
const box = document.getElementById('status') || (() => {
  const el = document.createElement('div');
  el.id = 'status'; el.className = 'card';
  el.style.margin = '12px 16px'; document.body.appendChild(el);
  return el;
})();

function show(msg){ console.log('[LIFF]', msg); box.innerHTML = String(msg).replace(/\n/g,'<br>'); }
function btns(){
  const d = document.createElement('div'); d.style.marginTop='10px';
  d.innerHTML = `
    <button class="btn" onclick="location.reload()">ลองใหม่</button>
    <div style="height:8px"></div>
    <button class="btn secondary" onclick="try{liff.logout()}catch(e){}; location.reload()">ออกจากระบบ</button>
  `;
  box.appendChild(d);
}

(async () => {
  try{
    if(!LIFFID){ show('❗ LIFF_ID ว่างในเซิร์ฟเวอร์ — แก้ค่า LIFF_ID ใน config.php ให้เป็นของโปรดักชัน'); return; }

    show('เริ่มต้น LIFF…');
    await liff.init({ liffId: LIFFID });
    show('LIFF พร้อมใช้งาน');

    if(!liff.isLoggedIn()){
      show('ยังไม่ล็อกอิน → ส่งไปล็อกอิน…');
      return liff.login({ redirectUri: location.href });
    }

    // ตรวจว่ารันใน LINE หรือไม่ (แค่แจ้งเตือน แต่ยังทำงานได้)
    if(!liff.isInClient()){ console.warn('not in line client'); }

    show('ขอโปรไฟล์/ID Token…');
    const [profile, idToken] = await Promise.all([
      liff.getProfile(),
      liff.getIDToken()
    ]);

    if(!idToken){ throw new Error('ไม่ได้รับ idToken จาก LIFF (ตรวจ Scopes: openid, profile / เปิดผ่าน LINE ในมือถือ)'); }

    show('ยืนยันกับเซิร์ฟเวอร์…');
    const res = await fetch(`${BASE}/api/auth/identify.php`, {
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body: JSON.stringify({
        idToken,
        userId: profile.userId,
        displayName: profile.displayName || '',
        pictureUrl: profile.pictureUrl || ''
      })
    });

    if(!res.ok){
      const text = await res.text().catch(()=>'-');
      throw new Error(`identify.php ตอบ ${res.status} ${res.statusText} → ${text.slice(0,300)}`);
    }

    const json = await res.json();
    if(!json.success){ throw new Error('Auth failed: ' + (json.error || 'unknown')); }

    show('สำเร็จ → เข้าหน้าหลัก…');
    location.href = `${BASE}/public/home.php`;
  }catch(e){
    show('❗ เกิดข้อผิดพลาด\n' + (e && e.message ? e.message : e));
    btns();
  }
})();
</script>
</body></html>
