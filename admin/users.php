<?php
error_reporting(0);
ini_set('display_errors', 0);
/* ---------------------------------------------------------------
   admin/users.php  —  إدارة المستخدمين الكاملة
   --------------------------------------------------------------- */

session_start();
require_once __DIR__ . '/../includes/config.php';

// ── حماية الوصول
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// ── تأكيد وجود عمود status في جدول users
try {
    $pdo->exec("ALTER TABLE users ADD COLUMN status VARCHAR(20) DEFAULT 'active'");
} catch (PDOException $e) {}   // الحقل موجود مسبقاً

$super_admin_id = 1;           // معرف المدير الرئيسي المحمي من الحذف
$feedback       = [];          // ['type'=>'success|error','msg'=>'...']

// ════════════════════════════════════════════════════════════════
// معالجة الإجراءات (POST)
// ════════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action']  ?? '';
    $user_id = (int)($_POST['user_id'] ?? 0);

    // ── Action A: إضافة مدير جديد
    if ($action === 'add_admin') {
        $full_name = trim($_POST['full_name'] ?? '');
        $email     = trim($_POST['email']     ?? '');
        $password  = trim($_POST['password']  ?? '');
        $phone     = trim($_POST['phone']     ?? '');

        if (!$full_name || !$email || !$password) {
            $feedback = ['type' => 'error', 'msg' => 'يرجى ملء جميع الحقول الإلزامية.'];
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $feedback = ['type' => 'error', 'msg' => 'صيغة البريد الإلكتروني غير صحيحة.'];
        } elseif (strlen($password) < 6) {
            $feedback = ['type' => 'error', 'msg' => 'يجب أن تكون كلمة المرور 6 أحرف على الأقل.'];
        } else {
            // التحقق من عدم تكرار البريد
            $chk = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
            $chk->execute([$email]);
            if ($chk->fetchColumn()) {
                $feedback = ['type' => 'error', 'msg' => 'البريد الإلكتروني مسجل مسبقاً.'];
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $ins    = $pdo->prepare('INSERT INTO users (full_name, email, password, phone, role, status) VALUES (?, ?, ?, ?, \'admin\', \'active\')');
                $ins->execute([$full_name, $email, $hashed, $phone]);
                $feedback = ['type' => 'success', 'msg' => "تم إنشاء حساب المدير ({$full_name}) بنجاح."];
            }
        }
    }

    // ── Action B: تبديل حالة الحساب (حظر / تفعيل)
    elseif ($action === 'toggle_status' && $user_id) {
        $cur = $pdo->prepare('SELECT status FROM users WHERE user_id = ?');
        $cur->execute([$user_id]);
        $current_status = $cur->fetchColumn();
        $new_status = ($current_status === 'active') ? 'banned' : 'active';
        $upd = $pdo->prepare('UPDATE users SET status = ? WHERE user_id = ?');
        $upd->execute([$new_status, $user_id]);
        $label   = $new_status === 'banned' ? 'تم حظر الحساب' : 'تم تفعيل الحساب';
        $feedback = ['type' => 'success', 'msg' => $label . ' بنجاح.'];
    }

    // ── Action C: تغيير الدور (ترقية / تنزيل)
    elseif ($action === 'toggle_role' && $user_id && $user_id !== $super_admin_id) {
        $cur = $pdo->prepare('SELECT role FROM users WHERE user_id = ?');
        $cur->execute([$user_id]);
        $current_role = $cur->fetchColumn();
        $new_role = ($current_role === 'admin') ? 'customer' : 'admin';
        $upd = $pdo->prepare('UPDATE users SET role = ? WHERE user_id = ?');
        $upd->execute([$new_role, $user_id]);
        $label    = $new_role === 'admin' ? 'تمت الترقية إلى مدير' : 'تم التنزيل إلى مستخدم';
        $feedback = ['type' => 'success', 'msg' => $label . ' بنجاح.'];
    }

    // ── Action D: حذف المستخدم
    elseif ($action === 'delete_user' && $user_id && $user_id !== $super_admin_id) {
        $del = $pdo->prepare('DELETE FROM users WHERE user_id = ? AND user_id != ?');
        $del->execute([$user_id, $super_admin_id]);
        $feedback = ['type' => 'success', 'msg' => 'تم حذف الحساب بنجاح.'];
    } elseif ($action === 'delete_user' && $user_id === $super_admin_id) {
        $feedback = ['type' => 'error', 'msg' => 'لا يمكن حذف حساب المدير الرئيسي.'];
    }
}

// ════════════════════════════════════════════════════════════════
// إحصائيات المستخدمين
// ════════════════════════════════════════════════════════════════
$total_users   = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$active_users  = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn();
$banned_users  = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status = 'banned'")->fetchColumn();
$admin_count   = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();

// ════════════════════════════════════════════════════════════════
// جلب قائمة المستخدمين
// ════════════════════════════════════════════════════════════════
$search  = trim($_GET['search'] ?? '');
$filter  = $_GET['filter'] ?? 'all';

$where = "WHERE 1=1";
$params = [];

if ($search) {
    $where .= " AND (full_name LIKE ? OR email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($filter === 'admin') {
    $where .= " AND role = 'admin'";
} elseif ($filter === 'customer') {
    $where .= " AND role = 'customer'";
} elseif ($filter === 'banned') {
    $where .= " AND status = 'banned'";
}

$stmt = $pdo->prepare("SELECT user_id, full_name, email, phone, role, status, created_at FROM users $where ORDER BY user_id DESC");
$stmt->execute($params);
$users = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

    <!-- ── Page Title ──────────────────────────────────────── -->
    <div class="flex flex-col sm:flex-row justify-between items-center mb-8 gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-white flex items-center gap-3">
                <i class="fas fa-users text-purple-500"></i> إدارة المستخدمين
            </h1>
            <p class="text-slate-500 text-sm mt-1">إدارة كاملة لحسابات المتجر والمدراء</p>
        </div>
        <button onclick="document.getElementById('addAdminModal').classList.remove('hidden')"
                class="flex items-center gap-2 bg-purple-600 hover:bg-purple-500 text-white text-sm font-bold px-5 py-2.5 rounded-xl transition-all shadow-lg shadow-purple-600/20 hover:shadow-purple-600/40 cursor-pointer">
            <i class="fas fa-user-shield"></i> إضافة مدير جديد
        </button>
    </div>

    <!-- ── Feedback Alert ──────────────────────────────────── -->
    <?php if (!empty($feedback)): ?>
        <div class="mb-6 p-4 rounded-xl text-sm font-bold flex items-center gap-2
            <?= $feedback['type'] === 'success'
                ? 'bg-emerald-500/10 border border-emerald-500/30 text-emerald-400'
                : 'bg-rose-500/10 border border-rose-500/30 text-rose-400' ?>">
            <i class="fas <?= $feedback['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
            <?= htmlspecialchars($feedback['msg']) ?>
        </div>
    <?php endif; ?>

    <!-- ── Stats Cards ─────────────────────────────────────── -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
        <!-- Total -->
        <div class="bg-[#0b0f19]/70 backdrop-blur-md border border-gray-800 rounded-2xl p-5 flex items-center gap-4 shadow-xl">
            <div class="w-12 h-12 bg-indigo-500/10 border border-indigo-500/20 rounded-xl flex items-center justify-center text-indigo-400 text-xl">
                <i class="fas fa-users"></i>
            </div>
            <div>
                <p class="text-xs text-slate-500 font-bold uppercase tracking-wider">إجمالي المستخدمين</p>
                <p class="text-2xl font-extrabold text-white mt-0.5"><?= $total_users ?></p>
            </div>
        </div>
        <!-- Active -->
        <div class="bg-[#0b0f19]/70 backdrop-blur-md border border-gray-800 rounded-2xl p-5 flex items-center gap-4 shadow-xl">
            <div class="w-12 h-12 bg-emerald-500/10 border border-emerald-500/20 rounded-xl flex items-center justify-center text-emerald-400 text-xl">
                <i class="fas fa-user-check"></i>
            </div>
            <div>
                <p class="text-xs text-slate-500 font-bold uppercase tracking-wider">نشطون</p>
                <p class="text-2xl font-extrabold text-white mt-0.5"><?= $active_users ?></p>
            </div>
        </div>
        <!-- Banned -->
        <div class="bg-[#0b0f19]/70 backdrop-blur-md border border-gray-800 rounded-2xl p-5 flex items-center gap-4 shadow-xl">
            <div class="w-12 h-12 bg-rose-500/10 border border-rose-500/20 rounded-xl flex items-center justify-center text-rose-400 text-xl">
                <i class="fas fa-user-slash"></i>
            </div>
            <div>
                <p class="text-xs text-slate-500 font-bold uppercase tracking-wider">محظورون</p>
                <p class="text-2xl font-extrabold text-white mt-0.5"><?= $banned_users ?></p>
            </div>
        </div>
        <!-- Admins -->
        <div class="bg-[#0b0f19]/70 backdrop-blur-md border border-gray-800 rounded-2xl p-5 flex items-center gap-4 shadow-xl">
            <div class="w-12 h-12 bg-purple-500/10 border border-purple-500/20 rounded-xl flex items-center justify-center text-purple-400 text-xl">
                <i class="fas fa-user-shield"></i>
            </div>
            <div>
                <p class="text-xs text-slate-500 font-bold uppercase tracking-wider">المدراء</p>
                <p class="text-2xl font-extrabold text-white mt-0.5"><?= $admin_count ?></p>
            </div>
        </div>
    </div>

    <!-- ── Search & Filter Bar ─────────────────────────────── -->
    <div class="bg-[#0b0f19]/60 backdrop-blur-md border border-gray-800 rounded-xl p-4 mb-6 flex flex-col md:flex-row gap-4 items-center justify-between shadow-xl">
        <form method="GET" action="" class="relative w-full md:w-1/2">
            <i class="fas fa-search absolute right-3 top-1/2 -translate-y-1/2 text-gray-500"></i>
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                   placeholder="ابحث بالاسم أو البريد الإلكتروني..."
                   class="w-full bg-slate-900/80 border border-gray-700 text-white text-sm rounded-lg pl-4 pr-10 py-2.5 focus:outline-none focus:border-purple-500 transition-colors">
            <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
        </form>
        <div class="flex gap-2 flex-wrap">
            <?php
            $filters = ['all' => 'الكل', 'admin' => 'المدراء', 'customer' => 'المستخدمون', 'banned' => 'المحظورون'];
            foreach ($filters as $key => $label):
                $active_class = $filter === $key ? 'bg-purple-600 text-white' : 'text-gray-400 hover:text-white bg-slate-900/50 hover:bg-slate-800';
            ?>
                <a href="?filter=<?= $key ?>&search=<?= urlencode($search) ?>"
                   class="<?= $active_class ?> px-4 py-1.5 text-sm font-bold rounded-lg border border-gray-800 transition-all">
                    <?= $label ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ── Users Table ─────────────────────────────────────── -->
    <div class="bg-[#0b0f19]/60 backdrop-blur-md border border-gray-800 rounded-2xl shadow-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-right">
                <thead>
                    <tr class="border-b border-gray-800 text-xs text-slate-500 uppercase tracking-wider">
                        <th class="p-4 font-bold">#</th>
                        <th class="p-4 font-bold">الاسم الكامل</th>
                        <th class="p-4 font-bold">البريد الإلكتروني</th>
                        <th class="p-4 font-bold">الدور</th>
                        <th class="p-4 font-bold">الحالة</th>
                        <th class="p-4 font-bold">تاريخ التسجيل</th>
                        <th class="p-4 font-bold text-center">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-800/60">
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="7" class="p-12 text-center text-slate-500">
                                <i class="fas fa-users text-3xl text-gray-700 mb-3 block"></i>
                                لا توجد نتائج مطابقة.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $u):
                            $is_super  = $u['user_id'] == $super_admin_id;
                            $is_admin  = $u['role'] === 'admin';
                            $is_banned = ($u['status'] ?? 'active') === 'banned';
                        ?>
                        <tr class="hover:bg-slate-900/30 transition-colors <?= $is_banned ? 'opacity-60' : '' ?>">
                            <td class="p-4 text-slate-500 font-mono text-xs">#<?= $u['user_id'] ?></td>
                            <td class="p-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs shrink-0
                                        <?= $is_admin ? 'bg-purple-500/20 text-purple-400 border border-purple-500/30' : 'bg-indigo-500/20 text-indigo-400 border border-indigo-500/30' ?>">
                                        <?= mb_strtoupper(mb_substr($u['full_name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <p class="font-bold text-white text-sm"><?= htmlspecialchars($u['full_name']) ?></p>
                                        <?php if ($u['phone']): ?>
                                            <p class="text-xs text-slate-500"><?= htmlspecialchars($u['phone']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td class="p-4 text-slate-400 text-xs"><?= htmlspecialchars($u['email']) ?></td>
                            <td class="p-4">
                                <?php if ($is_admin): ?>
                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2.5 py-1 rounded-full bg-purple-500/10 text-purple-400 border border-purple-500/30 shadow-[0_0_8px_rgba(168,85,247,0.15)]">
                                        <i class="fas fa-shield-alt text-[8px]"></i> مدير
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2.5 py-1 rounded-full bg-indigo-500/10 text-indigo-400 border border-indigo-500/30">
                                        <i class="fas fa-user text-[8px]"></i> مستخدم
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="p-4">
                                <?php if ($is_banned): ?>
                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2.5 py-1 rounded-full bg-rose-500/10 text-rose-400 border border-rose-500/30">
                                        <i class="fas fa-ban text-[8px]"></i> محظور
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                                        <i class="fas fa-circle text-[6px]"></i> نشط
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="p-4 text-slate-500 text-xs">
                                <?= isset($u['created_at']) ? date('d M Y', strtotime($u['created_at'])) : '—' ?>
                            </td>
                            <td class="p-4">
                                <div class="flex items-center justify-center gap-1.5 flex-wrap">

                                    <!-- Toggle Status -->
                                    <?php if (!$is_super): ?>
                                    <form method="POST" action="">
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                                        <button type="submit"
                                                onclick="return confirm('<?= $is_banned ? 'تفعيل هذا الحساب؟' : 'حظر هذا الحساب؟' ?>')"
                                                class="text-[10px] font-bold px-2.5 py-1.5 rounded-lg transition-all cursor-pointer
                                                <?= $is_banned
                                                    ? 'bg-emerald-500/10 text-emerald-400 hover:bg-emerald-500 hover:text-white border border-emerald-500/30'
                                                    : 'bg-rose-500/10 text-rose-400 hover:bg-rose-500 hover:text-white border border-rose-500/30' ?>">
                                            <i class="fas <?= $is_banned ? 'fa-user-check' : 'fa-ban' ?>"></i>
                                            <?= $is_banned ? 'تفعيل' : 'حظر' ?>
                                        </button>
                                    </form>

                                    <!-- Toggle Role -->
                                    <form method="POST" action="">
                                        <input type="hidden" name="action" value="toggle_role">
                                        <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                                        <button type="submit"
                                                onclick="return confirm('<?= $is_admin ? 'تنزيل إلى مستخدم عادي؟' : 'ترقية إلى مدير؟' ?>')"
                                                class="text-[10px] font-bold px-2.5 py-1.5 rounded-lg transition-all cursor-pointer
                                                <?= $is_admin
                                                    ? 'bg-amber-500/10 text-amber-400 hover:bg-amber-500 hover:text-white border border-amber-500/30'
                                                    : 'bg-purple-500/10 text-purple-400 hover:bg-purple-500 hover:text-white border border-purple-500/30' ?>">
                                            <i class="fas <?= $is_admin ? 'fa-user-minus' : 'fa-user-shield' ?>"></i>
                                            <?= $is_admin ? 'تنزيل' : 'ترقية' ?>
                                        </button>
                                    </form>

                                    <!-- Delete -->
                                    <form method="POST" action="">
                                        <input type="hidden" name="action" value="delete_user">
                                        <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                                        <button type="submit"
                                                onclick="return confirm('هل أنت متأكد من حذف هذا الحساب نهائياً؟ لا يمكن التراجع.')"
                                                class="text-[10px] font-bold px-2.5 py-1.5 rounded-lg bg-gray-800/60 text-slate-400 hover:bg-rose-600 hover:text-white border border-gray-700 transition-all cursor-pointer">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                    <?php else: ?>
                                        <span class="text-[10px] text-slate-600 italic">مدير رئيسي محمي</span>
                                    <?php endif; ?>

                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <!-- Table Footer -->
        <div class="border-t border-gray-800 px-4 py-3 text-xs text-slate-500 flex items-center justify-between">
            <span>إجمالي النتائج: <span class="text-white font-bold"><?= count($users) ?></span> مستخدم</span>
            <span class="flex items-center gap-1"><i class="fas fa-shield-alt text-purple-500 text-[10px]"></i> جميع العمليات محمية بـ PDO Prepared Statements</span>
        </div>
    </div>

</div><!-- /container -->

<!-- ════════════════════════════════════════════════════════════
     Modal: إضافة مدير جديد
════════════════════════════════════════════════════════════ -->
<div id="addAdminModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/60 backdrop-blur-sm">
    <div class="backdrop-blur-xl bg-[#0b0f19]/95 border border-gray-800 rounded-2xl max-w-md w-full p-7 shadow-2xl relative mx-4">
        <!-- Header -->
        <div class="flex justify-between items-center mb-6 border-b border-gray-800 pb-4">
            <h2 class="text-lg font-extrabold text-white flex items-center gap-2">
                <i class="fas fa-user-shield text-purple-500"></i> إضافة مدير جديد
            </h2>
            <button onclick="document.getElementById('addAdminModal').classList.add('hidden')"
                    class="text-gray-400 hover:text-white transition-colors text-xl cursor-pointer">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <!-- Form -->
        <form method="POST" action="" class="space-y-4">
            <input type="hidden" name="action" value="add_admin">
            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1.5">الاسم الكامل <span class="text-rose-500">*</span></label>
                <input type="text" name="full_name" required placeholder="اسم المدير الجديد"
                       class="w-full bg-slate-900 border border-gray-700 focus:border-purple-500 text-white rounded-xl py-2.5 px-4 text-sm focus:outline-none transition-colors">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1.5">البريد الإلكتروني <span class="text-rose-500">*</span></label>
                <input type="email" name="email" required placeholder="admin@example.com"
                       class="w-full bg-slate-900 border border-gray-700 focus:border-purple-500 text-white rounded-xl py-2.5 px-4 text-sm focus:outline-none transition-colors">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1.5">كلمة المرور <span class="text-rose-500">*</span></label>
                <input type="password" name="password" required placeholder="6 أحرف على الأقل"
                       class="w-full bg-slate-900 border border-gray-700 focus:border-purple-500 text-white rounded-xl py-2.5 px-4 text-sm focus:outline-none transition-colors">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1.5">رقم الهاتف</label>
                <input type="text" name="phone" placeholder="05xxxxxxxx"
                       class="w-full bg-slate-900 border border-gray-700 focus:border-purple-500 text-white rounded-xl py-2.5 px-4 text-sm focus:outline-none transition-colors">
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="document.getElementById('addAdminModal').classList.add('hidden')"
                        class="px-4 py-2 text-sm text-slate-400 hover:text-white hover:bg-slate-800 rounded-xl transition-colors cursor-pointer">
                    إلغاء
                </button>
                <button type="submit"
                        class="px-5 py-2 bg-purple-600 hover:bg-purple-500 text-white text-sm font-bold rounded-xl transition-all shadow-lg shadow-purple-600/20 cursor-pointer">
                    <i class="fas fa-user-plus mr-1"></i> إنشاء الحساب
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
