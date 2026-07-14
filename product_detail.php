<?php
// 1. تضمين ملف الاتصال
include 'includes/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. التحقق من وجود المعرف (id) وصحته
if (!isset($_GET['id']) || filter_var($_GET['id'], FILTER_VALIDATE_INT) === false) {
    // إعادة التوجيه إلى صفحة المنتجات إذا كان المعرف غير صالح أو مفقود
    header("Location: products.php");
    exit;
}

$product_id = (int)$_GET['id'];

// معالجة إضافة تقييم جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_review') {
    if (isset($_SESSION['user_id'])) {
        $rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
        $comment = trim($_POST['comment'] ?? '');
        if ($rating >= 1 && $rating <= 5 && !empty($comment)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
                $stmt->execute([$product_id, $_SESSION['user_id'], $rating, $comment]);
            } catch (PDOException $e) {
                // خطأ في الإدراج
            }
        }
    }
    header("Location: product_detail.php?id=" . $product_id);
    exit;
}

// تضمين الهيدر هنا لعدم حدوث خطأ في توجيه الهيدر
include 'includes/header.php';

// 3. جلب بيانات المنتج المحدد من قاعدة البيانات
try {
    $sql = "SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.category_id 
            WHERE p.product_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    // إذا لم يتم العثور على المنتج
    if (!$product) {
        $error_message = "عذراً، المنتج الذي تبحث عنه غير موجود أو قد يكون تم حذفه.";
    } else {
        // جلب التقييمات وحساب المتوسط
        $reviews = [];
        $avg_rating = 0;
        $total_reviews = 0;
        
        $stmt_reviews = $pdo->prepare("SELECT r.*, u.full_name FROM reviews r JOIN users u ON r.user_id = u.user_id WHERE r.product_id = ? ORDER BY r.created_at DESC");
        $stmt_reviews->execute([$product_id]);
        $reviews = $stmt_reviews->fetchAll();
        $total_reviews = count($reviews);
        
        if ($total_reviews > 0) {
            $sum = 0;
            foreach ($reviews as $rev) {
                $sum += $rev['rating'];
            }
            $avg_rating = round($sum / $total_reviews, 1);
        }
    }
} catch (PDOException $e) {
    $error_message = "حدث خطأ أثناء جلب بيانات المنتج. يرجى المحاولة لاحقاً.";
}
?>

<!-- عنوان تفاصيل المنتج والمسار العلوي -->
<div class="bg-slate-900/30 border-b border-slate-900 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-right flex items-center justify-between">
        <div>
            <span class="text-xs text-indigo-400 font-semibold uppercase tracking-wider">تفاصيل المنتج</span>
            <h1 class="text-2xl font-extrabold text-white mt-1">
                <?= isset($product) && $product ? htmlspecialchars($product['name']) : 'خطأ في الجلب' ?>
            </h1>
        </div>
        <!-- رابط العودة للخلف -->
        <a href="products.php" class="inline-flex items-center gap-2 text-sm text-slate-400 hover:text-white transition-colors">
            <span>العودة إلى المنتجات</span>
            <i class="fas fa-arrow-left"></i>
        </a>
    </div>
</div>

<main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <?php if (isset($error_message)): ?>
        <!-- واجهة الخطأ في حال عدم العثور على المنتج -->
        <div class="flex flex-col items-center justify-center text-center py-20 bg-slate-900/20 border border-slate-900 rounded-3xl p-8">
            <div class="w-20 h-20 bg-red-950/40 border border-red-900/50 rounded-2xl flex items-center justify-center text-red-500 mb-6">
                <i class="fas fa-exclamation-triangle text-3xl"></i>
            </div>
            <h3 class="text-xl font-bold text-white mb-2">المنتج غير موجود</h3>
            <p class="text-slate-400 max-w-sm mb-8 text-sm"><?= htmlspecialchars($error_message) ?></p>
            <a href="products.php" class="px-6 py-2.5 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white rounded-xl text-sm font-semibold transition-all">
                تصفح المنتجات الأخرى
            </a>
        </div>
    <?php else: ?>
        <!-- تخطيط تفاصيل المنتج المزدوج (Two-Column Layout) -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-12 lg:gap-16">
            
            <!-- العمود الأول: صورة المنتج الكبيرة (مع تأثير هفر تكبير) -->
            <div class="flex items-center justify-center bg-slate-900/40 border border-slate-800 rounded-3xl overflow-hidden p-6 aspect-square max-h-[500px]">
                <div class="relative w-full h-full rounded-2xl overflow-hidden bg-slate-950 flex items-center justify-center group">
                    <img src="<?= htmlspecialchars($product['image_url'] ?? 'assets/images/default-product.png') ?>" 
                         alt="<?= htmlspecialchars($product['name']) ?>" 
                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                </div>
            </div>

            <!-- العمود الثاني: تفاصيل المنتج وشراءه -->
            <div class="flex flex-col justify-between">
                <div>
                    <!-- فئة القسم -->
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 mb-4">
                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-400"></span>
                        <?= htmlspecialchars($product['category_name'] ?? 'عام') ?>
                    </span>

                    <!-- اسم المنتج -->
                    <h2 class="text-3xl font-extrabold text-white leading-tight mb-4">
                        <?= htmlspecialchars($product['name']) ?>
                    </h2>

                    <!-- التقييم -->
                    <div class="flex items-center gap-2 mb-4">
                        <div class="flex text-yellow-400 text-sm">
                            <?php for($i=1; $i<=5; $i++): ?>
                                <?php if($i <= round($avg_rating)): ?>
                                    <i class="fas fa-star"></i>
                                <?php else: ?>
                                    <i class="far fa-star"></i>
                                <?php endif; ?>
                            <?php endfor; ?>
                        </div>
                        <span class="text-slate-400 text-sm font-semibold">(<?= $avg_rating ?> من 5) - <?= $total_reviews ?> تقييم</span>
                    </div>

                    <!-- السعر -->
                    <div class="text-3xl font-extrabold text-indigo-400 mb-6">
                        $<?= number_format($product['price'], 2) ?>
                    </div>

                    <!-- الوصف الكامل للمنتج -->
                    <div class="border-t border-slate-900 pt-6 mb-8">
                        <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">الوصف والمواصفات</h4>
                        <p class="text-slate-300 text-sm leading-relaxed">
                            <?= nl2br(htmlspecialchars($product['description'] ?? 'لا يوجد وصف متاح لهذا المنتج حالياً.')) ?>
                        </p>
                    </div>

                    <!-- حالة المخزون -->
                    <div class="mb-6 flex items-center gap-2">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">الحالة:</span>
                        <?php if ($product['stock_quantity'] > 0): ?>
                            <span class="text-xs font-semibold text-emerald-400 bg-emerald-500/10 px-2.5 py-1 rounded-lg border border-emerald-500/20">
                                متوفر في المخزون (<?= $product['stock_quantity'] ?> وحدة)
                            </span>
                        <?php else: ?>
                            <span class="text-xs font-semibold text-rose-400 bg-rose-500/10 px-2.5 py-1 rounded-lg border border-rose-500/20">
                                نفذت الكمية
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- نموذج شراء وإضافة إلى السلة -->
                <div class="border-t border-slate-900 pt-6 mt-8">
                    <form action="cart_actions.php" method="POST" class="space-y-6">
                        <input type="hidden" name="product_id" value="<?= (int)$product['product_id'] ?>">
                        <input type="hidden" name="action" value="add">

                        <div class="flex flex-col sm:flex-row gap-4">
                            <!-- محدد الكمية -->
                            <div class="w-full sm:w-1/3">
                                <label for="quantity" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">الكمية</label>
                                <input type="number" 
                                       id="quantity" 
                                       name="quantity" 
                                       value="1" 
                                       min="1" 
                                       max="<?= (int)$product['stock_quantity'] ?>" 
                                       class="w-full bg-slate-950/60 border border-slate-800 focus:border-indigo-500 rounded-xl py-3 px-4 text-center text-slate-100 text-sm focus:outline-none transition-all"
                                       <?= ($product['stock_quantity'] <= 0) ? 'disabled' : '' ?>>
                            </div>

                            <!-- زر أضف إلى السلة -->
                            <div class="w-full sm:w-2/3 flex items-end">
                                <button type="submit" 
                                        class="w-full py-3.5 rounded-xl bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white text-sm font-semibold shadow-lg shadow-indigo-600/20 hover:shadow-indigo-600/30 transition-all hover:-translate-y-0.5 cursor-pointer flex items-center justify-center gap-2 disabled:opacity-55 disabled:cursor-not-allowed disabled:hover:transform-none"
                                        <?= ($product['stock_quantity'] <= 0) ? 'disabled' : '' ?>>
                                    <i class="fas fa-shopping-cart"></i>
                                    <span>أضف إلى السلة</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

            </div>
        </div>

        <!-- قسم التقييمات والمراجعات -->
        <div class="mt-16 border-t border-slate-800 pt-12">
            <h3 class="text-2xl font-extrabold text-white mb-8 flex items-center gap-3">
                <i class="fas fa-comments text-indigo-500"></i> تقييمات المنتج
            </h3>

            <!-- نموذج إضافة تقييم -->
            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="bg-slate-900/40 backdrop-blur-md border border-slate-800 rounded-2xl p-6 mb-10 shadow-xl">
                    <h4 class="text-lg font-bold text-slate-200 mb-4">أضف تقييمك</h4>
                    <form action="product_detail.php?id=<?= $product_id ?>" method="POST">
                        <input type="hidden" name="action" value="add_review">
                        
                        <div class="mb-4">
                            <label class="block text-sm font-semibold text-slate-400 mb-2">التقييم (عدد النجوم)</label>
                            <div class="flex flex-row-reverse justify-end items-center gap-1 text-2xl text-slate-600 star-rating">
                                <input type="radio" id="star5" name="rating" value="5" class="hidden" required />
                                <label for="star5" class="cursor-pointer hover:text-yellow-400 transition-colors"><i class="fas fa-star"></i></label>
                                
                                <input type="radio" id="star4" name="rating" value="4" class="hidden" />
                                <label for="star4" class="cursor-pointer hover:text-yellow-400 transition-colors"><i class="fas fa-star"></i></label>
                                
                                <input type="radio" id="star3" name="rating" value="3" class="hidden" />
                                <label for="star3" class="cursor-pointer hover:text-yellow-400 transition-colors"><i class="fas fa-star"></i></label>
                                
                                <input type="radio" id="star2" name="rating" value="2" class="hidden" />
                                <label for="star2" class="cursor-pointer hover:text-yellow-400 transition-colors"><i class="fas fa-star"></i></label>
                                
                                <input type="radio" id="star1" name="rating" value="1" class="hidden" />
                                <label for="star1" class="cursor-pointer hover:text-yellow-400 transition-colors"><i class="fas fa-star"></i></label>
                            </div>
                            <style>
                                .star-rating input:checked ~ label { color: #facc15; }
                                .star-rating label:hover, .star-rating label:hover ~ label { color: #facc15; }
                            </style>
                        </div>

                        <div class="mb-4">
                            <label for="comment" class="block text-sm font-semibold text-slate-400 mb-2">تعليقك</label>
                            <textarea id="comment" name="comment" rows="3" required
                                      class="w-full bg-slate-950/60 border border-slate-800 focus:border-purple-500 rounded-xl py-3 px-4 text-slate-100 text-sm focus:outline-none transition-all resize-none"
                                      placeholder="اكتب تجربتك مع هذا المنتج..."></textarea>
                        </div>

                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-500 hover:to-indigo-500 text-white text-sm font-semibold shadow-lg shadow-purple-600/20 hover:shadow-purple-600/30 transition-all hover:-translate-y-0.5 cursor-pointer flex items-center justify-center gap-2">
                            <i class="fas fa-paper-plane"></i>
                            إرسال التقييم
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <div class="bg-indigo-900/20 border border-indigo-500/30 rounded-2xl p-6 mb-10 text-center">
                    <p class="text-slate-300 mb-4">يجب عليك تسجيل الدخول لتتمكن من إضافة تقييم.</p>
                    <a href="login.php" class="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold transition-colors">
                        <i class="fas fa-sign-in-alt"></i> تسجيل الدخول
                    </a>
                </div>
            <?php endif; ?>

            <!-- قائمة التقييمات -->
            <div class="space-y-6">
                <?php if (empty($reviews)): ?>
                    <div class="text-center py-8 text-slate-500 bg-slate-900/20 rounded-2xl border border-slate-800/50">
                        لا توجد تقييمات لهذا المنتج حتى الآن. كن أول من يقيّمه!
                    </div>
                <?php else: ?>
                    <?php foreach ($reviews as $review): ?>
                        <div class="bg-slate-900/30 border border-slate-800 rounded-2xl p-5">
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <h5 class="text-slate-200 font-bold text-sm mb-1"><?= htmlspecialchars($review['full_name']) ?></h5>
                                    <div class="flex text-yellow-400 text-xs">
                                        <?php for($i=1; $i<=5; $i++): ?>
                                            <?php if($i <= $review['rating']): ?>
                                                <i class="fas fa-star"></i>
                                            <?php else: ?>
                                                <i class="far fa-star"></i>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <span class="text-xs text-slate-500"><?= date('Y-m-d', strtotime($review['created_at'])) ?></span>
                            </div>
                            <p class="text-slate-300 text-sm leading-relaxed">
                                <?= nl2br(htmlspecialchars($review['comment'])) ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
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
