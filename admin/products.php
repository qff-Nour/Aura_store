<?php
/* ---------------------------------------------------------------
   admin/products.php
   إدارة المنتجات – لوحة تحكم المدير
   --------------------------------------------------------------- */

session_start();
require_once __DIR__ . '/../includes/config.php';

// حماية الوصول – يجب أن يكون المستخدم مديراً
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$errors   = [];
$success  = $_GET['success_msg'] ?? '';

// ---------- إضافة منتج جديد ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_product') {
    $name        = trim($_POST['name'] ?? '');
    $price       = trim($_POST['price'] ?? '');
    $stock       = trim($_POST['stock'] ?? '');
    $category_id = trim($_POST['category_id'] ?? '');
    $image_url   = trim($_POST['image_url'] ?? '');

    // تحقق أساسي من القيم
    if ($name === '' || $price === '' || $stock === '' || $category_id === '') {
        $errors[] = 'جميع الحقول المطلوبة يجب تعبئتها.';
    } elseif (!is_numeric($price) || $price < 0) {
        $errors[] = 'السعر غير صالح.';
    } elseif (!ctype_digit($stock) || $stock < 0) {
        $errors[] = 'كمية المخزون غير صالحة.';
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO products (name, price, stock_quantity, category_id, image_url) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$name, $price, $stock, $category_id, $image_url]);
            $success = "تم إضافة المنتج بنجاح.";
        } catch (PDOException $e) {
            $errors[] = 'خطأ في إضافة المنتج: ' . $e->getMessage();
        }
    }
}

// ---------- حذف منتج ----------
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $prodId = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare('DELETE FROM products WHERE product_id = ?');
        $stmt->execute([$prodId]);
        $success = "تم حذف المنتج بنجاح.";
    } catch (PDOException $e) {
        $errors[] = 'خطأ في حذف المنتج: ' . $e->getMessage();
    }
}

// ---------- جلب جميع المنتجات ----------
$products = [];
try {
    $sql = "SELECT p.*, c.name AS category_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.category_id
            ORDER BY p.product_id DESC";
    $products = $pdo->query($sql)->fetchAll();
} catch (PDOException $e) {
    $errors[] = 'خطأ في جلب المنتجات: ' . $e->getMessage();
}

// ---------- جلب جميع الأقسام للاستخدام في القائمة المنسدلة ----------
$categories = [];
try {
    $categories = $pdo->query('SELECT * FROM categories ORDER BY name ASC')->fetchAll();
} catch (PDOException $e) {
    $errors[] = 'خطأ في جلب الأقسام: ' . $e->getMessage();
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <h1 class="text-2xl font-extrabold text-white mb-6">إدارة المنتجات</h1>

    <?php if ($success): ?>
        <div class="bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-sm rounded-xl p-4 mb-4 flex items-center gap-2">
            <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="bg-rose-500/10 border border-rose-500/20 text-rose-400 text-sm rounded-xl p-4 mb-4 space-y-1">
            <?php foreach ($errors as $err): ?>
                <p class="flex items-center gap-1.5"><i class="fas fa-exclamation-circle text-[10px]"></i> <?= htmlspecialchars($err) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- نموذج إضافة منتج جديد -->
    <div class="bg-slate-900/30 border border-slate-800 rounded-2xl p-6 mb-8">
        <h2 class="text-lg font-bold text-white mb-4">إضافة منتج جديد</h2>
        <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <input type="hidden" name="action" value="add_product">
            <label class="block">
                <span class="text-slate-400 text-sm mb-1">اسم المنتج</span>
                <input type="text" name="name" required class="w-full bg-slate-950/60 border border-slate-800 focus:border-indigo-500 rounded-xl py-2 px-3 text-slate-100">
            </label>
            <label class="block">
                <span class="text-slate-400 text-sm mb-1">السعر (USD)</span>
                <input type="number" step="0.01" name="price" required class="w-full bg-slate-950/60 border border-slate-800 focus:border-indigo-500 rounded-xl py-2 px-3 text-slate-100">
            </label>
            <label class="block">
                <span class="text-slate-400 text-sm mb-1">الكمية المتوفرة</span>
                <input type="number" name="stock" required class="w-full bg-slate-950/60 border border-slate-800 focus:border-indigo-500 rounded-xl py-2 px-3 text-slate-100">
            </label>
            <label class="block">
                <span class="text-slate-400 text-sm mb-1">القسم</span>
                <select name="category_id" required class="w-full bg-slate-950/60 border border-slate-800 focus:border-indigo-500 rounded-xl py-2 px-3 text-slate-100">
                    <option value="">اختر القسم</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['category_id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="block md:col-span-2">
                <span class="text-slate-400 text-sm mb-1">رابط صورة المنتج (اختياري)</span>
                <input type="text" name="image_url" class="w-full bg-slate-950/60 border border-slate-800 focus:border-indigo-500 rounded-xl py-2 px-3 text-slate-100" placeholder="assets/images/product.jpg">
            </label>
            <button type="submit" class="col-span-2 w-full py-3 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white rounded-xl font-semibold transition-all">
                إضافة المنتج
            </button>
        </form>
    </div>

    <!-- جدول المنتجات -->
    <div class="bg-slate-900/30 border border-slate-800 rounded-2xl overflow-hidden">
        <?php if (empty($products)): ?>
            <div class="p-12 text-center text-slate-500">لا توجد منتجات مسجلة.</div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-right text-sm">
                    <thead>
                        <tr class="text-slate-500 border-b border-slate-800 text-xs">
                            <th class="p-4 font-bold uppercase">الصورة</th>
                            <th class="p-4 font-bold uppercase">المنتج</th>
                            <th class="p-4 font-bold uppercase">القسم</th>
                            <th class="p-4 font-bold uppercase">السعر</th>
                            <th class="p-4 font-bold uppercase">المخزون</th>
                            <th class="p-4 font-bold uppercase text-center">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        <?php foreach ($products as $prod): ?>
                            <tr class="hover:bg-slate-900/20 transition-colors">
                                <td class="p-4">
                                    <div class="w-12 h-12 rounded-lg bg-slate-950 border border-slate-800 overflow-hidden flex items-center justify-center">
                                        <img src="../<?= htmlspecialchars($prod['image_url'] ?? 'assets/images/default-product.png') ?>" alt="منتج" class="w-full h-full object-cover">
                                    </div>
                                </td>
                                <td class="p-4">
                                    <div class="font-medium text-white"><?= htmlspecialchars($prod['name']) ?></div>
                                    <div class="text-xs text-slate-500">ID: #<?= $prod['product_id'] ?></div>
                                </td>
                                <td class="p-4 text-slate-300"><?= htmlspecialchars($prod['category_name'] ?? 'غير مصنف') ?></td>
                                <td class="p-4 font-bold text-indigo-400">$<?= number_format($prod['price'], 2) ?></td>
                                <td class="p-4">
                                    <?php if ($prod['stock_quantity'] > 5): ?>
                                        <span class="text-xs font-semibold text-emerald-400 bg-emerald-500/10 px-2.5 py-1 rounded border border-emerald-500/20"><?= $prod['stock_quantity'] ?> وحدة</span>
                                    <?php elseif ($prod['stock_quantity'] > 0): ?>
                                        <span class="text-xs font-semibold text-amber-400 bg-amber-500/10 px-2.5 py-1 rounded border border-amber-500/20">منخفض (<?= $prod['stock_quantity'] ?>)</span>
                                    <?php else: ?>
                                        <span class="text-xs font-semibold text-rose-400 bg-rose-500/10 px-2.5 py-1 rounded border border-rose-500/20">نفذت الكمية</span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4 flex items-center justify-center gap-2">
                                    <a href="edit_product.php?id=<?= $prod['product_id'] ?>" class="p-2 text-indigo-400 hover:text-white hover:bg-indigo-500/10 rounded" title="تعديل">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="?delete=<?= $prod['product_id'] ?>" onclick="return confirm('هل تريد حذف هذا المنتج؟');" class="p-2 text-rose-400 hover:text-white hover:bg-rose-500/10 rounded" title="حذف">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
