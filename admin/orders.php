<?php
/* ---------------------------------------------------------------
   admin/orders.php
   إدارة الطلبات – لوحة تحكم المدير
   --------------------------------------------------------------- */

session_start();
require_once __DIR__ . '/../includes/config.php';

// حماية الوصول – يجب أن يكون المستخدم مديرًا
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$errors   = $_SESSION['errors'] ?? [];
$success  = $_SESSION['success'] ?? '';
unset($_SESSION['errors'], $_SESSION['success']);

// ---------- تحديث حالة الطلب ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $order_id = (int)($_POST['order_id'] ?? 0);
    $new_status  = trim($_POST['status'] ?? '');
    $validStatuses = ['pending', 'completed', 'cancelled'];
    if ($order_id <= 0 || !in_array($new_status, $validStatuses, true)) {
        $_SESSION['errors'] = ['بيانات غير صالحة لتحديث الحالة.'];
    } else {
        try {
            // صياغة الاستعلام المجهز باستخدام PDO بشكل سليم تماماً
            $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
            $stmt->execute([$new_status, $order_id]);
            
            // إرسال إشعار للزبون بتحديث الطلب
            $stmt_o = $pdo->prepare("SELECT user_id FROM orders WHERE order_id = ?");
            $stmt_o->execute([$order_id]);
            $user_id = $stmt_o->fetchColumn();
            
            if ($user_id) {
                $statusMapAr = [
                    'pending'   => 'قيد المعالجة ⏳',
                    'completed' => 'مكتمل ✅',
                    'cancelled' => 'ملغى ❌',
                    'shipped'   => 'تم الشحن 🚚',
                    'delivered' => 'تم التوصيل 📦'
                ];
                $statusAr = $statusMapAr[$new_status] ?? $new_status;
                $notif_title = "تحديث حالة الطلب 📦";
                $notif_msg = "تم تغيير حالة طلبك رقم #" . $order_id . " إلى: " . $statusAr;
                $stmt_n = $pdo->prepare("INSERT INTO user_notifications (user_id, title, message) VALUES (?, ?, ?)");
                $stmt_n->execute([$user_id, $notif_title, $notif_msg]);
            }

            $_SESSION['success'] = "تم تحديث حالة الطلب وإرسال إشعار للزبون بنجاح.";
        } catch (PDOException $e) {
            $_SESSION['errors'] = ['خطأ في تحديث الحالة: ' . $e->getMessage()];
        }
    }

    // تحديث العرض الحي (Redirect After POST)
    header("Location: orders.php");
    exit();
}

// ---------- جلب جميع الطلبات ----------
$orders = [];
try {
    $sql = "SELECT o.order_id, o.total_amount, o.status, o.order_date AS created_at, u.full_name AS user_name, u.email AS user_email
            FROM orders o
            JOIN users u ON o.user_id = u.user_id
            ORDER BY o.order_date DESC";
    $orders = $pdo->query($sql)->fetchAll();
} catch (PDOException $e) {
    $errors[] = 'خطأ في جلب الطلبات: ' . $e->getMessage();
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <h1 class="text-2xl font-extrabold text-white mb-6">إدارة الطلبات</h1>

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

    <div class="bg-slate-900/30 border border-slate-800 rounded-2xl overflow-hidden">
        <div class="p-4 border-b border-slate-800 flex justify-between items-center">
            <h2 class="text-lg font-bold text-white flex items-center gap-2"><i class="fas fa-receipt text-indigo-400"></i> جميع الطلبات</h2>
        </div>
        <?php if (empty($orders)): ?>
            <div class="p-8 text-center text-slate-500">لا توجد طلبات مسجلة.</div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-right text-sm">
                    <thead>
                        <tr class="text-slate-500 border-b border-slate-800 text-xs">
                            <th class="p-4 font-bold uppercase">#</th>
                            <th class="p-4 font-bold uppercase">العميل</th>
                            <th class="p-4 font-bold uppercase">المجموع</th>
                            <th class="p-4 font-bold uppercase">التاريخ</th>
                            <th class="p-4 font-bold uppercase">الحالة</th>
                            <th class="p-4 font-bold uppercase">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        <?php foreach ($orders as $order): ?>
                            <tr class="hover:bg-slate-900/20 transition-colors">
                                <td class="p-4 text-slate-300">#<?= $order['order_id'] ?></td>
                                <td class="p-4 text-slate-200 font-medium">
                                    <?= htmlspecialchars($order['user_name']) ?><br>
                                    <span class="text-xs text-slate-500"><?= htmlspecialchars($order['user_email']) ?></span>
                                </td>
                                <td class="p-4 text-slate-300">$<?= number_format($order['total_amount'], 2) ?></td>
                                <td class="p-4 text-slate-400">
                                    <?= htmlspecialchars(date('Y-m-d H:i', strtotime($order['created_at']))) ?>
                                </td>
                                <td class="p-4">
                                    <form method="POST" class="flex items-center flex-wrap gap-2">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                                        
                                        <select name="status"
                                                class="bg-slate-950/60 border border-slate-800 text-slate-200 rounded px-2 py-1 text-xs">
                                            <option value="pending"   <?= $order['status'] === 'pending'   ? 'selected' : '' ?>>قيد المعالجة</option>
                                            <option value="completed" <?= $order['status'] === 'completed' ? 'selected' : '' ?>>مكتمل</option>
                                            <option value="cancelled" <?= $order['status'] === 'cancelled' ? 'selected' : '' ?>>ملغى</option>
                                        </select>

                                        <button type="submit" name="submit"
                                                class="text-xs px-2 py-1 bg-indigo-600/10 text-indigo-400 rounded hover:bg-indigo-600/20">
                                            حفظ
                                        </button>
                                    </form>
                                </td>
                                <td class="p-4">
                                    <!-- يمكن إضافة زر تفاصيل أو حذف إذا رغبت -->
                                    <a href="order_detail.php?id=<?= $order['order_id'] ?>"
                                       class="text-xs px-2 py-1 bg-emerald-600/10 text-emerald-400 rounded hover:bg-emerald-600/20">
                                        تفاصيل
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
