<?php
declare(strict_types=1);

namespace App\Models;

use PDO;
use RuntimeException;

// รวม SQL ทั้งหมดของตาราง products ไว้ที่เดียว
class ProductRepository
{
    public function __construct(private PDO $pdo, private Logger $logger) {}

    public function find(int $id): Product|false
    {
        $stmt = $this->pdo->prepare('SELECT * FROM products WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? $this->toProduct($row) : false;
    }

    // ไม่ส่งค่ามา = สินค้าทั้งหมด
    public function search(string $keyword = '', string $type = ''): array
    {
        // % และ _ มีความหมายพิเศษใน LIKE จึงใส่ \ นำหน้าให้เป็นตัวอักษรธรรมดา
        $keyword = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $keyword);
        $sql = 'SELECT * FROM products WHERE name LIKE :keyword';
        $params = ['keyword' => "%$keyword%"];

        if ($type !== '') {
            $sql .= ' AND type = :type';
            $params['type'] = $type;
        }

        $stmt = $this->pdo->prepare($sql . ' ORDER BY type, name');
        $stmt->execute($params);

        $products = [];
        while ($row = $stmt->fetch()) {
            $products[] = $this->toProduct($row);
        }
        return $products;
    }

    public function create(Product $product): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO products (name, type, price, stock, image)
             VALUES (:name, :type, :price, :stock, :image)'
        );
        $stmt->execute([
            'name' => $product->name,
            'type' => $product->type(),
            'price' => $product->price(),
            'stock' => $product->stock(),
            'image' => $product->image,
        ]);
        $id = (int) $this->pdo->lastInsertId();
        $this->logger->log("เพิ่มสินค้าใหม่: {$product->name} จำนวน {$product->stock()}");
        return $id;
    }

    // ไม่แก้ stock ที่นี่ เพราะอาจทับยอดที่เพิ่งขายไประหว่างเปิดฟอร์มค้างไว้
    public function update(Product $product): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE products SET name = :name, type = :type, price = :price, image = :image WHERE id = :id'
        );
        $stmt->execute([
            'name' => $product->name,
            'type' => $product->type(),
            'price' => $product->price(),
            'image' => $product->image,
            'id' => $product->id,
        ]);
        $this->logger->log("แก้ไขสินค้า: {$product->name} ราคา " . number_format($product->price(), 2) . ' บาท');
    }

    public function delete(Product $product): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute(['id' => $product->id]);
        $this->logger->log("ลบสินค้า: {$product->name}");
    }

    // $reason บอกที่มาของการเปลี่ยนสต็อก เช่น "รับเข้า" หรือ "ขาย บิลที่ 12" จะได้ตรวจย้อนหลังได้
    public function increaseStock(Product $product, int $quantity, string $reason): void
    {
        $product->increaseStock($quantity);
        $stmt = $this->pdo->prepare('UPDATE products SET stock = stock + :qty WHERE id = :id');
        $stmt->execute(['qty' => $quantity, 'id' => $product->id]);
        $this->logger->log("$reason: {$product->name} +$quantity (เหลือ {$product->stock()})");
    }

    public function decreaseStock(Product $product, int $quantity, string $reason): void
    {
        $product->decreaseStock($quantity);
        // stock >= :minimum กันสต็อกติดลบ กรณีสองเครื่องขายชิ้นสุดท้ายพร้อมกัน
        $stmt = $this->pdo->prepare(
            'UPDATE products SET stock = stock - :qty WHERE id = :id AND stock >= :minimum'
        );
        $stmt->execute(['qty' => $quantity, 'id' => $product->id, 'minimum' => $quantity]);
        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException("{$product->name} มีไม่พอ กรุณาลองใหม่");
        }
        $this->logger->log("$reason: {$product->name} -$quantity (เหลือ {$product->stock()})");
    }

    private function toProduct(array $row): Product
    {
        return Product::make(
            $row['type'],
            (int) $row['id'],
            $row['name'],
            (float) $row['price'],
            (int) $row['stock'],
            $row['image']
        );
    }
}
