<?php
/* ---------------------------------------------------------------
   purchase_history.php
   سجل المشتريات الخاص بالعميل - أورا ستور
   --------------------------------------------------------------- */

session_start();
require_once 'includes/config.php';

// حماية الوصول – يجب أن يكون المستخدم مسجلاً للدخول
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// جلب طلبات المستخدم مرتبة من الأحدث إلى الأقدم بدون created_at
$orders = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC");
    $stmt->execute([$user_id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // fallback إذا كان اسم العمود order_id
    try {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY order_id DESC");
        $stmt->execute([$user_id]);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e2) {
        // التعامل مع الخطأ بصمت
    }
}

// ألوان شارات الحالات
$statusMap = [
    'pending'    => ['label' => 'قيد المعالجة', 'class' => 'bg-amber-500/10 text-amber-400 border-amber-500/20',   'icon' => 'fa-clock'],
    'processing' => ['label' => 'قيد التجهيز',  'class' => 'bg-blue-500/10 text-blue-400 border-blue-500/20',     'icon' => 'fa-box'],
    'preparing'  => ['label' => 'قيد التجهيز',  'class' => 'bg-blue-500/10 text-blue-400 border-blue-500/20',     'icon' => 'fa-box'],
    'shipped'    => ['label' => 'تم الشحن',      'class' => 'bg-purple-500/10 text-purple-400 border-purple-500/20','icon' => 'fa-truck'],
    'delivered'  => ['label' => 'تم التوصيل',   'class' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20','icon' => 'fa-check'],
    'completed'  => ['label' => 'مكتمل',         'class' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20','icon' => 'fa-check-double'],
    'cancelled'  => ['label' => 'ملغى',          'class' => 'bg-rose-500/10 text-rose-400 border-rose-500/20',    'icon' => 'fa-times'],
];

require_once 'includes/header.php';
?>

<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="mb-8 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-3xl font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-indigo-400 to-purple-400 flex items-center gap-3">
                <i class="fas fa-history text-indigo-400"></i> سجل المشتريات
            </h1>
            <p class="text-slate-400 mt-2">استعرض كافة طلباتك السابقة وتتبع حالتها واطبع فواتيرك.</p>
        </div>
    </div>

    <div class="bg-[#0b0f19]/80 backdrop-blur-xl border border-gray-800 rounded-2xl overflow-hidden shadow-[0_0_30px_rgba(0,0,0,0.3)]">
        <?php if (empty($orders)): ?>
            <div class="p-12 text-center flex flex-col items-center justify-center">
                <div class="w-20 h-20 rounded-full bg-slate-800/50 flex items-center justify-center mb-4 border border-slate-700">
                    <i class="fas fa-box-open text-3xl text-slate-500"></i>
                </div>
                <h3 class="text-lg font-bold text-slate-300 mb-2">لا توجد طلبات سابقة</h3>
                <p class="text-sm text-slate-500 mb-6">لم تقم بإجراء أي عمليات شراء حتى الآن.</p>
                <a href="products.php" class="px-6 py-2.5 bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-xl shadow-lg shadow-indigo-500/20 hover:-translate-y-0.5 transition-transform">تصفح المنتجات</a>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-right text-sm">
                    <thead>
                        <tr class="bg-slate-900/50 text-slate-400 border-b border-gray-800">
                            <th class="p-4 font-bold">رقم الطلب #</th>
                            <th class="p-4 font-bold">التاريخ</th>
                            <th class="p-4 font-bold">المبلغ الإجمالي</th>
                            <th class="p-4 font-bold">الحالة</th>
                            <th class="p-4 font-bold text-center">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-800">
                        <?php foreach ($orders as $order):
                            $statusKey  = strtolower($order['status'] ?? '');
                            $statusInfo = $statusMap[$statusKey] ?? ['label' => $statusKey, 'class' => 'bg-slate-800 text-slate-400 border-slate-700', 'icon' => 'fa-info-circle'];
                            $orderId    = $order['order_id'] ?? $order['id'] ?? '—';
                            $orderDate  = $order['order_date'] ?? $order['created_at'] ?? null;
                        ?>
                            <tr class="hover:bg-slate-800/30 transition-colors">
                                <td class="p-4 text-slate-300 font-bold">#<?= htmlspecialchars($orderId) ?></td>
                                <td class="p-4 text-slate-400 text-xs">
                                    <?php if ($orderDate): ?>
                                        <i class="far fa-calendar-alt mr-1"></i> <?= date('Y-m-d', strtotime($orderDate)) ?><br>
                                        <span class="text-[10px] text-slate-500"><?= date('H:i A', strtotime($orderDate)) ?></span>
                                    <?php else: ?>
                                        <span class="text-slate-500">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4 font-extrabold text-indigo-300">
                                    $<?= number_format($order['total_amount'] ?? 0, 2) ?>
                                </td>
                                <td class="p-4">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border <?= $statusInfo['class'] ?>">
                                        <i class="fas <?= $statusInfo['icon'] ?>"></i> <?= $statusInfo['label'] ?>
                                    </span>
                                </td>
                                <td class="p-4 text-center">
                                    <a href="order_detail.php?id=<?= $orderId ?>" class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 hover:bg-indigo-500/20 hover:text-indigo-300 transition-all font-semibold shadow-lg shadow-indigo-500/5 text-xs group">
                                        <i class="fas fa-file-invoice group-hover:scale-110 transition-transform"></i>
                                        📄 الفاتورة والطباعة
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

<?php require_once 'includes/footer.php'; ?>
