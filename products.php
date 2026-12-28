<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$keyword = text($_GET['q'] ?? '');
$type = text($_GET['type'] ?? '');
if (!array_key_exists($type, PRODUCT_TYPES)) {
    $type = '';
}
$products = $productRepo->search($keyword, $type);

$pageTitle = 'สินค้าและสต็อก';
$activeMenu = 'products.php';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <h1 class="h3 mb-0">สินค้าและสต็อก</h1>
    <a class="btn btn-primary" href="product_form.php">เพิ่มสินค้า</a>
</div>

<?php require __DIR__ . '/includes/search_form.php'; ?>

<?php if (count($products) > 0): ?>
<section class="card card-body">
    <div class="table-responsive">
    <table class="table stock-table align-middle mb-0">
        <thead>
            <tr><th>สินค้า</th><th class="text-end">ราคา</th><th class="text-end">คงเหลือ</th><th class="text-end d-none d-md-table-cell">มูลค่าสต็อก</th><th class="text-end d-none d-md-table-cell">จัดการ</th></tr>
        </thead>
        <tbody>
        <?php foreach ($products as $product): ?>
            <tr>
                <td>
                    <div class="d-flex align-items-center gap-2 gap-md-3">
                        <img class="thumb <?= $product->type() ?>" src="assets/products/<?= e($product->image) ?>.svg" alt="" width="48" height="48">
                        <div class="text-break">
                            <?= e($product->name) ?>
                            <small class="d-block text-secondary"><?= $product->typeLabel() ?><?php if ($product->discountRate() > 0): ?> · ลด <?= $product->discountRate() ?>%<?php endif; ?></small>
                        </div>
                    </div>
                </td>
                <td class="text-end"><?= money($product->price()) ?></td>
                <td class="text-end">
                    <?= number_format($product->stock()) ?>
                    <?php if ($product->isLowStock()): ?><small class="d-block text-danger">ใกล้หมด</small><?php endif; ?>
                </td>
                <td class="text-end d-none d-md-table-cell"><?= money($product->stockValue()) ?></td>
                <td class="actions">
                    <a href="product_stock.php?id=<?= $product->id ?>">ปรับสต็อก</a>
                    <a href="product_form.php?id=<?= $product->id ?>">แก้ไข</a>
                    <a class="link-danger" href="product_delete.php?id=<?= $product->id ?>">ลบ</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
