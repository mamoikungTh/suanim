# สวนอิ่ม: ระบบขายหน้าร้านและจัดการสต็อก

โครงงานรายวิชา 192-439 พัฒนาด้วย PHP 8, PDO และ MySQL ข้อมูลทั้งหมดเป็น UTF-8 (`utf8mb4`)

**เปิดใช้งานเว็บได้ที่ https://suanim.vercel.app** ไม่ต้องติดตั้งอะไร

## 1. ที่มาและปัญหา

โครงงานนี้จำลองร้านขนาดเล็กชื่อ "สวนอิ่ม" ที่ขายผลไม้ อาหาร และเครื่องดื่ม ร้านลักษณะนี้มักจดยอดขายลงสมุด จึงเกิดปัญหาดังนี้

- สินค้าแต่ละประเภทลดราคาไม่เท่ากัน คิดเลขมือแล้วผิดบ่อย โดยเฉพาะตอนลูกค้าเยอะ
- ไม่รู้ว่าของเหลือเท่าไรจนกว่าจะหมด
- ขายผิดแล้วขีดฆ่าทิ้ง ตรวจย้อนหลังไม่ได้ว่าบิลไหนถูกยกเลิกเพราะอะไร
- เจ้าของร้านต้องนั่งรวมยอดเองทุกสิ้นวัน

## 2. วัตถุประสงค์

1. คิดส่วนลดตามประเภทสินค้าและเงินทอนให้ถูกต้องทุกบิล
2. ให้จำนวนสต็อกตรงกับการขายเสมอ
3. ยกเลิกบิลได้โดยยังตรวจสอบย้อนหลังได้
4. สรุปยอดขายตามช่วงวันที่ให้เจ้าของร้าน
5. นำเรื่องที่เรียนในรายวิชา (PHP พื้นฐาน, Form, Session, OOP, PDO) มาใช้ร่วมกันในระบบเดียว

## 3. ขอบเขต

| ผู้ใช้ | งานที่ทำในระบบ | เมนู |
|---|---|---|
| พนักงานขาย | เลือกสินค้า รับเงิน ออกใบเสร็จ ยกเลิกบิล | ขายสินค้า, บิลขาย |
| เจ้าของร้าน | ดูยอดขาย จัดการสินค้าและสต็อก ตรวจประวัติ | ภาพรวม, สินค้า, รายงาน, ประวัติ |

ส่วนลดเป็นไปตามโจทย์ในสไลด์ Form: ผลไม้ 5% อาหาร 10% เครื่องดื่ม 15% ประเภทอื่นไม่ลด

ไม่รวมในโครงงานนี้: ระบบ Login และแบ่งสิทธิ์ผู้ใช้, การขายออนไลน์, การตัดบัตร, ภาษีมูลค่าเพิ่ม, การอัปโหลดรูปสินค้าเอง

## 4. วิธีเปิดใช้งาน

1. วางโฟลเดอร์โครงงานไว้ใน `C:\xampp\htdocs` เช่น `C:\xampp\htdocs\suanim` ถ้าดาวน์โหลดจาก GitHub ให้กด **Code** > **Download ZIP** แล้วแตกไฟล์ก่อน
2. เปิด XAMPP Control Panel แล้วกด Start ที่ **Apache** และ **MySQL**
3. ครั้งแรกเท่านั้น: เข้า http://localhost/phpmyadmin เลือก Import แล้วเลือกไฟล์ `schema.sql`
4. เปิด http://localhost/suanim/ โดยเปลี่ยน `suanim` เป็นชื่อโฟลเดอร์ที่วางไว้

ต้องต่ออินเทอร์เน็ตเพื่อโหลด Bootstrap และฟอนต์ ถ้าไม่ต่อ ระบบยังทำงานได้แต่หน้าตาจะไม่สวย

บิลตัวอย่างลงวันที่ย้อนหลัง 1 ถึง 6 วันนับจากวันที่ Import ถ้านำเสนอวันหลังแล้วกราฟว่าง ให้ลบฐานข้อมูล `suanim` ใน phpMyAdmin แล้ว Import ใหม่ (บิลที่ขายไว้จะหายทั้งหมด)

### เว็บออนไลน์บน Vercel

- `Dockerfile` รวม Apache, PHP และ MariaDB ไว้ในชุดเดียวเหมือน XAMPP และ Import `schema.sql` ให้ทุกครั้งที่เครื่องเริ่มทำงาน โค้ด PHP เป็นชุดเดียวกับที่ใช้ใน XAMPP
- ข้อมูลบนเว็บนี้เป็นแบบชั่วคราว เมื่อไม่มีคนเปิดเว็บประมาณ 5 นาที หรือเมื่อส่งรุ่นใหม่ขึ้นไป บิลและสินค้าที่เพิ่มไว้จะหาย แล้วเริ่มจากข้อมูลตัวอย่างใหม่
- แก้โค้ดแล้วต้องการส่งรุ่นใหม่ ให้เปิด Command Prompt ในโฟลเดอร์โครงงาน แล้วใช้คำสั่ง `npx vercel deploy --prod --yes --project suanim`

### ลำดับสาธิต

1. **ภาพรวม** ดูยอดขาย 7 วันและสินค้าใกล้หมด
2. **ขายสินค้า** ใส่ส้มตำไทย 1 ไก่ย่าง 2 ชาไทยเย็น 1 ยอดสุทธิต้องเป็น 259.00 บาท
3. กด **ชำระเงิน** ลองใส่เงิน 200 ระบบต้องไม่ยอมขาย แล้วใส่ 300 ต้องได้เงินทอน 41.00 บาท
4. เปิด **สินค้า** สต็อกไก่ย่างต้องลดลง 2 และ **ประวัติ** ต้องมีรายการขาย
5. กลับไปที่ **บิลขาย** เปิดบิลแล้วกด **ยกเลิกบิล** สต็อกต้องกลับมาเท่าเดิม และยอดขายวันนี้ไม่นับบิลนี้
6. **รายงาน** เลือก 7 วัน ดูสินค้าขายดีและยอดแยกประเภท

## 5. การทำงานของระบบ

### การขาย

1. กดสินค้าในหน้าขาย ระบบเก็บ `[รหัสสินค้า => จำนวน]` ไว้ใน session (`classes/Cart.php`)
2. `OrderService::quote()` อ่านราคาล่าสุดจากฐานข้อมูลแล้วคิดยอด ไม่ใช้ราคาที่ส่งมาจากหน้าเว็บ
3. กดยืนยัน `OrderService::checkout()` เปิด transaction แล้วทำสามอย่างนี้
   - เพิ่มหัวบิลในตาราง `orders`
   - ตัดสต็อกด้วย `UPDATE ... WHERE stock >= จำนวนที่ขาย` ถ้าของไม่พอจะไม่มีแถวใดถูกแก้
   - เพิ่มรายการในตาราง `order_items`
4. สำเร็จครบจึง `commit` ถ้าพลาดขั้นใดจะ `rollBack` ทั้งหมด จึงไม่มีบิลที่ไม่ได้ตัดสต็อก หรือสต็อกหายโดยไม่มีบิล

### การคิดเงิน

| สินค้า | ราคา x จำนวน | ส่วนลด | สุทธิ |
|---|---|---|---|
| ส้มตำไทย | 50 x 1 = 50.00 | 10% = 5.00 | 45.00 |
| ไก่ย่าง | 100 x 2 = 200.00 | 10% = 20.00 | 180.00 |
| ชาไทยเย็น | 40 x 1 = 40.00 | 15% = 6.00 | 34.00 |
| **รวม** | **290.00** | **31.00** | **259.00** |

### การยกเลิกบิล

ต้องกรอกเหตุผลก่อนเสมอ `OrderService::cancel()` เปลี่ยนสถานะบิลเป็น `cancelled` และคืนสต็อกใน transaction เดียวกัน เงื่อนไข `status = 'paid'` ทำให้กดซ้ำแล้วไม่คืนของสองรอบ บิลไม่ถูกลบ ยังเปิดดูได้ แต่ไม่นับในยอดขาย

## 6. ฐานข้อมูล `suanim`

```
products                 order_items                  orders
--------                 -----------                  ------
id (PK) <---- 0..n ----- product_id (FK)              id (PK)
name                     order_id (FK) ---- n..1 ---> cashier
type                     product_name                 payment
price                    product_type                 total, discount, net
stock                    price, quantity              received
image                    discount_rate, net           status, created_at

activity_logs: id (PK), message, created_at
```

**products** สินค้า

| คอลัมน์ | ชนิด | ความหมาย |
|---|---|---|
| id | INT, PK | รหัสสินค้า |
| name | VARCHAR(150) | ชื่อสินค้า |
| type | ENUM | fruit, food, drink, other ใช้กำหนดส่วนลด |
| price | DECIMAL(10,2) | ราคาต่อหน่วย |
| stock | INT | จำนวนคงเหลือ |
| image | VARCHAR(30) | ชื่อรูปใน `assets/products` |

**orders** หัวบิล

| คอลัมน์ | ชนิด | ความหมาย |
|---|---|---|
| id | INT, PK | เลขที่บิล |
| cashier | VARCHAR(150) | พนักงานขาย |
| payment | ENUM | cash, transfer |
| total, discount, net | DECIMAL(15,2) | ยอดก่อนลด, ส่วนลด, ยอดสุทธิ |
| received | DECIMAL(15,2) | เงินที่รับมา |
| status | ENUM | paid, cancelled |
| created_at | DATETIME | วันเวลาที่ขาย |

**order_items** รายการในบิล

| คอลัมน์ | ชนิด | ความหมาย |
|---|---|---|
| id | INT, PK | รหัสรายการ |
| order_id | INT, FK | บิลที่รายการนี้อยู่ |
| product_id | INT, FK, NULL ได้ | สินค้าที่ขาย เป็น NULL เมื่อสินค้าถูกลบ |
| product_name, product_type, price | | ค่า ณ วันที่ขาย |
| quantity, discount_rate, net | | จำนวน, ส่วนลด (%), ยอดสุทธิของรายการ |

**activity_logs** ประวัติการทำงาน: `message` และ `created_at`

เหตุผลที่ออกแบบแบบนี้

- เก็บชื่อและราคาไว้ใน `order_items` ด้วย เพราะถ้าร้านขึ้นราคาภายหลัง ใบเสร็จเก่าต้องไม่เปลี่ยนตาม
- ลบสินค้าได้โดยบิลเก่ายังอยู่ครบ (`ON DELETE SET NULL`)
- เก็บเงินเป็น DECIMAL ไม่ใช่ FLOAT เพื่อไม่ให้เศษสตางค์คลาดเคลื่อน

## 7. โครงสร้างไฟล์

```
โฟลเดอร์โครงงาน/
  index.php           ภาพรวม
  sell.php            หน้าขายและตะกร้า
  cart.php            ชำระเงิน
  order.php           ใบเสร็จ
  orders.php          บิลขายรายวัน
  order_cancel.php    ยกเลิกบิล
  products.php        รายการสินค้า
  product_form.php    เพิ่มและแก้ไขสินค้า
  product_stock.php   รับเข้าและตัดออก
  product_delete.php  ลบสินค้า
  reports.php         รายงานยอดขาย
  logs.php            ประวัติการทำงาน
  config.php          เชื่อมต่อฐานข้อมูล
  schema.sql          สร้างฐานข้อมูลและข้อมูลตัวอย่าง
  classes/            Product, ProductRepository, Cart, PriceCalculator, OrderService, Logger
  includes/           ค่าตั้งต้น ฟังก์ชัน หัวเว็บ และฟอร์มที่หลายหน้าใช้ร่วมกัน
  assets/             CSS โลโก้ และรูปสินค้า
  tests/test.php      ชุดทดสอบ
  docs/               รูปเล่มรายงานโครงงาน (Word) ส่งแยก ไม่อยู่บน GitHub
  Dockerfile, vercel.json, .vercelignore   ใช้เฉพาะตอนส่งเว็บขึ้น Vercel
```

เปลี่ยนชื่อร้านได้ที่ `SHOP_NAME` ใน `includes/bootstrap.php` จุดเดียว

## 8. เรื่องที่เรียน อยู่ตรงไหนในโค้ด

| สไลด์ | เรื่อง | ดูได้ที่ |
|---|---|---|
| php_no1 | `define`, ตัวแปร, array, operator | `includes/bootstrap.php`, `reports.php` |
| php_no2 | `if`, `switch` | `cart.php`, `includes/cart_actions.php`, `Product::make()` |
| php_no2 | `for`, `while`, `foreach` | `index.php`, `ProductRepository::search()` |
| php_no2 | `explode`, `implode`, `in_array`, `array_key_exists` | `includes/functions.php`, `product_form.php`, `cart.php` |
| php_no3 | `trim`, `strlen`, `substr`, `str_replace` | `includes/functions.php`, `ProductRepository::search()` |
| php_no4 | Function, parameter, return | `includes/functions.php` |
| php_no5 | GET / POST, text, radio, select, textarea | `product_form.php`, `order_cancel.php` |
| php_no5 | Session (ตะกร้า), Cookie (จำชื่อพนักงาน) | `classes/Cart.php`, `cart.php` |
| php_no5 | `date`, `include` / `require` | `index.php`, ทุกหน้า |
| phpMysql1 | ตาราง, PK, FK, SELECT / INSERT / UPDATE / DELETE, LIKE | `schema.sql`, `classes/ProductRepository.php` |
| Week 4 | Class, constructor, private, typed property | `classes/Product.php` |
| Week 4 | Inheritance, overriding | `FruitProduct`, `FoodProduct`, `DrinkProduct` |
| Week 4 | Interface, composition | `classes/Logger.php`, `classes/OrderService.php` |
| Week 4 | Static, namespace | `Product::make()`, `App\Models` |
| Week 5 | PDO, prepared statement, repository | `config.php`, `classes/ProductRepository.php` |
| Week 5 | Transaction, rollBack | `OrderService::checkout()`, `OrderService::cancel()` |
| Week 5 | Validation, `htmlspecialchars` | `product_form.php`, ฟังก์ชัน `e()` |

ส่วนที่ไม่มีในสไลด์

- Bootstrap 5.3.8, ฟอนต์จาก Google Fonts และ CSS ใช้ตกแต่งเท่านั้น
- SQL ในรายงานยอดขาย: `INNER JOIN`, `GROUP BY`, `SUM`, `COUNT`, `BETWEEN`, `DATE` และ `AS`
- SQL ใน `schema.sql`: `FOREIGN KEY ... ON DELETE SET NULL`, `INSERT IGNORE`, `SET NAMES` และฟังก์ชันวันที่ในข้อมูลตัวอย่าง (`CURDATE`, `TIMESTAMP`, `INTERVAL`)
- PHP: `urlencode` ในลิงก์ค้นหา ส่วนไฟล์ทดสอบใช้ `round`, `fn()`, `callable` และ `finally`
- HTML: แท็กจัดโครงสร้างหน้า เช่น `nav`, `section`, `thead`, `fieldset` และช่องกรอกแบบ `date` กับ `search`
- `Dockerfile` และ `vercel.json` สำหรับส่งเว็บขึ้น Vercel ไม่เกี่ยวกับโค้ด PHP

## 9. การทดสอบ

ทดสอบครั้งล่าสุดเมื่อ 28 ธันวาคม 2569 บน PHP 8.0.30 และ MariaDB 10.4.32 (XAMPP)

ชุดทดสอบ 21 ข้อ ผ่านทั้งหมด รันซ้ำได้โดยเปิด Command Prompt ในโฟลเดอร์โครงงานแล้วใช้คำสั่งนี้ ชุดทดสอบลบข้อมูลของตัวเองเมื่อจบ แต่เลขที่บิลถัดไปจะข้ามไป

```
C:\xampp\php\php.exe tests\test.php
```

กรณีที่ทดสอบผ่านหน้าเว็บ

| กรณี | ผลที่ได้ |
|---|---|
| ขายปกติ รับเงินสด 300 จากยอด 259 | ออกใบเสร็จ เงินทอน 41.00 สต็อกลดตรงจำนวน |
| รับเงินไม่พอ | ไม่ขาย ตะกร้ายังอยู่ แจ้งยอดที่ต้องจ่าย |
| ใส่จำนวนเกินสต็อก | ปรับเหลือเท่าที่มีและแจ้ง |
| สินค้าถูกลบขณะอยู่ในตะกร้า | ไม่ขาย นำออกจากตะกร้าและให้ตรวจยอดใหม่ |
| สองเครื่องขายชิ้นสุดท้ายพร้อมกัน | ขายได้บิลเดียว อีกเครื่องแจ้งว่าไม่พอ |
| กดยืนยันขายซ้ำสองครั้ง | เกิดบิลเดียว |
| ยกเลิกบิล และยกเลิกซ้ำ | คืนสต็อกครั้งเดียว ยอดขายไม่นับบิลนี้ |
| กรอกค่าผิด ติดลบ ว่าง หรือยาวเกิน | แจ้งเตือน ไม่บันทึก |
| ใส่แท็ก HTML หรือคำสั่ง SQL ในช่องกรอก | แสดงเป็นข้อความธรรมดา ไม่ทำงาน |
| ขายแต่สินค้าราคา 0 บาท แล้วเปิดรายงาน | แสดงยอด 0.00 ตามปกติ |

## 10. ข้อจำกัดและการพัฒนาต่อ

- ยังไม่มี Login และ CSRF token ซึ่งสไลด์ Week 5 (Security: What Is Still Missing?) ระบุว่าต้องเพิ่มก่อนใช้งานจริง จึงยังไม่ควรใช้กับร้านจริงผ่านอินเทอร์เน็ต เว็บบน Vercel เป็นเว็บตัวอย่าง ใครมีลิงก์ก็ขาย ยกเลิกบิล หรือลบสินค้าได้
- ชื่อพนักงานขายเป็นการพิมพ์เอง ระบบจึงยืนยันไม่ได้ว่าเป็นคนนั้นจริง และประวัติการยกเลิกบิลบอกเวลากับเหตุผล แต่ไม่บอกว่าใครกด
- ผลไม้ขายเป็นจำนวนเต็ม (กก. หรือหวี) ยังชั่งเป็นขีดไม่ได้
- ขั้นต่อไปที่ควรทำ: Login แยกสิทธิ์พนักงานกับเจ้าของร้าน, สแกนบาร์โค้ด, ส่งออกรายงานเป็นไฟล์
