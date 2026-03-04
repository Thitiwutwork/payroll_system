<?php
require 'auth.php'; include 'connect.php'; include 'functions.php';
$msg = '';
$pay_month = $_GET['month'] ?? date('Y-m');

// Handle calculate & approve
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'calc_all') {
        $month = $_POST['pay_month'];
        $emps = $conn->query("SELECT emp_id FROM employees WHERE active=1");
        $count = 0;
        while ($e = $emps->fetch_assoc()) {
            $r = calculate_payroll($conn, $e['emp_id'], $month);
            if (!$r) continue;
            $conn->query("INSERT INTO payroll (emp_id,pay_month,work_days,absent_days,late_minutes,ot_hours,base_salary,ot_pay,deduct_late,deduct_absent,net_salary,status)
                VALUES ({$e['emp_id']},'$month',{$r['work_days']},{$r['absent_days']},{$r['total_late']},{$r['total_ot']},{$r['base']},{$r['ot_pay']},{$r['deduct_late']},{$r['deduct_absent']},{$r['net']},'draft')
                ON DUPLICATE KEY UPDATE work_days={$r['work_days']},absent_days={$r['absent_days']},late_minutes={$r['total_late']},ot_hours={$r['total_ot']},base_salary={$r['base']},ot_pay={$r['ot_pay']},deduct_late={$r['deduct_late']},deduct_absent={$r['deduct_absent']},net_salary={$r['net']},status='draft'");
            $count++;
        }
        $msg = "✅ คำนวณเงินเดือนเดือน $month สำเร็จ $count คน";
        $pay_month = $month;
    }
    if ($action === 'approve') {
        $pid = (int)$_POST['payroll_id'];
        $conn->query("UPDATE payroll SET status='approved' WHERE payroll_id=$pid");
        header("Location: payroll_calc.php?month=$pay_month"); exit;
    }
}

$payrolls = $conn->query("
    SELECT p.*, e.fullname, e.emp_code, d.dept_name
    FROM payroll p
    JOIN employees e ON p.emp_id=e.emp_id
    JOIN departments d ON e.dept_id=d.dept_id
    WHERE p.pay_month='$pay_month'
    ORDER BY d.dept_name, e.fullname
");
$rows = []; while ($r = $payrolls->fetch_assoc()) $rows[] = $r;
$total_net = array_sum(array_column($rows, 'net_salary'));
?>
<!DOCTYPE html><html lang="th"><head>
<meta charset="UTF-8"><title>คำนวณเงินเดือน — Payroll</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
<link href="assets/style.css" rel="stylesheet">
</head><body>
<?php include 'sidebar.php'; ?>
<div class="main-content">
  <div class="topbar">
    <div><h4 class="fw-bold mb-0">💰 คำนวณเงินเดือน</h4><p class="text-muted small mb-0">เดือน: <?= $pay_month ?></p></div>
    <div class="d-flex gap-2">
      <a href="export_payroll.php?month=<?= $pay_month ?>" class="btn btn-success rounded-pill btn-sm">📤 Export Excel</a>
    </div>
  </div>

  <?php if ($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>

  <!-- Month selector + Calculate -->
  <div class="card card-panel mb-4">
    <div class="card-body py-3">
      <form method="post" class="d-flex gap-3 align-items-center flex-wrap">
        <input type="hidden" name="action" value="calc_all">
        <label class="fw-semibold">เลือกเดือน:</label>
        <input type="month" name="pay_month" class="form-control" style="max-width:180px" value="<?= $pay_month ?>">
        <button type="submit" class="btn btn-primary rounded-pill px-4" onclick="return confirm('คำนวณเงินเดือนเดือนนี้ใหม่?')">
          🔄 คำนวณเงินเดือน
        </button>
        <a href="payroll_calc.php?month=<?= $pay_month ?>" class="btn btn-outline-secondary rounded-pill">รีเฟรช</a>
        <?php if (!empty($rows)): ?>
        <span class="ms-auto fw-bold text-success">รวมจ่ายทั้งหมด: <?= money($total_net) ?> ฿</span>
        <?php endif; ?>
      </form>
    </div>
  </div>

  <?php if (empty($rows)): ?>
  <div class="text-center py-5 text-muted">
    <div style="font-size:4rem">💡</div>
    <p>กดปุ่ม "คำนวณเงินเดือน" เพื่อสร้างข้อมูลเดือนนี้</p>
  </div>
  <?php else: ?>
  <div class="card card-panel">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-dark">
          <tr>
            <th>พนักงาน</th><th>แผนก</th>
            <th class="text-center">วันทำงาน</th>
            <th class="text-center">ขาด</th>
            <th class="text-center">สาย(นาที)</th>
            <th class="text-center">OT(ชม.)</th>
            <th class="text-end">เงินเดือน</th>
            <th class="text-end">OT</th>
            <th class="text-end">หักสาย</th>
            <th class="text-end">หักขาด</th>
            <th class="text-end fw-bold">สุทธิ</th>
            <th>สถานะ</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
          <tr>
            <td><b><?= htmlspecialchars($r['fullname']) ?></b><div class="text-muted small"><?= $r['emp_code'] ?></div></td>
            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($r['dept_name']) ?></span></td>
            <td class="text-center"><?= $r['work_days'] ?></td>
            <td class="text-center <?= $r['absent_days']>0?'text-danger fw-bold':'' ?>"><?= $r['absent_days'] ?></td>
            <td class="text-center <?= $r['late_minutes']>0?'text-warning fw-bold':'' ?>"><?= $r['late_minutes'] ?></td>
            <td class="text-center <?= $r['ot_hours']>0?'text-success fw-bold':'' ?>"><?= $r['ot_hours'] ?></td>
            <td class="text-end"><?= money($r['base_salary']) ?></td>
            <td class="text-end text-success"><?= $r['ot_pay']>0?'+'.money($r['ot_pay']):'-' ?></td>
            <td class="text-end text-danger"><?= $r['deduct_late']>0?'-'.money($r['deduct_late']):'-' ?></td>
            <td class="text-end text-danger"><?= $r['deduct_absent']>0?'-'.money($r['deduct_absent']):'-' ?></td>
            <td class="text-end fw-bold text-success"><?= money($r['net_salary']) ?></td>
            <td>
              <span class="badge bg-<?= $r['status']==='approved'?'success':'warning text-dark' ?>">
                <?= $r['status']==='approved'?'✅ อนุมัติ':'⏳ ร่าง' ?>
              </span>
            </td>
            <td>
              <?php if ($r['status']==='draft'): ?>
              <form method="post" class="d-inline">
                <input type="hidden" name="action" value="approve">
                <input type="hidden" name="payroll_id" value="<?= $r['payroll_id'] ?>">
                <input type="hidden" name="pay_month" value="<?= $pay_month ?>">
                <button class="btn btn-sm btn-outline-success rounded-pill">อนุมัติ</button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot class="table-light fw-bold">
          <tr>
            <td colspan="6">รวมทั้งหมด</td>
            <td class="text-end"><?= money(array_sum(array_column($rows,'base_salary'))) ?></td>
            <td class="text-end text-success"><?= money(array_sum(array_column($rows,'ot_pay'))) ?></td>
            <td class="text-end text-danger"><?= money(array_sum(array_column($rows,'deduct_late'))) ?></td>
            <td class="text-end text-danger"><?= money(array_sum(array_column($rows,'deduct_absent'))) ?></td>
            <td class="text-end text-success fs-6"><?= money($total_net) ?></td>
            <td colspan="2"></td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
  <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
