<?php
/**
 * Telegram Bot Admin Panel - Konfiguratsiya
 * 
 * BU FAYLDA FAQAT O'Z MA'LUMOTLARINGIZNI KIRITING
 */

// =====================================
// DATABASE SOZLAMALARI
// =====================================
define('DB_HOST', 'localhost');          // Database host
define('DB_USER', 'root');                // Database username
define('DB_PASS', '');                    // Database password
define('DB_NAME', 'telegram_bot');        // Database nomi (o'zingizniki)

// =====================================
// TELEGRAM BOT SOZLAMALARI
// =====================================
define('BOT_TOKEN', 'YOUR_BOT_TOKEN');    // BotFather dan olgan tokeningiz
define('WEBHOOK_URL', 'https://yoursite.com/webhook.php'); // Webhook URL

// =====================================
// JADVAL NOMLARI (o'zgartirmang)
// =====================================
define('TABLE_USERS', 'users');           // Foydalanuvchilar jadvali
define('TABLE_FIKR', 'fikr');             // Fikrlar jadvali

// =====================================
// USTUN NOMLARI (o'zgartirmang)
// =====================================
// users jadvali
define('COL_CHAT_ID', 'chat_id');
define('COL_USERNAME', 'username');
define('COL_FIRSTNAME', 'firstname');
define('COL_CREATED', 'created');

// fikr jadvali
define('COL_COMMENT', 'comment');

// =====================================
// QOSHIMCHA SOZLAMALAR
// =====================================
define('RECORDS_PER_PAGE', 100);          // Bir sahifada nechta yozuv ko'rsatilsin
define('BROADCAST_DELAY', 50000);         // Xabarlar orasidagi kutish vaqti (mikrosekund)

// =====================================
// XAVFSIZLIK
// =====================================
// Admin panel parol (ixtiyoriy)
define('ADMIN_PASSWORD', '');             // Bo'sh qoldiring yoki parol kiriting

/**
 * O'RNATISH QILISH UCHUN:
 * 
 * 1. BOT_TOKEN - BotFather dan olingan tokenni kiriting
 * 2. DB_NAME - O'z database nomingizni kiriting
 * 3. DB_USER va DB_PASS - MySQL foydalanuvchi va parolni kiriting
 * 4. WEBHOOK_URL - Webhook fayl URL ni kiriting
 * 
 * Keyin faqat:
 * - api.php
 * - webhook.php
 * - index.html
 * fayllarini serverga yuklang va ishlatishni boshlang!
 */
?>