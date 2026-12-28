<?php
$menus = [
    'index.php' => 'ภาพรวม',
    'sell.php' => 'ขายสินค้า',
    'products.php' => 'สินค้า',
    'orders.php' => 'บิลขาย',
    'reports.php' => 'รายงาน',
    'logs.php' => 'ประวัติ',
];
$message = $_SESSION['message'] ?? null;
unset($_SESSION['message']);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e(SHOP_NAME) ?></title>
    <link rel="icon" href="assets/logo.svg">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai+Looped:wght@400;600&amp;family=Mitr:wght@500&amp;display=swap">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <div class="container-xxl px-3 px-lg-4 d-flex flex-wrap align-items-center column-gap-4">
        <a class="brand" href="index.php"><img src="assets/logo.svg" alt="" width="36" height="36"><?= e(SHOP_NAME) ?></a>
        <nav class="menu" aria-label="เมนูหลัก">
            <?php foreach ($menus as $file => $label): ?>
                <a href="<?= $file ?>"<?= $file === $activeMenu ? ' class="active" aria-current="page"' : '' ?>><?= $label ?></a>
            <?php endforeach; ?>
        </nav>
        <a class="cart-link" href="cart.php">ตะกร้า <b><?= $cart->count() ?></b></a>
    </div>
</header>
<main class="container-xxl px-3 px-lg-4 py-4">
<?php if ($message): ?>
    <p class="alert text-break alert-<?= $message['type'] === 'error' ? 'danger' : 'success' ?>" role="status"><?= e($message['text']) ?></p>
<?php endif; ?>
