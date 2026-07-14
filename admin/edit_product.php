<?php
/* ---------------------------------------------------------------
   admin/edit_product.php
   تعديل المنتج – لوحة تحكم المدير
   --------------------------------------------------------------- */

session_start();
require_once __DIR__ . '/../includes/config.php';

// حماية الوصول – يجب أن يكون المستخدم مديراً
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$errors   = [];
$success  = '';

// جلب رقم المنتج المطلوب تعديله
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// التحقق من وجود المنتج في قاعدة البيانات
try {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if (!$product) {
        header("Location: products.php");
        exit();
    }
} catch (PDOException $e) {
    die("خطأ في الاتصال بقاعدة البيانات: " . $e->getMessage());
}

// جلب الأقسام لعرضها في القائمة المنسدلة
try {
    $categories = $pdo->query("SELECT * FROM categories")->fetchAll();
} catch (PDOException $e) {
    $errors[] = "خطأ في جلب الأقسام: " . $e->getMessage();
}

// معالجة تعديل المنتج (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $price       = trim($_POST['price'] ?? '');
    $stock       = trim($_POST['stock'] ?? '');
    $category_id = trim($_POST['category_id'] ?? '');
    $image_url   = trim($_POST['image_url'] ?? '');

    // التحقق من صحة المدخلات
    if ($name === '' || $price === '' || $stock === '' || $category_id === '') {
        $errors[] = 'جميع الحقول المطلوبة يجب تعبئتها.';
    } elseif (!is_numeric($price) || $price < 0) {
        $errors[] = 'السعر غير صالح.';
    } elseif (!ctype_digit($stock) || $stock < 0) {
        $errors[] = 'كمية المخزون غير صالحة.';
    } else {
        try {
            $update = $pdo->prepare("UPDATE products SET name = ?, price = ?, stock_quantity = ?, category_id = ?, image_url = ? WHERE product_id = ?");
            $update->execute([$name, $price, $stock, $category_id, $image_url, $product_id]);
            header("Location: products.php?success_msg=" . urlencode("تم تحديث المنتج بنجاح."));
            exit();
        } catch (PDOException $e) {
            $errors[] = 'خطأ في تحديث البيانات: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="flex items-center justify-between mb-8">
        <h1 class="text-2xl font-extrabold text-white flex items-center gap-2">
            <i class="fas fa-edit text-indigo-400"></i> تعديل المنتج: <?= htmlspecialchars($product['name']) ?>
        </h1>
        <a href="products.php" class="text-sm font-semibold text-slate-400 hover:text-white flex items-center gap-1.5 transition-colors">
            <i class="fas fa-arrow-right text-xs"></i> العودة للمنتجات
        </a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="bg-rose-500/10 border border-rose-500/20 text-rose-400 text-sm rounded-xl p-4 mb-6 space-y-1">
            <?php foreach ($errors as $err): ?>
                <p class="flex items-center gap-1.5"><i class="fas fa-exclamation-circle text-[10px]"></i> <?= htmlspecialchars($err) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="bg-slate-900/30 border border-slate-800 rounded-2xl p-6 md:p-8 backdrop-blur-md shadow-xl">
        <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-6">
            
            <label class="block">
                <span class="text-slate-400 text-sm mb-2 block font-medium">اسم المنتج <span class="text-indigo-400">*</span></span>
                <input type="text" name="name" value="<?= htmlspecialchars($product['name']) ?>" required class="w-full bg-slate-950/60 border border-slate-800 focus:border-indigo-500 rounded-xl py-3 px-4 text-slate-100 placeholder-slate-700 focus:outline-none transition-all">
            </label>

            <label class="block">
                <span class="text-slate-400 text-sm mb-2 block font-medium">السعر (USD) <span class="text-indigo-400">*</span></span>
                <input type="number" step="0.01" name="price" value="<?= htmlspecialchars($product['price']) ?>" required class="w-full bg-slate-950/60 border border-slate-800 focus:border-indigo-500 rounded-xl py-3 px-4 text-slate-100 placeholder-slate-700 focus:outline-none transition-all">
            </label>

            <label class="block">
                <span class="text-slate-400 text-sm mb-2 block font-medium">الكمية المتوفرة (المخزون) <span class="text-indigo-400">*</span></span>
                <input type="number" name="stock" value="<?= htmlspecialchars($product['stock_quantity']) ?>" required class="w-full bg-slate-950/60 border border-slate-800 focus:border-indigo-500 rounded-xl py-3 px-4 text-slate-100 placeholder-slate-700 focus:outline-none transition-all">
            </label>

            <label class="block">
                <span class="text-slate-400 text-sm mb-2 block font-medium">القسم <span class="text-indigo-400">*</span></span>
                <select name="category_id" required class="w-full bg-slate-950/60 border border-slate-800 focus:border-indigo-500 rounded-xl py-3 px-4 text-slate-100 focus:outline-none transition-all">
                    <option value="">اختر القسم</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['category_id'] ?>" <?= $product['category_id'] == $cat['category_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="block md:col-span-2">
                <span class="text-slate-400 text-sm mb-2 block font-medium">رابط صورة المنتج</span>
                <input type="text" name="image_url" value="<?= htmlspecialchars($product['image_url'] ?? '') ?>" class="w-full bg-slate-950/60 border border-slate-800 focus:border-indigo-500 rounded-xl py-3 px-4 text-slate-100 placeholder-slate-600 focus:outline-none transition-all" placeholder="assets/images/product.jpg">
            </label>

            <div class="md:col-span-2 flex items-center gap-4 mt-4">
                <button type="submit" class="flex-1 py-3.5 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white rounded-xl font-bold shadow-lg shadow-indigo-600/20 hover:shadow-indigo-600/35 transition-all">
                    حفظ التغييرات
                </button>
                <a href="products.php" class="py-3.5 px-6 bg-slate-800 text-slate-300 hover:text-white rounded-xl font-semibold border border-slate-700/60 hover:border-slate-600 transition-colors">
                    إلغاء
                </a>
            </div>
        </form>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
