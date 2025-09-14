<?php
require_once __DIR__.'/../config.php';
require_once __DIR__.'/../public/_base.php';
require_once __DIR__ . '/../api/bootstrap.php';

$err = '';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $u = trim($_POST['username'] ?? '');
  $p = $_POST['password'] ?? '';
  $st = pdo()->prepare("SELECT * FROM admins WHERE username=? AND is_active=1 LIMIT 1");
  $st->execute([$u]);
  $row = $st->fetch();
  if($row && password_verify($p, $row['password_hash'])){
    $_SESSION['admin_id'] = $row['id'];
    header("Location: {$BASE}/admin/dashboard.php"); exit;
  }else{
    $err = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
  }
}
?>
<!doctype html><html lang="th"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Login | เซียนล่าหม่าล่า</title>
<link rel="icon" href="<?= $BASE ?>/public/assets/logo.jpg" type="image/jpeg">
<link rel="stylesheet" href="<?= $BASE ?>/public/style.css">
</head><body>
<header class="appbar">
  <img class="logo" src="<?= $BASE ?>/public/assets/logo.jpg" alt="logo">
  <div class="title">เซียนล่าหม่าล่า • Admin Panel</div>
</header>
<div class="container" style="max-width:420px">
  <div class="card">
    <h3 style="margin:0 0 12px 0;color:var(--gold)">เข้าสู่ระบบผู้ดูแล</h3>
    <?php if($err): ?><div style="color:#ff6b6b;margin-bottom:10px"><?= htmlspecialchars($err) ?></div><?php endif; ?>
    <form method="post">
      <label>ชื่อผู้ใช้</label>
      <input name="username" autocomplete="username" required>
      <label>รหัสผ่าน</label>
      <input name="password" type="password" autocomplete="current-password" required>
      <div style="height:12px"></div>
      <button class="btn" type="submit">เข้าสู่ระบบ</button>
    </form>
  </div>
</div>
</body></html>
