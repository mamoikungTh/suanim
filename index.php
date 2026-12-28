<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$today = date('Y-m-d');
$yesterday = date('Y-m-d', time() - 86400); // 86400 วินาที = 1 วัน
$report = $orderService->report(date('Y-m-d', time() - 86400 * 6), $today);

// ยอดขาย 7 วันเรียงจากเก่าไปใหม่ วันที่ไม่มีบิลให้เป็น 0
$week = [];
$best = 1;
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', time() - 86400 * $i);
    $week[$day] = (float) ($report['days'][$day]['net'] ?? 0);
    if ($week[$day] > $best) {
        $best = $week[$day];
    }
}

$products = $productRepo->search();
$stockValue = 0;
$lowStock = [];
foreach ($products as $product) {
    $stockValue += $product->stockValue();
    if ($product->isLowStock()) {
        $lowStock[] = $product;
    }
}

$pageTitle = 'ภาพรวม';
$activeMenu = 'index.php';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
    <div class="col-lg-8">
        <section class="card card-body h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <h1 class="h5 mb-1">ยอดขายวันนี้</h1>
                    <p class="big-number"><?= money($week[$today]) ?> <small>บาท</small></p>
                    <p class="text-secondary mb-0">
                        <?= thaiDate($today) ?> · <?= (int) ($report['days'][$today]['bills'] ?? 0) ?> บิล · เมื่อวาน <?= money($week[$yesterday]) ?> บาท
                    </p>
                </div>
                <a class="btn btn-primary btn-lg" href="sell.php">ขายสินค้า</a>
            </div>

            <h2 class="h6 mt-4 mb-0">7 วันล่าสุด (บาท)</h2>
            <ol class="week">
                <?php foreach ($week as $day => $net): ?>
                    <?php $label = explode(' ', thaiDate($day)); ?>
                    <li title="<?= thaiDate($day) ?>: <?= money($net) ?> บาท">
                        <div class="week-plot">
                            <span><?= number_format($net) ?></span>
                            <div class="week-bar" style="height: <?= number_format($net / $best * 100, 1, '.', '') ?>%"></div>
                        </div>
                        <a href="orders.php?day=<?= $day ?>"><?php if ($day === $today): ?>วันนี้<?php else: ?><?= $label[0] ?> <span class="d-none d-sm-inline"><?= $label[1] ?></span><?php endif; ?></a>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>
    </div>

    <div class="col-lg-4 d-flex flex-column gap-4">
        <section class="card card-body flex-grow-0">
            <h2 class="h6 mb-2">สินค้าใกล้หมด</h2>
            <?php if (count($lowStock) === 0): ?>
                <p class="text-secondary mb-0">สต็อกพอทุกรายการ</p>
            <?php endif; ?>
            <ul class="rows">
                <?php foreach ($lowStock as $product): ?>
                    <li>
                        <img src="assets/products/<?= e($product->image) ?>.svg" alt="" width="40" height="40">
                        <span class="flex-grow-1 text-break"><?= e($product->name) ?><small class="d-block text-danger">เหลือ <?= $product->stock() ?></small></span>
                        <a href="product_stock.php?id=<?= $product->id ?>">รับเข้า</a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="stock-total">
                สินค้า <?= count($products) ?> รายการ มูลค่าสต็อก <strong><?= money($stockValue) ?></strong> บาท
            </p>
        </section>

        <section class="card card-body flex-grow-1">
            <h2 class="h6 mb-2">ขายดีใน 7 วัน</h2>
            <?php if (count($report['products']) === 0): ?>
                <p class="text-secondary mb-0">ยังไม่มียอดขาย</p>
            <?php endif; ?>
            <ol class="rows">
                <?php foreach ($report['products'] as $index => $row): ?>
                    <?php if ($index === 5) break; ?>
                    <li>
                        <span class="flex-grow-1 text-break"><?= e($row['product_name']) ?></span>
                        <span class="text-secondary text-nowrap"><?= (int) $row['quantity'] ?> ชิ้น</span>
                        <strong class="amount"><?= money((float) $row['sales']) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
