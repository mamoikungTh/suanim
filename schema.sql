-- ฐานข้อมูลโครงงาน "สวนอิ่ม" ระบบขายหน้าร้านและจัดการสต็อก
-- วิธีใช้: phpMyAdmin > Import > เลือกไฟล์นี้ (รันซ้ำได้ ข้อมูลเดิมไม่หาย)
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS suanim
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE suanim;

-- สินค้า
CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  type ENUM('fruit','food','drink','other') NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  stock INT NOT NULL DEFAULT 0,
  image VARCHAR(30) NOT NULL DEFAULT 'box'
) ENGINE=InnoDB;

-- หัวบิล 1 แถว = 1 ใบ
CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cashier VARCHAR(150) NOT NULL,
  payment ENUM('cash','transfer') NOT NULL,
  total DECIMAL(15,2) NOT NULL,
  discount DECIMAL(15,2) NOT NULL,
  net DECIMAL(15,2) NOT NULL,
  received DECIMAL(15,2) NOT NULL,
  status ENUM('paid','cancelled') NOT NULL DEFAULT 'paid',
  created_at DATETIME NOT NULL
) ENGINE=InnoDB;

-- รายการในบิล เก็บชื่อ ประเภท และราคา ณ วันที่ขาย แก้ไขสินค้าภายหลังบิลเก่าจึงไม่เปลี่ยน
-- ถ้าสินค้าถูกลบ product_id จะกลายเป็น NULL แต่บิลยังอยู่ครบ
CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NULL,
  product_name VARCHAR(150) NOT NULL,
  product_type ENUM('fruit','food','drink','other') NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  quantity INT NOT NULL,
  discount_rate INT NOT NULL,
  net DECIMAL(15,2) NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id),
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ประวัติการทำงาน
CREATE TABLE IF NOT EXISTS activity_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  message VARCHAR(500) NOT NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB;

-- ข้อมูลตัวอย่าง (IGNORE = ข้ามแถวที่มีอยู่แล้ว)
INSERT IGNORE INTO products (id, name, type, price, stock, image) VALUES
(1, 'มะม่วงน้ำดอกไม้ (กก.)', 'fruit', 80, 35, 'mango'),
(2, 'ส้มสายน้ำผึ้ง (กก.)', 'fruit', 65, 40, 'orange'),
(3, 'กล้วยหอม (หวี)', 'fruit', 45, 4, 'banana'),
(4, 'ส้มตำไทย', 'food', 50, 30, 'somtam'),
(5, 'ไก่ย่าง', 'food', 100, 18, 'chicken'),
(6, 'ข้าวเหนียว', 'food', 10, 60, 'rice'),
(7, 'น้ำเปล่า 600 มล.', 'drink', 10, 120, 'water'),
(8, 'ชาไทยเย็น', 'drink', 40, 25, 'tea'),
(9, 'กาแฟเย็น', 'drink', 45, 3, 'coffee'),
(10, 'ถุงผ้าลดโลกร้อน', 'other', 59, 15, 'bag');

INSERT IGNORE INTO orders (id, cashier, payment, total, discount, net, received, created_at) VALUES
(1, 'พนักงานตัวอย่าง', 'cash', 250, 26, 224, 300, TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '10:20:00')),
(2, 'พนักงานตัวอย่าง', 'transfer', 200, 14, 186, 186, TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '12:45:00')),
(3, 'พนักงานตัวอย่าง', 'cash', 90, 13.5, 76.5, 100, TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '17:10:00')),
(4, 'พนักงานตัวอย่าง', 'cash', 120, 7, 113, 200, TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '11:05:00')),
(5, 'พนักงานตัวอย่าง', 'cash', 370, 41, 329, 500, TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '12:30:00')),
(6, 'พนักงานตัวอย่าง', 'transfer', 165, 20.25, 144.75, 144.75, TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '10:50:00')),
(7, 'พนักงานตัวอย่าง', 'cash', 140, 15, 125, 200, TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '12:15:00')),
(8, 'พนักงานตัวอย่าง', 'cash', 80, 4, 76, 100, TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '18:20:00')),
(9, 'พนักงานตัวอย่าง', 'cash', 280, 30, 250, 300, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '11:40:00')),
(10, 'พนักงานตัวอย่าง', 'transfer', 280, 28, 252, 252, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '12:55:00')),
(11, 'พนักงานตัวอย่าง', 'cash', 85, 12.75, 72.25, 100, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '16:30:00')),
(12, 'พนักงานตัวอย่าง', 'transfer', 183, 3.25, 179.75, 179.75, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '10:10:00')),
(13, 'พนักงานตัวอย่าง', 'cash', 160, 16, 144, 200, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '12:20:00')),
(14, 'พนักงานตัวอย่าง', 'cash', 140, 18.5, 121.5, 200, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '11:15:00')),
(15, 'พนักงานตัวอย่าง', 'cash', 460, 51.5, 408.5, 500, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '12:40:00')),
(16, 'พนักงานตัวอย่าง', 'transfer', 240, 12, 228, 228, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '17:45:00'));

INSERT IGNORE INTO order_items (id, order_id, product_id, product_name, product_type, price, quantity, discount_rate, net) VALUES
(1, 1, 4, 'ส้มตำไทย', 'food', 50, 2, 10, 90),
(2, 1, 5, 'ไก่ย่าง', 'food', 100, 1, 10, 90),
(3, 1, 6, 'ข้าวเหนียว', 'food', 10, 3, 10, 27),
(4, 1, 7, 'น้ำเปล่า 600 มล.', 'drink', 10, 2, 15, 17),
(5, 2, 1, 'มะม่วงน้ำดอกไม้ (กก.)', 'fruit', 80, 2, 5, 152),
(6, 2, 8, 'ชาไทยเย็น', 'drink', 40, 1, 15, 34),
(7, 3, 9, 'กาแฟเย็น', 'drink', 45, 2, 15, 76.5),
(8, 4, 3, 'กล้วยหอม (หวี)', 'fruit', 45, 1, 5, 42.75),
(9, 4, 2, 'ส้มสายน้ำผึ้ง (กก.)', 'fruit', 65, 1, 5, 61.75),
(10, 4, 7, 'น้ำเปล่า 600 มล.', 'drink', 10, 1, 15, 8.5),
(11, 5, 5, 'ไก่ย่าง', 'food', 100, 2, 10, 180),
(12, 5, 4, 'ส้มตำไทย', 'food', 50, 1, 10, 45),
(13, 5, 6, 'ข้าวเหนียว', 'food', 10, 4, 10, 36),
(14, 5, 8, 'ชาไทยเย็น', 'drink', 40, 2, 15, 68),
(15, 6, 8, 'ชาไทยเย็น', 'drink', 40, 3, 15, 102),
(16, 6, 3, 'กล้วยหอม (หวี)', 'fruit', 45, 1, 5, 42.75),
(17, 7, 4, 'ส้มตำไทย', 'food', 50, 2, 10, 90),
(18, 7, 6, 'ข้าวเหนียว', 'food', 10, 2, 10, 18),
(19, 7, 7, 'น้ำเปล่า 600 มล.', 'drink', 10, 2, 15, 17),
(20, 8, 1, 'มะม่วงน้ำดอกไม้ (กก.)', 'fruit', 80, 1, 5, 76),
(21, 9, 5, 'ไก่ย่าง', 'food', 100, 2, 10, 180),
(22, 9, 6, 'ข้าวเหนียว', 'food', 10, 4, 10, 36),
(23, 9, 7, 'น้ำเปล่า 600 มล.', 'drink', 10, 4, 15, 34),
(24, 10, 4, 'ส้มตำไทย', 'food', 50, 3, 10, 135),
(25, 10, 5, 'ไก่ย่าง', 'food', 100, 1, 10, 90),
(26, 10, 6, 'ข้าวเหนียว', 'food', 10, 3, 10, 27),
(27, 11, 9, 'กาแฟเย็น', 'drink', 45, 1, 15, 38.25),
(28, 11, 8, 'ชาไทยเย็น', 'drink', 40, 1, 15, 34),
(29, 12, 10, 'ถุงผ้าลดโลกร้อน', 'other', 59, 2, 0, 118),
(30, 12, 2, 'ส้มสายน้ำผึ้ง (กก.)', 'fruit', 65, 1, 5, 61.75),
(31, 13, 4, 'ส้มตำไทย', 'food', 50, 1, 10, 45),
(32, 13, 5, 'ไก่ย่าง', 'food', 100, 1, 10, 90),
(33, 13, 6, 'ข้าวเหนียว', 'food', 10, 1, 10, 9),
(34, 14, 9, 'กาแฟเย็น', 'drink', 45, 2, 15, 76.5),
(35, 14, 4, 'ส้มตำไทย', 'food', 50, 1, 10, 45),
(36, 15, 5, 'ไก่ย่าง', 'food', 100, 3, 10, 270),
(37, 15, 6, 'ข้าวเหนียว', 'food', 10, 5, 10, 45),
(38, 15, 7, 'น้ำเปล่า 600 มล.', 'drink', 10, 3, 15, 25.5),
(39, 15, 8, 'ชาไทยเย็น', 'drink', 40, 2, 15, 68),
(40, 16, 1, 'มะม่วงน้ำดอกไม้ (กก.)', 'fruit', 80, 3, 5, 228);
