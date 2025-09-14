<?php
require_once __DIR__.'/_guard.php'; require_admin();
$pdo = admin_pdo(); $msg = '';

if($_SERVER['REQUEST_METHOD']==='POST'){
  if(($_POST['action'] ?? '') === 'update'){
    $id = (int)$_POST['id'];
    $position_id = $_POST['position_id'] ? (int)$_POST['position_id'] : null;
    $department_id = $_POST['department_id'] ? (int)$_POST['department_id'] : null;
    $salary = (float)($_POST['salary'] ?? 0);
    $start_date = $_POST['start_date'] ?: null;
    $st = $pdo->prepare("UPDATE employees SET position_id=?, department_id=?, salary=?, start_date=? WHERE id=?");
    $st->execute([$position_id,$department_id,$salary,$start_date,$id]);
    $msg = 'อัปเดตข้อมูลพนักงานแล้ว';
  }
  if(($_POST['action'] ?? '') === 'status'){
    $id = (int)$_POST['id']; $status = $_POST['status'];
    $st = $pdo->prepare("UPDATE employees SET status=? WHERE id=?");
    $st->execute([$status,$id]);
    $msg = 'เปลี่ยนสถานะแล้ว';
  }
}

$positions = $pdo->query("SELECT id,name FROM positions ORDER BY id")->fetchAll();
$departments = $pdo->query("SELECT id,name FROM departments ORDER BY id")->fetchAll();
$employees = $pdo->query("SELECT * FROM employees ORDER BY created_at DESC")->fetchAll();
?>
<!doctype html><html lang="th"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>จัดการพนักงาน</title>
<link rel="icon" href="<?= $BASE ?>/public/assets/logo.jpg" type="image/jpeg">
<link rel="stylesheet" href="<?= $BASE ?>/public/style.css">
</head><body>
<header class="appbar">
  <img class="logo" src="<?= $BASE ?>/public/assets/logo.jpg"><div class="title">พนักงาน</div>
  <div style="margin-left:auto"><a class="btn secondary" style="padding:6px 12px" href="<?= $BASE ?>/admin/dashboard.php">กลับ Dashboard</a></div>
</header>
<div class="container">
  <?php if($msg): ?><div class="card" style="margin-bottom:12px;color:var(--ok)"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <div class="card">
  <div style="display:flex; gap:8px; align-items:center; margin-bottom:10px; flex-wrap:wrap">
    <div class="name" style="font-weight:600;color:var(--gold)">รายการพนักงาน</div>
    <form method="get" style="margin-left:auto; display:flex; gap:8px; flex-wrap:wrap">
      <input name="q" placeholder="ค้นหาชื่อ…" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" style="min-width:180px">
      <select name="status">
        <option value="">ทุกสถานะ</option>
        <?php foreach(['pending','active','inactive'] as $st): ?>
          <option value="<?= $st ?>" <?= ($_GET['status'] ?? '')===$st?'selected':'' ?>><?= $st ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn small">ค้นหา</button>
    </form>
  </div>

  <?php
  // ฟิลเตอร์เบื้องต้น (ถ้าใช้)
  $q = trim($_GET['q'] ?? '');
  $stf = trim($_GET['status'] ?? '');
  $sql = "SELECT * FROM employees";
  $where=[]; $params=[];
  if($q){ $where[]="(display_name LIKE ? OR name LIKE ?)"; $params[]="%$q%"; $params[]="%$q%"; }
  if($stf){ $where[]="status=?"; $params[]=$stf; }
  if($where){ $sql .= " WHERE ".implode(" AND ", $where); }
  $sql .= " ORDER BY created_at DESC";
  $employees = $pdo->prepare($sql); $employees->execute($params); $employees = $employees->fetchAll();
  ?>

  <div class="cards">
    <?php foreach($employees as $e): 
      $formId = 'f'.$e['id'];
      $avatar = $e['avatar_url'] ?: ($BASE.'/public/assets/logo.jpg');
      $statusClass = $e['status']==='active' ? 'ok' : ($e['status']==='pending' ? 'warn' : 'bad');
    ?>
    <div class="emp-card">
      <!-- Header -->
      <div class="emp-header">
        <img class="emp-avatar" src="<?= htmlspecialchars($avatar) ?>" onerror="this.src='<?= $BASE ?>/public/assets/logo.jpg'">
        <div>
          <div class="emp-name"><?= htmlspecialchars($e['display_name'] ?: $e['name'] ?: 'พนักงาน') ?></div>
          <div class="emp-sub">LINE UUID: <?= htmlspecialchars($e['line_uuid']) ?></div>
          <div class="chips">
            <span class="chip <?= $statusClass ?>">สถานะ: <?= htmlspecialchars($e['status']) ?></span>
            <?php if($e['start_date']): ?><span class="chip">เริ่มงาน: <?= htmlspecialchars($e['start_date']) ?></span><?php endif; ?>
            <?php if($e['salary']>0): ?><span class="chip">เงินเดือน: <?= number_format($e['salary'],2) ?></span><?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Body: Key-Update -->
      <div class="emp-body">
        <div class="krow">
          <label>สถานะ</label>
          <form method="post" class="stack" onsubmit="return confirm('ยืนยันเปลี่ยนสถานะ?')">
            <input type="hidden" name="action" value="status">
            <input type="hidden" name="id" value="<?= $e['id'] ?>">
            <select name="status">
              <?php foreach (['pending','active','inactive'] as $st): ?>
                <option value="<?= $st ?>" <?= $e['status']===$st?'selected':'' ?>><?= $st ?></option>
              <?php endforeach; ?>
            </select>
            <button class="btn small secondary" style="max-width:140px">เปลี่ยนสถานะ</button>
          </form>
        </div>

        <div class="krow">
          <label>ตำแหน่ง / แผนก</label>
          <div class="stack">
            <select name="position_id" form="<?= $formId ?>">
              <option value="">-</option>
              <?php foreach($positions as $p): ?>
                <option value="<?= $p['id'] ?>" <?= (int)$e['position_id']===(int)$p['id']?'selected':'' ?>>
                  <?= htmlspecialchars($p['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <select name="department_id" form="<?= $formId ?>">
              <option value="">-</option>
              <?php foreach($departments as $d): ?>
                <option value="<?= $d['id'] ?>" <?= (int)$e['department_id']===(int)$d['id']?'selected':'' ?>>
                  <?= htmlspecialchars($d['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="krow">
          <label>เงินเดือน / วันที่เริ่มงาน</label>
          <div class="stack">
            <input name="salary" type="number" step="0.01" value="<?= htmlspecialchars($e['salary']) ?>" form="<?= $formId ?>" placeholder="0.00">
            <input name="start_date" type="date" value="<?= htmlspecialchars($e['start_date']) ?>" form="<?= $formId ?>">
          </div>
        </div>

        <div class="emp-actions">
          <form id="<?= $formId ?>" method="post" onsubmit="return confirm('บันทึกข้อมูลพนักงานนี้?')">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= $e['id'] ?>">
            <button class="btn small">บันทึก</button>
          </form>
          <a class="btn small secondary" href="<?= $BASE ?>/admin/attendance.php?emp=<?= $e['id'] ?>" style="text-decoration:none">ดูบันทึกเวลา</a>
        </div>
      </div>
    </div>
    <?php endforeach; if(!$employees): ?>
      <div class="emp-card" style="color:var(--muted)">ยังไม่มีข้อมูล</div>
    <?php endif; ?>
  </div>
</div>

</div>

</div>
</body></html>
