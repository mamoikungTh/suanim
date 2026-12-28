<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/cart_actions.php';

$keyword = text($_GET['q'] ?? '');
$type = text($_GET['type'] ?? '');
if (!array_key_exists($type, PRODUCT_TYPES)) {
    $type = '';
}
$products = $productRepo->search($keyword, $type);

$pageTitle = 'ขายสินค้า';
$activeMenu = 'sell.php';
require __DIR__ . '/includes/header.php';
?>
<h1 class="visually-hidden">ขายสินค้า</h1>
<div class="row g-4">
    <section class="col-lg-8 pb-5 pb-lg-0" aria-label="เลือกสินค้า">
        <?php require __DIR__ . '/includes/search_form.php'; ?>

        <form method="post" class="row row-cols-2 row-cols-sm-3 row-cols-xl-4 g-3">
            <input type="hidden" name="action" value="add">
            <?php foreach ($products as $product): ?>
                <?php $inCart = $cart->quantity($product->id); ?>
                <div class="col">
                    <button class="product <?= $product->type() ?>" id="p<?= $product->id ?>" name="id" value="<?= $product->id ?>"<?= $inCart >= $product->stock() ? ' disabled' : '' ?>>
                        <span class="product-art">
                            <img src="assets/products/<?= e($product->image) ?>.svg" alt="" width="88" height="88">
                            <?php if ($inCart > 0): ?>
                                <span class="in-cart"><span class="visually-hidden">ในตะกร้า</span> <?= $inCart ?></span>
                            <?php endif; ?>
                            <span class="price-tag"><?= str_replace('.00', '', money($product->price())) ?> <small>บาท</small></span>
                        </span>
                        <span class="product-name text-break"><?= e($product->name) ?></span>
                        <span class="product-note">
                            <?php if ($product->stock() === 0): ?>
                                <span class="text-danger">สินค้าหมด</span>
                            <?php else: ?>
                                <span<?= $product->isLowStock() ? ' class="text-danger"' : '' ?>>เหลือ <?= $product->stock() ?></span>
                            <?php endif; ?>
                            <?php if ($product->discountRate() > 0): ?>· ลด <?= $product->discountRate() ?>%<?php endif; ?>
                        </span>
                    </button>
                </div>
            <?php endforeach; ?>
        </form>
    </section>

    <aside class="col-lg-4 d-none d-lg-block" aria-label="ตะกร้า">
        <div class="card card-body cart-panel">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h5 mb-0">ตะกร้า</h2>
                <?php if ($cart->count() > 0): ?>
                    <form method="post">
                        <input type="hidden" name="action" value="clear">
                        <button class="btn btn-link btn-sm link-danger p-0">ล้างตะกร้า</button>
                    </form>
                <?php endif; ?>
            </div>

            <?php if ($cart->count() === 0): ?>
                <p class="empty mb-0">แตะสินค้าเพื่อใส่ตะกร้า</p>
            <?php else: ?>
                <ul class="rows cart-lines">
                    <?php foreach ($quote['lines'] as $line): ?>
                        <?php $product = $line['product']; ?>
                        <li>
                            <span class="flex-grow-1 text-break">
                                <?= e($product->name) ?>
                                <small class="d-block text-secondary"><?= money($product->price()) ?><?php if ($product->discountRate() > 0): ?> ลด <?= $product->discountRate() ?>%<?php endif; ?></small>
                            </span>
                            <form method="post" class="stepper">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="id" value="<?= $product->id ?>">
                                <button name="quantity" value="<?= $line['quantity'] - 1 ?>" aria-label="ลดจำนวน <?= e($product->name) ?>">−</button>
                                <span><?= $line['quantity'] ?></span>
                                <button name="quantity" value="<?= $line['quantity'] + 1 ?>" aria-label="เพิ่มจำนวน <?= e($product->name) ?>"<?= $line['quantity'] >= $product->stock() ? ' disabled' : '' ?>>+</button>
                            </form>
                            <strong class="amount"><?= money($line['net']) ?></strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <dl class="summary">
                    <dt>รวมก่อนลด</dt><dd><?= money($quote['total']) ?></dd>
                    <dt>ส่วนลด</dt><dd>-<?= money($quote['discount']) ?></dd>
                    <dt class="grand">ยอดสุทธิ</dt><dd class="grand"><?= money($quote['net']) ?></dd>
                </dl>
                <a class="btn btn-primary btn-lg" href="cart.php">ชำระเงิน</a>
            <?php endif; ?>
        </div>
    </aside>
</div>

<?php if ($cart->count() > 0): ?>
    <a class="pay-bar d-lg-none" href="cart.php">
        <span>ชำระเงิน (<?= $cart->count() ?> ชิ้น)</span>
        <strong><?= money($quote['net']) ?> บาท</strong>
    </a>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
