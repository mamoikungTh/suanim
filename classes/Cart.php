<?php
declare(strict_types=1);

namespace App\Models;

// ตะกร้าสินค้าใน session เก็บแค่ [รหัสสินค้า => จำนวน] ราคาอ่านจากฐานข้อมูลเสมอ
class Cart
{
    public function items(): array
    {
        return $_SESSION['cart'] ?? [];
    }

    public function quantity(int $id): int
    {
        return $_SESSION['cart'][$id] ?? 0;
    }

    // จำนวน 0 = นำสินค้าออก
    public function set(int $id, int $quantity): void
    {
        if ($quantity <= 0) {
            $this->remove($id);
            return;
        }
        $_SESSION['cart'][$id] = $quantity;
    }

    public function remove(int $id): void
    {
        unset($_SESSION['cart'][$id]);
    }

    public function clear(): void
    {
        unset($_SESSION['cart']);
    }

    public function count(): int
    {
        $count = 0;
        foreach ($this->items() as $quantity) {
            $count += $quantity;
        }
        return $count;
    }
}
