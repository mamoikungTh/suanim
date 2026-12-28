<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$day = dayFromUrl('day', date('Y-m-d'));
$daily = $orderService->daily($day);

$pageTitle = 'บิลขาย';
$activeMenu = 'orders.php';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <h1 class="h3 mb-0">บิลขาย <small class="text-secondary"><?= thaiDate($day) ?></small></h1>
    <?php require __DIR__ . '/includes/day_form.php'; ?>
</div>

<?php if (count($daily['orders']) === 0): ?>
    <p class="card card-body empty">ไม่มีบิลขายในวันที่เลือก</p>
<?php else: ?>
<section class="card card-body">
    <div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead>
            <tr><th>เลขที่บิล</th><th>เวลา</th><th class="d-none d-md-table-cell">พนักงานขาย</th><th>ชำระโดย</th><th class="text-end d-none d-md-table-cell">รวม</th><th class="text-end d-none d-md-table-cell">ส่วนลด</th><th class="text-end">สุทธิ</th></tr>
        </thead>
        <tbody>
        <?php foreach ($daily['orders'] as $order): ?>
            <tr<?= $order['status'] === 'cancelled' ? ' class="cancelled"' : '' ?>>
                <td>
                    <a href="order.php?id=<?= (int) $order['id'] ?>">บิลที่ <?= (int) $order['id'] ?></a>
                    <?php if ($order['status'] === 'cancelled'): ?><span class="badge text-bg-danger">ยกเลิก</span><?php endif; ?>
                </td>
                <td><?= substr($order['created_at'], 11, 5) ?> น.</td>
                <td class="d-none d-md-table-cell text-break"><?= e($order['cashier']) ?></td>
                <td><?= paymentLabel($order['payment']) ?></td>
                <td class="text-end d-none d-md-table-cell"><?= money((float) $order['total']) ?></td>
                <td class="text-end d-none d-md-table-cell"><?= money((float) $order['discount']) ?></td>
                <td class="text-end"><?= money((float) $order['net']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="3">รวม <?= $daily['bills'] ?> บิล<?= $daily['bills'] < count($daily['orders']) ? ' (ไม่นับบิลที่ยกเลิก)' : '' ?></th>
                <th class="d-none d-md-table-cell"></th>
                <th class="text-end d-none d-md-table-cell"><?= money($daily['total']) ?></th>
                <th class="text-end d-none d-md-table-cell"><?= money($daily['discount']) ?></th>
                <th class="text-end"><?= money($daily['net']) ?></th>
            </tr>
        </tfoot>
    </table>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
