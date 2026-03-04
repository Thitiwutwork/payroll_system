# 💼 Payroll Management System

> ระบบจัดการเงินเดือนพนักงาน รองรับการนำเข้าข้อมูลจากเครื่องสแกนลายนิ้วมือ (CSV Import) และ Manual Punch-in สำรอง  
> PHP + MySQL Payroll System with Fingerprint Scanner CSV Import & Manual Punch-in

---

## ✨ Features

| ฟีเจอร์ | รายละเอียด |
|---|---|
| 🖐️ Fingerprint CSV Import | นำเข้าข้อมูลจากเครื่องสแกนนิ้ว (ZKTeco, Suprema ฯลฯ) |
| ✍️ Manual Punch-in | บันทึกเวลาด้วยมือ สำรองกรณีเครื่องสแกนขัดข้อง |
| 💰 คำนวณเงินเดือนอัตโนมัติ | คิด OT, หักสาย, หักขาดงานอัตโนมัติ |
| 📊 Export Excel (CSV) | ส่งออกรายงานเงินเดือนเปิดใน Excel ได้ |
| 👥 จัดการพนักงาน | เพิ่ม/แก้ไข พร้อมลงทะเบียน Fingerprint ID |
| 📋 ประวัติการลงเวลา | filter ตามเดือน/พนักงาน |
| ✅ อนุมัติเงินเดือน | workflow draft → approved |

---

## 🔄 วิธีเชื่อมกับเครื่องสแกนลายนิ้วมือ

```
เครื่องสแกนนิ้ว (ZKTeco/Suprema)
        ↓ Export CSV
Import ผ่านหน้า "Import CSV จากสแกนนิ้ว"
        ↓ จับคู่ Fingerprint ID กับพนักงานในระบบ
บันทึกลง Database → คำนวณเงินเดือน
```

**รูปแบบ CSV ที่รองรับ:**
```csv
fingerprint_id,date,check_in,check_out
FP001,2025-01-15,08:32,17:45
FP002,2025-01-15,08:05,17:10
```

---

## 💰 สูตรคำนวณเงินเดือน

```
เงินเดือนสุทธิ = เงินเดือนขั้นต้น + ค่า OT - หักสาย - หักขาด

ค่า OT    = จำนวนชั่วโมง OT × (เงินเดือน/30/8) × 1.5
หักสาย   = นาทีสาย/60 × (เงินเดือน/30/8)
หักขาด   = วันที่ขาด × (เงินเดือน/30)
```

---

## 🚀 Installation

```bash
# 1. วางโฟลเดอร์ใน htdocs
# C:\xampp\htdocs\payroll_system

# 2. Import database
# phpMyAdmin → สร้าง DB ชื่อ payroll_db → Import database/payroll.sql

# 3. แก้ connect.php ถ้าจำเป็น
```

### Default Login
```
Username: admin  | Password: 1234  (ผู้ดูแลระบบ)
Username: hr     | Password: 1234  (ฝ่ายบุคคล)
```

---

## 📁 Project Structure

```
payroll_system/
├── login.php               # หน้าเข้าสู่ระบบ
├── dashboard.php           # หน้าหลัก
├── employees.php           # จัดการพนักงาน
├── punch_in.php            # 🖐️ Manual Punch-in/out
├── import_attendance.php   # 📥 Import CSV จากเครื่องสแกน
├── attendance.php          # ประวัติการลงเวลา
├── payroll_calc.php        # คำนวณและอนุมัติเงินเดือน
├── export_payroll.php      # Export Excel
├── departments.php         # จัดการแผนก
├── sample_attendance.csv   # ไฟล์ตัวอย่างสำหรับ Import
└── database/
    └── payroll.sql         # SQL สร้าง Database
```

---

## 🔗 Related Projects

- [☕ Café POS QR Ordering](https://github.com/yourusername/qr-ordering-system)
- [📦 Inventory Management System](https://github.com/yourusername/stock_system)

---

*Payroll Management System บริษัท นิว ไอเดีย สเตเบิล จำกัด (New Idea Stable Co., Ltd.) | 2566 – 2567 ตำแหน่ง: นักพัฒนาระบบ (Freelance Developer / Intern) โปรเจกต์: ระบบจัดการเงินเดือน (Payroll Management System) *
