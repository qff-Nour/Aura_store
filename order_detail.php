<?php
/* ---------------------------------------------------------------
   order_detail.php
   صفحة تفاصيل الطلب والفاتورة الذكية - أورا ستور
   --------------------------------------------------------------- */

require_once 'includes/config.php';

if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id  = (int)$_SESSION['user_id'];
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($order_id <= 0) { header("Location: purchase_history.php"); exit; }

// جلب بيانات الطلب
try {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ? AND user_id = ?");
    $stmt->execute([$order_id, $user_id]);
    $order = $stmt->fetch();

    if (!$order) { header("Location: purchase_history.php"); exit; }

    // جلب منتجات الطلب
    $stmt_items = $pdo->prepare("
        SELECT oi.*, p.name, p.image_url
        FROM order_items oi
        JOIN products p ON oi.product_id = p.product_id
        WHERE oi.order_id = ?
    ");
    $stmt_items->execute([$order_id]);
    $order_items = $stmt_items->fetchAll();

} catch (PDOException $e) {
    $order_items = [];
    $order = $order ?? [];
}

// حساب خطوة التتبع
$status = strtolower($order['status'] ?? 'pending');
$step = 1;
if (in_array($status, ['processing', 'preparing']))              $step = 2;
elseif (in_array($status, ['shipped', 'on the way']))            $step = 3;
elseif (in_array($status, ['delivered', 'completed']))           $step = 4;

$progress_pct = $step * 25;

// رابط التحقق للـ QR Code
$protocol         = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$verification_url = $protocol . $_SERVER['HTTP_HOST'] . "/ecommerce-project/verify_order.php?id=" . $order_id;

// التاريخ
$order_date_raw = $order['order_date'] ?? $order['created_at'] ?? null;
$order_date_fmt = $order_date_raw ? date('Y/m/d', strtotime($order_date_raw)) : '—';
$order_time_fmt = $order_date_raw ? date('h:i A', strtotime($order_date_raw)) : '—';

$statusLabels = [
    'pending'    => ['قيد الانتظار',  'amber'],
    'processing' => ['قيد التجهيز',  'blue'],
    'preparing'  => ['قيد التجهيز',  'blue'],
    'shipped'    => ['تم الشحن',     'purple'],
    'delivered'  => ['تم التوصيل',  'emerald'],
    'completed'  => ['مكتمل',        'emerald'],
    'cancelled'  => ['ملغى',         'rose'],
];
$sl = $statusLabels[$status] ?? ['غير محدد', 'slate'];

include 'includes/header.php';
?>

<!-- ============================================================
     أنماط CSS الخاصة بالصفحة والطباعة
     ============================================================ -->
<style>
/* ── خط الطباعة ── */
@media print {
    header, footer, nav,
    #chatbot-toggle-btn, #chatbot-window,
    .print-hidden, .no-print { display: none !important; }

    * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }

    body, html { background: #fff !important; color: #000 !important; font-family: 'Cairo', sans-serif; }

    @page { margin: 1.5cm; size: A4 portrait; }

    main { padding: 0 !important; max-width: 100% !important; }

    .invoice-card {
        border: 1px solid #e2e8f0 !important;
        box-shadow: none !important;
        background: #fff !important;
        border-radius: 8px !important;
        page-break-inside: avoid;
    }

    .invoice-header-bar {
        background: #1e1b4b !important;
        color: #fff !important;
        -webkit-print-color-adjust: exact !important;
    }

    .print-table th { background: #f1f5f9 !important; color: #0f172a !important; }
    .print-table td { color: #1e293b !important; }
    .print-table tr { border-bottom: 1px solid #e2e8f0 !important; }

    .status-badge { border: 1px solid #a5b4fc !important; color: #3730a3 !important; background: #eef2ff !important; }

    .total-row { background: #f8fafc !important; border-top: 2px solid #6366f1 !important; }

    .tracker-section { display: none !important; }
    .back-btn         { display: none !important; }
}
</style>

<!-- ============================================================
     Hero Header – شريط رأس الصفحة (يُخفى عند الطباعة)
     ============================================================ -->
<div class="bg-gradient-to-r from-slate-900 via-indigo-950/40 to-slate-900 border-b border-slate-800 py-8 print-hidden">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <a href="purchase_history.php" class="back-btn inline-flex items-center gap-2 text-xs text-slate-500 hover:text-indigo-400 transition-colors mb-3">
                <i class="fas fa-arrow-right"></i> العودة إلى سجل المشتريات
            </a>
            <h1 class="text-2xl font-extrabold text-white">
                فاتورة الطلب <span class="text-indigo-400">#<?= htmlspecialchars($order_id) ?></span>
            </h1>
            <p class="text-slate-400 text-sm mt-1"><?= $order_date_fmt ?> — <?= $order_time_fmt ?></p>
        </div>
        <button onclick="window.print()" class="print-hidden inline-flex items-center gap-2 px-6 py-3 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white rounded-xl shadow-lg shadow-indigo-600/20 font-bold text-sm transition-all hover:-translate-y-0.5">
            <i class="fas fa-print"></i> طباعة الفاتورة
        </button>
    </div>
</div>

<main class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

    <!-- ============================================================
         بطاقة الفاتورة الزجاجية الرئيسية
         ============================================================ -->
    <div class="invoice-card bg-[#0b0f19]/80 backdrop-blur-xl border border-slate-800 rounded-3xl overflow-hidden shadow-[0_0_60px_rgba(99,102,241,0.08)] mb-10">

        <!-- Header البطاقة: شعار + معلومات + QR -->
        <div class="invoice-header-bar bg-gradient-to-r from-indigo-900/80 to-purple-900/60 border-b border-indigo-800/40 p-6 sm:p-8">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-6">

                <!-- الجانب الأيمن: الشعار ومعلومات الطلب -->
                <div>
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-indigo-500 to-purple-500 flex items-center justify-center shadow-lg shadow-indigo-500/40">
                            <i class="fas fa-shopping-bag text-white text-lg"></i>
                        </div>
                        <div>
                            <p class="text-xl font-extrabold text-white leading-tight">أورا <span class="text-indigo-300">ستور</span></p>
                            <p class="text-xs text-indigo-300/70">Aura Store — فاتورة رسمية</p>
                        </div>
                    </div>
                    <div class="space-y-1.5 text-sm">
                        <div class="flex items-center gap-2 text-slate-300">
                            <i class="fas fa-hashtag text-indigo-400 text-xs w-4"></i>
                            <span>رقم الطلب: <strong class="text-white">#<?= htmlspecialchars($order_id) ?></strong></span>
                        </div>
                        <div class="flex items-center gap-2 text-slate-300">
                            <i class="far fa-calendar text-indigo-400 text-xs w-4"></i>
                            <span>التاريخ: <strong class="text-white"><?= $order_date_fmt ?></strong></span>
                        </div>
                        <div class="flex items-center gap-2 text-slate-300">
                            <i class="far fa-clock text-indigo-400 text-xs w-4"></i>
                            <span>الوقت: <strong class="text-white"><?= $order_time_fmt ?></strong></span>
                        </div>
                        <div class="flex items-center gap-2 mt-2">
                            <i class="fas fa-circle text-xs w-4 text-<?= $sl[1] ?>-400"></i>
                            <span class="status-badge inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-<?= $sl[1] ?>-500/15 text-<?= $sl[1] ?>-400 border border-<?= $sl[1] ?>-500/30">
                                <?= $sl[0] ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- الجانب الأيسر: QR Code -->
                <div class="flex flex-col items-center gap-2 shrink-0">
                    <div class="bg-white p-2.5 rounded-2xl shadow-[0_0_20px_rgba(99,102,241,0.3)] border-2 border-indigo-400/30">
                        <div id="qrcode" class="w-[120px] h-[120px] flex items-center justify-center"></div>
                    </div>
                    <p class="text-[10px] text-indigo-300/60 text-center">امسح للتحقق من الطلب</p>
                </div>

            </div>
        </div>

        <!-- جدول المنتجات -->
        <div class="p-6 sm:p-8">
            <h2 class="text-base font-bold text-white mb-5 flex items-center gap-2">
                <i class="fas fa-box text-indigo-400"></i> المنتجات المطلوبة
            </h2>

            <div class="overflow-x-auto rounded-xl border border-slate-800">
                <table class="print-table w-full text-sm text-right">
                    <thead>
                        <tr class="bg-slate-900/60 border-b border-slate-800 text-slate-400 text-xs uppercase tracking-wide">
                            <th class="p-4 font-bold">المنتج</th>
                            <th class="p-4 font-bold text-center">الكمية</th>
                            <th class="p-4 font-bold text-center">سعر الوحدة</th>
                            <th class="p-4 font-bold text-center">الإجمالي</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        <?php
                        $subtotal = 0;
                        foreach ($order_items as $item):
                            $line_total = ($item['unit_price'] ?? 0) * ($item['quantity'] ?? 1);
                            $subtotal += $line_total;
                        ?>
                        <tr class="hover:bg-slate-800/20 transition-colors">
                            <td class="p-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-12 h-12 rounded-xl overflow-hidden bg-slate-900 border border-slate-700 shrink-0">
                                        <img src="<?= htmlspecialchars($item['image_url'] ?? 'assets/images/default-product.png') ?>"
                                             alt="<?= htmlspecialchars($item['name']) ?>"
                                             class="w-full h-full object-cover">
                                    </div>
                                    <span class="font-semibold text-slate-200"><?= htmlspecialchars($item['name']) ?></span>
                                </div>
                            </td>
                            <td class="p-4 text-center">
                                <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-indigo-500/10 border border-indigo-500/20 text-indigo-300 font-bold text-xs">
                                    <?= (int)$item['quantity'] ?>
                                </span>
                            </td>
                            <td class="p-4 text-center text-slate-300 font-medium">
                                $<?= number_format($item['unit_price'] ?? 0, 2) ?>
                            </td>
                            <td class="p-4 text-center font-extrabold text-white">
                                $<?= number_format($line_total, 2) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <!-- صف الإجمالي -->
                    <tfoot>
                        <tr class="total-row bg-indigo-900/20 border-t-2 border-indigo-500/30">
                            <td colspan="3" class="p-4 text-right font-bold text-slate-300 text-sm">
                                <span class="flex items-center justify-end gap-2">
                                    <i class="fas fa-wallet text-indigo-400"></i> المجموع الكلي
                                </span>
                            </td>
                            <td class="p-4 text-center text-2xl font-extrabold text-indigo-400 tracking-tight">
                                $<?= number_format($order['total_amount'] ?? $subtotal, 2) ?>
                            </td>
                        </tr>
                        <tr class="bg-slate-900/20">
                            <td colspan="3" class="p-4 text-right text-xs text-slate-500">
                                <i class="fas fa-truck text-emerald-400 mr-1"></i> رسوم التوصيل
                            </td>
                            <td class="p-4 text-center text-xs font-bold text-emerald-400">مجاني 🎁</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- قسم عنوان الشحن -->
        <?php if (!empty($order['shipping_address'])): ?>
        <div class="border-t border-slate-800 px-6 sm:px-8 py-5">
            <h3 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-2 flex items-center gap-2">
                <i class="fas fa-map-marker-alt text-indigo-400"></i> عنوان الشحن
            </h3>
            <p class="text-slate-300 text-sm leading-relaxed"><?= nl2br(htmlspecialchars($order['shipping_address'])) ?></p>
        </div>
        <?php endif; ?>

        <!-- تذييل الفاتورة -->
        <div class="bg-slate-900/40 border-t border-slate-800/60 px-6 sm:px-8 py-4 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
            <span><i class="fas fa-shield-alt text-indigo-400 mr-1"></i> هذه فاتورة رسمية صادرة من أورا ستور</span>
            <span>رقم المرجع: <strong class="text-slate-400">ORD-<?= str_pad($order_id, 6, '0', STR_PAD_LEFT) ?></strong></span>
        </div>
    </div>

    <!-- ============================================================
         شريط تتبع الطلب (يُخفى عند الطباعة)
         ============================================================ -->
    <div class="tracker-section print-hidden bg-[#0b0f19]/80 backdrop-blur-xl border border-slate-800 rounded-3xl p-8 mb-10 shadow-2xl">
        <h3 class="text-base font-bold text-white mb-8 flex items-center gap-2">
            <i class="fas fa-route text-indigo-400"></i> تتبع حالة الطلب
        </h3>

        <div class="relative w-full max-w-3xl mx-auto">
            <!-- الخط الخلفي -->
            <div class="absolute top-5 left-8 right-8 h-1.5 bg-slate-800 rounded-full z-0" style="direction:ltr;"></div>
            <!-- الخط المضيء -->
            <div class="absolute top-5 left-8 h-1.5 bg-gradient-to-r from-indigo-500 to-purple-500 rounded-full shadow-[0_0_12px_rgba(147,51,234,0.5)] z-10 transition-all duration-1000"
                 style="direction:ltr; width:calc(<?= $progress_pct ?>% - 32px);"></div>

            <div class="relative z-20 flex justify-between items-start">
                <?php
                $steps = [
                    ['icon'=>'fa-inbox',     'label'=>'تم الاستلام',    'emoji'=>'📥'],
                    ['icon'=>'fa-box-open',  'label'=>'قيد التجهيز',   'emoji'=>'📦'],
                    ['icon'=>'fa-truck',     'label'=>'جاري التوصيل',  'emoji'=>'🚚'],
                    ['icon'=>'fa-check',     'label'=>'التسليم بنجاح', 'emoji'=>'✅'],
                ];
                foreach ($steps as $i => $s):
                    $active = ($step >= $i + 1);
                    $final  = ($i === 3);
                    $ring   = $active ? ($final ? 'bg-emerald-500 border-emerald-400 shadow-[0_0_15px_rgba(16,185,129,0.6)]' : 'bg-purple-600 border-purple-400 shadow-[0_0_15px_rgba(147,51,234,0.6)]') : 'bg-slate-900 border-slate-700';
                    $txt    = $active ? 'text-white' : 'text-slate-600';
                ?>
                <div class="flex flex-col items-center gap-2 w-1/4">
                    <div class="w-10 h-10 rounded-full flex items-center justify-center text-white border-2 transition-all duration-500 <?= $ring ?>">
                        <i class="fas <?= $s['icon'] ?> text-xs"></i>
                    </div>
                    <div class="text-center">
                        <span class="block text-[11px] font-bold <?= $txt ?>"><?= $s['label'] ?></span>
                        <span class="text-sm"><?= $s['emoji'] ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- أزرار التنقل -->
    <div class="print-hidden flex flex-wrap gap-4 justify-between items-center">
        <a href="purchase_history.php" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-800/50 border border-slate-700 text-slate-300 hover:text-white hover:border-slate-600 font-semibold text-sm transition-all">
            <i class="fas fa-arrow-right"></i> سجل المشتريات
        </a>
        <button onclick="window.print()" class="inline-flex items-center gap-2 px-6 py-2.5 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white rounded-xl shadow-lg shadow-indigo-600/20 font-bold text-sm transition-all hover:-translate-y-0.5">
            <i class="fas fa-print"></i> طباعة / حفظ PDF
        </button>
    </div>

</main>

<!-- ============================================================
     مكتبة QR Code المحلية (CDN — لا تعتمد على Google)
     ============================================================ -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var verifyUrl = "<?php echo addslashes($verification_url); ?>";
    new QRCode(document.getElementById("qrcode"), {
        text: verifyUrl,
        width: 120,
        height: 120,
        colorDark:    "#000000",
        colorLight:   "#ffffff",
        correctLevel: QRCode.CorrectLevel.H
    });
});
</script>

<?php include 'includes/footer.php'; ?>
