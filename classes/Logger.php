<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

// ข้อตกลงของตัวบันทึกประวัติ คลาสที่ใช้ Logger ไม่ต้องรู้ว่าเก็บไว้ที่ไหน
interface Logger
{
    public function log(string $message): void;
}

// ใช้งานจริง: บันทึกลงตาราง activity_logs
class DatabaseLogger implements Logger
{
    public function __construct(private PDO $pdo) {}

    public function log(string $message): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO activity_logs (message, created_at) VALUES (:message, :created_at)'
        );
        $stmt->execute(['message' => $message, 'created_at' => date('Y-m-d H:i:s')]);
    }

    public function byDay(string $day): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT message, created_at FROM activity_logs WHERE created_at LIKE :day ORDER BY id DESC'
        );
        $stmt->execute(['day' => $day . '%']);
        return $stmt->fetchAll();
    }
}

// ใช้ตอนทดสอบ: ไม่บันทึกอะไรเลย
class NullLogger implements Logger
{
    public function log(string $message): void
    {
    }
}
