<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
    <nav class="nav nav-pills" aria-label="ประเภทสินค้า">
        <a class="nav-link<?= $type === '' ? ' active' : '' ?>" href="?q=<?= urlencode($keyword) ?>">ทั้งหมด</a>
        <?php foreach (PRODUCT_TYPES as $key => $label): ?>
            <a class="nav-link<?= $type === $key ? ' active' : '' ?>" href="?type=<?= $key ?>&amp;q=<?= urlencode($keyword) ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </nav>
    <form method="get" class="d-flex gap-2">
        <input type="hidden" name="type" value="<?= e($type) ?>">
        <input class="form-control" type="search" name="q" value="<?= e($keyword) ?>" placeholder="ชื่อสินค้า" aria-label="ค้นหาชื่อสินค้า">
        <button class="btn btn-outline-secondary">ค้นหา</button>
    </form>
</div>
<?php if (count($products) === 0): ?>
    <p class="card card-body empty">ไม่พบสินค้าที่ค้นหา <a href="?">ดูสินค้าทั้งหมด</a></p>
<?php endif; ?>
