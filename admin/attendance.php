<?php
require_once __DIR__.'/_guard.php'; require_admin();
$pdo = admin_pdo();

// ---- Filters ----
$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');
$emp  = isset($_GET['emp']) ? (int)$_GET['emp'] : 0;
$onlyOpen = isset($_GET['open']) ? (int)$_GET['open'] : 0; // ยังไม่เช็คเอาท์

$where = ["a.date BETWEEN ? AND ?"];
$args  = [$from, $to];

if ($emp > 0) { $where[] = "a.employee_id = ?"; $args[] = $emp; }
if ($onlyOpen === 1) { $where[] = "a.check_out IS NULL"; }

$sql = "
  SELECT a.*, e.display_name, e.name
  FROM attendance a
  JOIN employees e ON e.id=a.employee_id
  ".($where? "WHERE ".implode(" AND ", $where):"")."
  ORDER BY a.date DESC, a.id DESC
  LIMIT 500
";
$st = $pdo->prepare($sql); $st->execute($args); $rows = $st->fetchAll();

// สำหรับ dropdown พนักงาน
$emps = $pdo->query("SELECT id, COALESCE(display_name,name) AS label FROM employees ORDER BY label ASC")->fetchAll();

// สรุปตัวเลข
$total = count($rows);
$sumHours = 0.0; $sumOT = 0.0; $openCount = 0;
foreach($rows as $r){
  $sumHours += (float)$r['work_hours'];
  $sumOT    += (float)$r['overtime_hours'];
  if (empty($r['check_out'])) $openCount++;
}
function chipClass($ok){ return $ok ? 'ok' : 'warn'; }
function mapLink($lat, $lng){
  if(!$lat || !$lng) return '';
  $q = rawurlencode($lat.','.$lng);
  return "https://www.google.com/maps?q={$q}";
}
?>
<!doctype html><html lang="th"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>การเข้าออกงาน</title>
<link rel="icon" href="<?= $BASE ?>/public/assets/logo.jpg" type="image/jpeg">
<link rel="stylesheet" href="<?= $BASE ?>/public/style.css">
<style>
/* เพิ่มความชัดเจนของ Card รายการเข้าออกงาน */
.att-card .meta{font-size:12px;color:var(--muted)}
.att-card .row{display:grid;gap:6px}
.att-card .kv{display:flex;gap:8px;flex-wrap:wrap}
.att-card .kv .chip{margin-top:2px}
.badge{display:inline-flex;align-items:center;gap:6px;font-size:12px;padding:4px 8px;border-radius:999px;border:1px solid var(--line);background:#14171a;color:var(--muted)}
.badge.ok{color:#2fe087;border-color:#214f3a;background:#0f1e18}
.badge.warn{color:#ffb020;border-color:#4b3a18;background:#1f190f}
.badge.bad{color:#ff6b6b;border-color:#4b1e1e;background:#1f1111}
.table-wrap{overflow-x:auto;border:1px solid var(--line);border-radius:14px}
.table.responsive{min-width:900px}
</style>
</head><body>
<header class="appbar">
  <img class="logo" src="<?= $BASE ?>/public/assets/logo.jpg"><div class="title">การเข้าออกงาน</div>
  <div style="margin-left:auto"><a class="btn secondary" style="padding:6px 12px" href="<?= $BASE ?>/admin/dashboard.php">กลับ Dashboard</a></div>
</header>

<div class="container">
  <!-- Summary -->
  <div class="grid">
    <div class="card"><div class="kv"><span>รายการทั้งหมด</span><b><?= number_format($total) ?></b></div></div>
    <div class="card"><div class="kv"><span>ชั่วโมงรวม</span><b><?= number_format($sumHours,2) ?></b></div></div>
    <div class="card"><div class="kv"><span>OT รวม</span><b><?= number_format($sumOT,2) ?></b></div></div>
  </div>
  <div class="grid" style="margin-top:12px">
    <div class="card"><div class="kv"><span>ยังไม่เช็คเอาท์</span><b><?= number_format($openCount) ?></b></div></div>
  </div>

  <!-- Filters -->
  <div class="card" style="margin-top:12px">
    <form method="get" class="form-inline" style="display:flex;gap:8px;flex-wrap:wrap;align-items:end">
      <div><label>จาก</label><input type="date" name="from" value="<?= htmlspecialchars($from) ?>"></div>
      <div><label>ถึง</label><input type="date" name="to" value="<?= htmlspecialchars($to) ?>"></div>
      <div>
        <label>พนักงาน</label>
        <select name="emp" style="min-width:180px">
          <option value="0">— ทุกคน —</option>
          <?php foreach($emps as $e): ?>
            <option value="<?= (int)$e['id'] ?>" <?= $emp===(int)$e['id']?'selected':'' ?>><?= htmlspecialchars($e['label']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="display:flex;align-items:center;gap:6px;margin-top:4px">
        <input type="checkbox" id="open" name="open" value="1" <?= $onlyOpen? 'checked':'' ?>>
        <label for="open" style="margin:0">เฉพาะที่ยังไม่เช็คเอาท์</label>
      </div>
      <div><button class="btn" style="padding:10px 16px">กรอง</button></div>
    </form>
  </div>

  <!-- Card List (mobile-first) -->
  <div class="cards">
    <?php foreach($rows as $r):
      $name = $r['display_name'] ?: $r['name'] ?: 'พนักงาน';
      $checkedIn  = !empty($r['check_in']);
      $checkedOut = !empty($r['check_out']);
      $inLink  = mapLink($r['check_in_lat'],  $r['check_in_lng']);
      $outLink = mapLink($r['check_out_lat'], $r['check_out_lng']);
    ?>
    <div class="emp-card att-card">
      <div class="emp-header" style="align-items:flex-start">
        <div>
          <div class="emp-name"><?= htmlspecialchars($name) ?></div>
          <div class="chips">
            <span class="chip"><?= htmlspecialchars($r['date']) ?></span>
            <span class="badge <?= chipClass($checkedIn) ?>">เช็คอิน: <?= $checkedIn ? htmlspecialchars(substr($r['check_in'],11,5)) : '—' ?></span>
            <span class="badge <?= $checkedOut ? 'ok':'bad' ?>">เช็คเอาท์: <?= $checkedOut ? htmlspecialchars(substr($r['check_out'],11,5)) : 'ยัง' ?></span>
            <span class="chip">ชั่วโมง: <?= number_format($r['work_hours'],2) ?></span>
            <span class="chip">OT: <?= number_format($r['overtime_hours'],2) ?></span>
          </div>
          <div class="meta" style="margin-top:6px">
            <?php if($inLink): ?> <a href="<?= $inLink ?>" target="_blank">พิกัดเข้า</a> <?php endif; ?>
            <?php if($outLink): ?> · <a href="<?= $outLink ?>" target="_blank">พิกัดออก</a> <?php endif; ?>
          </div>
        </div>
      </div>
      <?php if(!empty($r['notes'])): ?>
      <div class="emp-body">
        <div class="row">
          <label style="font-size:12px;color:var(--muted)">หมายเหตุ</label>
          <div style="white-space:pre-wrap;color:var(--muted)"><?= htmlspecialchars($r['notes']) ?></div>
        </div>
      </div>
      <?php endif; ?>
    </div>
    <?php endforeach; if(!$rows): ?>
      <div class="emp-card" style="color:var(--muted)">ไม่มีข้อมูลในช่วงที่เลือก</div>
    <?php endif; ?>
  </div>

  <!-- Table (สำหรับการดูรวม/คัดลอก) -->
  <?php if($rows): ?>
  <div class="card" style="margin-top:12px">
    <div class="table-wrap">
      <table class="table responsive">
        <thead>
          <tr>
            <th>วันที่</th><th>พนักงาน</th>
            <th>เข้า</th><th>ออก</th>
            <th>ชม.</th><th>OT</th>
            <th>พิกัดเข้า</th><th>พิกัดออก</th>
            <th>หมายเหตุ</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($rows as $r): 
            $name = $r['display_name'] ?: $r['name'] ?: 'พนักงาน';
            $inLink  = mapLink($r['check_in_lat'],  $r['check_in_lng']);
            $outLink = mapLink($r['check_out_lat'], $r['check_out_lng']);
          ?>
          <tr>
            <td><?= htmlspecialchars($r['date']) ?></td>
            <td><?= htmlspecialchars($name) ?></td>
            <td><?= htmlspecialchars($r['check_in'] ?: '-') ?></td>
            <td><?= htmlspecialchars($r['check_out'] ?: '-') ?></td>
            <td><?= number_format($r['work_hours'],2) ?></td>
            <td><?= number_format($r['overtime_hours'],2) ?></td>
            <td><?php if($inLink): ?><a href="<?= $inLink ?>" target="_blank">ดูแผนที่</a><?php else: ?>-<?php endif; ?></td>
            <td><?php if($outLink): ?><a href="<?= $outLink ?>" target="_blank">ดูแผนที่</a><?php else: ?>-<?php endif; ?></td>
            <td><?= htmlspecialchars($r['notes']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>
</div>
</body></html>
