<?php
/* ---------------------------------------------------------------
   admin/categories.php
   إدارة الأقسام (Categories) – لوحة تحكم المدير
   --------------------------------------------------------------- */

session_start();
require_once __DIR__ . '/../includes/config.php';

// حماية الوصول – يجب أن يكون المستخدم مديراً
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$errors   = [];
$success  = '';

// ---------- إضافة قسم جديد ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_category') {
    $name = trim($_POST['name'] ?? '');
    if ($name === '') {
        $errors[] = 'اسم القسم مطلوب.';
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO categories (name) VALUES (?)');
            $stmt->execute([$name]);
            $success = "تم إضافة القسم بنجاح.";
        } catch (PDOException $e) {
            $errors[] = 'خطأ في إضافة القسم: ' . $e->getMessage();
        }
    }
}

// ---------- حذف قسم ----------
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $catId = (int)$_GET['delete'];
    try {
        // قبل الحذف نتحقق من عدم وجود منتجات مرتبطة به
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
        $stmt->execute([$catId]);
        $linked = (int)$stmt->fetchColumn();
        if ($linked > 0) {
            $errors[] = "لا يمكن حذف القسم لأنه يحتوي على {$linked} منتجات. يرجى نقل أو حذف المنتجات أولاً.";
        } else {
            $stmt = $pdo->prepare('DELETE FROM categories WHERE category_id = ?');
            $stmt->execute([$catId]);
            $success = "تم حذف القسم بنجاح.";
        }
    } catch (PDOException $e) {
        $errors[] = 'خطأ في حذف القسم: ' . $e->getMessage();
    }
}

// ---------- تعديل قسم (عرض النموذج) ----------
$editCategory = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $catId = (int)$_GET['edit'];
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE category_id = ?');
    $stmt->execute([$catId]);
    $editCategory = $stmt->fetch();
}

// ---------- حفظ تعديل القسم ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_category') {
    $catId = (int)($_POST['category_id'] ?? 0);
    $name  = trim($_POST['name'] ?? '');
    if ($name === '') {
        $errors[] = 'اسم القسم مطلوب.';
    } else {
        try {
            $stmt = $pdo->prepare('UPDATE categories SET name = ? WHERE category_id = ?');
            $stmt->execute([$name, $catId]);
            $success = "تم تحديث اسم القسم بنجاح.";
            $editCategory = null; // إغلاق نموذج التعديل
        } catch (PDOException $e) {
            $errors[] = 'خطأ في تحديث القسم: ' . $e->getMessage();
        }
    }
}

// ---------- جلب جميع الأقسام ----------
$categories = [];
try {
    $categories = $pdo->query('SELECT * FROM categories ORDER BY category_id DESC')->fetchAll();
} catch (PDOException $e) {
    $errors[] = 'خطأ في جلب الأقسام: ' . $e->getMessage();
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <h1 class="text-2xl font-extrabold text-white mb-6">إدارة الأقسام</h1>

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

    <!-- نموذج إضافة / تعديل قسم -->
    <div class="bg-slate-900/30 border border-slate-800 rounded-2xl p-6 mb-8">
        <h2 class="text-lg font-bold text-white mb-4">
            <?= $editCategory ? 'تعديل القسم' : 'إضافة قسم جديد' ?>
        </h2>
        <form method="POST" class="grid grid-cols-1 gap-4">
            <input type="hidden" name="action" value="<?= $editCategory ? 'update_category' : 'add_category' ?>">
            <?php if ($editCategory): ?>
                <input type="hidden" name="category_id" value="<?= $editCategory['category_id'] ?>">
            <?php endif; ?>
            <label class="block">
                <span class="text-slate-400 text-sm mb-1">اسم القسم</span>
                <input type="text" name="name" required
                       class="w-full bg-slate-950/60 border border-slate-800 focus:border-indigo-500 rounded-xl py-2 px-3 text-slate-100"
                       value="<?= $editCategory ? htmlspecialchars($editCategory['name']) : '' ?>">
            </label>
            <button type="submit"
                    class="w-full py-2 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white rounded-xl font-semibold transition-all">
                <?= $editCategory ? 'حفظ التغييرات' : 'إضافة القسم' ?>
            </button>
        </form>
    </div>

    <!-- جدول عرض الأقسام -->
    <div class="bg-slate-900/30 border border-slate-800 rounded-2xl overflow-hidden">
        <div class="p-4 border-b border-slate-800 flex justify-between items-center">
            <h3 class="text-lg font-bold text-white flex items-center gap-2">
                <i class="fas fa-folder-open text-indigo-400"></i> جميع الأقسام
            </h3>
        </div>
        <?php if (empty($categories)): ?>
            <div class="p-8 text-center text-slate-500">لا توجد أقسام مسجلة.</div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-right text-sm">
                    <thead>
                        <tr class="text-slate-500 border-b border-slate-800 text-xs">
                            <th class="p-4 font-bold uppercase">المعرف</th>
                            <th class="p-4 font-bold uppercase">اسم القسم</th>
                            <th class="p-4 font-bold uppercase">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        <?php foreach ($categories as $cat): ?>
                            <tr class="hover:bg-slate-900/20 transition-colors">
                                <td class="p-4 text-slate-300">#<?= $cat['category_id'] ?></td>
                                <td class="p-4 text-slate-200 font-medium"><?= htmlspecialchars($cat['name']) ?></td>
                                <td class="p-4 flex items-center space-x-2 justify-end">
                                    <a href="?edit=<?= $cat['category_id'] ?>"
                                       class="px-3 py-1 text-xs bg-indigo-600/10 text-indigo-400 rounded hover:bg-indigo-600/20">
                                        تعديل
                                    </a>
                                    <a href="?delete=<?= $cat['category_id'] ?>"
                                       onclick="return confirm('هل تريد حذف هذا القسم؟');"
                                       class="px-3 py-1 text-xs bg-rose-600/10 text-rose-400 rounded hover:bg-rose-600/20">
                                        حذف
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
