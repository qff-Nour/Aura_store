<?php
// ========================================================
// إخفاء الأخطاء والتحذيرات عن المستخدمين (وضع الإنتاج)
// يمنع ظهور أي نص أو خطأ أسود يكسر واجهة الموقع
// ========================================================
error_reporting(0);
ini_set('display_errors', 0);

/**
 * ملف إعدادات قاعدة البيانات والاتصال
 * Database Configuration and Connection File
 * 
 * يقوم هذا الملف بإنشاء اتصال بقاعدة البيانات باستخدام مكتبة PDO
 * وضبط خيارات الاتصال للحماية واسترجاع البيانات بشكل صحيح.
 */

// تعريف ثوابت الاتصال بقاعدة البيانات
define('DB_HOST', 'localhost');
define('DB_NAME', 'ecommerce_db');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    // دالة الاتصال (DSN) لقاعدة البيانات MySQL
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    
    // خيارات PDO الإضافية
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // تفعيل رمي الاستثناءات عند حدوث خطأ
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // جلب البيانات كمصفوفة ترابطية تلقائياً
        PDO::ATTR_EMULATE_PREPARES   => false,                  // إيقاف محاكاة الاستعلامات المهيأة لزيادة الأمان والحماية من SQL Injection
    ];
    
    // إنشاء كائن الاتصال PDO
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
    // إنشاء جدول الإشعارات الموحد (Notifications Table)
    $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        type VARCHAR(50) DEFAULT 'general',
        is_toast_shown TINYINT(1) DEFAULT 0,
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // تأكيد إضافة الحقول بشكل ديناميكي إن لم تكن موجودة
    try {
        $pdo->exec("ALTER TABLE notifications ADD COLUMN type VARCHAR(50) DEFAULT 'general' AFTER message");
    } catch (PDOException $e) {}

    try {
        $pdo->exec("ALTER TABLE notifications ADD COLUMN is_toast_shown TINYINT(1) DEFAULT 0 AFTER type");
    } catch (PDOException $e) {}

    
} catch (PDOException $e) {
    // في حال فشل الاتصال، يتم إمساك الاستثناء وعرض رسالة خطأ آمنة أو تسجيلها
    // ملاحظة: في بيئة الإنتاج يفضل عدم طباعة $e->getMessage() مباشرة للمستخدم النهائي لعدم تسريب بيانات الخادم
    die("فشل الاتصال بقاعدة البيانات: " . $e->getMessage());
}
?>
