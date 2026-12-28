<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$day = dayFromUrl('day', date('Y-m-d'));
$logs = $logger->byDay($day);

$pageTitle = 'ประวัติการทำงาน';
$activeMenu = 'logs.php';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <h1 class="h3 mb-0">ประวัติการทำงาน <small class="text-secondary"><?= thaiDate($day) ?></small></h1>
    <?php require __DIR__ . '/includes/day_form.php'; ?>
</div>

<?php if (count($logs) === 0): ?>
    <p class="card card-body empty">ไม่มีประวัติในวันที่เลือก</p>
<?php else: ?>
<section class="card card-body">
    <table class="table align-middle mb-0">
        <thead><tr><th>เวลา</th><th class="w-100">รายการ</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $log): ?>
            <tr><td class="pe-4"><?= substr($log['created_at'], 11, 8) ?></td><td class="text-break"><?= e($log['message']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
