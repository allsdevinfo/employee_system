<?php
require_once __DIR__.'/_guard.php'; require_admin();
$pdo = admin_pdo(); $me = current_admin(); $msg = '';

// ---------- Actions ----------
if($_SERVER['REQUEST_METHOD']==='POST'){
  // Single approve/reject
  if (isset($_POST['action'], $_POST['id']) && in_array($_POST['action'], ['approve','reject'], true)) {
    $id = (int)$_POST['id'];
    $note = trim($_POST['note'] ?? '');
    $status = $_POST['action'] === 'approve' ? 'approved' : 'rejected';
    $st = $pdo->prepare("UPDATE leave_requests SET status=?, approved_by=?, approved_at=NOW(), reason=IF(?<>'', CONCAT(reason, '\n[admin]: ', ?), reason) WHERE id=?");
    $st->execute([$status, $me['id'], $note, $note, $id]);
    $msg = ($status==='approved'?'อนุมัติ':'ปฏิเสธ').'แล้ว 1 รายการ';
  }

  // Bulk approve pending
  if (($_POST['action'] ?? '') === 'bulk_approve' && !empty($_POST['ids']) && is_array($_POST['ids'])) {
    $ids = array_map('intval', $_POST['ids']);
    $ids = array_values(array_filter($ids));
    if ($ids){
      $in = implode(',', array_fill(0, count($ids), '?'));
      $params = array_merge(['approved', $me['id']], $ids);
      $sql = "UPDATE leave_requests SET status=?, approved_by=?, approved_at=NOW() WHERE status='pending' AND id IN ($in)";
      $st = $pdo->prepare($sql); $st->execute($params);
      $msg = "อนุมัติแบบกลุ่มแล้ว ". $st->rowCount() ." รายการ";
    }
  }
}

// ---------- Filters ----------
$q   = trim($_GET['q'] ?? '');
$stf = trim($_GET['status'] ?? 'pending'); // default โชว์ pending
$type= (int)($_GET['type'] ?? 0);
$from= $_GET['from'] ?? '';
$to  = $_GET['to'] ?? '';

// Build WHERE
$where = []; $args = [];
if ($q !== '') { $where[] = "(e.display_name LIKE ? OR e.name LIKE ?)"; $args[]="%$q%"; $args[]="%$q%"; }
if ($stf !== '') { $where[] = "lr.status = ?"; $args[] = $stf; }
if ($type > 0) { $where[] = "lr.leave_type_id = ?"; $args[] = $type; }
if ($from !== '') { $where[] = "lr.start_date >= ?"; $args[] = $from; }
if ($to   !== '') { $where[] = "lr.end_date <= ?";   $args[] = $to; }

$sql = "
  SELECT lr.*, lt.name AS type_name, e.display_name, e.name
  FROM leave_requests lr
  JOIN leave_types lt ON lt.id=lr.leave_type_id
  JOIN employees e ON e.id=lr.employee_id
";
if ($where) $sql .= " WHERE ".implode(" AND ", $where);
$sql .= " ORDER BY FIELD(lr.status,'pending','approved','rejected'), lr.created_at DESC LIMIT 500";

$rows = $pdo->prepare($sql); $rows->execute($args); $rows = $rows->fetchAll();
$types = $pdo->query("SELECT id,name FROM leave_types ORDER BY id")->fetchAll();

// badge color
function status_class($s){ return $s==='approved'?'ok':($s==='pending'?'warn':'bad'); }
?>
<!doctype html><html lang="th"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>อนุมัติใบลา</title>
<link rel="icon" href="<?= $BASE ?>/public/assets/logo.jpg" type="image/jpeg">
<link rel="stylesheet" href="<?= $BASE ?>/public/style.css">
<style>
/* ใช้ชุดเดียวกับ employees card; เติมนิดหน่อยสำหรับใบลา */
.leave-card .meta{font-size:12px;color:var(--muted)}
.leave-card .range{font-weight:600}
.select-all{display:flex;align-items:center;gap:8px}
.chk{transform: scale(1.2)}
</style>
</head><body>
<header class="appbar">
  <img class="logo" src="<?= $BASE ?>/public/assets/logo.jpg" alt="logo">
  <div class="title">เซียนล่าหม่าล่า • อนุมัติใบลา</div>
  <div style="margin-left:auto"><a class="btn secondary" style="padding:6px 12px" href="<?= $BASE ?>/admin/dashboard.php">กลับ Dashboard</a></div>
</header>

<div class="container">
  <?php if($msg): ?><div class="card" style="margin-bottom:12px;color:var(--ok)"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

  <!-- Filters -->
  <div class="card">
    <form method="get" class="form-inline" style="display:flex;gap:8px;flex-wrap:wrap">
      <input name="q" placeholder="ค้นหาชื่อพนักงาน…" value="<?= htmlspecialchars($q) ?>" style="min-width:180px">
      <select name="status">
        <option value="">ทุกสถานะ</option>
        <?php foreach(['pending'=>'รออนุมัติ','approved'=>'อนุมัติ','rejected'=>'ปฏิเสธ'] as $k=>$v): ?>
          <option value="<?= $k ?>" <?= $stf===$k?'selected':'' ?>><?= $v ?></option>
        <?php endforeach; ?>
      </select>
      <select name="type">
        <option value="0">ทุกประเภท</option>
        <?php foreach($types as $t): ?>
          <option value="<?= $t['id'] ?>" <?= $type===$t['id']?'selected':'' ?>><?= htmlspecialchars($t['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <input type="date" name="from" value="<?= htmlspecialchars($from) ?>">
      <input type="date" name="to" value="<?= htmlspecialchars($to) ?>">
      <button class="btn small">ค้นหา</button>
    </form>
  </div>

  <!-- Bulk actions (เฉพาะตอนดู pending) -->
  <?php if($stf==='' || $stf==='pending'): ?>
  <form method="post" class="card" id="bulkForm">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
      <div class="select-all">
        <input type="checkbox" class="chk" id="chkAll">
        <label for="chkAll">เลือกทั้งหมด (เฉพาะที่แสดง)</label>
      </div>
      <div style="display:flex;gap:8px">
        <input type="hidden" name="action" value="bulk_approve">
        <button class="btn small" onclick="return confirm('ยืนยันอนุมัติแบบกลุ่ม?')">อนุมัติที่เลือก</button>
      </div>
    </div>
    <div style="height:8px"></div>
    <div class="cards" id="cards">
      <?php foreach($rows as $r): 
        if($r['status']!=='pending') continue;
        $empName = $r['display_name'] ?: $r['name'] ?: 'พนักงาน';
        $statusClass = status_class($r['status']);
        $attachUrl = $r['file_attachment'] ? ($BASE.'/uploads/'.rawurlencode($r['file_attachment'])) : '';
      ?>
      <div class="emp-card leave-card">
        <div class="emp-header" style="align-items:flex-start">
          <input type="checkbox" class="chk" name="ids[]" value="<?= (int)$r['id'] ?>" style="margin-top:12px">
          <div>
            <div class="emp-name"><?= htmlspecialchars($empName) ?></div>
            <div class="chips">
              <span class="chip <?= $statusClass ?>">สถานะ: <?= htmlspecialchars($r['status']) ?></span>
              <span class="chip">ประเภท: <?= htmlspecialchars($r['type_name']) ?></span>
              <span class="chip">วัน: <?= (int)$r['days_requested'] ?></span>
              <span class="chip">ยื่น: <?= htmlspecialchars(substr($r['created_at'],0,16)) ?></span>
            </div>
            <div class="meta" style="margin-top:6px">
              <span class="range"><?= htmlspecialchars($r['start_date']) ?> → <?= htmlspecialchars($r['end_date']) ?></span>
              <?php if($attachUrl): ?> · <a href="<?= $attachUrl ?>" target="_blank">ไฟล์แนบ</a><?php endif; ?>
            </div>
          </div>
        </div>

        <div class="emp-body">
          <?php if($r['reason']): ?>
          <div class="krow">
            <label>เหตุผลจากพนักงาน</label>
            <div style="white-space:pre-wrap;color:var(--muted)"><?= htmlspecialchars($r['reason']) ?></div>
          </div>
          <?php endif; ?>

          <div class="krow">
            <label>หมายเหตุผู้อนุมัติ (จะต่อท้ายใน reason)</label>
            <input form="f<?= $r['id'] ?>" name="note" placeholder="เช่น อนุมัติ แต่ให้ส่งเอกสารแพทย์ภายหลัง">
          </div>

          <div class="emp-actions">
            <form id="f<?= $r['id'] ?>" method="post" class="form-actions" onsubmit="return true">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="btn small" name="action" value="approve">อนุมัติ</button>
              <button class="btn small secondary" name="action" value="reject" onclick="return confirm('ปฏิเสธใบลานี้?')">ปฏิเสธ</button>
            </form>
          </div>
        </div>
      </div>
      <?php endforeach; if(!array_filter($rows, fn($x)=>$x['status']==='pending')): ?>
        <div class="emp-card" style="color:var(--muted)">ไม่มีรายการรออนุมัติ</div>
      <?php endif; ?>
    </div>
  </form>
  <?php endif; ?>

  <!-- Recent (approved/rejected/latest) -->
  <div class="card" style="margin-top:12px">
    <div style="font-weight:600;color:var(--gold);margin-bottom:8px">รายการล่าสุด</div>
    <div class="cards">
      <?php foreach($rows as $r):
        if($stf==='pending' && $r['status']==='pending') continue; // ถ้าเลือกดูเฉพาะ pending เราโชว์ไปแล้วด้านบน
        $empName = $r['display_name'] ?: $r['name'] ?: 'พนักงาน';
        $statusClass = status_class($r['status']);
        $attachUrl = $r['file_attachment'] ? ($BASE.'/uploads/'.rawurlencode($r['file_attachment'])) : '';
      ?>
      <div class="emp-card leave-card">
        <div class="emp-header">
          <div>
            <div class="emp-name"><?= htmlspecialchars($empName) ?></div>
            <div class="chips">
              <span class="chip <?= $statusClass ?>">สถานะ: <?= htmlspecialchars($r['status']) ?></span>
              <span class="chip">ประเภท: <?= htmlspecialchars($r['type_name']) ?></span>
              <span class="chip">วัน: <?= (int)$r['days_requested'] ?></span>
              <span class="chip">ยื่น: <?= htmlspecialchars(substr($r['created_at'],0,16)) ?></span>
              <?php if($r['approved_by']): ?><span class="chip">โดย #<?= (int)$r['approved_by'] ?></span><?php endif; ?>
            </div>
            <div class="meta" style="margin-top:6px">
              <span class="range"><?= htmlspecialchars($r['start_date']) ?> → <?= htmlspecialchars($r['end_date']) ?></span>
              <?php if($attachUrl): ?> · <a href="<?= $attachUrl ?>" target="_blank">ไฟล์แนบ</a><?php endif; ?>
              <?php if($r['approved_at']): ?> · เวลา <?= htmlspecialchars(substr($r['approved_at'],0,16)) ?><?php endif; ?>
            </div>
          </div>
        </div>

        <?php if($r['reason']): ?>
        <div class="emp-body">
          <div class="krow">
            <label>เหตุผล</label>
            <div style="white-space:pre-wrap;color:var(--muted)"><?= htmlspecialchars($r['reason']) ?></div>
          </div>
        </div>
        <?php endif; ?>
      </div>
      <?php endforeach; if(!$rows): ?>
        <div class="emp-card" style="color:var(--muted)">ยังไม่มีข้อมูล</div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
// เลือกทั้งหมด (เฉพาะที่แสดงใน pending section)
const chkAll = document.getElementById('chkAll');
if (chkAll){
  chkAll.addEventListener('change', ()=>{
    document.querySelectorAll('#cards input[name="ids[]"]').forEach(c=>c.checked = chkAll.checked);
  });
}
</script>
</body></html>
