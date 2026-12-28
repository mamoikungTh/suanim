<?php
declare(strict_types=1);

namespace App\Models;

class PriceCalculator
{
    public function total(float $price, int $quantity): float
    {
        return $this->toSatang($price * $quantity);
    }

    public function discount(float $total, int $rate): float
    {
        return $this->toSatang($total * $rate / 100);
    }

    // ปัดเป็นทศนิยม 2 ตำแหน่ง ไม่เช่นนั้น 0.1 + 0.2 จะได้ 0.30000000000000004
    public function toSatang(float $amount): float
    {
        return (float) number_format($amount, 2, '.', '');
    }
}
