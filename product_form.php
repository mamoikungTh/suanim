<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

use App\Models\Product;

// มี ?id= คือแก้ไข ไม่มีคือเพิ่มใหม่
$id = (int) text($_GET['id'] ?? '');
$isEdit = isset($_GET['id']);
$form = ['name' => '', 'type' => 'fruit', 'price' => '', 'stock' => '0', 'image' => 'box'];
$errors = [];

if ($isEdit) {
    $current = $productRepo->find($id);
    if (!$current) {
        redirect('products.php', 'ไม่พบสินค้านี้', 'error');
    }
    $form = [
        'name' => $current->name,
        'type' => $current->type(),
        'price' => (string) $current->price(),
        'stock' => (string) $current->stock(),
        'image' => $current->image,
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['name'] = text($_POST['name'] ?? '');
    $form['type'] = text($_POST['type'] ?? '');
    $form['price'] = text($_POST['price'] ?? '');
    $form['image'] = text($_POST['image'] ?? '');
    if (!$isEdit) {
        $form['stock'] = text($_POST['stock'] ?? '');
    }

    $price = filter_var($form['price'], FILTER_VALIDATE_FLOAT);
    $stock = filter_var($form['stock'], FILTER_VALIDATE_INT);

    if ($form['name'] === '' || strlen($form['name']) > MAX_NAME) {
        $errors[] = 'กรุณากรอกชื่อสินค้า ไม่เกิน 50 ตัวอักษร';
    }
    if (!array_key_exists($form['type'], PRODUCT_TYPES)) {
        $errors[] = 'กรุณาเลือกประเภทสินค้า';
    }
    if ($price === false || $price < 0 || $price > MAX_PRICE) {
        $errors[] = 'ราคาต้องเป็นตัวเลข 0 ถึง ' . number_format(MAX_PRICE);
    }
    if ($stock === false || $stock < 0 || $stock > MAX_STOCK) {
        $errors[] = 'จำนวนต้องเป็นจำนวนเต็ม 0 ถึง ' . number_format(MAX_STOCK);
    }
    if (!array_key_exists($form['image'], PRODUCT_IMAGES)) {
        $errors[] = 'กรุณาเลือกรูปสินค้า';
    }

    if (count($errors) === 0) {
        $product = Product::make($form['type'], $id, $form['name'], $price, $stock, $form['image']);
        if ($isEdit) {
            $productRepo->update($product);
            redirect('products.php', "บันทึก {$product->name} แล้ว");
        }
        $productRepo->create($product);
        redirect('products.php', "เพิ่ม {$product->name} แล้ว");
    }
}

$pageTitle = $isEdit ? 'แก้ไขสินค้า' : 'เพิ่มสินค้า';
$activeMenu = 'products.php';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <h1 class="h3 mb-0"><?= $pageTitle ?></h1>
</div>

<?php if (count($errors) > 0): ?>
    <div class="alert alert-danger" role="alert"><?= implode('<br>', $errors) ?></div>
<?php endif; ?>

<form method="post" class="card card-body">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-6 d-grid gap-3 align-content-start">
            <label class="fw-semibold">ชื่อสินค้า
                <input class="form-control" type="text" name="name" value="<?= e($form['name']) ?>" maxlength="50" required>
            </label>
            <label class="fw-semibold">ประเภท
                <select class="form-select" name="type">
                    <?php foreach (PRODUCT_TYPES as $key => $label): ?>
                        <option value="<?= $key ?>"<?= $key === $form['type'] ? ' selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="text-secondary fw-normal">ส่วนลดตามประเภท:
                    <?php foreach (PRODUCT_TYPES as $key => $label): ?>
                        <?php $rate = Product::make($key, 0, '', 0, 0, '')->discountRate(); ?>
                        <?php if ($rate > 0): ?><?= "$label $rate%" ?><?php endif; ?>
                    <?php endforeach; ?>
                </small>
            </label>
            <label class="fw-semibold">ราคา (บาท)
                <input class="form-control" type="number" name="price" value="<?= e($form['price']) ?>" min="0" max="<?= MAX_PRICE ?>" step="0.01" required>
            </label>
            <?php if ($isEdit): ?>
                <p class="text-secondary mb-0">คงเหลือ <?= e($form['stock']) ?> · <a href="product_stock.php?id=<?= $id ?>">ปรับสต็อก</a></p>
            <?php else: ?>
                <label class="fw-semibold">จำนวนเริ่มต้น
                    <input class="form-control" type="number" name="stock" value="<?= e($form['stock']) ?>" min="0" max="<?= MAX_STOCK ?>" step="1" required>
                </label>
            <?php endif; ?>
        </div>
        <fieldset class="col-lg-6">
            <legend class="fs-6 fw-semibold">รูปสินค้า</legend>
            <div class="pictures">
                <?php foreach (PRODUCT_IMAGES as $key => $label): ?>
                    <div>
                        <input class="btn-check" type="radio" name="image" id="image-<?= $key ?>" value="<?= $key ?>"<?= $key === $form['image'] ? ' checked' : '' ?>>
                        <label class="picture" for="image-<?= $key ?>"><img src="assets/products/<?= $key ?>.svg" alt="" width="56" height="56"><?= $label ?></label>
                    </div>
                <?php endforeach; ?>
            </div>
        </fieldset>
    </div>
    <div class="d-flex gap-2 mt-4">
        <button class="btn btn-primary">บันทึก</button>
        <a class="btn btn-outline-secondary" href="products.php">ยกเลิก</a>
    </div>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
