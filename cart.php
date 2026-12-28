<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/cart_actions.php';

$error = '';
$cashier = text($_COOKIE['cashier'] ?? '');
$payment = 'cash';
$receivedText = '';

if (text($_POST['action'] ?? '') === 'checkout') {
    $cashier = text($_POST['cashier'] ?? '');
    $payment = text($_POST['payment'] ?? '');
    $receivedText = text($_POST['received'] ?? '');
    $received = $receivedText === '' ? 0.0 : filter_var($receivedText, FILTER_VALIDATE_FLOAT);

    if ($cashier === '' || strlen($cashier) > MAX_NAME) {
        $error = 'กรุณากรอกชื่อพนักงานขาย ไม่เกิน 50 ตัวอักษร';
    } else if (!in_array($payment, ['cash', 'transfer'])) {
        $error = 'กรุณาเลือกวิธีชำระเงิน';
        $payment = 'cash';
    } else if ($received === false || $received < 0 || $received > 1000000000) {
        $error = 'จำนวนเงินที่รับมาไม่ถูกต้อง';
    } else {
        try {
            $orderId = $orderService->checkout($cart->items(), $cashier, $payment, $received);
            $cart->clear();
            // จำชื่อพนักงานไว้ 30 วัน ครั้งหน้าไม่ต้องพิมพ์ใหม่
            setcookie('cashier', $cashier, time() + (86400 * 30), '/');
            redirect("order.php?id=$orderId", 'บันทึกการขายเรียบร้อย');
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = 'บันทึกการขายไม่สำเร็จ กรุณาลองใหม่อีกครั้ง';
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }
    }
}

$pageTitle = 'ชำระเงิน';
$activeMenu = 'sell.php';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <h1 class="h3 mb-0">ชำระเงิน</h1>
    <a class="btn btn-outline-secondary" href="sell.php">เลือกสินค้าเพิ่ม</a>
</div>

<?php if ($error !== ''): ?>
    <p class="alert alert-danger text-break" role="alert"><?= e($error) ?></p>
<?php endif; ?>

<?php if ($cart->count() === 0): ?>
    <p class="card card-body empty">ยังไม่มีสินค้าในตะกร้า</p>
<?php else: ?>
<div class="row g-4">
    <div class="col-lg-7">
        <section class="card card-body" aria-label="รายการสินค้า">
            <ul class="rows">
                <?php foreach ($quote['lines'] as $line): ?>
                    <?php $product = $line['product']; ?>
                    <li class="flex-wrap">
                        <img src="assets/products/<?= e($product->image) ?>.svg" alt="" width="44" height="44">
                        <span class="flex-grow-1 text-break">
                            <?= e($product->name) ?>
                            <small class="d-block text-secondary"><?= money($product->price()) ?><?php if ($product->discountRate() > 0): ?> ลด <?= $product->discountRate() ?>%<?php endif; ?></small>
                            <?php if ($line['quantity'] > $product->stock()): ?>
                                <small class="d-block text-danger">เหลือเพียง <?= $product->stock() ?></small>
                            <?php endif; ?>
                        </span>
                        <form method="post" class="d-flex gap-1">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id" value="<?= $product->id ?>">
                            <input class="form-control form-control-sm qty" type="number" name="quantity" value="<?= $line['quantity'] ?>" min="0" max="<?= $product->stock() ?>" required aria-label="จำนวน <?= e($product->name) ?>">
                            <button class="btn btn-sm btn-outline-secondary">ปรับ</button>
                        </form>
                        <strong class="amount ms-auto"><?= money($line['net']) ?></strong>
                        <form method="post">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id" value="<?= $product->id ?>">
                            <button class="btn btn-link btn-sm link-danger p-0" name="quantity" value="0" aria-label="ลบ <?= e($product->name) ?>">ลบ</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
            <dl class="summary mb-0">
                <dt>รวมก่อนลด</dt><dd><?= money($quote['total']) ?></dd>
                <dt>ส่วนลด</dt><dd>-<?= money($quote['discount']) ?></dd>
            </dl>
        </section>
    </div>

    <div class="col-lg-5">
        <form method="post" class="card card-body gap-3">
            <input type="hidden" name="action" value="checkout">
            <p class="amount-due"><span class="d-block">ยอดที่ต้องชำระ</span><strong><?= money($quote['net']) ?></strong> บาท</p>
            <label class="fw-semibold">พนักงานขาย
                <input class="form-control" type="text" name="cashier" value="<?= e($cashier) ?>" maxlength="50" required>
            </label>
            <fieldset>
                <legend class="fs-6 fw-semibold">วิธีชำระเงิน</legend>
                <label class="form-check form-check-inline"><input class="form-check-input" type="radio" name="payment" value="cash"<?= $payment === 'cash' ? ' checked' : '' ?>> เงินสด</label>
                <label class="form-check form-check-inline"><input class="form-check-input" type="radio" name="payment" value="transfer"<?= $payment === 'transfer' ? ' checked' : '' ?>> โอนเงิน</label>
            </fieldset>
            <label class="fw-semibold">รับเงินมา (บาท)
                <input class="form-control" type="number" name="received" value="<?= e($receivedText) ?>" min="0" step="0.01">
                <small class="text-secondary fw-normal">กรอกเมื่อรับเงินสด ระบบจะคิดเงินทอนให้</small>
            </label>
            <button class="btn btn-primary btn-lg">ยืนยันการขาย</button>
        </form>
    </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
