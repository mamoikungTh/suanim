<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$order = $orderService->find((int) text($_GET['id'] ?? ''));
if (!$order || $order['status'] === 'cancelled') {
    redirect('orders.php', 'ไม่พบบิลนี้ หรือบิลถูกยกเลิกไปแล้ว', 'error');
}

$error = '';
$reason = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reason = text($_POST['reason'] ?? '');

    if ($reason === '' || strlen($reason) > 300) {
        $error = 'กรุณากรอกเหตุผล ไม่เกิน 100 ตัวอักษร';
    } else {
        try {
            $orderService->cancel((int) $order['id'], $reason);
            redirect("order.php?id={$order['id']}", 'ยกเลิกบิลและคืนสต็อกแล้ว');
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = 'ยกเลิกบิลไม่สำเร็จ กรุณาลองใหม่อีกครั้ง';
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }
    }
}

$pageTitle = 'ยกเลิกบิลที่ ' . $order['id'];
$activeMenu = 'orders.php';
require __DIR__ . '/includes/header.php';
?>
<div class="narrow">
    <h1 class="h3 mb-3"><?= $pageTitle ?></h1>

    <?php if ($error !== ''): ?>
        <p class="alert alert-danger" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post" class="card card-body gap-3">
        <p class="mb-0">
            <?= thaiDate($order['created_at']) ?> ยอดสุทธิ <strong><?= money((float) $order['net']) ?></strong> บาท<br>
            ระบบจะคืนสินค้าทุกชิ้นในบิลเข้าสต็อก และไม่นับบิลนี้ในยอดขาย
        </p>
        <label class="fw-semibold">เหตุผลที่ยกเลิก
            <textarea class="form-control" name="reason" rows="3" maxlength="100" required placeholder="เช่น คิดรายการผิด"><?= e($reason) ?></textarea>
        </label>
        <div class="d-flex gap-2">
            <button class="btn btn-danger">ยืนยันยกเลิกบิล</button>
            <a class="btn btn-outline-secondary" href="order.php?id=<?= (int) $order['id'] ?>">กลับไปที่บิล</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
