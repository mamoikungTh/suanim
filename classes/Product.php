<?php
declare(strict_types=1);

namespace App\Models;

use RuntimeException;

// สินค้าทั่วไป ไม่มีส่วนลด และเป็นคลาสแม่ของสินค้าทุกประเภท
class Product
{
    // price และ stock เป็น private แก้จากภายนอกตรง ๆ ไม่ได้ ต้องผ่าน method เท่านั้น
    public function __construct(
        public int $id,
        public string $name,
        private float $price,
        private int $stock,
        public string $image = 'box'
    ) {
        if ($price < 0 || $stock < 0) {
            throw new RuntimeException('ราคาและจำนวนคงเหลือต้องไม่ติดลบ');
        }
    }

    // สร้าง object ให้ตรงกับประเภทสินค้า
    public static function make(string $type, int $id, string $name, float $price, int $stock, string $image): Product
    {
        switch ($type) {
            case 'fruit':
                return new FruitProduct($id, $name, $price, $stock, $image);
            case 'food':
                return new FoodProduct($id, $name, $price, $stock, $image);
            case 'drink':
                return new DrinkProduct($id, $name, $price, $stock, $image);
            default:
                return new Product($id, $name, $price, $stock, $image);
        }
    }

    public function type(): string
    {
        return 'other';
    }

    // ส่วนลดเป็นเปอร์เซ็นต์ คลาสลูกจะ override ค่านี้
    public function discountRate(): int
    {
        return 0;
    }

    public function typeLabel(): string
    {
        return PRODUCT_TYPES[$this->type()];
    }

    public function price(): float
    {
        return $this->price;
    }

    public function stock(): int
    {
        return $this->stock;
    }

    public function stockValue(): float
    {
        return $this->price * $this->stock;
    }

    public function isLowStock(): bool
    {
        return $this->stock <= LOW_STOCK;
    }

    public function increaseStock(int $quantity): void
    {
        if ($quantity <= 0) {
            throw new RuntimeException('จำนวนต้องมากกว่า 0');
        }
        if ($this->stock + $quantity > MAX_STOCK) {
            throw new RuntimeException('จำนวนคงเหลือต้องไม่เกิน ' . number_format(MAX_STOCK));
        }
        $this->stock += $quantity;
    }

    public function decreaseStock(int $quantity): void
    {
        if ($quantity <= 0) {
            throw new RuntimeException('จำนวนต้องมากกว่า 0');
        }
        if ($quantity > $this->stock) {
            throw new RuntimeException("{$this->name} มีไม่พอ (คงเหลือ {$this->stock})");
        }
        $this->stock -= $quantity;
    }
}

class FruitProduct extends Product
{
    public function type(): string
    {
        return 'fruit';
    }

    public function discountRate(): int
    {
        return 5;
    }
}

class FoodProduct extends Product
{
    public function type(): string
    {
        return 'food';
    }

    public function discountRate(): int
    {
        return 10;
    }
}

class DrinkProduct extends Product
{
    public function type(): string
    {
        return 'drink';
    }

    public function discountRate(): int
    {
        return 15;
    }
}
