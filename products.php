<?php
// 1. تضمين ملف الاتصال بقاعدة البيانات والملف العلوي للموقع (Header)
include 'includes/config.php';
include 'includes/header.php';

// 2. استقبال وتطهير مدخلات التصفية والبحث (GET Parameters)
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$selected_category = isset($_GET['category']) ? trim($_GET['category']) : '';
$selected_sort = isset($_GET['sort']) ? trim($_GET['sort']) : '';

// 3. جلب قائمة الأقسام من قاعدة البيانات لعرضها في قائمة التصفية (Filters)
try {
    $cat_stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
    $categories = $cat_stmt->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

// 4. بناء استعلام المنتجات المرن مع الفلترة والبحث والترتيب
$sql = "SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.category_id 
        WHERE 1=1";
$params = [];

// تصفية حسب اسم المنتج (البحث)
if ($search_query !== '') {
    $sql .= " AND p.name LIKE ?";
    $params[] = "%" . $search_query . "%";
}

// تصفية حسب القسم
if ($selected_category !== '') {
    $sql .= " AND p.category_id = ?";
    $params[] = (int)$selected_category;
}

// الترتيب حسب السعر أو تاريخ الإضافة
if ($selected_sort === 'price_asc') {
    $sql .= " ORDER BY p.price ASC";
} elseif ($selected_sort === 'price_desc') {
    $sql .= " ORDER BY p.price DESC";
} else {
    $sql .= " ORDER BY p.created_at DESC"; // الترتيب الافتراضي (الأحدث أولاً)
}

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    $products = [];
}
?>

<!-- عنوان الصفحة الرئيسي والمسار السفلي -->
<div class="bg-slate-900/30 border-b border-slate-900 py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-right">
        <h1 class="text-3xl font-extrabold text-white">كتالوج المنتجات</h1>
        <p class="text-slate-400 mt-2 text-sm">تصفح قائمتنا الكاملة من المنتجات والأجهزة الذكية الحصرية.</p>
    </div>
</div>

<!-- المحتوى الرئيسي للمتجر -->
<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-10">
        
        <!-- اللوحة الجانبية للتصفية والفلترة (Right Sidebar) -->
        <aside class="lg:col-span-1 order-first lg:order-last">
            <div class="sticky top-28 bg-slate-900/40 border border-slate-800 rounded-2xl p-6 backdrop-blur-xl">
                <div class="flex items-center justify-between pb-6 border-b border-slate-800 mb-6">
                    <h3 class="text-lg font-bold text-white flex items-center gap-2">
                        <i class="fas fa-sliders-h text-indigo-400 text-base"></i>
                        خيارات الفلترة
                    </h3>
                    <!-- زر إعادة التعيين -->
                    <?php if ($search_query !== '' || $selected_category !== '' || $selected_sort !== ''): ?>
                        <a href="products.php" class="text-xs text-indigo-400 hover:text-indigo-300 font-semibold transition-colors">إعادة تعيين</a>
                    <?php endif; ?>
                </div>

                <form action="products.php" method="GET" class="space-y-6">
                    <!-- حقل البحث داخل الصفحة -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">البحث عن منتج</label>
                        <div class="relative flex items-center">
                            <input type="text" name="search" value="<?= htmlspecialchars($search_query) ?>" placeholder="اسم المنتج..." class="w-full bg-slate-950/60 border border-slate-800 focus:border-indigo-500 rounded-xl py-2.5 px-4 pr-10 text-slate-100 text-sm focus:outline-none transition-all placeholder-slate-600">
                            <i class="fas fa-search text-slate-600 absolute right-3.5"></i>
                        </div>
                    </div>

                    <!-- التصفية بالأقسام -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">القسم</label>
                        <select name="category" class="w-full bg-slate-950/60 border border-slate-800 focus:border-indigo-500 rounded-xl py-2.5 px-3 text-slate-200 text-sm focus:outline-none transition-all">
                            <option value="">كل الأقسام</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['category_id'] ?>" <?= ($selected_category == $cat['category_id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- ترتيب الأسعار -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">ترتيب حسب</label>
                        <select name="sort" class="w-full bg-slate-950/60 border border-slate-800 focus:border-indigo-500 rounded-xl py-2.5 px-3 text-slate-200 text-sm focus:outline-none transition-all">
                            <option value="">الافتراضي (الأحدث)</option>
                            <option value="price_asc" <?= ($selected_sort == 'price_asc') ? 'selected' : '' ?>>السعر: من الأقل للأعلى</option>
                            <option value="price_desc" <?= ($selected_sort == 'price_desc') ? 'selected' : '' ?>>السعر: من الأعلى للأقل</option>
                        </select>
                    </div>

                    <!-- زر التفعيل -->
                    <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white text-sm font-semibold shadow-lg shadow-indigo-600/20 transition-all hover:-translate-y-0.5 cursor-pointer">
                        تطبيق الفلترة
                    </button>
                </form>
            </div>
        </aside>

        <!-- شبكة المنتجات (Product Cards Grid) -->
        <section class="lg:col-span-3">
            <?php if (empty($products)): ?>
                <!-- حالة عدم وجود منتجات (Empty State) -->
                <div class="flex flex-col items-center justify-center text-center py-20 bg-slate-900/20 border border-slate-900 rounded-3xl p-8">
                    <div class="w-20 h-20 bg-slate-900/60 border border-slate-800/80 rounded-2xl flex items-center justify-center text-slate-500 mb-6">
                        <i class="fas fa-search-minus text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-white mb-2">لا توجد منتجات مطابقة</h3>
                    <p class="text-slate-400 max-w-sm mb-8 text-sm">عذراً، لم نجد أي منتجات تطابق خيارات التصفية والبحث الحالية. جرب تغيير كلمات البحث أو اختيار قسم آخر.</p>
                    <a href="products.php" class="px-6 py-2.5 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-sm font-semibold border border-slate-700 transition-colors">
                        إعادة تعيين الفلاتر
                    </a>
                </div>
            <?php else: ?>
                <!-- عدد المنتجات المكتشفة -->
                <div class="flex items-center justify-between mb-8 text-sm text-slate-400">
                    <p>تم العثور على <span class="text-white font-semibold"><?= count($products) ?></span> منتج</p>
                    <?php if ($search_query !== ''): ?>
                        <p>نتائج البحث عن: "<span class="text-indigo-400"><?= htmlspecialchars($search_query) ?></span>"</p>
                    <?php endif; ?>
                </div>

                <!-- الشبكة -->
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-8">
                    <?php foreach ($products as $prod): ?>
                        <div class="group relative flex flex-col rounded-2xl aura-glass transition-all duration-300 hover:shadow-[0_0_25px_rgba(147,51,234,0.3)] hover:-translate-y-2 overflow-hidden">
                            
                            <!-- صورة المنتج بترميز آمن -->
                            <div class="relative w-full aspect-square overflow-hidden bg-slate-950 flex items-center justify-center">
                                <img src="<?= htmlspecialchars($prod['image_url'] ?? 'assets/images/default-product.png') ?>" alt="<?= htmlspecialchars($prod['name']) ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                            </div>

                            <!-- تفاصيل المنتج -->
                            <div class="p-6 flex-grow flex flex-col justify-between">
                                <div>
                                    <!-- القسم بترميز آمن -->
                                    <span class="text-xs text-indigo-400 font-semibold uppercase tracking-wider">
                                        <?= htmlspecialchars($prod['category_name'] ?? 'عام') ?>
                                    </span>
                                    <h3 class="text-base font-bold text-white mt-1 group-hover:text-indigo-400 transition-colors line-clamp-1">
                                        <?= htmlspecialchars($prod['name']) ?>
                                    </h3>
                                    <p class="text-slate-400 text-xs mt-2 line-clamp-2">
                                        <?= htmlspecialchars($prod['description'] ?? '') ?>
                                    </p>
                                </div>
                                
                                <div class="mt-6">
                                    <!-- السعر -->
                                    <div class="flex items-baseline gap-2 mb-4">
                                        <span class="text-lg font-extrabold text-white">$<?= number_format($prod['price'], 2) ?></span>
                                    </div>

                                    <!-- الأزرار التفاعلية -->
                                    <div class="grid grid-cols-2 gap-2">
                                        <a href="product_detail.php?id=<?= (int)$prod['product_id'] ?>" class="inline-flex items-center justify-center px-3 py-2.5 rounded-xl text-xs font-semibold text-slate-300 bg-slate-800/80 hover:bg-slate-800 border border-slate-700/60 hover:border-slate-600 transition-all">
                                            عرض التفاصيل
                                        </a>
                                        <form action="cart_actions.php" method="POST" class="inline">
                                            <input type="hidden" name="action" value="add">
                                            <input type="hidden" name="product_id" value="<?= (int)$prod['product_id'] ?>">
                                            <button type="submit" class="inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl text-xs font-semibold text-white bg-gradient-to-r from-[#9333ea] to-[#06b6d4] hover:from-[#7e22ce] hover:to-[#0891b2] shadow-md shadow-[#9333ea]/30 hover:shadow-[0_0_15px_rgba(147,51,234,0.6)] transition-all duration-300 w-full">
                                                <i class="fas fa-shopping-cart text-[10px]"></i>
                                                أضف للسلة
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

    </div>
</main>

<!-- تذييل الصفحة المتناسق -->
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
