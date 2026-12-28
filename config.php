<?php
declare(strict_types=1);

// เชื่อมต่อฐานข้อมูลด้วย PDO (ค่าเริ่มต้นของ XAMPP: root ไม่มีรหัสผ่าน)
$host = getenv('DB_HOST') ?: '127.0.0.1';
$db   = getenv('DB_NAME') ?: 'suanim';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';

$dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('เชื่อมต่อฐานข้อมูลไม่ได้ กรุณาเปิด MySQL ใน XAMPP และ import ไฟล์ schema.sql ก่อน');
}
