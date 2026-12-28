<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$product = $productRepo->find((int) text($_GET['id'] ?? ''));
if (!$product) {
    redirect('products.php', 'ไม่พบสินค้านี้', 'error');
}

// ลบเมื่อกดยืนยัน (POST) เท่านั้น เปิดลิงก์เฉย ๆ จะไม่ลบ
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productRepo->delete($product);
    $cart->remove($product->id);
    redirect('products.php', "ลบ {$product->name} แล้ว");
}

$pageTitle = 'ลบสินค้า';
$activeMenu = 'products.php';
require __DIR__ . '/includes/header.php';
?>
<div class="narrow">
    <h1 class="h3 mb-3">ลบสินค้า</h1>
    <form method="post" class="card card-body gap-3">
        <div class="d-flex align-items-center gap-3">
            <img class="thumb <?= $product->type() ?>" src="assets/products/<?= e($product->image) ?>.svg" alt="" width="64" height="64">
            <p class="mb-0 text-break"><strong><?= e($product->name) ?></strong><br>คงเหลือ <?= number_format($product->stock()) ?></p>
        </div>
        <p class="mb-0">ลบแล้วกู้คืนไม่ได้ แต่บิลเก่าที่เคยขายสินค้านี้ยังอยู่ครบ</p>
        <div class="d-flex gap-2">
            <button class="btn btn-danger">ลบสินค้า</button>
            <a class="btn btn-outline-secondary" href="products.php">ไม่ลบ</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
