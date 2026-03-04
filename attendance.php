<?php require 'auth.php'; include 'connect.php';
$month = $_GET['month'] ?? date('Y-m');
$emp_filter = (int)($_GET['emp'] ?? 0);
$where = "WHERE DATE_FORMAT(a.att_date,'%Y-%m')='$month'";
if ($emp_filter) $where .= " AND a.emp_id=$emp_filter";
$atts = $conn->query("SELECT a.*, e.fullname, e.emp_code FROM attendance a JOIN employees e ON a.emp_id=e.emp_id $where ORDER BY a.att_date DESC, e.fullname");
$emps = $conn->query("SELECT emp_id,emp_code,fullname FROM employees WHERE active=1 ORDER BY fullname");
$emp_list=[]; while($e=$emps->fetch_assoc()) $emp_list[]=$e;
?>
<!DOCTYPE html><html lang="th"><head>
<meta charset="UTF-8"><title>ประวัติการลงเวลา</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
<link href="assets/style.css" rel="stylesheet">
</head><body>
<?php include 'sidebar.php'; ?>
<div class="main-content">
  <h4 class="fw-bold mb-3">📋 ประวัติการลงเวลา</h4>
  <div class="card card-panel mb-3"><div class="card-body py-2">
    <form method="get" class="d-flex gap-2 flex-wrap align-items-center">
      <input type="month" name="month" class="form-control" style="max-width:160px" value="<?= $month ?>">
      <select name="emp" class="form-select" style="max-width:220px">
        <option value="">ทุกคน</option>
        <?php foreach($emp_list as $e): ?>
        <option value="<?= $e['emp_id'] ?>" <?= $emp_filter==$e['emp_id']?'selected':'' ?>><?= htmlspecialchars($e['fullname']) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-primary rounded-pill px-4">กรอง</button>
      <a href="attendance.php" class="btn btn-outline-secondary rounded-pill">รีเซ็ต</a>
    </form>
  </div></div>
  <div class="card card-panel"><div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-dark"><tr><th>วันที่</th><th>พนักงาน</th><th>เข้า</th><th>ออก</th><th>สาย</th><th>OT</th><th>แหล่งข้อมูล</th><th>หมายเหตุ</th></tr></thead>
      <tbody>
        <?php $source_map=['fingerprint'=>'🖐️ สแกนนิ้ว','manual'=>'✍️ Manual','import'=>'📥 Import'];
        while($r=$atts->fetch_assoc()): ?>
        <tr>
          <td><?= date('d/m/Y',strtotime($r['att_date'])) ?></td>
          <td><b><?= htmlspecialchars($r['fullname']) ?></b><div class="text-muted small"><?= $r['emp_code'] ?></div></td>
          <td class="text-success fw-bold"><?= substr($r['check_in']??'-',0,5) ?></td>
          <td class="text-danger fw-bold"><?= substr($r['check_out']??'-',0,5) ?></td>
          <td><?= $r['late_minutes']>0?"<span class='badge bg-warning text-dark'>{$r['late_minutes']} นาที</span>":'-' ?></td>
          <td><?= $r['ot_hours']>0?"<span class='badge bg-success'>{$r['ot_hours']} ชม.</span>":'-' ?></td>
          <td class="small"><?= $source_map[$r['source']]??$r['source'] ?></td>
          <td class="text-muted small"><?= htmlspecialchars($r['note']??'-') ?></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
