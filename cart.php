<?php
// 1. تضمين الملفات الأساسية
include 'includes/config.php';
include 'includes/header.php';

$cart_items = [];
$subtotal = 0.00;

// 2. جلب المنتجات الموجودة في السلة بناءً على حالة تسجيل الدخول
try {
    if (isset($_SESSION['user_id'])) {
        $user_id = (int)$_SESSION['user_id'];
        // للمستخدم المسجل: جلب البيانات من جدول cart_items مع الانضمام لجدول المنتجات
        $sql = "SELECT c.quantity, p.product_id, p.name, p.price, p.image_url, p.stock_quantity, cat.name as category_name 
                FROM cart_items c 
                JOIN products p ON c.product_id = p.product_id 
                LEFT JOIN categories cat ON p.category_id = cat.category_id 
                WHERE c.user_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id]);
        $cart_items = $stmt->fetchAll();
    } else {
        // للزائر: جلب البيانات بناءً على معرّفات المنتجات المخزنة في الجلسة (Session)
        if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
            $product_ids = array_keys($_SESSION['cart']);
            // إنشاء علامات استفهام للاستعلام المجهز
            $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
            
            $sql = "SELECT p.product_id, p.name, p.price, p.image_url, p.stock_quantity, cat.name as category_name 
                    FROM products p 
                    LEFT JOIN categories cat ON p.category_id = cat.category_id 
                    WHERE p.product_id IN ($placeholders)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($product_ids);
            $db_products = $stmt->fetchAll();
            
            // دمج الكميات المخزنة في الجلسة مع بيانات المنتجات المجلوبة
            foreach ($db_products as $prod) {
                $pid = $prod['product_id'];
                $prod['quantity'] = $_SESSION['cart'][$pid];
                $cart_items[] = $prod;
            }
        }
    }
    
    // حساب المجموع الكلي
    foreach ($cart_items as $item) {
        $subtotal += $item['price'] * $item['quantity'];
    }
} catch (PDOException $e) {
    $cart_items = [];
}
?>

<!-- مسار وعنوان الصفحة -->
<div class="aura-glass border-b-0 py-12 relative z-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-right flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-extrabold text-white">سلة المشتريات</h1>
            <p class="text-slate-400 mt-2 text-sm">راجع المنتجات التي قمت باختيارها قبل الانتقال للدفع.</p>
        </div>
        <a href="products.php" class="text-sm text-indigo-400 hover:text-indigo-300 font-semibold transition-colors flex items-center gap-1.5">
            متابعة التسوق
            <i class="fas fa-arrow-left"></i>
        </a>
    </div>
</div>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <?php if (empty($cart_items)): ?>
        <!-- واجهة سلة فارغة (Empty Cart State) -->
        <div class="flex flex-col items-center justify-center text-center py-24 bg-slate-900/20 border border-slate-900 rounded-3xl p-8 max-w-2xl mx-auto">
            <div class="w-24 h-24 bg-slate-900/80 border border-slate-800/80 rounded-full flex items-center justify-center text-slate-500 mb-6 shadow-xl">
                <i class="fas fa-shopping-basket text-4xl"></i>
            </div>
            <h3 class="text-2xl font-bold text-white mb-2">سلتك فارغة حالياً</h3>
            <p class="text-slate-400 max-w-sm mb-8 text-sm">لم تقم بإضافة أي منتجات للسلة بعد. تصفح كتالوج المنتجات واختر ما يعجبك.</p>
            <a href="products.php" class="px-8 py-3.5 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white rounded-xl text-sm font-semibold transition-all hover:-translate-y-0.5 shadow-lg shadow-indigo-600/30">
                ابدأ التسوق الآن
            </a>
        </div>
    <?php else: ?>
        <!-- تخطيط السلة المزدوج -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-12">
            
            <!-- العمود الأيمن: قائمة منتجات السلة (col-span-2) -->
            <div class="lg:col-span-2 space-y-6">
                <div class="aura-glass rounded-2xl overflow-hidden">
                    <div class="p-6 border-b border-slate-900 flex items-center justify-between">
                        <h2 class="text-lg font-bold text-white flex items-center gap-2">
                            <i class="fas fa-shopping-cart text-indigo-400"></i>
                            المنتجات المضافة (<?= count($cart_items) ?>)
                        </h2>
                        <!-- نموذج تفريغ السلة بالكامل -->
                        <form action="cart_actions.php" method="POST" onsubmit="return confirm('هل أنت متأكد من رغبتك في تفريغ السلة بالكامل؟');">
                            <input type="hidden" name="action" value="clear">
                            <button type="submit" class="text-xs text-rose-400 hover:text-rose-300 font-semibold transition-colors cursor-pointer">تفريغ السلة</button>
                        </form>
                    </div>

                    <div class="divide-y divide-slate-900">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="p-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6 transition-all hover:bg-white/5 border-b border-white/5 last:border-0">
                                
                                <!-- صورة ومعلومات المنتج -->
                                <div class="flex items-center gap-4 flex-grow">
                                    <div class="w-20 h-20 bg-slate-950 border border-slate-800 rounded-xl overflow-hidden flex-shrink-0 flex items-center justify-center">
                                        <img src="<?= htmlspecialchars($item['image_url'] ?? 'assets/images/default-product.png') ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="w-full h-full object-cover">
                                    </div>
                                    <div>
                                        <span class="text-[10px] text-indigo-400 font-semibold uppercase tracking-wider"><?= htmlspecialchars($item['category_name'] ?? 'عام') ?></span>
                                        <h3 class="text-base font-bold text-white mt-0.5 hover:text-indigo-400 transition-colors">
                                            <a href="product_detail.php?id=<?= $item['product_id'] ?>"><?= htmlspecialchars($item['name']) ?></a>
                                        </h3>
                                        <p class="text-xs text-slate-500 mt-1">سعر الوحدة: <span class="text-slate-300">$<?= number_format($item['price'], 2) ?></span></p>
                                    </div>
                                </div>

                                <!-- محدد وتعديل الكمية -->
                                <div class="flex items-center gap-4 w-full sm:w-auto justify-between sm:justify-end">
                                    <form action="cart_actions.php" method="POST" class="flex items-center bg-slate-950/60 border border-slate-800 rounded-xl p-1">
                                        <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                        <input type="hidden" name="action" value="update">
                                        
                                        <!-- زر تقليل الكمية -->
                                        <button type="submit" name="quantity" value="<?= $item['quantity'] - 1 ?>" class="w-8 h-8 flex items-center justify-center text-slate-400 hover:text-white hover:bg-slate-900 rounded-lg transition-colors cursor-pointer" <?= ($item['quantity'] <= 1) ? 'disabled' : '' ?>>
                                            <i class="fas fa-minus text-xs"></i>
                                        </button>
                                        
                                        <!-- حقل عرض الكمية -->
                                        <span class="w-12 text-center text-sm font-semibold text-slate-100"><?= $item['quantity'] ?></span>
                                        
                                        <!-- زر زيادة الكمية -->
                                        <button type="submit" name="quantity" value="<?= $item['quantity'] + 1 ?>" class="w-8 h-8 flex items-center justify-center text-slate-400 hover:text-white hover:bg-slate-900 rounded-lg transition-colors cursor-pointer" <?= ($item['quantity'] >= $item['stock_quantity']) ? 'disabled' : '' ?>>
                                            <i class="fas fa-plus text-xs"></i>
                                        </button>
                                    </form>

                                    <!-- السعر الإجمالي للمنتج الحالي وزر الحذف -->
                                    <div class="flex items-center gap-4">
                                        <div class="text-left">
                                            <span class="text-base font-bold text-white block">$<?= number_format($item['price'] * $item['quantity'], 2) ?></span>
                                        </div>
                                        <!-- زر حذف المنتج الفردي -->
                                        <form action="cart_actions.php" method="POST">
                                            <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                            <input type="hidden" name="action" value="remove">
                                            <button type="submit" class="p-2 text-slate-500 hover:text-rose-400 hover:bg-rose-500/10 rounded-xl border border-transparent hover:border-rose-900/30 transition-all cursor-pointer">
                                                <i class="fas fa-trash-alt text-sm"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>

                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- العمود الأيسر: ملخص الطلب والـ Checkout (col-span-1) -->
            <div class="lg:col-span-1">
                <div class="aura-glass rounded-2xl p-6 sticky top-28 space-y-6">
                    <h3 class="text-lg font-bold text-white border-b border-slate-800 pb-4">ملخص الطلب</h3>
                    
                    <div class="space-y-4 text-sm">
                        <div class="flex justify-between text-slate-400">
                            <span>المجموع الفرعي</span>
                            <span class="text-slate-200 font-semibold">$<?= number_format($subtotal, 2) ?></span>
                        </div>

                        <div class="border-t border-slate-850 pt-4 flex justify-between text-base font-extrabold text-white">
                            <span>الإجمالي الكلي</span>
                            <span class="text-indigo-400">$<?= number_format($subtotal, 2) ?></span>
                        </div>
                    </div>

                    <!-- زر الانتقال لإتمام الدفع -->
                    <a href="checkout.php" class="block w-full text-center py-4 rounded-xl bg-gradient-to-r from-[#9333ea] to-[#06b6d4] hover:from-[#7e22ce] hover:to-[#0891b2] text-white font-semibold shadow-[0_0_20px_rgba(147,51,234,0.6)] hover:shadow-[0_0_30px_rgba(6,182,212,0.8)] hover:-translate-y-0.5 transition-all duration-300">
                        الذهاب لصفحة الدفع
                        <i class="fas fa-credit-card mr-2 text-sm"></i>
                    </a>

                    <!-- شارة تأمين آمنة -->
                    <div class="flex items-center justify-center gap-2 text-xs text-slate-500 mt-4">
                        <i class="fas fa-lock"></i>
                        <span>اتصال آمن ومشفر 100% لتأمين بياناتك</span>
                    </div>
                </div>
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
        <div class="mt-4 md:mt-0 flex justify-center space-x-reverse space-x-6">
            <a href="#" class="hover:text-white transition-colors"><i class="fab fa-facebook text-lg"></i></a>
            <a href="#" class="hover:text-white transition-colors"><i class="fab fa-instagram text-lg"></i></a>
            <a href="#" class="hover:text-white transition-colors"><i class="fab fa-twitter text-lg"></i></a>
            <a href="#" class="hover:text-white transition-colors"><i class="fab fa-github text-lg"></i></a>
        </div>
    </div>
</footer>

</body>
</html>
