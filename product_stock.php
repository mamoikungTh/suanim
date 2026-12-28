<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$product = $productRepo->find((int) text($_GET['id'] ?? ''));
if (!$product) {
    redirect('products.php', 'ไม่พบสินค้านี้', 'error');
}

$error = '';
$direction = 'in';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $direction = text($_POST['direction'] ?? '');
    $quantity = filter_var($_POST['quantity'] ?? '', FILTER_VALIDATE_INT);

    if ($quantity === false || !in_array($direction, ['in', 'out'])) {
        $error = 'กรุณาเลือกรายการและกรอกจำนวนเป็นจำนวนเต็ม';
    } else {
        try {
            if ($direction === 'in') {
                $productRepo->increaseStock($product, $quantity, 'รับเข้า');
            } else {
                $productRepo->decreaseStock($product, $quantity, 'ตัดออก (เสียหรือหมดอายุ)');
            }
            redirect('products.php', "ปรับสต็อก {$product->name} แล้ว คงเหลือ {$product->stock()}");
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = 'บันทึกไม่สำเร็จ กรุณาลองใหม่อีกครั้ง';
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }
    }
}

$pageTitle = 'ปรับสต็อก';
$activeMenu = 'products.php';
require __DIR__ . '/includes/header.php';
?>
<div class="narrow">
    <h1 class="h3 mb-3">ปรับสต็อก</h1>

    <?php if ($error !== ''): ?>
        <p class="alert alert-danger" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post" class="card card-body gap-3">
        <div class="d-flex align-items-center gap-3">
            <img class="thumb <?= $product->type() ?>" src="assets/products/<?= e($product->image) ?>.svg" alt="" width="64" height="64">
            <p class="mb-0 text-break"><strong><?= e($product->name) ?></strong><br>คงเหลือ <?= number_format($product->stock()) ?></p>
        </div>
        <fieldset>
            <legend class="fs-6 fw-semibold">รายการ</legend>
            <label class="form-check"><input class="form-check-input" type="radio" name="direction" value="in"<?= $direction !== 'out' ? ' checked' : '' ?>> รับสินค้าเข้า</label>
            <label class="form-check"><input class="form-check-input" type="radio" name="direction" value="out"<?= $direction === 'out' ? ' checked' : '' ?>> ตัดออก (เสียหรือหมดอายุ)</label>
        </fieldset>
        <label class="fw-semibold">จำนวน
            <input class="form-control" type="number" name="quantity" min="1" max="<?= MAX_STOCK ?>" step="1" required>
        </label>
        <div class="d-flex gap-2">
            <button class="btn btn-primary">บันทึก</button>
            <a class="btn btn-outline-secondary" href="products.php">ยกเลิก</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
