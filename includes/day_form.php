<form method="get" class="d-flex flex-wrap align-items-center gap-2 no-print">
    <input class="form-control w-auto" type="date" name="day" value="<?= e($day) ?>" aria-label="เลือกวันที่">
    <button class="btn btn-outline-secondary">แสดง</button>
    <?php if ($day !== date('Y-m-d')): ?>
        <a class="ms-2" href="?">วันนี้</a>
    <?php endif; ?>
</form>
