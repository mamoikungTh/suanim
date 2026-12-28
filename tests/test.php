<?php
declare(strict_types=1);

// รันจาก Terminal: C:\xampp\php\php.exe tests\test.php
// ใช้สินค้าทดสอบที่สร้างขึ้นเอง และลบทิ้งเมื่อจบ ไม่กระทบข้อมูลจริง
if (isset($_SERVER['REQUEST_METHOD'])) {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../includes/bootstrap.php';

use App\Models\DrinkProduct;
use App\Models\FoodProduct;
use App\Models\FruitProduct;
use App\Models\NullLogger;
use App\Models\OrderService;
use App\Models\PriceCalculator;
use App\Models\Product;
use App\Models\ProductRepository;

$failed = 0;

function check(string $title, bool $pass): void
{
    global $failed;
    echo ($pass ? 'PASS' : 'FAIL') . " | $title\n";
    if (!$pass) {
        $failed++;
    }
}

function throws(callable $action): bool
{
    try {
        $action();
        return false;
    } catch (RuntimeException $e) {
        return !($e instanceof PDOException);
    }
}

// Lab 04: Product
$p = new Product(0, 'ทดสอบ', 100, 10);
$p->increaseStock(5);
check('increaseStock 10 + 5 = 15', $p->stock() === 15);
$p->decreaseStock(3);
check('decreaseStock 15 - 3 = 12', $p->stock() === 12);
check('stockValue 12 x 100 = 1200', $p->stockValue() === 1200.0);
check('สต็อกติดลบไม่ได้', throws(fn() => $p->decreaseStock(13)) && $p->stock() === 12);
check('จำนวน 0 หรือติดลบไม่ได้', throws(fn() => $p->increaseStock(0)) && throws(fn() => $p->decreaseStock(-1)));

$rates = [];
foreach ([new FruitProduct(0, '', 1, 1), new FoodProduct(0, '', 1, 1), new DrinkProduct(0, '', 1, 1), $p] as $item) {
    $rates[] = $item->discountRate();
}
check('ส่วนลดตามประเภท 5, 10, 15, 0', implode(',', $rates) === '5,10,15,0');

// ตะกร้าใน session
$cart->clear();
$cart->set(1, 3);
$cart->set(2, 1);
$cart->set(2, 0);
check('ตะกร้า: ใส่จำนวน 0 คือนำออก', $cart->items() === [1 => 3] && $cart->count() === 3);
$cart->clear();

// Lab 05: PDO + Transaction
$repo = new ProductRepository($pdo, new NullLogger());
$service = new OrderService($pdo, $repo, new PriceCalculator(), new NullLogger());
$a = $repo->create(new FruitProduct(0, 'ทดสอบ 100%_ก', 45.5, 10, 'mango'));
$b = $repo->create(new DrinkProduct(0, 'ทดสอบ ข', 0.1, 1));
$orderIds = [];

try {
    check('บันทึกและอ่านภาษาไทยได้ถูกต้อง', $repo->find($a)->name === 'ทดสอบ 100%_ก');
    check('บันทึกรูปสินค้า และรูปเริ่มต้นคือ box', $repo->find($a)->image === 'mango' && $repo->find($b)->image === 'box');
    check('ค้นหา %_ แบบตัวอักษรธรรมดา', count($repo->search('100%_ก')) === 1 && count($repo->search('ทดสอบ_ข')) === 0);

    $today = date('Y-m-d');
    $before = $service->report($today, $today);
    $billsBefore = count($service->daily($today)['orders']);
    check('สินค้าชิ้นที่สองไม่พอ: ขายไม่ได้', throws(fn() => $service->checkout([$a => 2, $b => 5], 'test', 'transfer', 0)));
    check('rollBack: สต็อกชิ้นแรกไม่ถูกตัด และไม่มีบิลค้าง',
        $repo->find($a)->stock() === 10 && count($service->daily($today)['orders']) === $billsBefore);
    check('รับเงินไม่พอ: ขายไม่ได้', throws(fn() => $service->checkout([$a => 1], 'test', 'cash', 43.21)));

    // 45.50 x 1 ลด 5% (2.275 ปัดเป็น 2.28) = 43.22 จ่ายพอดีต้องขายได้
    $orderIds[] = $orderId = $service->checkout([$a => 1], 'test', 'cash', 43.22);
    check('ขายสำเร็จ: สต็อกลดลง', $repo->find($a)->stock() === 9);
    check('ยอดสุทธิ 43.22', (float) $service->find($orderId)['net'] === 43.22);
    $after = $service->report($today, $today);
    check('รายงานเพิ่มขึ้น 1 บิล 43.22 บาท',
        $after['bills'] === $before['bills'] + 1 && round($after['net'] - $before['net'], 2) === 43.22);

    $service->cancel($orderId, 'ทดสอบ');
    check('ยกเลิกบิล: คืนสต็อก', $repo->find($a)->stock() === 10);
    check('ยกเลิกซ้ำไม่ได้ และสต็อกไม่ถูกคืนสองรอบ',
        throws(fn() => $service->cancel($orderId, 'ทดสอบ')) && $repo->find($a)->stock() === 10);
    check('บิลที่ยกเลิกไม่นับยอด แต่ยังอยู่ในรายการบิล',
        $service->report($today, $today) == $before
        && $service->daily($today)['bills'] === $before['bills']
        && count($service->daily($today)['orders']) === $billsBefore + 1);

    $orderIds[] = $orderId = $service->checkout([$a => 2, $b => 1], 'test', 'transfer', 0);
    $repo->delete($repo->find($b));
    $items = $service->items($orderId);
    check('ลบสินค้าแล้วบิลเก่ายังอยู่ครบ',
        count($items) === 2 && $items[1]['product_name'] === 'ทดสอบ ข' && $items[1]['product_id'] === null);
    $service->cancel($orderId, 'ทดสอบ');
    check('ยกเลิกบิลที่มีสินค้าถูกลบไปแล้วได้', $repo->find($a)->stock() === 10);
} finally {
    foreach ($orderIds as $id) {
        $pdo->prepare('DELETE FROM order_items WHERE order_id = :id')->execute(['id' => $id]);
        $pdo->prepare('DELETE FROM orders WHERE id = :id')->execute(['id' => $id]);
    }
    foreach ([$a, $b] as $id) {
        $product = $repo->find($id);
        if ($product) {
            $repo->delete($product);
        }
    }
}

echo $failed === 0 ? "\nผ่านทั้งหมด\n" : "\nไม่ผ่าน $failed ข้อ\n";
exit($failed);
