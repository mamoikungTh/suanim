<?php
declare(strict_types=1);

// ทุกหน้าเรียกไฟล์นี้เป็นบรรทัดแรก: ตั้งค่าระบบ โหลดคลาส และสร้าง object ที่ใช้ร่วมกัน
use App\Models\Cart;
use App\Models\DatabaseLogger;
use App\Models\OrderService;
use App\Models\PriceCalculator;
use App\Models\ProductRepository;

define('SHOP_NAME', 'สวนอิ่ม');
define('LOW_STOCK', 5);
define('MAX_STOCK', 100000);
define('MAX_PRICE', 1000000);
define('MAX_NAME', 150); // หน่วยของ strlen คือไบต์ ภาษาไทย 1 ตัว = 3 ไบต์ จึงได้ประมาณ 50 ตัว
define('PRODUCT_TYPES', [
    'fruit' => 'ผลไม้',
    'food' => 'อาหาร',
    'drink' => 'เครื่องดื่ม',
    'other' => 'อื่น ๆ',
]);
// ชื่อไฟล์รูปใน assets/products => ชื่อที่แสดงให้เลือก
define('PRODUCT_IMAGES', [
    'mango' => 'มะม่วง',
    'orange' => 'ส้ม',
    'banana' => 'กล้วย',
    'somtam' => 'ส้มตำ',
    'chicken' => 'ไก่',
    'rice' => 'ข้าวเหนียว',
    'bowl' => 'อาหารจานชาม',
    'water' => 'น้ำดื่ม',
    'tea' => 'ชาเย็น',
    'coffee' => 'กาแฟ',
    'bag' => 'ถุงผ้า',
    'box' => 'กล่อง',
]);

date_default_timezone_set('Asia/Bangkok');
session_start();

require __DIR__ . '/../config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../classes/Product.php';
require_once __DIR__ . '/../classes/Logger.php';
require_once __DIR__ . '/../classes/ProductRepository.php';
require_once __DIR__ . '/../classes/PriceCalculator.php';
require_once __DIR__ . '/../classes/OrderService.php';
require_once __DIR__ . '/../classes/Cart.php';

$logger = new DatabaseLogger($pdo);
$productRepo = new ProductRepository($pdo, $logger);
$orderService = new OrderService($pdo, $productRepo, new PriceCalculator(), $logger);
$cart = new Cart();
