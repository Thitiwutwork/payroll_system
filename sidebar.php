<?php
// sidebar.php — include ในทุกหน้า
$current = basename($_SERVER['PHP_SELF']);
function nav($href, $icon, $label, $current) {
    $active = basename($href) === $current ? 'active' : '';
    echo "<a href='$href' class='nav-link $active'>$icon $label</a>";
}
?>
<div class="sidebar">
  <div class="sidebar-logo">
    <div style="font-size:2rem">💼</div>
    <h5>Payroll System</h5>
    <p>ระบบจัดการเงินเดือน</p>
  </div>
  <div class="mt-2">
    <div class="nav-section">เมนูหลัก</div>
    <?php nav('dashboard.php','🏠','Dashboard',$current); ?>
    <?php nav('employees.php','👥','พนักงานทั้งหมด',$current); ?>
    <div class="nav-section">การลงเวลา</div>
    <?php nav('punch_in.php','🖐️','Punch-in Manual',$current); ?>
    <?php nav('import_attendance.php','📥','Import CSV จากสแกนนิ้ว',$current); ?>
    <?php nav('attendance.php','📋','ประวัติการลงเวลา',$current); ?>
    <div class="nav-section">เงินเดือน</div>
    <?php nav('payroll_calc.php','💰','คำนวณเงินเดือน',$current); ?>
    <?php nav('payroll_history.php','📊','ประวัติเงินเดือน',$current); ?>
    <?php nav('export_payroll.php','📤','Export Excel',$current); ?>
    <div class="nav-section">ระบบ</div>
    <?php nav('departments.php','🏢','แผนก',$current); ?>
    <a href="logout.php" class="nav-link" style="color:#ff6b6b!important">🚪 ออกจากระบบ</a>
  </div>
</div>
