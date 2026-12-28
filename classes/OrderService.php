<?php
declare(strict_types=1);

namespace App\Models;

use PDO;
use RuntimeException;
use Throwable;

// คิดราคา ปิดการขาย ยกเลิกบิล และสรุปยอด
class OrderService
{
    public function __construct(
        private PDO $pdo,
        private ProductRepository $products,
        private PriceCalculator $calculator,
        private Logger $logger
    ) {}

    // $items = [รหัสสินค้า => จำนวน]
    public function quote(array $items): array
    {
        $quote = ['lines' => [], 'total' => 0.0, 'discount' => 0.0, 'net' => 0.0];

        foreach ($items as $id => $quantity) {
            $product = $this->products->find($id);
            if (!$product) {
                throw new RuntimeException('มีสินค้าในตะกร้าที่ถูกลบไปแล้ว');
            }

            $total = $this->calculator->total($product->price(), $quantity);
            $discount = $this->calculator->discount($total, $product->discountRate());

            $quote['lines'][] = [
                'product' => $product,
                'quantity' => $quantity,
                'net' => $this->calculator->toSatang($total - $discount),
            ];
            $quote['total'] += $total;
            $quote['discount'] += $discount;
        }

        $quote['total'] = $this->calculator->toSatang($quote['total']);
        $quote['discount'] = $this->calculator->toSatang($quote['discount']);
        $quote['net'] = $this->calculator->toSatang($quote['total'] - $quote['discount']);
        return $quote;
    }

    // ตัดสต็อก + บันทึกบิล ต้องสำเร็จทั้งหมด ถ้าพลาดขั้นใดขั้นหนึ่งจะ rollBack ทั้งหมด
    public function checkout(array $items, string $cashier, string $payment, float $received): int
    {
        if (count($items) === 0) {
            throw new RuntimeException('ไม่มีสินค้าให้ขาย ถ้ากดยืนยันซ้ำ บิลแรกถูกบันทึกแล้ว ดูได้ที่เมนูบิลขาย');
        }

        try {
            $this->pdo->beginTransaction();

            $quote = $this->quote($items);
            if ($payment === 'transfer') {
                $received = $quote['net'];
            }
            if ($received < $quote['net']) {
                throw new RuntimeException('รับเงินมาไม่พอ ยอดสุทธิคือ ' . number_format($quote['net'], 2) . ' บาท');
            }

            $stmt = $this->pdo->prepare(
                'INSERT INTO orders (cashier, payment, total, discount, net, received, created_at)
                 VALUES (:cashier, :payment, :total, :discount, :net, :received, :created_at)'
            );
            $stmt->execute([
                'cashier' => $cashier,
                'payment' => $payment,
                'total' => $quote['total'],
                'discount' => $quote['discount'],
                'net' => $quote['net'],
                'received' => $received,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $orderId = (int) $this->pdo->lastInsertId();

            $stmt = $this->pdo->prepare(
                'INSERT INTO order_items
                    (order_id, product_id, product_name, product_type, price, quantity, discount_rate, net)
                 VALUES
                    (:order_id, :product_id, :product_name, :product_type, :price, :quantity, :discount_rate, :net)'
            );
            foreach ($quote['lines'] as $line) {
                $this->products->decreaseStock($line['product'], $line['quantity'], "ขาย บิลที่ $orderId");
                $stmt->execute([
                    'order_id' => $orderId,
                    'product_id' => $line['product']->id,
                    'product_name' => $line['product']->name,
                    'product_type' => $line['product']->type(),
                    'price' => $line['product']->price(),
                    'quantity' => $line['quantity'],
                    'discount_rate' => $line['product']->discountRate(),
                    'net' => $line['net'],
                ]);
            }

            $this->pdo->commit();
            return $orderId;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    // เปลี่ยนสถานะบิล + คืนสต็อก ต้องสำเร็จพร้อมกันเหมือนตอนขาย
    public function cancel(int $orderId, string $reason): void
    {
        try {
            $this->pdo->beginTransaction();

            // เงื่อนไข status = 'paid' กันการกดยกเลิกซ้ำแล้วคืนสต็อกสองรอบ
            $stmt = $this->pdo->prepare(
                "UPDATE orders SET status = 'cancelled' WHERE id = :id AND status = 'paid'"
            );
            $stmt->execute(['id' => $orderId]);
            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('บิลนี้ถูกยกเลิกไปแล้ว');
            }

            foreach ($this->items($orderId) as $item) {
                $product = $this->products->find((int) $item['product_id']);
                // สินค้าที่ถูกลบออกจากระบบแล้ว ไม่มีสต็อกให้คืน
                if (!$product) {
                    continue;
                }
                $this->products->increaseStock($product, (int) $item['quantity'], "คืนจากบิลที่ $orderId");
            }

            $this->logger->log("ยกเลิกบิลที่ $orderId เหตุผล: $reason");
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function find(int $id): array|false
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function items(int $orderId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM order_items WHERE order_id = :order_id ORDER BY id');
        $stmt->execute(['order_id' => $orderId]);
        return $stmt->fetchAll();
    }

    // บิลทั้งหมดของวันที่กำหนด บิลที่ยกเลิกยังแสดงในรายการแต่ไม่นับยอด
    public function daily(string $day): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE created_at LIKE :day ORDER BY id DESC');
        $stmt->execute(['day' => $day . '%']);

        $daily = ['orders' => $stmt->fetchAll(), 'bills' => 0, 'total' => 0.0, 'discount' => 0.0, 'net' => 0.0];
        foreach ($daily['orders'] as $order) {
            if ($order['status'] === 'cancelled') {
                continue;
            }
            $daily['bills']++;
            $daily['total'] += (float) $order['total'];
            $daily['discount'] += (float) $order['discount'];
            $daily['net'] += (float) $order['net'];
        }
        return $daily;
    }

    // สรุปยอดขายตั้งแต่ $from ถึง $to แยกรายวันและรายสินค้า (ขายดีอยู่บนสุด) ไม่นับบิลที่ยกเลิก
    public function report(string $from, string $to): array
    {
        $range = ['from' => "$from 00:00:00", 'to' => "$to 23:59:59"];
        $report = ['days' => [], 'products' => [], 'bills' => 0, 'total' => 0.0, 'discount' => 0.0, 'net' => 0.0];

        $stmt = $this->pdo->prepare(
            "SELECT DATE(created_at) AS day, COUNT(*) AS bills,
                    SUM(total) AS total, SUM(discount) AS discount, SUM(net) AS net
             FROM orders
             WHERE status = 'paid' AND created_at BETWEEN :from AND :to
             GROUP BY DATE(created_at)
             ORDER BY day DESC"
        );
        $stmt->execute($range);
        while ($row = $stmt->fetch()) {
            $report['days'][$row['day']] = $row;
            $report['bills'] += (int) $row['bills'];
            $report['total'] += (float) $row['total'];
            $report['discount'] += (float) $row['discount'];
            $report['net'] += (float) $row['net'];
        }

        $stmt = $this->pdo->prepare(
            "SELECT i.product_name, i.product_type, SUM(i.quantity) AS quantity,
                    SUM(i.price * i.quantity) AS total, SUM(i.net) AS sales
             FROM order_items AS i
             INNER JOIN orders AS o ON i.order_id = o.id
             WHERE o.status = 'paid' AND o.created_at BETWEEN :from AND :to
             GROUP BY i.product_name, i.product_type
             ORDER BY sales DESC"
        );
        $stmt->execute($range);
        $report['products'] = $stmt->fetchAll();
        return $report;
    }
}
