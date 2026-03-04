<?php
require 'auth.php'; include 'connect.php'; include 'functions.php';
$msg = ''; $errors = []; $imported = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file']['tmp_name'];
    if (!$file) { $errors[] = "กรุณาเลือกไฟล์"; }
    else {
        $handle = fopen($file, 'r');
        // ตรวจสอบ BOM
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") rewind($handle);

        $header = fgetcsv($handle); // skip header row
        $row_num = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $row_num++;
            if (count($row) < 3) { $errors[] = "แถวที่ $row_num: ข้อมูลไม่ครบ"; continue; }

            // รูปแบบ CSV: fingerprint_id, date (YYYY-MM-DD), check_in (HH:MM), check_out (HH:MM)
            $fp_id      = trim($row[0]);
            $att_date   = trim($row[1]);
            $check_in   = trim($row[2]);
            $check_out  = isset($row[3]) ? trim($row[3]) : null;

            // ตรวจสอบวันที่
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $att_date)) {
                $errors[] = "แถวที่ $row_num: รูปแบบวันที่ไม่ถูกต้อง ($att_date)"; continue;
            }

            // หา employee จาก fingerprint_id
            $emp = $conn->query("SELECT * FROM employees WHERE fingerprint_id='$fp_id' AND active=1")->fetch_assoc();
            if (!$emp) { $errors[] = "แถวที่ $row_num: ไม่พบ Fingerprint ID '$fp_id' ในระบบ"; continue; }

            $emp_id   = $emp['emp_id'];
            $late     = calc_late_minutes($check_in, $emp['work_start']);
            $ot       = $check_out ? calc_ot_hours($check_out, $emp['work_end']) : 0;
            $co_val   = $check_out ? "'$check_out'" : "NULL";
            $note_esc = $conn->real_escape_string("นำเข้าจากเครื่องสแกนนิ้ว");

            $exists = $conn->query("SELECT att_id FROM attendance WHERE emp_id=$emp_id AND att_date='$att_date'")->fetch_assoc();
            if ($exists) {
                $conn->query("UPDATE attendance SET check_in='$check_in', check_out=$co_val, late_minutes=$late, ot_hours=$ot, source='import', note='$note_esc' WHERE emp_id=$emp_id AND att_date='$att_date'");
            } else {
                $conn->query("INSERT INTO attendance (emp_id,att_date,check_in,check_out,late_minutes,ot_hours,source,note) VALUES ($emp_id,'$att_date','$check_in',$co_val,$late,$ot,'import','$note_esc')");
            }
            $imported++;
        }
        fclose($handle);
        $msg = "✅ Import สำเร็จ $imported รายการ" . (count($errors) > 0 ? " (มีข้อผิดพลาด ".count($errors)." รายการ)" : "");
    }
}
?>
<!DOCTYPE html><html lang="th"><head>
<meta charset="UTF-8"><title>Import CSV — Payroll</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
<link href="assets/style.css" rel="stylesheet">
</head><body>
<?php include 'sidebar.php'; ?>
<div class="main-content">
  <h4 class="fw-bold mb-1">📥 Import CSV จากเครื่องสแกนลายนิ้วมือ</h4>
  <p class="text-muted small mb-4">รองรับเครื่องสแกนที่ Export ไฟล์ CSV เช่น ZKTeco, Suprema</p>

  <?php if ($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
  <?php if (!empty($errors)): ?>
  <div class="alert alert-warning">
    <b>⚠️ พบข้อผิดพลาด <?= count($errors) ?> รายการ:</b>
    <ul class="mb-0 mt-1">
      <?php foreach (array_slice($errors,0,10) as $e): ?><li class="small"><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
      <?php if (count($errors)>10): ?><li class="small">...และอีก <?= count($errors)-10 ?> รายการ</li><?php endif; ?>
    </ul>
  </div>
  <?php endif; ?>

  <div class="row g-4">
    <!-- Upload Form -->
    <div class="col-12 col-lg-6">
      <div class="card card-panel">
        <div class="card-body p-4">
          <h6 class="fw-bold mb-3">📂 อัปโหลดไฟล์ CSV</h6>
          <form method="post" enctype="multipart/form-data">
            <div class="mb-3">
              <label class="form-label fw-semibold">เลือกไฟล์ CSV *</label>
              <input type="file" name="csv_file" class="form-control form-control-lg" accept=".csv,.txt" required>
              <div class="form-text">รองรับไฟล์ .csv และ .txt</div>
            </div>
            <button type="submit" class="btn btn-info text-white w-100 rounded-pill fw-bold btn-lg">
              📥 นำเข้าข้อมูล
            </button>
          </form>
        </div>
      </div>

      <!-- Fingerprint ID Map -->
      <div class="card card-panel mt-3">
        <div class="card-header bg-white border-0 pt-3 pb-0"><h6 class="fw-bold">🖐️ รายการ Fingerprint ID ในระบบ</h6></div>
        <div class="card-body pt-2">
          <?php $emps = $conn->query("SELECT emp_code,fullname,fingerprint_id FROM employees WHERE active=1 ORDER BY emp_code"); ?>
          <table class="table table-sm mb-0">
            <thead class="table-light"><tr><th>รหัสพนักงาน</th><th>ชื่อ</th><th>Fingerprint ID</th></tr></thead>
            <tbody>
              <?php while ($e = $emps->fetch_assoc()): ?>
              <tr>
                <td><?= htmlspecialchars($e['emp_code']) ?></td>
                <td><?= htmlspecialchars($e['fullname']) ?></td>
                <td><code><?= htmlspecialchars($e['fingerprint_id'] ?? 'ยังไม่ได้ลงทะเบียน') ?></code></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Format Guide -->
    <div class="col-12 col-lg-6">
      <div class="card card-panel border-info">
        <div class="card-header bg-info text-white border-0"><h6 class="fw-bold mb-0">📖 รูปแบบไฟล์ CSV ที่รองรับ</h6></div>
        <div class="card-body">
          <p class="small mb-2">ไฟล์ CSV ต้องมีหัวตาราง <b>แถวแรก</b> และข้อมูลตั้งแต่แถว 2:</p>
          <div class="bg-light p-3 rounded font-monospace small mb-3">
            fingerprint_id,date,check_in,check_out<br>
            FP001,2025-01-15,08:32,17:45<br>
            FP002,2025-01-15,08:05,17:10<br>
            FP003,2025-01-15,09:15,18:30<br>
            FP001,2025-01-16,08:28,17:55
          </div>
          <table class="table table-sm table-bordered small">
            <thead class="table-dark"><tr><th>Column</th><th>รูปแบบ</th><th>ตัวอย่าง</th></tr></thead>
            <tbody>
              <tr><td>fingerprint_id</td><td>ตัวเลขหรือข้อความ</td><td>FP001</td></tr>
              <tr><td>date</td><td>YYYY-MM-DD</td><td>2025-01-15</td></tr>
              <tr><td>check_in</td><td>HH:MM</td><td>08:32</td></tr>
              <tr><td>check_out</td><td>HH:MM (ไม่บังคับ)</td><td>17:45</td></tr>
            </tbody>
          </table>
          <div class="alert alert-warning py-2 small mb-2">
            ⚠️ <b>fingerprint_id</b> ต้องตรงกับที่ลงทะเบียนในระบบ
          </div>
          <a href="sample_attendance.csv" class="btn btn-outline-info btn-sm rounded-pill w-100">⬇️ ดาวน์โหลดไฟล์ตัวอย่าง</a>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
