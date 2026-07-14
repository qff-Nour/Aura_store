<?php
// 1. تضمين الملفات الأساسية والتحقق من الجلسة
include 'includes/config.php';
include 'includes/header.php';

// الحماية والوصول: التحقق من تسجيل دخول المستخدم
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$errors = [];
$order_success_id = null;

// 2. جلب بيانات السلة الحالية للمستخدم من قاعدة البيانات
try {
    $cart_sql = "SELECT c.quantity, p.product_id, p.name, p.price, p.stock_quantity, cat.name as category_name 
                 FROM cart_items c 
                 JOIN products p ON c.product_id = p.product_id 
                 LEFT JOIN categories cat ON p.category_id = cat.category_id 
                 WHERE c.user_id = ?";
    $cart_stmt = $pdo->prepare($cart_sql);
    $cart_stmt->execute([$user_id]);
    $cart_items = $cart_stmt->fetchAll();
} catch (PDOException $e) {
    $cart_items = [];
    $errors[] = "حدث خطأ أثناء جلب بيانات السلة.";
}

// إذا كانت السلة فارغة ولم يتم تأكيد أي طلب بعد، يتم إعادة التوجيه لصفحة المنتجات
if (empty($cart_items) && !isset($_GET['success_id'])) {
    header("Location: products.php");
    exit;
}

// حساب المجموع الكلي للمنتجات
$sub_total = 0.00;
foreach ($cart_items as $item) {
    $sub_total += $item['price'] * $item['quantity'];
}

// جلب عنوان المستخدم الحالي لملئه تلقائياً في النموذج
$user_address = "";
try {
    $user_stmt = $pdo->prepare("SELECT address FROM users WHERE user_id = ?");
    $user_stmt->execute([$user_id]);
    $user_address = $user_stmt->fetchColumn() ?: "";
} catch (PDOException $e) {
    // تجاهل أخطاء العنوان الافتراضي
}

// 3. معالجة تأكيد الطلب (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'confirm_order') {
    $shipping_address = isset($_POST['shipping_address']) ? trim($_POST['shipping_address']) : '';
    $total_amount = $sub_total;

    if (empty($shipping_address)) {
        $errors[] = "يرجى كتابة عنوان الشحن والتوصيل بشكل تفصيلي.";
    }

    // التحقق من توافر الكميات في المخزون قبل البدء بالمعاملة
    foreach ($cart_items as $item) {
        if ($item['quantity'] > $item['stock_quantity']) {
            $errors[] = "عذراً، الكمية المطلوبة للمنتج ({$item['name']}) أكبر من المتوفر حالياً في المخزون (المتاح: {$item['stock_quantity']}).";
        }
    }

    if (empty($errors)) {
        try {
            // بدء معاملة PDO آمنة (Database Transaction)
            $pdo->beginTransaction();

            // أ. إدراج السجل في جدول الطلبات (orders)
            $order_sql = "INSERT INTO orders (user_id, total_amount, shipping_address, status) VALUES (?, ?, ?, 'pending')";
            $order_stmt = $pdo->prepare($order_sql);
            $order_stmt->execute([$user_id, $total_amount, $shipping_address]);
            
            // ب. الحصول على معرّف الطلب الجديد
            $order_id = $pdo->lastInsertId();

            // ج. إدراج تفاصيل المنتجات في جدول (order_items) وتحديث المخزون في جدول (products)
            $item_insert_sql = "INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)";
            $item_insert_stmt = $pdo->prepare($item_insert_sql);

            $stock_update_sql = "UPDATE products SET stock_quantity = stock_quantity - ? WHERE product_id = ?";
            $stock_update_stmt = $pdo->prepare($stock_update_sql);

            foreach ($cart_items as $item) {
                // إدراج العنصر
                $item_insert_stmt->execute([
                    $order_id,
                    $item['product_id'],
                    $item['quantity'],
                    $item['price']
                ]);

                // تحديث كمية المخزون
                $stock_update_stmt->execute([
                    $item['quantity'],
                    $item['product_id']
                ]);

                // ⚠️ فحص المخزون المتبقي بعد التحديث (Low Stock Admin Alert)
                try {
                    $check_stock_stmt = $pdo->prepare("SELECT name, stock_quantity FROM products WHERE product_id = ?");
                    $check_stock_stmt->execute([$item['product_id']]);
                    $product_data = $check_stock_stmt->fetch(PDO::FETCH_ASSOC);

                    if ($product_data && $product_data['stock_quantity'] < 5) {
                        $current_stock = $product_data['stock_quantity'];
                        $product_name  = $product_data['name'];

                        $alert_title   = "⚠️ تنبيه مخزون: شارف على النفاد";
                        $alert_message = "المنتج [{$product_name}] أوشك على النفاذ من المستودعات. الكمية المتبقية حالياً هي: ({$current_stock}) قطع فقط! يرجى إعادة تزويد المخزون.";

                        // الكشف الديناميكي عن وجود عمود type في جدول الإشعارات
                        $col_check   = $pdo->query("SHOW COLUMNS FROM notifications");
                        $notif_cols  = $col_check->fetchAll(PDO::FETCH_COLUMN);
                        $has_type    = in_array('type', $notif_cols);

                        if ($has_type) {
                            $notif_stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, is_read) VALUES (NULL, ?, ?, 'stock_alert', 0)");
                            $notif_stmt->execute([$alert_title, $alert_message]);
                        } else {
                            $notif_stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, is_read) VALUES (NULL, ?, ?, 0)");
                            $notif_stmt->execute([$alert_title, $alert_message]);
                        }
                    }
                } catch (PDOException $stock_e) {
                    // تجاهل أخطاء الإشعار حتى لا تعطل عملية الطلب الرئيسية
                }
            }

            // د. تفريغ السلة للمستخدم من جدول (cart_items)
            $clear_cart_stmt = $pdo->prepare("DELETE FROM cart_items WHERE user_id = ?");
            $clear_cart_stmt->execute([$user_id]);

            // هـ. تنفيذ وحفظ كافة العمليات نهائياً
            $pdo->commit();

            // إعادة توجيه لعرض واجهة النجاح لتفادي تكرار إرسال النموذج عند تحديث الصفحة
            header("Location: checkout.php?success_id=" . $order_id);
            exit;

        } catch (Exception $e) {
            // التراجع عن التغييرات في حال حدوث أي خطأ
            $pdo->rollBack();
            $errors[] = "فشلت عملية إتمام الطلب بسبب خطأ فني: " . $e->getMessage();
        }
    }
}

// التحقق مما إذا كان تم توجيه المستخدم بعد نجاح الطلب
if (isset($_GET['success_id'])) {
    $order_success_id = (int)$_GET['success_id'];
}
?>

<!-- مسار وعنوان الصفحة -->
<div class="aura-glass border-b-0 py-12 relative z-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-right">
        <h1 class="text-3xl font-extrabold text-white">إتمام عملية الشراء</h1>
        <p class="text-slate-400 mt-2 text-sm">أدخل تفاصيل الشحن وقم بتأكيد طلبك لإتمام عملية التسوق بنجاح.</p>
    </div>
</div>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <?php if ($order_success_id): ?>
        <!-- واجهة نجاح الطلب المذهلة (Order Success Screen) -->
        <div class="flex flex-col items-center justify-center text-center py-20 bg-slate-900/20 border border-slate-900 rounded-3xl p-8 max-w-2xl mx-auto relative overflow-hidden">
            <!-- خلفيات زينة مضيئة -->
            <div class="absolute -top-12 -left-12 w-40 h-40 bg-emerald-500/10 rounded-full blur-2xl"></div>
            <div class="absolute -bottom-12 -right-12 w-40 h-40 bg-indigo-500/10 rounded-full blur-2xl"></div>

            <div class="w-24 h-24 bg-emerald-950/60 border border-emerald-900/80 rounded-full flex items-center justify-center text-emerald-400 mb-6 shadow-2xl animate-pulse">
                <i class="fas fa-check-circle text-5xl"></i>
            </div>
            
            <h3 class="text-3xl font-extrabold text-white mb-2">تم تأكيد طلبك بنجاح!</h3>
            <p class="text-slate-400 max-w-md text-sm mb-6">شكراً لتسوقك معنا. تم إرسال طلبك إلى قسم المعالجة وسنقوم بتوصيله إليك في أقرب وقت ممكن.</p>
            
            <div class="bg-slate-950/80 border border-slate-900 rounded-2xl py-4 px-6 mb-8 text-sm text-slate-300 flex flex-col gap-2">
                <div>رقم الطلب الخاص بك: <span class="text-emerald-400 font-extrabold text-base">#<?= $order_success_id ?></span></div>
                <div class="text-xs text-slate-500">حالة الطلب الحالية: قيد التجهيز (Processing)</div>
            </div>

            <div class="flex flex-col sm:flex-row gap-4 justify-center flex-wrap">
                <a href="order_detail.php?id=<?= $order_success_id ?>" class="px-8 py-3.5 bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-500 hover:to-indigo-500 text-white rounded-xl text-sm font-bold transition-all hover:-translate-y-0.5 shadow-lg shadow-purple-600/30 flex items-center justify-center gap-2">
                    <i class="fas fa-route"></i>
                    تتبع الطلب (Live)
                </a>
                <a href="products.php" class="px-8 py-3.5 bg-slate-800 hover:bg-slate-700 text-white border border-slate-700 rounded-xl text-sm font-semibold transition-all hover:-translate-y-0.5">
                    متابعة التسوق
                </a>
            </div>
        </div>
    <?php else: ?>
        <!-- واجهة إتمام الطلب المزدوجة (Checkout Layout) -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-12">
            
            <!-- العمود الأيمن: ملخص المنتجات التي سيتم شراؤها (col-span-2) -->
            <div class="lg:col-span-2 space-y-6">
                <div class="aura-glass rounded-2xl p-6">
                    <h2 class="text-lg font-bold text-white border-b border-slate-800 pb-4 mb-6 flex items-center gap-2">
                        <i class="fas fa-shopping-bag text-indigo-400"></i>
                        المنتجات المطلوبة للشراء
                    </h2>

                    <!-- عرض الأخطاء إن وجدت -->
                    <?php if (!empty($errors)): ?>
                        <div class="bg-rose-500/10 border border-rose-500/20 text-rose-400 text-xs rounded-xl p-4 mb-6 space-y-1">
                            <?php foreach ($errors as $err): ?>
                                <p class="flex items-center gap-1.5"><i class="fas fa-exclamation-circle text-[10px]"></i> <?= htmlspecialchars($err) ?></p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="divide-y divide-slate-850">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="py-4 flex justify-between items-center text-sm gap-4">
                                <div>
                                    <h4 class="font-bold text-slate-200"><?= htmlspecialchars($item['name']) ?></h4>
                                    <span class="text-xs text-slate-500">الكمية: <?= $item['quantity'] ?> × $<?= number_format($item['price'], 2) ?></span>
                                </div>
                                <span class="font-bold text-white">$<?= number_format($item['price'] * $item['quantity'], 2) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="border-t border-slate-800 pt-6 mt-6 flex justify-between items-center">
                        <span class="text-slate-400 text-sm">المجموع الفرعي</span>
                        <span class="text-xl font-extrabold text-white">$<?= number_format($sub_total, 2) ?></span>
                    </div>
                </div>
            </div>

            <!-- العمود الأيسر: نموذج معلومات الشحن وتأكيد الطلب (col-span-1) -->
            <div class="lg:col-span-1">
                <form action="checkout.php" method="POST" class="aura-glass rounded-2xl p-6 space-y-6">
                    <input type="hidden" name="action" value="confirm_order">
                    
                    <h3 class="text-lg font-bold text-white border-b border-slate-800 pb-4">معلومات الشحن</h3>

                    <!-- حقل عنوان الشحن -->
                    <div>
                        <label for="shipping_address" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">عنوان الشحن بالتفصيل</label>
                        <textarea name="shipping_address" id="shipping_address" rows="5" required class="w-full bg-[#080a11]/50 border border-slate-800 focus:border-[#9333ea] focus:ring-1 focus:ring-[#9333ea] rounded-xl py-3 px-4 text-slate-100 text-sm focus:outline-none transition-all placeholder-slate-600" placeholder="البلد، المدينة، الحي، اسم الشارع، رقم المنزل..."><?= htmlspecialchars($user_address) ?></textarea>
                        <p class="text-slate-500 text-[10px] mt-1.5 leading-relaxed">تأكد من كتابة العنوان بدقة لتجنب تأخر الشحن والتسليم.</p>
                    </div>

                    <!-- ملخص الرسوم الكلي -->
                    <div class="border-t border-slate-800 pt-4 space-y-3 text-xs">
                        <div class="flex justify-between text-slate-400">
                            <span>قيمة المنتجات</span>
                            <span class="text-slate-200 font-semibold" id="subtotal_display">$<?= number_format($sub_total, 2) ?></span>
                        </div>
                        <div class="border-t border-slate-805 pt-3 flex justify-between text-sm font-extrabold text-white">
                            <span>المجموع الكلي للدفع</span>
                            <span class="text-indigo-400 text-base" id="total_display">$<?= number_format($sub_total, 2) ?></span>
                        </div>
                    </div>

                    <!-- زر تأكيد الطلب وإتمام الشراء -->
                    <button type="submit" class="w-full py-4 rounded-xl bg-gradient-to-r from-[#9333ea] to-[#06b6d4] hover:from-[#7e22ce] hover:to-[#0891b2] text-white font-semibold shadow-[0_0_20px_rgba(147,51,234,0.6)] hover:shadow-[0_0_30px_rgba(6,182,212,0.8)] hover:-translate-y-0.5 transition-all duration-300 cursor-pointer flex items-center justify-center gap-2">
                        <i class="fas fa-check-double"></i>
                        <span>تأكيد الطلب وإتمام الشراء</span>
                    </button>

                    <div class="flex items-center justify-center gap-2 text-[10px] text-slate-500">
                        <i class="fas fa-shield-alt"></i>
                        <span>حماية المعاملات والدفع الآمن مشفر</span>
                    </div>
                </form>
            </div>

        </div>
    <?php endif; ?>
</main>

<!-- تذييل الصفحة -->
<footer class="border-t border-slate-900 bg-slate-950 py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center md:flex md:items-center md:justify-between text-slate-500">
        <p class="text-sm">
            &copy; 2026 متجر أورا (Aura Store). جميع الحقوق محفوظة.
        </p>
    </div>
</footer>



</body>
</html>
