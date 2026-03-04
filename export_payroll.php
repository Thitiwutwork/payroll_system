<?php
require 'auth.php'; include 'connect.php';

$pay_month = $_GET['month'] ?? date('Y-m');

if (isset($_GET['download'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="payroll_' . $pay_month . '.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM

    fputcsv($out, ['รหัสพนักงาน','ชื่อ-นามสกุล','แผนก','ตำแหน่ง','วันทำงาน','วันขาด','สายรวม(นาที)','OT(ชม.)','เงินเดือนขั้นต้น','ค่า OT','หักสาย','หักขาด','เงินเดือนสุทธิ','สถานะ']);

    $rs = $conn->query("
        SELECT p.*, e.emp_code, e.fullname, e.position, d.dept_name
        FROM payroll p
        JOIN employees e ON p.emp_id=e.emp_id
        JOIN departments d ON e.dept_id=d.dept_id
        WHERE p.pay_month='$pay_month'
        ORDER BY d.dept_name, e.fullname
    ");
    while ($r = $rs->fetch_assoc()) {
        fputcsv($out, [
            $r['emp_code'], $r['fullname'], $r['dept_name'], $r['position'],
            $r['work_days'], $r['absent_days'], $r['late_minutes'], $r['ot_hours'],
            $r['base_salary'], $r['ot_pay'], $r['deduct_late'], $r['deduct_absent'],
            $r['net_salary'], $r['status']==='approved'?'อนุมัติแล้ว':'ร่าง'
        ]);
    }
    fclose($out); exit;
}
?>
<!DOCTYPE html><html lang="th"><head>
<meta charset="UTF-8"><title>Export เงินเดือน</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
<link href="assets/style.css" rel="stylesheet">
</head><body>
<?php include 'sidebar.php'; ?>
<div class="main-content">
  <h4 class="fw-bold mb-1">📤 Export รายงานเงินเดือน</h4>
  <p class="text-muted small mb-4">ดาวน์โหลดไฟล์ CSV เปิดได้ใน Microsoft Excel</p>

  <div class="card card-panel" style="max-width:500px">
    <div class="card-body p-4">
      <div class="mb-4">
        <label class="form-label fw-semibold">เลือกเดือนที่ต้องการ Export</label>
        <input type="month" id="month_select" class="form-control form-control-lg" value="<?= $pay_month ?>">
      </div>
      <div class="d-grid gap-3">
        <button onclick="doExport()" class="btn btn-success btn-lg rounded-pill fw-bold">
          📊 Export เป็น Excel (CSV)
        </button>
        <a href="payroll_calc.php" class="btn btn-outline-secondary rounded-pill">
          ← กลับหน้าคำนวณ
        </a>
      </div>
      <div class="alert alert-info small mt-4 mb-0">
        <b>💡 วิธีเปิดใน Excel:</b><br>
        เปิดไฟล์ CSV → Excel จะแสดงผลภาษาไทยได้ถูกต้องเพราะมี BOM encoding
      </div>
    </div>
  </div>
</div>
<script>
function doExport() {
  const month = document.getElementById('month_select').value;
  window.location = 'export_payroll.php?month=' + month + '&download=1';
}
</script>
</body></html>
