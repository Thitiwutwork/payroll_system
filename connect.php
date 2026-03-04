<?php
$host = "localhost"; $user = "root"; $pass = ""; $dbname = "payroll_db";
$conn = mysqli_connect($host,$user,$pass,$dbname) or die("ไม่สามารถเชื่อมต่อ Database ได้");
$conn->query("SET NAMES utf8mb4");
