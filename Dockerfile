# ใช้เฉพาะตอนส่งเว็บขึ้น Vercel: รวม Apache, PHP และ MariaDB ไว้ในชุดเดียวเหมือน XAMPP
FROM php:8.4-apache

# ตั้งเวลาไทยที่ตัวเครื่อง เพราะ schema.sql ใช้ CURDATE() สร้างวันที่ของบิลตัวอย่าง
RUN ln -sf /usr/share/zoneinfo/Asia/Bangkok /etc/localtime \
 && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && docker-php-ext-install pdo_mysql \
 && apt-get update \
 && apt-get install -y --no-install-recommends mariadb-server \
 && rm -rf /var/lib/apt/lists/* \
 && service mariadb start \
 && mariadb -e "CREATE USER web@localhost; GRANT ALL ON suanim.* TO web@localhost" \
 && service mariadb stop

ENV DB_USER=web

COPY *.php ./
COPY assets assets
COPY classes classes
COPY includes includes
COPY schema.sql /schema.sql

# shortcut: ข้อมูลอยู่ในเครื่องชั่วคราวของ Vercel เปิดใหม่เมื่อไรก็เริ่มจากข้อมูลตัวอย่าง ถ้าต้องเก็บถาวรให้ใช้ MySQL ภายนอกผ่าน DB_HOST
CMD service mariadb start && mariadb < /schema.sql && exec apache2-foreground
