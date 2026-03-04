<?php require 'auth.php'; include 'connect.php'; include 'functions.php'; ?>
<!DOCTYPE html><html lang="th"><head>
<meta charset="UTF-8"><title>Dashboard — Payroll</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
<link href="assets/style.css" rel="stylesheet">
</head><body>
<?php include 'sidebar.php'; ?>
<div class="main-content">
  <?php
  $total_emp   = $conn->query("SELECT COUNT(*) as c FROM employees WHERE active=1")->fetch_assoc()['c'];
  $today       = date('Y-m-d');
  $today_punch = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE att_date='$today' AND check_in IS NOT NULL")->fetch_assoc()['c'];
  $late_today  = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE att_date='$today' AND late_minutes > 0")->fetch_assoc()['c'];
  $this_month  = date('Y-m');
  $payroll_done= $conn->query("SELECT COUNT(*) as c FROM payroll WHERE pay_month='$this_month' AND status='approved'")->fetch_assoc()['c'];
  ?>
  <div class="topbar">
    <div><h4 class="fw-bold mb-0">🏠 Dashboard</h4><p class="text-muted small mb-0">ภาพรวมระบบเงินเดือน — <?= date('d/m/Y') ?></p></div>
    <div class="d-flex gap-2 align-items-center">
      <span class="text-muted small">👤 <?= htmlspecialchars($_SESSION['user_name']) ?></span>
      <a href="punch_in.php" class="btn btn-warning btn-sm rounded-pill fw-bold">🖐️ Punch-in</a>
    </div>
  </div>

  <!-- Stats -->
  <div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
      <div class="stat-card" style="background:linear-gradient(135deg,#667eea,#764ba2)">
        <div style="font-size:2rem">👥</div>
        <div class="fs-2 fw-bold text-white"><?= $total_emp ?></div>
        <div class="text-white opacity-75 small">พนักงานทั้งหมด</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card" style="background:linear-gradient(135deg,#11998e,#38ef7d)">
        <div style="font-size:2rem">✅</div>
        <div class="fs-2 fw-bold text-white"><?= $today_punch ?></div>
        <div class="text-white opacity-75 small">เช็คอินวันนี้</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card" style="background:linear-gradient(135deg,#f7971e,#ffd200)">
        <div style="font-size:2rem">⏰</div>
        <div class="fs-2 fw-bold text-white"><?= $late_today ?></div>
        <div class="text-white opacity-75 small">มาสายวันนี้</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card" style="background:linear-gradient(135deg,#eb3349,#f45c43)">
        <div style="font-size:2rem">💰</div>
        <div class="fs-2 fw-bold text-white"><?= $payroll_done ?></div>
        <div class="text-white opacity-75 small">อนุมัติเงินเดือนแล้ว</div>
      </div>
    </div>
  </div>

  <div class="row g-3">
    <!-- Today Attendance -->
    <div class="col-12 col-lg-7">
      <div class="card card-panel">
        <div class="card-header bg-white border-0 pt-3 pb-0 d-flex justify-content-between">
          <h6 class="fw-bold mb-0">📋 การลงเวลาวันนี้</h6>
          <a href="attendance.php" class="btn btn-sm btn-outline-secondary rounded-pill">ดูทั้งหมด</a>
        </div>
        <div class="card-body pt-2">
          <?php
          $today_att = $conn->query("
            SELECT a.*, e.fullname, e.work_start, e.emp_code FROM attendance a
            JOIN employees e ON a.emp_id=e.emp_id
            WHERE a.att_date='$today' ORDER BY a.check_in ASC
          ");
          $rows = []; while ($r = $today_att->fetch_assoc()) $rows[] = $r;
          if (empty($rows)): ?>
          <div class="text-center py-4 text-muted">ยังไม่มีการลงเวลาวันนี้</div>
          <?php else: foreach ($rows as $r): ?>
          <div class="d-flex align-items-center gap-3 py-2 border-bottom">
            <div class="flex-grow-1">
              <div class="fw-semibold small"><?= htmlspecialchars($r['fullname']) ?></div>
              <div class="text-muted" style="font-size:.72rem"><?= $r['emp_code'] ?> · <?= $r['source'] === 'fingerprint' ? '🖐️ สแกนนิ้ว' : ($r['source']==='import'?'📥 Import':'✍️ Manual') ?></div>
            </div>
            <div class="text-center">
              <div class="small fw-bold text-success"><?= $r['check_in'] ?? '-' ?></div>
              <div style="font-size:.65rem" class="text-muted">เข้า</div>
            </div>
            <div class="text-center">
              <div class="small fw-bold text-danger"><?= $r['check_out'] ?? '-' ?></div>
              <div style="font-size:.65rem" class="text-muted">ออก</div>
            </div>
            <?php if ($r['late_minutes'] > 0): ?>
            <span class="badge bg-warning text-dark rounded-pill">สาย <?= $r['late_minutes'] ?> นาที</span>
            <?php else: ?>
            <span class="badge bg-success rounded-pill">ตรงเวลา</span>
            <?php endif; ?>
          </div>
          <?php endforeach; endif; ?>
        </div>
      </div>
    </div>

    <!-- Quick Actions -->
    <div class="col-12 col-lg-5">
      <div class="card card-panel">
        <div class="card-header bg-white border-0 pt-3 pb-0"><h6 class="fw-bold mb-0">⚡ Quick Actions</h6></div>
        <div class="card-body">
          <div class="d-grid gap-2">
            <a href="punch_in.php" class="btn btn-warning rounded-pill fw-bold">🖐️ Manual Punch-in</a>
            <a href="import_attendance.php" class="btn btn-info text-white rounded-pill fw-bold">📥 Import CSV จากเครื่องสแกน</a>
            <a href="payroll_calc.php" class="btn btn-success rounded-pill fw-bold">💰 คำนวณเงินเดือน</a>
            <a href="export_payroll.php" class="btn btn-primary rounded-pill fw-bold">📤 Export Excel</a>
          </div>
          <hr>
          <div class="alert alert-info py-2 small mb-0">
            <b>💡 เดือนนี้:</b> <?= $this_month ?><br>
            อนุมัติแล้ว <?= $payroll_done ?> / <?= $total_emp ?> คน
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
