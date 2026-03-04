<?php
require 'auth.php'; include 'connect.php'; include 'functions.php';
$msg = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emp_id  = (int)$_POST['emp_id'];
    $action  = $_POST['punch_action']; // in or out
    $date    = $_POST['att_date'] ?? date('Y-m-d');
    $time    = $_POST['att_time'] ?? date('H:i:s');
    $note    = $conn->real_escape_string(trim($_POST['note'] ?? ''));

    $emp = $conn->query("SELECT * FROM employees WHERE emp_id=$emp_id AND active=1")->fetch_assoc();
    if (!$emp) { $error = "ไม่พบพนักงาน"; }
    else {
        $exists = $conn->query("SELECT * FROM attendance WHERE emp_id=$emp_id AND att_date='$date'")->fetch_assoc();
        if ($action === 'in') {
            $late = calc_late_minutes($time, $emp['work_start']);
            if ($exists) {
                $conn->query("UPDATE attendance SET check_in='$time', late_minutes=$late, source='manual', note='$note' WHERE emp_id=$emp_id AND att_date='$date'");
            } else {
                $conn->query("INSERT INTO attendance (emp_id,att_date,check_in,late_minutes,source,note) VALUES ($emp_id,'$date','$time',$late,'manual','$note')");
            }
            $msg = "✅ บันทึกเวลาเข้างาน {$emp['fullname']} เวลา $time" . ($late > 0 ? " (สาย $late นาที)" : " (ตรงเวลา)");
        } else {
            $ot = calc_ot_hours($time, $emp['work_end']);
            if ($exists) {
                $conn->query("UPDATE attendance SET check_out='$time', ot_hours=$ot, note='$note' WHERE emp_id=$emp_id AND att_date='$date'");
                $msg = "✅ บันทึกเวลาออกงาน {$emp['fullname']} เวลา $time" . ($ot > 0 ? " (OT $ot ชม.)" : "");
            } else {
                $error = "❌ ยังไม่มีการเช็คอินในวันนี้";
            }
        }
    }
}

$employees = $conn->query("SELECT e.*, d.dept_name FROM employees e JOIN departments d ON e.dept_id=d.dept_id WHERE e.active=1 ORDER BY e.fullname");
$emp_list = []; while ($e = $employees->fetch_assoc()) $emp_list[] = $e;
?>
<!DOCTYPE html><html lang="th"><head>
<meta charset="UTF-8"><title>Manual Punch-in — Payroll</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
<link href="assets/style.css" rel="stylesheet">
</head><body>
<?php include 'sidebar.php'; ?>
<div class="main-content">
  <h4 class="fw-bold mb-1">🖐️ Manual Punch-in / Punch-out</h4>
  <p class="text-muted small mb-4">บันทึกเวลาเข้า-ออกงานด้วยมือ (สำรองกรณีเครื่องสแกนขัดข้อง)</p>

  <?php if ($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

  <div class="row g-4">
    <!-- Punch Form -->
    <div class="col-12 col-lg-6">
      <div class="card card-panel">
        <div class="card-body p-4">
          <form method="post">
            <div class="mb-3">
              <label class="form-label fw-semibold">เลือกพนักงาน *</label>
              <select name="emp_id" id="emp_select" class="form-select form-select-lg" required onchange="loadEmpInfo()">
                <option value="">-- เลือกพนักงาน --</option>
                <?php foreach ($emp_list as $e): ?>
                <option value="<?= $e['emp_id'] ?>"
                  data-start="<?= $e['work_start'] ?>"
                  data-end="<?= $e['work_end'] ?>"
                  data-dept="<?= htmlspecialchars($e['dept_name']) ?>">
                  <?= htmlspecialchars($e['emp_code']) ?> — <?= htmlspecialchars($e['fullname']) ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div id="emp-info" class="alert alert-light py-2 d-none mb-3">
              แผนก: <b id="info-dept"></b> | เวลางาน: <b id="info-start"></b> — <b id="info-end"></b>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-6">
                <label class="form-label fw-semibold">วันที่</label>
                <input type="date" name="att_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
              </div>
              <div class="col-6">
                <label class="form-label fw-semibold">เวลา</label>
                <input type="time" name="att_time" id="att_time" class="form-control" value="<?= date('H:i') ?>" required>
              </div>
            </div>

            <div class="mb-3">
              <label class="form-label fw-semibold">หมายเหตุ</label>
              <input type="text" name="note" class="form-control" placeholder="เช่น เครื่องสแกนขัดข้อง">
            </div>

            <div class="mb-4">
              <label class="form-label fw-semibold">ประเภท</label>
              <div class="d-flex gap-3">
                <div class="form-check form-check-inline">
                  <input class="form-check-input" type="radio" name="punch_action" value="in" id="r_in" checked>
                  <label class="form-check-label fw-semibold text-success" for="r_in">📥 เข้างาน (Check-in)</label>
                </div>
                <div class="form-check form-check-inline">
                  <input class="form-check-input" type="radio" name="punch_action" value="out" id="r_out">
                  <label class="form-check-label fw-semibold text-danger" for="r_out">📤 ออกงาน (Check-out)</label>
                </div>
              </div>
            </div>

            <button type="submit" class="btn btn-warning w-100 rounded-pill fw-bold btn-lg">🖐️ บันทึกการลงเวลา</button>
          </form>
        </div>
      </div>
    </div>

    <!-- Today's status -->
    <div class="col-12 col-lg-6">
      <div class="card card-panel">
        <div class="card-header bg-white border-0 pt-3 pb-0"><h6 class="fw-bold">📋 สถานะวันนี้ (<?= date('d/m/Y') ?>)</h6></div>
        <div class="card-body pt-1">
          <?php
          $today_all = $conn->query("
            SELECT a.*, e.fullname, e.emp_code FROM attendance a
            JOIN employees e ON a.emp_id=e.emp_id
            WHERE a.att_date='".date('Y-m-d')."' ORDER BY a.check_in ASC
          ");
          $today_rows = []; while($r=$today_all->fetch_assoc()) $today_rows[]=$r;
          $total_emp_count = count($emp_list);
          $checked_in = count($today_rows);
          $not_in = $total_emp_count - $checked_in;
          ?>
          <div class="d-flex gap-3 mb-3">
            <div class="text-center flex-fill p-2 bg-success bg-opacity-10 rounded-3">
              <div class="fs-3 fw-bold text-success"><?= $checked_in ?></div>
              <div class="small text-success">เช็คอินแล้ว</div>
            </div>
            <div class="text-center flex-fill p-2 bg-danger bg-opacity-10 rounded-3">
              <div class="fs-3 fw-bold text-danger"><?= $not_in ?></div>
              <div class="small text-danger">ยังไม่เช็คอิน</div>
            </div>
          </div>
          <?php foreach ($today_rows as $r): ?>
          <div class="d-flex align-items-center gap-2 py-2 border-bottom">
            <div class="flex-grow-1">
              <div class="fw-semibold small"><?= htmlspecialchars($r['fullname']) ?></div>
              <div class="text-muted" style="font-size:.7rem"><?= $r['source']==='manual'?'✍️ Manual':($r['source']==='import'?'📥 Import':'🖐️ สแกนนิ้ว') ?></div>
            </div>
            <div class="text-success small fw-bold"><?= substr($r['check_in']??'-',0,5) ?></div>
            <div class="text-muted small">→</div>
            <div class="text-danger small fw-bold"><?= substr($r['check_out']??'--:--',0,5) ?></div>
            <?php if ($r['late_minutes']>0): ?>
            <span class="badge bg-warning text-dark" style="font-size:.65rem">สาย <?= $r['late_minutes'] ?>น.</span>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function loadEmpInfo() {
  const sel = document.getElementById('emp_select');
  const opt = sel.options[sel.selectedIndex];
  const info = document.getElementById('emp-info');
  if (opt.value) {
    info.classList.remove('d-none');
    document.getElementById('info-dept').textContent = opt.dataset.dept;
    document.getElementById('info-start').textContent = opt.dataset.start;
    document.getElementById('info-end').textContent = opt.dataset.end;
  } else { info.classList.add('d-none'); }
}
// Auto-update time every second
setInterval(() => {
  const now = new Date();
  document.getElementById('att_time').value = now.toTimeString().slice(0,5);
}, 1000);
</script>
</body></html>
