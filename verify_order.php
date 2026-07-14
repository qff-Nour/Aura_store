<?php
/* ---------------------------------------------------------------
   verify_order.php
   نظام التحقق الذكي من الفواتير (QR Code) - أورا ستور
   --------------------------------------------------------------- */

require_once __DIR__ . '/includes/config.php';

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$order_exists = false;
$order = null;

if ($order_id > 0) {
    try {
        // البحث عن الطلب واسم العميل المرتبط به
        $stmt = $pdo->prepare("
            SELECT o.*, u.full_name 
            FROM orders o 
            LEFT JOIN users u ON o.user_id = u.user_id 
            WHERE o.order_id = ?
        ");
        $stmt->execute([$order_id]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($order) {
            $order_exists = true;
        }
    } catch (PDOException $e) {
        // يمكن تسجيل الأخطاء بصمت هنا للحفاظ على أمان الصفحة العامة
    }
}

// ألوان شارات الحالات
$statusMap = [
    'pending'   => ['label' => 'قيد المعالجة ⏳', 'color' => 'text-amber-400'],
    'processing'=> ['label' => 'قيد التجهيز 📦', 'color' => 'text-blue-400'],
    'preparing' => ['label' => 'قيد التجهيز 📦', 'color' => 'text-blue-400'],
    'shipped'   => ['label' => 'تم الشحن 🚚', 'color' => 'text-purple-400'],
    'delivered' => ['label' => 'تم التوصيل 📦', 'color' => 'text-emerald-400'],
    'completed' => ['label' => 'مكتمل ✅', 'color' => 'text-emerald-400'],
    'cancelled' => ['label' => 'ملغى ❌', 'color' => 'text-rose-400']
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التحقق من الفاتورة | Aura Store</title>
    <!-- خطوط جوجل -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;800&family=Outfit:wght@400;700&display=swap" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Tailwind CSS (عبر الـ CDN للسرعة في هذه الصفحة المنفصلة) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Cairo', 'Outfit', sans-serif; background-color: #030712; color: #f8fafc; }
        .glass-panel {
            background: rgba(11, 15, 25, 0.85);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 bg-slate-950 relative overflow-hidden">
    
    <!-- خلفية حركية ناعمة -->
    <div class="absolute inset-0 z-0 opacity-20">
        <div class="absolute top-0 right-0 w-96 h-96 bg-indigo-600 rounded-full blur-[100px] -translate-y-1/2 translate-x-1/2"></div>
        <div class="absolute bottom-0 left-0 w-96 h-96 bg-purple-600 rounded-full blur-[100px] translate-y-1/2 -translate-x-1/2"></div>
    </div>

    <div class="w-full max-w-md relative z-10">
        <!-- Logo -->
        <div class="text-center mb-8">
            <div class="inline-flex w-16 h-16 rounded-2xl bg-gradient-to-tr from-indigo-500 to-purple-500 items-center justify-center shadow-[0_0_30px_rgba(99,102,241,0.5)] mb-4">
                <i class="fas fa-shopping-bag text-white text-3xl"></i>
            </div>
            <h1 class="text-2xl font-extrabold bg-gradient-to-r from-indigo-400 to-purple-400 bg-clip-text text-transparent">Aura Store Verify</h1>
        </div>

        <?php if ($order_exists): 
            $statusKey = strtolower($order['status']);
            $statusInfo = $statusMap[$statusKey] ?? ['label' => $statusKey, 'color' => 'text-slate-400'];
        ?>
            <!-- بطاقة النجاح - الفاتورة صحيحة -->
            <div class="glass-panel rounded-3xl p-8 shadow-[0_0_40px_rgba(16,185,129,0.15)] relative overflow-hidden text-center border-t-4 border-emerald-500 transition-all hover:shadow-[0_0_50px_rgba(16,185,129,0.25)]">
                <div class="absolute -top-10 -right-10 w-32 h-32 bg-emerald-500/20 rounded-full blur-3xl"></div>
                
                <div class="relative z-10">
                    <div class="w-20 h-20 mx-auto rounded-full bg-emerald-500/10 border-2 border-emerald-400 flex items-center justify-center mb-6 shadow-[0_0_20px_rgba(16,185,129,0.4)]">
                        <i class="fas fa-shield-check text-4xl text-emerald-400"></i>
                    </div>
                    
                    <h2 class="text-xl font-bold text-emerald-400 mb-2">فاتورة رسمية وموثوقة ✅</h2>
                    <p class="text-slate-400 text-sm mb-8">هذه الفاتورة صادرة من نظام أورا ستور وهي مسجلة رسمياً لدينا وتم التحقق من صحتها.</p>
                    
                    <div class="bg-slate-900/60 rounded-2xl p-5 border border-slate-800 text-right space-y-4">
                        <div class="flex justify-between items-center border-b border-slate-800/80 pb-3">
                            <span class="text-slate-400 text-xs font-semibold">رقم الطلب (Invoice ID)</span>
                            <span class="font-bold text-white text-sm">#<?= htmlspecialchars($order['order_id']) ?></span>
                        </div>
                        <div class="flex justify-between items-center border-b border-slate-800/80 pb-3">
                            <span class="text-slate-400 text-xs font-semibold">العميل المستلم</span>
                            <span class="font-semibold text-slate-200 text-sm"><?= htmlspecialchars($order['full_name'] ?? 'غير محدد') ?></span>
                        </div>
                        <div class="flex justify-between items-center border-b border-slate-800/80 pb-3">
                            <span class="text-slate-400 text-xs font-semibold">تاريخ ووقت الإصدار</span>
                            <span class="text-slate-300 text-sm"><?= date('Y-m-d H:i', strtotime($order['order_date'])) ?></span>
                        </div>
                        <div class="flex justify-between items-center border-b border-slate-800/80 pb-3">
                            <span class="text-slate-400 text-xs font-semibold">المبلغ الإجمالي الصافي</span>
                            <span class="font-extrabold text-indigo-400 text-base">$<?= number_format($order['total_amount'], 2) ?></span>
                        </div>
                        <div class="flex justify-between items-center pt-1">
                            <span class="text-slate-400 text-xs font-semibold">حالة الطلب الحالية</span>
                            <span class="font-bold <?= $statusInfo['color'] ?> text-sm"><?= $statusInfo['label'] ?></span>
                        </div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- بطاقة الخطأ - الفاتورة غير صحيحة أو مزورة -->
            <div class="glass-panel rounded-3xl p-8 shadow-[0_0_40px_rgba(244,63,94,0.15)] relative overflow-hidden text-center border-t-4 border-rose-500 transition-all hover:shadow-[0_0_50px_rgba(244,63,94,0.25)]">
                <div class="absolute inset-0 bg-rose-500/5 z-0"></div>
                
                <div class="relative z-10">
                    <div class="w-20 h-20 mx-auto rounded-full bg-rose-500/10 border-2 border-rose-400 flex items-center justify-center mb-6 shadow-[0_0_20px_rgba(244,63,94,0.4)] animate-pulse">
                        <i class="fas fa-exclamation-triangle text-4xl text-rose-400"></i>
                    </div>
                    
                    <h2 class="text-xl font-bold text-rose-400 mb-3">تحذير أمني ❌</h2>
                    <p class="text-slate-300 text-sm leading-relaxed mb-6">
                        هذه الفاتورة غير مسجلة في نظامنا أو قد تكون <span class="font-bold text-white">مزورة</span>.<br>
                        الرجاء التحقق من المصدر أو التواصل فوراً مع الدعم الفني لمتجر أورا ستور.
                    </p>
                    
                    <div class="inline-block bg-rose-500/20 border border-rose-500/30 text-rose-300 text-xs px-4 py-2 rounded-lg font-mono">
                        Scanned ID: <?= htmlspecialchars($_GET['id'] ?? 'Unknown') ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="text-center mt-8 relative z-10">
            <a href="index.php" class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-indigo-400 transition-colors font-semibold">
                <i class="fas fa-arrow-right"></i> العودة لمتجر أورا
            </a>
        </div>
    </div>

</body>
</html>
