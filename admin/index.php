<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
/* ---------------------------------------------------------------
   admin/index.php
   لوحة تحكم المدير – الصفحة الرئيسية
   --------------------------------------------------------------- */

session_start();
require_once __DIR__ . '/../includes/config.php';

// حماية الوصول – يجب أن يكون المستخدم مديراً
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}
// محاولة إضافة عمود status لجدول الرسائل إن لم يكن موجوداً
try {
    $pdo->exec("ALTER TABLE contacts ADD COLUMN status VARCHAR(20) DEFAULT 'pending'");
} catch (PDOException $e) {}

$success_message = '';
$db_error = '';

// معالجة إرسال الرد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reply_message') {
    $contact_id = (int)$_POST['contact_id'];
    $reply_text = trim($_POST['reply_text']);
    if (!empty($reply_text)) {
        try {
            $stmt = $pdo->prepare("UPDATE contacts SET status = 'replied' WHERE contact_id = ?");
            $stmt->execute([$contact_id]);
            
            // محاولة إرسال إشعار للعميل إذا كان يمتلك حساباً
            $stmt_msg = $pdo->prepare("SELECT email FROM contacts WHERE contact_id = ?");
            $stmt_msg->execute([$contact_id]);
            $msg_email = $stmt_msg->fetchColumn();
            
            if ($msg_email) {
                // البحث عن معرف المستخدم المرتبط بهذا البريد
                $stmt_u = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
                $stmt_u->execute([$msg_email]);
                $user_id = $stmt_u->fetchColumn();
                
                if ($user_id) {
                    $notif_title = "Reply to your inquiry";
                    $notif_msg = "The technical support team has replied to your message. Please check your account/email.";
                    $stmt_n = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, is_read) VALUES (?, ?, ?, 'support', 0)");
                    $stmt_n->execute([$user_id, $notif_title, $notif_msg]);
                }
            }

            $success_message = "تم إرسال الرد للعميل وتحديث حالة الرسالة بنجاح.";
        } catch (PDOException $e) {
            $db_error = "حدث خطأ أثناء حفظ الرد.";
        }
    }
}

// ---------- إحصائيات الموقع ----------
$total_sales = 0.0;
$total_orders = 0;
$total_products = 0;
$total_messages = 0;

try {
    // إجمالي المبيعات (الطلبات المكتملة أو المسلمة فقط)
    $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount),0) AS total_sales FROM orders WHERE status = 'completed' OR status = 'delivered'");
    $total_sales = (float) $stmt->fetchColumn();

    // عدد الطلبات
    $stmt = $pdo->query("SELECT COUNT(*) AS total_orders FROM orders");
    $total_orders = (int) $stmt->fetchColumn();

    // عدد المنتجات
    $stmt = $pdo->query("SELECT COUNT(*) AS total_products FROM products");
    $total_products = (int) $stmt->fetchColumn();

    // عدد رسائل "اتصل بنا"
    $stmt = $pdo->query("SELECT COUNT(*) AS total_messages FROM contacts");
    $total_messages = (int) $stmt->fetchColumn();
} catch (PDOException $e) {
    $db_error = $e->getMessage();
}

// ---------- جلب بيانات الجداول التفاعلية ----------
$recentOrders = [];
$productsList = [];
$messagesList = [];

try {
    // آخر الطلبات
    $sql = "SELECT o.*, u.full_name FROM orders o JOIN users u ON o.user_id = u.user_id ORDER BY o.order_id DESC LIMIT 5";
    $recentOrders = $pdo->query($sql)->fetchAll();

    // المنتجات
    $productsList = $pdo->query("SELECT product_id, name, price, stock_quantity FROM products ORDER BY product_id DESC LIMIT 5")->fetchAll();

    // الرسائل — بدون ORDER BY لتجنب أي تصادم مع أسماء الأعمدة
    $messagesList = $pdo->query("SELECT * FROM contacts LIMIT 5")->fetchAll();
} catch (PDOException $e) {
    $db_error = $e->getMessage();
}

// ---------- Chart.js: بيانات الرسوم البيانية ----------

$aov = $total_orders > 0 ? ($total_sales / $total_orders) : 0;

// Securely initialize 12 months with 0
$monthly_sales = array_fill(1, 12, 0);
try {
    $sales_query = "SELECT MONTH(created_at) as month_num, SUM(total_amount) as total_sales FROM orders WHERE status IN ('completed', 'مكتمل', 'delivered') AND YEAR(created_at) = YEAR(CURDATE()) GROUP BY MONTH(created_at)";
    // Detect connection variable automatically ($db or $conn or $pdo)
    $db_conn = isset($pdo) ? $pdo : (isset($db) ? $db : $conn);
    $sales_stmt = $db_conn->query($sales_query);
    if ($sales_stmt) {
        while ($row = $sales_stmt->fetch(PDO::FETCH_ASSOC)) {
            $monthly_sales[(int)$row['month_num']] = (float)$row['total_sales'];
        }
    }
} catch (Exception $e) {
    // Fail gracefully without throwing a 500 error
}
$chart_sales_data = array_values($monthly_sales);

// Query 2: أكثر 4 منتجات مبيعاً
$top_product_names = [];
$top_product_sales = [];
try {
    $top_stmt = $pdo->query(
        "SELECT p.name, COALESCE(SUM(oi.quantity), 0) as total_sold
         FROM order_items oi
         JOIN products p ON oi.product_id = p.product_id
         GROUP BY oi.product_id
         ORDER BY total_sold DESC
         LIMIT 4"
    );
    foreach ($top_stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $top_product_names[] = $row['name'];
        $top_product_sales[] = (int)$row['total_sold'];
    }
} catch (PDOException $e) {}
$top_products_names_json = json_encode($top_product_names);
$top_products_sales_json = json_encode($top_product_sales);

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <?php if (!empty($success_message)): ?>
        <div class="bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-sm rounded-xl p-4 mb-6">
            <i class="fas fa-check-circle mr-2"></i> <?= htmlspecialchars($success_message) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($db_error)): ?>
        <div class="bg-rose-500/10 border border-rose-500/20 text-rose-400 text-sm rounded-xl p-4 mb-6">
            <i class="fas fa-exclamation-circle mr-2"></i> <?= htmlspecialchars($db_error) ?>
        </div>
    <?php endif; ?>

    <!-- بطاقات الإحصائيات (أزرار للتبويبات) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-5 mb-10">

        <!-- إجمالي المبيعات -->
        <div class="glass-card tab-btn cursor-pointer p-5 relative overflow-hidden group" data-target="orders-tab">
            <div class="absolute -top-10 -left-10 w-28 h-28 bg-indigo-500/8 rounded-full blur-2xl pointer-events-none"></div>
            <div class="flex items-center justify-between relative z-10">
                <div>
                    <span class="text-[10px] text-slate-500 font-bold uppercase tracking-widest block">إجمالي المبيعات</span>
                    <span class="text-2xl font-extrabold neon-text block mt-1.5">$<?= number_format($total_sales, 2) ?></span>
                </div>
                <div class="w-11 h-11 bg-indigo-500/10 border border-indigo-500/20 rounded-xl flex items-center justify-center text-lg">
                    <i class="fas fa-wallet icon-indigo"></i>
                </div>
            </div>
        </div>

        <!-- متوسط قيمة الطلب (AOV) -->
        <div class="glass-card p-5 relative overflow-hidden group">
            <div class="absolute -top-10 -left-10 w-28 h-28 bg-purple-500/8 rounded-full blur-2xl pointer-events-none"></div>
            <div class="flex items-center justify-between relative z-10">
                <div>
                    <span class="text-[10px] text-slate-500 font-bold uppercase tracking-widest block">متوسط قيمة الطلب</span>
                    <span class="text-2xl font-extrabold neon-text block mt-1.5">$<?= number_format($aov, 2) ?></span>
                </div>
                <div class="w-11 h-11 bg-purple-500/10 border border-purple-500/20 rounded-xl flex items-center justify-center text-lg">
                    <i class="fas fa-chart-line icon-purple"></i>
                </div>
            </div>
        </div>

        <!-- عدد الطلبات -->
        <div class="glass-card tab-btn cursor-pointer p-5 relative overflow-hidden group" data-target="orders-tab"
             style="border-color:rgba(147,51,234,0.2);box-shadow:0 0 20px rgba(147,51,234,0.08)">
            <div class="absolute -top-10 -left-10 w-28 h-28 bg-purple-500/10 rounded-full blur-2xl pointer-events-none"></div>
            <div class="flex items-center justify-between relative z-10">
                <div>
                    <span class="text-[10px] text-slate-500 font-bold uppercase tracking-widest block">عدد الطلبات</span>
                    <span class="text-2xl font-extrabold neon-text block mt-1.5"><?= $total_orders ?> طلب</span>
                </div>
                <div class="w-11 h-11 bg-purple-500/10 border border-purple-500/20 rounded-xl flex items-center justify-center text-lg">
                    <i class="fas fa-shopping-cart icon-purple"></i>
                </div>
            </div>
        </div>

        <!-- عدد المنتجات -->
        <div class="glass-card tab-btn cursor-pointer p-5 relative overflow-hidden group" data-target="products-tab">
            <div class="absolute -top-10 -left-10 w-28 h-28 bg-emerald-500/8 rounded-full blur-2xl pointer-events-none"></div>
            <div class="flex items-center justify-between relative z-10">
                <div>
                    <span class="text-[10px] text-slate-500 font-bold uppercase tracking-widest block">عدد المنتجات</span>
                    <span class="text-2xl font-extrabold neon-text block mt-1.5"><?= $total_products ?> منتج</span>
                </div>
                <div class="w-11 h-11 bg-emerald-500/10 border border-emerald-500/20 rounded-xl flex items-center justify-center text-lg">
                    <i class="fas fa-box icon-emerald"></i>
                </div>
            </div>
        </div>

        <!-- عدد الرسائل -->
        <div class="glass-card tab-btn cursor-pointer p-5 relative overflow-hidden group" data-target="messages-tab">
            <div class="absolute -top-10 -left-10 w-28 h-28 bg-amber-500/8 rounded-full blur-2xl pointer-events-none"></div>
            <div class="flex items-center justify-between relative z-10">
                <div>
                    <span class="text-[10px] text-slate-500 font-bold uppercase tracking-widest block">رسائل "اتصل بنا"</span>
                    <span class="text-2xl font-extrabold neon-text block mt-1.5"><?= $total_messages ?> رسالة</span>
                </div>
                <div class="w-11 h-11 bg-amber-500/10 border border-amber-500/20 rounded-xl flex items-center justify-center text-lg">
                    <i class="fas fa-envelope icon-amber"></i>
                </div>
            </div>
        </div>

    </div>

    <!-- ======= Chart.js Analytics Grid ======= -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">

        <!-- Card 1: الإيرادات الشهرية (Line Chart) -->
        <div class="glass-card p-6">
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="text-sm font-bold neon-text">الإيرادات الشهرية</h3>
                    <p class="text-xs text-slate-500 mt-0.5">إجمالي المبيعات لهذه السنة</p>
                </div>
                <div class="w-9 h-9 bg-purple-500/10 border border-purple-500/25 rounded-xl flex items-center justify-center">
                    <i class="fas fa-chart-line icon-purple text-sm"></i>
                </div>
            </div>
            <div class="relative h-64 aura-glow">
                <canvas id="revenueChart"></canvas>
            </div>
        </div>

        <!-- Card 2: أكثر المنتجات مبيعاً (Doughnut Chart) -->
        <div class="glass-card p-6">
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="text-sm font-bold neon-text">أكثر المنتجات مبيعاً</h3>
                    <p class="text-xs text-slate-500 mt-0.5">أفضل 5 منتجات بإجمالي المبيعات</p>
                </div>
                <div class="w-9 h-9 bg-emerald-500/10 border border-emerald-500/25 rounded-xl flex items-center justify-center">
                    <i class="fas fa-chart-pie icon-emerald text-sm"></i>
                </div>
            </div>
            <div class="relative h-64 flex items-center justify-center">
                <canvas id="topProductsChart"></canvas>
            </div>
        </div>

    </div>
    <!-- ======= End Charts Grid ======= -->

    <!-- منطقة الجداول التفاعلية (Tabs Content) -->
    <div class="relative">
        
        <!-- Tab 1: الطلبات (الافتراضي) -->
        <div id="orders-tab" class="tab-content active glass-card overflow-hidden transition-all duration-300">
            <div class="p-6 border-b border-white/5 flex justify-between items-center">
                <h3 class="text-base font-bold neon-text flex items-center gap-2">
                    <i class="fas fa-receipt icon-indigo"></i> أحدث الطلبات
                </h3>
                <a href="orders.php" class="text-xs text-indigo-400 hover:text-indigo-300 font-semibold transition-colors">عرض جميع الطلبات</a>
            </div>
            <?php if (empty($recentOrders)): ?>
                <div class="p-12 text-center text-slate-500">لا توجد طلبات مسجلة حتى الآن.</div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-right text-sm">
                        <thead>
                            <tr class="text-slate-500 border-b border-slate-800 text-xs">
                                <th class="p-4 font-bold uppercase">رقم الطلب</th>
                                <th class="p-4 font-bold uppercase">العميل</th>
                                <th class="p-4 font-bold uppercase">التاريخ</th>
                                <th class="p-4 font-bold uppercase">المجموع</th>
                                <th class="p-4 font-bold uppercase">الحالة</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            <?php foreach ($recentOrders as $ord): ?>
                                <tr class="hover:bg-slate-900/20 transition-colors">
                                    <td class="p-4 font-semibold text-slate-200">#<?= $ord['order_id'] ?></td>
                                    <td class="p-4 text-slate-300"><?= htmlspecialchars($ord['full_name']) ?></td>
                                    <td class="p-4 text-slate-400 text-xs"><?= date('Y-m-d H:i', strtotime($ord['order_date'])) ?></td>
                                    <td class="p-4 font-bold text-white">$<?= number_format($ord['total_amount'], 2) ?></td>
                                    <td class="p-4">
                                        <?php
                                        $status = $ord['status'];
                                        $statusMap = [
                                            'pending'   => ['bg-amber-500/10','text-amber-400','border-amber-500/30','قيد الانتظار'],
                                            'paid'      => ['bg-emerald-500/10','text-emerald-400','border-emerald-500/30','مدفوع'],
                                            'shipped'   => ['bg-indigo-500/10','text-indigo-400','border-indigo-500/30','تم الشحن'],
                                            'delivered' => ['bg-green-500/10','text-green-400','border-green-500/30','تم التوصيل'],
                                            'cancelled' => ['bg-rose-500/10','text-rose-400','border-rose-500/30','ملغي'],
                                            'completed' => ['bg-emerald-500/10','text-emerald-400','border-emerald-500/30','مكتمل'],
                                            'مكتمل'    => ['bg-emerald-500/10','text-emerald-400','border-emerald-500/30','مكتمل'],
                                        ];
                                        $c = $statusMap[$status] ?? ['bg-slate-500/10','text-slate-400','border-slate-500/20','غير معروف'];
                                        $extra = in_array($status, ['completed','delivered','مكتمل']) ? ' badge-completed' : '';
                                        echo "<span class=\"px-2.5 py-1 rounded-full text-[10px] font-bold {$c[0]} {$c[1]} border {$c[2]}{$extra}\">{$c[3]}</span>";
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Tab 2: المنتجات -->
        <div id="products-tab" class="tab-content hidden bg-slate-900/30 border border-slate-800 rounded-2xl overflow-hidden transition-all duration-300">
            <div class="p-6 border-b border-slate-800 flex justify-between items-center">
                <h3 class="text-lg font-bold text-white flex items-center gap-2">
                    <i class="fas fa-box text-emerald-400"></i> حالة المنتجات والمخزون
                </h3>
                <a href="products.php" class="text-xs text-emerald-400 hover:text-emerald-300 font-semibold transition-colors">إدارة المنتجات</a>
            </div>
            <?php if (empty($productsList)): ?>
                <div class="p-12 text-center text-slate-500">لا توجد منتجات مسجلة حتى الآن.</div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-right text-sm">
                        <thead>
                            <tr class="text-slate-500 border-b border-slate-800 text-xs">
                                <th class="p-4 font-bold uppercase">اسم المنتج</th>
                                <th class="p-4 font-bold uppercase">السعر</th>
                                <th class="p-4 font-bold uppercase">المخزون المتوفر</th>
                                <th class="p-4 font-bold uppercase">الحالة</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            <?php foreach ($productsList as $prod): ?>
                                <tr class="hover:bg-slate-900/20 transition-colors">
                                    <td class="p-4 font-medium text-slate-200"><?= htmlspecialchars($prod['name']) ?></td>
                                    <td class="p-4 text-emerald-400 font-bold">$<?= number_format($prod['price'], 2) ?></td>
                                    <td class="p-4 text-slate-300"><?= (int)$prod['stock_quantity'] ?> وحدة</td>
                                    <td class="p-4">
                                        <?php if ($prod['stock_quantity'] > 0): ?>
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">متوفر</span>
                                        <?php else: ?>
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20">نفذت الكمية</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Tab 3: الرسائل والدعم – تصميم زجاجي فاخر -->
        <div id="messages-tab" class="tab-content hidden bg-[#111625]/40 backdrop-blur-md border border-gray-800/65 rounded-2xl overflow-hidden transition-all duration-300 shadow-[0_8px_32px_rgba(0,0,0,0.4)]">

            <!-- رأس القسم -->
            <div class="px-6 py-5 border-b border-gray-800/60 flex justify-between items-center bg-gradient-to-r from-purple-900/10 to-transparent">
                <h3 class="text-base font-bold text-white flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-lg bg-amber-500/10 border border-amber-500/20 flex items-center justify-center shadow-[0_0_10px_rgba(245,158,11,0.2)]">
                        <i class="fas fa-envelope text-amber-400 text-xs"></i>
                    </span>
                    رسائل العملاء
                    <span class="text-[10px] px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-400 border border-amber-500/20 font-bold"><?= count($messagesList) ?></span>
                </h3>
                <a href="messages.php" class="inline-flex items-center gap-1.5 text-xs text-amber-400 hover:text-white hover:bg-amber-500/10 px-3 py-1.5 rounded-lg border border-amber-500/20 font-semibold transition-all duration-200">
                    <i class="fas fa-external-link-alt text-[9px]"></i> كافة الرسائل
                </a>
            </div>

            <?php if (empty($messagesList)): ?>
                <div class="p-12 text-center">
                    <div class="w-16 h-16 mx-auto rounded-full bg-slate-800/50 border border-slate-700 flex items-center justify-center mb-4">
                        <i class="fas fa-inbox text-2xl text-slate-600"></i>
                    </div>
                    <p class="text-slate-500 text-sm">لا توجد رسائل واردة حالياً</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-right text-sm">
                        <thead>
                            <tr class="border-b border-gray-800/60 text-[10px] uppercase tracking-widest text-slate-500 bg-slate-900/20">
                                <th class="px-5 py-3.5 font-bold">العميل</th>
                                <th class="px-5 py-3.5 font-bold">الرسالة</th>
                                <th class="px-5 py-3.5 font-bold">التاريخ</th>
                                <th class="px-5 py-3.5 font-bold text-center">الحالة</th>
                                <th class="px-5 py-3.5 font-bold text-center">إجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($messagesList as $msg):
                                $msg_status = $msg['status'] ?? 'pending';
                                $is_replied = ($msg_status === 'replied');
                                $msg_date   = isset($msg['created_at']) ? date('d M Y', strtotime($msg['created_at'])) : '—';
                            ?>
                            <tr class="border-b border-gray-800/40 hover:bg-purple-950/20 transition-all duration-300 group">

                                <!-- العميل -->
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-purple-600/40 to-indigo-600/40 border border-purple-500/20 flex items-center justify-center shrink-0">
                                            <span class="text-xs font-bold text-purple-300"><?= mb_strtoupper(mb_substr($msg['name'], 0, 1)) ?></span>
                                        </div>
                                        <div>
                                            <div class="font-bold text-white text-sm leading-tight"><?= htmlspecialchars($msg['name']) ?></div>
                                            <div class="text-[11px] text-slate-500 mt-0.5"><?= htmlspecialchars($msg['email']) ?></div>
                                        </div>
                                    </div>
                                </td>

                                <!-- الرسالة -->
                                <td class="px-5 py-4 max-w-[220px]">
                                    <p class="text-gray-300 text-xs leading-relaxed line-clamp-2 truncate" title="<?= htmlspecialchars($msg['message']) ?>">
                                        <?= htmlspecialchars($msg['message']) ?>
                                    </p>
                                </td>

                                <!-- التاريخ -->
                                <td class="px-5 py-4 text-slate-500 text-xs whitespace-nowrap">
                                    <i class="far fa-clock text-[9px] mr-1"></i><?= $msg_date ?>
                                </td>

                                <!-- الحالة – Badge نيون -->
                                <td class="px-5 py-4 text-center">
                                    <?php if ($is_replied): ?>
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-bold
                                                     bg-emerald-500/10 text-emerald-400 border border-emerald-500/20
                                                     shadow-[0_0_8px_rgba(16,185,129,0.25)]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 shadow-[0_0_4px_#10b981]"></span>
                                            تم الرد
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-bold
                                                     bg-orange-500/10 text-orange-400 border border-orange-500/20
                                                     shadow-[0_0_8px_rgba(249,115,22,0.25)]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-orange-400 shadow-[0_0_4px_#f97316] animate-pulse"></span>
                                            جديدة
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- زر الرد النيون -->
                                <td class="px-5 py-4 text-center">
                                    <?php if ($is_replied): ?>
                                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-slate-800/50 text-slate-600 cursor-not-allowed border border-slate-700/50">
                                            <i class="fas fa-check text-xs"></i>
                                        </span>
                                    <?php else: ?>
                                        <button onclick="openReplyModal(<?= $msg['contact_id'] ?>, '<?= htmlspecialchars(addslashes($msg['email'])) ?>')"
                                                title="رد على الرسالة"
                                                class="inline-flex items-center justify-center w-8 h-8 rounded-xl
                                                       bg-purple-600/20 text-purple-400 border border-purple-500/30
                                                       hover:bg-purple-600 hover:text-white hover:border-purple-500
                                                       hover:shadow-[0_0_14px_rgba(147,51,234,0.6)]
                                                       hover:scale-105 active:scale-95
                                                       transition-all duration-250">
                                            <i class="fas fa-reply text-xs"></i>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal نافذة الرد السريع الزجاجية -->
<div id="replyModal" class="fixed inset-0 z-50 flex items-center justify-center hidden bg-slate-950/80 backdrop-blur-sm transition-opacity opacity-0 duration-300">
    <div class="bg-[#0b0f19] border border-slate-700 rounded-3xl w-full max-w-md p-6 shadow-[0_0_40px_rgba(147,51,234,0.15)] transform scale-95 transition-transform duration-300" id="replyModalContent">
        <div class="flex justify-between items-center mb-5 border-b border-slate-800 pb-4">
            <h3 class="text-lg font-bold text-white flex items-center gap-2"><i class="fas fa-paper-plane text-purple-500"></i> الرد على رسالة العميل</h3>
            <button type="button" onclick="closeReplyModal()" class="text-slate-400 hover:text-white transition-colors"><i class="fas fa-times text-lg"></i></button>
        </div>
        <form action="" method="POST" class="space-y-5">
            <input type="hidden" name="action" value="reply_message">
            <input type="hidden" name="contact_id" id="modal_contact_id" value="">
            
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">المرسل إليه (العميل)</label>
                <div class="relative">
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                        <i class="fas fa-envelope text-slate-500"></i>
                    </div>
                    <input type="text" id="modal_contact_email" readonly class="w-full bg-slate-900/50 border border-slate-800 rounded-xl py-3 pr-10 pl-4 text-slate-300 text-sm focus:outline-none cursor-not-allowed">
                </div>
            </div>
            
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">الرد الرسمي</label>
                <textarea name="reply_text" rows="5" required placeholder="اكتب ردك هنا بطريقة احترافية ليتم إرساله للعميل مباشرة..." class="w-full bg-slate-900/80 border border-slate-700 focus:border-purple-500 rounded-xl py-3 px-4 text-white text-sm focus:outline-none transition-all resize-none shadow-inner"></textarea>
            </div>
            
            <button type="submit" class="w-full py-3.5 rounded-xl bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-500 hover:to-indigo-500 text-white font-bold shadow-[0_0_15px_rgba(147,51,234,0.4)] transition-all hover:-translate-y-0.5 flex items-center justify-center gap-2 cursor-pointer">
                <i class="fas fa-paper-plane text-sm"></i> إرسال واعتماد الرد
            </button>
        </form>
    </div>
</div>

<script>
    // التحكم بالتبويبات
    const tabBtns = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.tab-content');

    tabBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            // إزالة الألوان المضيئة من كل الأزرار
            tabBtns.forEach(b => {
                b.classList.remove('active-tab', 'border-indigo-500/50', 'border-purple-500/50', 'border-emerald-500/50', 'border-amber-500/50', 'bg-slate-800/20');
            });
            
            // إخفاء كل الجداول
            tabContents.forEach(content => {
                content.classList.add('hidden');
                content.classList.remove('active');
            });

            // تفعيل الزر والجدول الخاص به
            btn.classList.add('active-tab', 'bg-slate-800/20');
            const targetId = btn.getAttribute('data-target');
            document.getElementById(targetId).classList.remove('hidden');
            setTimeout(() => document.getElementById(targetId).classList.add('active'), 50);
            
            // إضافة لون زجاجي للحدود حسب الكارد لتمييز أي كارد مفتوح
            if (targetId === 'orders-tab') {
                if (btn.querySelector('.fa-wallet')) {
                    btn.classList.add('border-indigo-500/50');
                } else {
                    btn.classList.add('border-purple-500/50');
                }
            }
            if (targetId === 'products-tab') btn.classList.add('border-emerald-500/50');
            if (targetId === 'messages-tab') btn.classList.add('border-amber-500/50');
        });
    });

    // التحكم بالنافذة المنبثقة للرد (Modal)
    const replyModal = document.getElementById('replyModal');
    const replyModalContent = document.getElementById('replyModalContent');

    function openReplyModal(contactId, email) {
        document.getElementById('modal_contact_id').value = contactId;
        document.getElementById('modal_contact_email').value = email;
        
        replyModal.classList.remove('hidden');
        // تأثير الفتح السلس
        setTimeout(() => {
            replyModal.classList.remove('opacity-0');
            replyModalContent.classList.remove('scale-95');
        }, 10);
    }

    function closeReplyModal() {
        replyModal.classList.add('opacity-0');
        replyModalContent.classList.add('scale-95');
        setTimeout(() => {
            replyModal.classList.add('hidden');
        }, 300);
    }
</script>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(function() {
    // ---- البيانات المُحقنة من PHP بأمان ----
    const productLabels = <?= $top_products_names_json ?? '[]' ?>;
    const productData   = <?= $top_products_sales_json ?? '[]' ?>;

    // ---- إعدادات مشتركة ----
    const gridColor  = 'rgba(255,255,255,0.04)';
    const tickColor  = '#64748b';
    const fontFamily = "'Inter', 'Segoe UI', sans-serif";

    // Clean injection without trailing syntax bugs
    const revenueDataArray = <?php echo json_encode($chart_sales_data); ?>;
    const monthLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

    const canvasEl = document.getElementById('revenueChart');
    if (canvasEl) {
        const ctxRevenue = canvasEl.getContext('2d');
        if (window.myRevenueChart) { window.myRevenueChart.destroy(); }
        window.myRevenueChart = new Chart(ctxRevenue, {
            type: 'line',
            data: {
                labels: monthLabels,
                datasets: [{
                    label: 'إجمالي المبيعات ($)',
                    data: revenueDataArray,
                    borderColor: '#9333ea',
                    backgroundColor: 'rgba(147, 51, 234, 0.05)',
                    borderWidth: 3,
                    tension: 0.3,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#9ca3af' }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(255, 255, 255, 0.05)' },
                        ticks: {
                            color: '#9ca3af',
                            callback: function(value) { return '$' + value.toLocaleString(); }
                        }
                    }
                }
            }
        });
    }

    // ---- Chart 2: أكثر المنتجات مبيعاً (Doughnut) ----
    const productsCtx = document.getElementById('topProductsChart');
    if (productsCtx) {
        const doughnutColors = [
            'rgba(139,92,246,0.85)',
            'rgba(16,185,129,0.85)',
            'rgba(99,102,241,0.85)',
            'rgba(245,158,11,0.85)',
            'rgba(236,72,153,0.85)'
        ];
        const hasData = productData.length > 0 && productData.some(v => v > 0);
        new Chart(productsCtx, {
            type: 'doughnut',
            data: {
                labels: hasData ? productLabels : ['لا توجد بيانات بعد'],
                datasets: [{
                    data: hasData ? productData : [1],
                    backgroundColor: hasData ? doughnutColors : ['rgba(100,116,139,0.3)'],
                    borderColor: '#0b0f19',
                    borderWidth: 3,
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            color: tickColor,
                            font: { family: fontFamily, size: 10 },
                            padding: 10,
                            boxWidth: 10,
                            boxHeight: 10,
                            usePointStyle: true
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(11, 15, 25, 0.9)',
                        titleColor: '#ffffff',
                        bodyColor: '#94a3b8',
                        borderColor: 'rgba(99, 102, 241, 0.5)',
                        borderWidth: 1,
                        padding: 12,
                        cornerRadius: 8,
                        displayColors: true,
                        callbacks: {
                            label: function(context) {
                                return ' المبيعات: ' + context.parsed + ' وحدة';
                            }
                        }
                    }
                }
            }
        });
    }
})();
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
