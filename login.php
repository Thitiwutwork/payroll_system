<?php
session_start(); include 'connect.php';
if (isset($_SESSION['user_id'])) { header("Location: dashboard.php"); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username']??''); $p = $_POST['password']??'';
    $stmt = $conn->prepare("SELECT * FROM users WHERE username=?");
    $stmt->bind_param('s',$u); $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    if ($user && ($user['password']===$p || password_verify($p,$user['password']))) {
        $_SESSION['user_id']=$user['id']; $_SESSION['user_name']=$user['fullname']; $_SESSION['user_role']=$user['role'];
        header("Location: dashboard.php"); exit;
    } else { $error = "ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง"; }
}
?>
<!DOCTYPE html><html lang="th"><head>
<meta charset="UTF-8"><title>เข้าสู่ระบบ — Payroll</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
<style>
body{font-family:'Sarabun',sans-serif;background:linear-gradient(135deg,#1a1a2e,#16213e,#0f3460);min-height:100vh;display:flex;align-items:center;}
.card{border:none;border-radius:20px;box-shadow:0 25px 60px rgba(0,0,0,.5);}
.card-body{padding:2.5rem;}
.btn-login{background:linear-gradient(135deg,#e96c50,#f5af19);border:none;padding:12px;font-weight:700;color:#fff;}
.btn-login:hover{opacity:.9;color:#fff;transform:translateY(-1px);}
</style></head><body>
<div class="container" style="max-width:420px">
  <div class="card">
    <div class="card-body text-center">
      <div style="font-size:3.5rem">💼</div>
      <h3 class="fw-bold mt-2 mb-1">Payroll System</h3>
      <p class="text-muted mb-4">ระบบจัดการเงินเดือนพนักงาน</p>
      <?php if($error): ?><div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div><?php endif; ?>
      <form method="post">
        <div class="mb-3 text-start"><label class="form-label fw-semibold">ชื่อผู้ใช้</label>
        <input type="text" name="username" class="form-control form-control-lg" required autofocus></div>
        <div class="mb-4 text-start"><label class="form-label fw-semibold">รหัสผ่าน</label>
        <input type="password" name="password" class="form-control form-control-lg" required></div>
        <button type="submit" class="btn btn-login w-100 rounded-pill fs-5">🔐 เข้าสู่ระบบ</button>
      </form>
      <p class="text-muted small mt-3">admin / 1234 &nbsp;|&nbsp; hr / 1234</p>
    </div>
  </div>
</div>
</body></html>
