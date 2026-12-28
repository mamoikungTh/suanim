<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$order = $orderService->find((int) text($_GET['id'] ?? ''));
if (!$order) {
    redirect('orders.php', 'ไม่พบบิลนี้', 'error');
}
$items = $orderService->items((int) $order['id']);

$pageTitle = 'บิลที่ ' . $order['id'];
$activeMenu = 'orders.php';
require __DIR__ . '/includes/header.php';
?>
<article class="receipt">
    <img class="d-block mx-auto" src="assets/logo.svg" alt="" width="52" height="52">
    <h1 class="h4 text-center mb-1"><?= e(SHOP_NAME) ?></h1>
    <p class="text-center text-secondary text-break mb-3">
        ใบเสร็จรับเงิน บิลที่ <?= (int) $order['id'] ?><br>
        <?= thaiDate($order['created_at']) ?><br>
        พนักงานขาย <?= e($order['cashier']) ?>
    </p>
    <?php if ($order['status'] === 'cancelled'): ?>
        <p class="stamp">ยกเลิกบิลแล้ว</p>
    <?php endif; ?>
    <ul class="receipt-lines">
        <?php foreach ($items as $item): ?>
            <li>
                <span class="text-break"><?= e($item['product_name']) ?>
                    <small class="d-block text-secondary"><?= (int) $item['quantity'] ?> x <?= money((float) $item['price']) ?><?php if ($item['discount_rate'] > 0): ?> ลด <?= (int) $item['discount_rate'] ?>%<?php endif; ?></small>
                </span>
                <span><?= money((float) $item['net']) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
    <dl class="summary">
        <dt>รวมก่อนลด</dt><dd><?= money((float) $order['total']) ?></dd>
        <dt>ส่วนลด</dt><dd>-<?= money((float) $order['discount']) ?></dd>
        <dt class="grand">ยอดสุทธิ</dt><dd class="grand"><?= money((float) $order['net']) ?></dd>
        <dt>รับ<?= paymentLabel($order['payment']) ?></dt><dd><?= money((float) $order['received']) ?></dd>
        <?php if ($order['payment'] === 'cash'): ?>
            <dt class="fw-semibold">เงินทอน</dt><dd class="fw-semibold"><?= money($order['received'] - $order['net']) ?></dd>
        <?php endif; ?>
    </dl>
    <p class="text-center mb-0">ขอบคุณที่อุดหนุน</p>
</article>
<div class="text-center mt-4 no-print">
    <a class="btn btn-primary" href="sell.php">ขายรายการต่อไป</a>
    <a class="btn btn-outline-secondary" href="orders.php?day=<?= substr($order['created_at'], 0, 10) ?>">บิลในวันเดียวกัน</a>
    <?php if ($order['status'] === 'paid'): ?>
        <a class="btn btn-link link-danger" href="order_cancel.php?id=<?= (int) $order['id'] ?>">ยกเลิกบิล</a>
    <?php endif; ?>
    <p class="text-secondary mt-2 mb-0">กด Ctrl + P เพื่อพิมพ์ใบเสร็จ</p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
