<?php
require 'auth.php'; include 'connect.php';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $code    = $conn->real_escape_string(trim($_POST['emp_code']));
        $fp      = $conn->real_escape_string(trim($_POST['fingerprint_id']));
        $name    = $conn->real_escape_string(trim($_POST['fullname']));
        $dept    = (int)$_POST['dept_id'];
        $pos     = $conn->real_escape_string(trim($_POST['position']));
        $sal     = (float)$_POST['base_salary'];
        $daily   = round($sal / 30, 2);
        $start   = $_POST['work_start'];
        $end     = $_POST['work_end'];
        $conn->query("INSERT INTO employees (emp_code,fingerprint_id,fullname,dept_id,position,base_salary,daily_wage,work_start,work_end)
                      VALUES ('$code','$fp','$name',$dept,'$pos',$sal,$daily,'$start','$end')");
        $msg = "✅ เพิ่มพนักงานสำเร็จ";
    }
    if ($action === 'toggle') {
        $id = (int)$_POST['emp_id'];
        $conn->query("UPDATE employees SET active=1-active WHERE emp_id=$id");
        header("Location: employees.php"); exit;
    }
}

$depts = $conn->query("SELECT * FROM departments ORDER BY dept_id");
$dept_list = []; while($d=$depts->fetch_assoc()) $dept_list[]=$d;

$emps = $conn->query("SELECT e.*, d.dept_name FROM employees e JOIN departments d ON e.dept_id=d.dept_id ORDER BY e.active DESC, d.dept_name, e.fullname");
?>
<!DOCTYPE html><html lang="th"><head>
<meta charset="UTF-8"><title>พนักงาน — Payroll</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
<link href="assets/style.css" rel="stylesheet">
</head><body>
<?php include 'sidebar.php'; ?>
<div class="main-content">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div><h4 class="fw-bold mb-0">👥 พนักงานทั้งหมด</h4></div>
    <button class="btn btn-success rounded-pill" data-bs-toggle="modal" data-bs-target="#addModal">+ เพิ่มพนักงาน</button>
  </div>
  <?php if ($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
  <div class="card card-panel">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-dark">
          <tr><th>รหัส</th><th>Fingerprint ID</th><th>ชื่อ-นามสกุล</th><th>แผนก</th><th>ตำแหน่ง</th><th>เงินเดือน</th><th>เวลางาน</th><th>สถานะ</th><th></th></tr>
        </thead>
        <tbody>
        <?php while ($e = $emps->fetch_assoc()): ?>
        <tr class="<?= !$e['active']?'table-secondary text-muted':'' ?>">
          <td><code><?= htmlspecialchars($e['emp_code']) ?></code></td>
          <td><code class="text-info"><?= htmlspecialchars($e['fingerprint_id']??'-') ?></code></td>
          <td><b><?= htmlspecialchars($e['fullname']) ?></b></td>
          <td><?= htmlspecialchars($e['dept_name']) ?></td>
          <td class="small"><?= htmlspecialchars($e['position']) ?></td>
          <td><?= number_format($e['base_salary'],0) ?> ฿</td>
          <td class="small"><?= substr($e['work_start'],0,5) ?>-<?= substr($e['work_end'],0,5) ?></td>
          <td><span class="badge bg-<?= $e['active']?'success':'secondary' ?>"><?= $e['active']?'ทำงาน':'ลาออก' ?></span></td>
          <td>
            <form method="post" class="d-inline">
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="emp_id" value="<?= $e['emp_id'] ?>">
              <button class="btn btn-sm btn-outline-secondary"><?= $e['active']?'ลาออก':'เปิดใช้' ?></button>
            </form>
          </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <form class="modal-content" method="post">
      <input type="hidden" name="action" value="add">
      <div class="modal-header"><h5 class="modal-title">➕ เพิ่มพนักงานใหม่</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-4"><label class="form-label">รหัสพนักงาน *</label><input type="text" name="emp_code" class="form-control" required placeholder="EMP005"></div>
          <div class="col-md-4"><label class="form-label">Fingerprint ID <span class="text-info">(ID ในเครื่องสแกน)</span></label><input type="text" name="fingerprint_id" class="form-control" placeholder="FP005"></div>
          <div class="col-md-4"><label class="form-label">ชื่อ-นามสกุล *</label><input type="text" name="fullname" class="form-control" required></div>
          <div class="col-md-4"><label class="form-label">แผนก *</label>
            <select name="dept_id" class="form-select" required>
              <?php foreach ($dept_list as $d): ?><option value="<?= $d['dept_id'] ?>"><?= htmlspecialchars($d['dept_name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4"><label class="form-label">ตำแหน่ง</label><input type="text" name="position" class="form-control"></div>
          <div class="col-md-4"><label class="form-label">เงินเดือน (฿) *</label><input type="number" name="base_salary" class="form-control" min="0" required></div>
          <div class="col-md-4"><label class="form-label">เวลาเข้างาน</label><input type="time" name="work_start" class="form-control" value="08:00"></div>
          <div class="col-md-4"><label class="form-label">เวลาออกงาน</label><input type="time" name="work_end" class="form-control" value="17:00"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
        <button type="submit" class="btn btn-success">✅ เพิ่มพนักงาน</button>
      </div>
    </form>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
