<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$today = date('Y-m-d');
$ranges = [
    'วันนี้' => $today,
    '7 วัน' => date('Y-m-d', time() - 86400 * 6),
    '30 วัน' => date('Y-m-d', time() - 86400 * 29),
];

$from = dayFromUrl('from', $ranges['7 วัน']);
$to = dayFromUrl('to', $today);
if ($from > $to) {
    $swap = $from;
    $from = $to;
    $to = $swap;
}

$report = $orderService->report($from, $to);
$average = $report['bills'] > 0 ? $report['net'] / $report['bills'] : 0;

// รวมยอดแยกตามประเภทจากยอดรายสินค้า
$types = [];
foreach (PRODUCT_TYPES as $key => $label) {
    $types[$key] = ['label' => $label, 'total' => 0, 'net' => 0];
}
foreach ($report['products'] as $row) {
    $types[$row['product_type']]['total'] += $row['total'];
    $types[$row['product_type']]['net'] += $row['sales'];
}

$pageTitle = 'รายงานยอดขาย';
$activeMenu = 'reports.php';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <h1 class="h3 mb-0">รายงานยอดขาย <small class="text-secondary"><?= thaiDate($from) ?><?php if ($from !== $to): ?> ถึง <?= thaiDate($to) ?><?php endif; ?></small></h1>
    <div class="d-flex flex-wrap align-items-center gap-3 no-print">
        <nav class="nav nav-pills" aria-label="ช่วงเวลา">
            <?php foreach ($ranges as $label => $start): ?>
                <a class="nav-link<?= $from === $start && $to === $today ? ' active' : '' ?>" href="?from=<?= $start ?>&amp;to=<?= $today ?>"><?= $label ?></a>
            <?php endforeach; ?>
        </nav>
        <form method="get" class="d-flex flex-wrap align-items-center gap-2">
            <input class="form-control w-auto" type="date" name="from" value="<?= e($from) ?>" aria-label="ตั้งแต่วันที่">
            ถึง
            <input class="form-control w-auto" type="date" name="to" value="<?= e($to) ?>" aria-label="ถึงวันที่">
            <button class="btn btn-outline-secondary">แสดง</button>
        </form>
    </div>
</div>

<?php if ($report['bills'] === 0): ?>
    <p class="card card-body empty">ไม่มียอดขายในช่วงวันที่เลือก</p>
<?php else: ?>
<section class="card card-body figures mb-4" aria-label="ยอดรวม">
    <p class="big-number"><?= money($report['net']) ?> <small>บาท</small></p>
    <dl>
        <div><dt>จำนวนบิล</dt><dd><?= number_format($report['bills']) ?></dd></div>
        <div><dt>เฉลี่ยต่อบิล</dt><dd><?= money($average) ?></dd></div>
        <div><dt>ส่วนลดที่ให้ลูกค้า</dt><dd><?= money($report['discount']) ?></dd></div>
    </dl>
</section>

<div class="row g-4">
    <div class="col-lg-7">
        <section class="card card-body">
            <h2 class="h5">สินค้าขายดี</h2>
            <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>สินค้า</th><th class="text-end">จำนวน</th><th class="w-25"><span class="visually-hidden">กราฟ</span></th><th class="text-end">ยอดขาย</th></tr></thead>
                <tbody>
                <?php foreach ($report['products'] as $row): ?>
                    <tr>
                        <td class="text-break"><?= e($row['product_name']) ?></td>
                        <td class="text-end"><?= number_format((float) $row['quantity']) ?></td>
                        <td><div class="bar" style="width: <?= $row['sales'] > 0 ? number_format($row['sales'] / $report['products'][0]['sales'] * 100, 1, '.', '') : 0 ?>%"></div></td>
                        <td class="text-end"><?= money((float) $row['sales']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </section>
    </div>

    <div class="col-lg-5 d-flex flex-column gap-4">
        <section class="card card-body flex-grow-0">
            <h2 class="h5">แยกตามประเภท</h2>
            <table class="table align-middle mb-0">
                <thead><tr><th>ประเภท</th><th class="text-end">ก่อนลด</th><th class="text-end">ส่วนลด</th><th class="text-end">สุทธิ</th></tr></thead>
                <tbody>
                <?php foreach ($types as $row): ?>
                    <tr>
                        <td><?= $row['label'] ?></td>
                        <td class="text-end"><?= money($row['total']) ?></td>
                        <td class="text-end"><?= money($row['total'] - $row['net']) ?></td>
                        <td class="text-end"><?= money($row['net']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <section class="card card-body flex-grow-0">
            <h2 class="h5">รายวัน</h2>
            <table class="table align-middle mb-0">
                <thead><tr><th>วันที่</th><th class="text-end">บิล</th><th class="text-end">สุทธิ</th></tr></thead>
                <tbody>
                <?php foreach ($report['days'] as $day => $row): ?>
                    <tr>
                        <td><a href="orders.php?day=<?= $day ?>"><?= thaiDate($day) ?></a></td>
                        <td class="text-end"><?= (int) $row['bills'] ?></td>
                        <td class="text-end"><?= money((float) $row['net']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
