<?php
function money($n) { return number_format((float)$n, 2); }

function calc_late_minutes($check_in, $work_start) {
    if (!$check_in || !$work_start) return 0;
    $ci = strtotime($check_in);
    $ws = strtotime($work_start);
    return max(0, (int)(($ci - $ws) / 60));
}

function calc_ot_hours($check_out, $work_end) {
    if (!$check_out || !$work_end) return 0;
    $co = strtotime($check_out);
    $we = strtotime($work_end);
    $ot_minutes = max(0, ($co - $we) / 60);
    // นับ OT เฉพาะถ้าทำเกิน 30 นาที
    return $ot_minutes >= 30 ? round($ot_minutes / 60, 2) : 0;
}

function calculate_payroll($conn, $emp_id, $pay_month) {
    // ดึงข้อมูลพนักงาน
    $emp = $conn->query("SELECT * FROM employees WHERE emp_id=$emp_id")->fetch_assoc();
    if (!$emp) return null;

    // นับวันทำงานในเดือนนั้น (วันจันทร์-ศุกร์)
    [$year, $month] = explode('-', $pay_month);
    $days_in_month = cal_days_in_month(CAL_GREGORIAN, $month, $year);
    $working_days = 0;
    for ($d = 1; $d <= $days_in_month; $d++) {
        $dow = date('N', mktime(0,0,0,$month,$d,$year));
        if ($dow < 6) $working_days++;
    }

    // ดึง attendance ของเดือนนั้น
    $att = $conn->query("
        SELECT * FROM attendance
        WHERE emp_id=$emp_id AND DATE_FORMAT(att_date,'%Y-%m')='$pay_month'
    ");
    $att_rows = [];
    while ($r = $att->fetch_assoc()) $att_rows[] = $r;

    $work_days    = count(array_filter($att_rows, fn($r) => $r['check_in'] !== null));
    $absent_days  = max(0, $working_days - $work_days);
    $total_late   = array_sum(array_column($att_rows, 'late_minutes'));
    $total_ot     = array_sum(array_column($att_rows, 'ot_hours'));

    $daily_wage   = (float)$emp['daily_wage'];
    $hourly_wage  = $daily_wage / 8;

    // คำนวณ
    $base         = (float)$emp['base_salary'];
    $ot_pay       = $total_ot * $hourly_wage * (float)$emp['ot_rate'];
    $deduct_late  = ($total_late / 60) * $hourly_wage;  // หักตามชั่วโมงสาย
    $deduct_absent= $absent_days * $daily_wage;
    $net          = $base + $ot_pay - $deduct_late - $deduct_absent;

    return compact('work_days','absent_days','total_late','total_ot','base','ot_pay','deduct_late','deduct_absent','net','working_days');
}
