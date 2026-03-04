<?php require 'auth.php'; include 'connect.php';
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $conn->real_escape_string(trim($_POST['dept_name']));
    $conn->query("INSERT INTO departments (dept_name) VALUES ('$name')");
    $msg = "✅ เพิ่มแผนกสำเร็จ";
}
$depts = $conn->query("SELECT d.*, COUNT(e.emp_id) as emp_count FROM departments d LEFT JOIN employees e ON d.dept_id=e.dept_id AND e.active=1 GROUP BY d.dept_id");
?>
<!DOCTYPE html><html lang="th"><head>
<meta charset="UTF-8"><title>แผนก — Payroll</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
<link href="assets/style.css" rel="stylesheet">
</head><body>
<?php include 'sidebar.php'; ?>
<div class="main-content">
  <div class="d-flex justify-content-between mb-4"><h4 class="fw-bold">🏢 จัดการแผนก</h4>
  <button class="btn btn-success rounded-pill" data-bs-toggle="modal" data-bs-target="#addModal">+ เพิ่มแผนก</button></div>
  <?php if ($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
  <div class="card card-panel" style="max-width:500px">
    <div class="table-responsive"><table class="table align-middle mb-0">
      <thead class="table-dark"><tr><th>#</th><th>ชื่อแผนก</th><th>พนักงาน</th></tr></thead>
      <tbody>
        <?php while($d=$depts->fetch_assoc()): ?>
        <tr><td><?= $d['dept_id'] ?></td><td><b><?= htmlspecialchars($d['dept_name']) ?></b></td>
        <td><span class="badge bg-primary"><?= $d['emp_count'] ?> คน</span></td></tr>
        <?php endwhile; ?>
      </tbody>
    </table></div>
  </div>
</div>
<div class="modal fade" id="addModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content" method="post">
  <div class="modal-header"><h5 class="modal-title">เพิ่มแผนก</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><label class="form-label">ชื่อแผนก *</label><input type="text" name="dept_name" class="form-control" required></div>
  <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button><button type="submit" class="btn btn-success">✅ เพิ่ม</button></div>
</form></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
