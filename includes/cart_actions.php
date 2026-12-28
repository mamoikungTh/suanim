<?php
declare(strict_types=1);

// คำสั่งตะกร้าที่หน้าขายและหน้าชำระเงินใช้ร่วมกัน ทำเสร็จแล้วกลับไปหน้าเดิมพร้อมตัวกรองเดิม
$back = '?' . ($_SERVER['QUERY_STRING'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = text($_POST['action'] ?? '');
    $id = (int) text($_POST['id'] ?? '');

    switch ($action) {
        case 'add':
        case 'update':
            $product = $productRepo->find($id);
            $quantity = filter_var($_POST['quantity'] ?? '', FILTER_VALIDATE_INT);
            if ($action === 'add') {
                $quantity = $cart->quantity($id) + 1;
            }

            if (!$product) {
                redirect($back, 'ไม่พบสินค้านี้ในระบบ', 'error');
            }
            if ($quantity === false || $quantity < 0) {
                redirect($back, 'จำนวนต้องเป็นจำนวนเต็มตั้งแต่ 0 ขึ้นไป', 'error');
            }
            if ($quantity > $product->stock()) {
                $cart->set($id, $product->stock());
                redirect($back, "{$product->name} เหลือ {$product->stock()} จึงปรับจำนวนในตะกร้าให้แล้ว", 'error');
            }
            $cart->set($id, $quantity);
            redirect("$back#p$id"); // เลื่อนจอกลับมาที่สินค้าเดิม

        case 'clear':
            $cart->clear();
            redirect($back);
    }
}

// สินค้าที่ถูกลบระหว่างอยู่ในตะกร้า ให้นำออกและแจ้งก่อน ยังไม่ทำคำสั่งอื่นต่อ
foreach ($cart->items() as $id => $quantity) {
    if (!$productRepo->find($id)) {
        $cart->remove($id);
        redirect($back, 'มีสินค้าถูกลบออกจากระบบ จึงนำออกจากตะกร้าให้แล้ว กรุณาตรวจยอดอีกครั้ง', 'error');
    }
}

$quote = $orderService->quote($cart->items());
