<?php
// 1. بدء الجلسة
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. التحقق من رتبة المستخدم (يجب أن يكون Admin)
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    // توجيه المستخدم لصفحة المتجر الرئيسية إذا لم يكن مديراً
    header("Location: ../index.php");
    exit;
}

// 3. تضمين اتصال قاعدة البيانات
require_once __DIR__ . '/../../includes/config.php';

// 4. Fetch Admin Notifications
$admin_notifications_count = 0;
$admin_notifications = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id IS NULL ORDER BY created_at DESC LIMIT 5");
    $stmt->execute();
    $admin_notifications = $stmt->fetchAll();

    $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id IS NULL AND is_read = 0");
    $stmt_count->execute();
    $admin_notifications_count = (int)$stmt_count->fetchColumn();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_admin_read_id'])) {
        $read_id = (int)$_POST['mark_admin_read_id'];
        $stmt_update = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id IS NULL");
        $stmt_update->execute([$read_id]);
        header("Location: " . $_SERVER['REQUEST_URI']);
        exit;
    }
} catch (PDOException $e) {}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl" class="h-full bg-slate-950">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم | متجر أورا المميز</title>
    
    <!-- خطوط جوجل: Cairo و Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800&family=Outfit:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    
    <!-- أيقونات FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Cairo:wght@300;400;600;700;800&display=swap');

        * { box-sizing: border-box; }

        body {
            background: radial-gradient(ellipse at 20% 50%, #0e1520 0%, #080a11 60%, #050609 100%);
            color: #f1f1f1;
            font-family: 'Poppins', 'Cairo', sans-serif;
            min-height: 100vh;
        }

        /* ── Glassmorphic Card ── */
        .glass-card {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.07);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35);
            border-radius: 1.5rem;
            transition: all 0.3s ease;
        }
        .glass-card:hover {
            border-color: rgba(147, 51, 234, 0.3);
            box-shadow: 0 0 40px rgba(147, 51, 234, 0.12), 0 10px 30px rgba(0,0,0,0.4);
            transform: translateY(-4px);
        }

        /* ── Neon Text ── */
        .neon-text {
            color: #fff;
            text-shadow: 0 0 12px rgba(255,255,255,0.45), 0 0 24px rgba(147,51,234,0.35);
        }

        /* ── Aura Glow for canvas ── */
        .aura-glow {
            box-shadow: 0 0 35px rgba(147, 51, 234, 0.18), 0 0 8px rgba(147,51,234,0.08);
            border-radius: 1rem;
        }

        /* ── Sidebar ── */
        .admin-sidebar {
            background: linear-gradient(180deg, #0b0e1a 0%, #0a0d17 100%);
            border-left: 1px solid rgba(255,255,255,0.05);
        }
        .admin-glass {
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
        }

        /* ── Sidebar nav items ── */
        .nav-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            border-radius: 0.875rem;
            color: #94a3b8;
            font-size: 0.875rem;
            font-weight: 600;
            transition: all 0.25s ease;
            position: relative;
            text-decoration: none;
        }
        .nav-item:hover {
            color: #fff;
            background: rgba(147,51,234,0.1);
        }
        .nav-item:hover .nav-icon {
            color: #c084fc;
            text-shadow: 0 0 10px rgba(192,132,252,0.7);
        }
        .nav-item.active {
            color: #fff;
            background: linear-gradient(135deg, rgba(147,51,234,0.18) 0%, rgba(99,102,241,0.1) 100%);
            border: 1px solid rgba(147,51,234,0.25);
            box-shadow: 0 0 20px rgba(147,51,234,0.12), inset 0 1px 0 rgba(255,255,255,0.05);
        }
        .nav-item.active::before {
            content: '';
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 3px;
            height: 60%;
            background: linear-gradient(180deg, #a855f7, #6366f1);
            border-radius: 2px 0 0 2px;
            box-shadow: 0 0 10px rgba(168,85,247,0.8);
        }
        .nav-item.active .nav-icon {
            color: #c084fc;
            text-shadow: 0 0 12px rgba(192,132,252,0.9);
        }

        /* ── Metric card icons ── */
        .icon-indigo { color: #818cf8; text-shadow: 0 0 12px rgba(99,102,241,0.8); }
        .icon-purple  { color: #c084fc; text-shadow: 0 0 12px rgba(192,132,252,0.8); }
        .icon-emerald { color: #34d399; text-shadow: 0 0 12px rgba(52,211,153,0.8); }
        .icon-amber   { color: #fbbf24; text-shadow: 0 0 12px rgba(251,191,36,0.8); }
        .icon-rose    { color: #fb7185; text-shadow: 0 0 12px rgba(251,113,133,0.8); }

        /* ── Completed status badge pulsing neon ── */
        @keyframes neon-pulse {
            0%, 100% { box-shadow: 0 0 5px rgba(52,211,153,0.5), 0 0 10px rgba(52,211,153,0.2); }
            50%       { box-shadow: 0 0 12px rgba(52,211,153,0.9), 0 0 22px rgba(52,211,153,0.4); }
        }
        .badge-completed {
            animation: neon-pulse 2s ease-in-out infinite;
            border-color: rgba(52,211,153,0.45) !important;
        }

        /* ── Top bar ── */
        .admin-topbar {
            background: rgba(8, 10, 17, 0.75);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }

        /* ── Scrollbar ── */
        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(147,51,234,0.3); border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(147,51,234,0.6); }
    </style>
</head>
<body class="h-full text-slate-100 flex overflow-hidden">

    <!-- شريط التنقل الجانبي (Sidebar) -->
    <aside class="hidden md:flex flex-col w-64 admin-sidebar flex-shrink-0">
        <!-- شعار لوحة التحكم -->
        <div class="h-20 flex items-center justify-center px-6 border-b border-slate-800">
            <a href="index.php" class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-indigo-500 to-purple-500 flex items-center justify-center shadow-lg shadow-indigo-500/20">
                    <i class="fas fa-sliders-h text-white text-sm"></i>
                </div>
                <span class="text-lg font-bold text-white">لوحة الإدارة</span>
            </a>
        </div>

        <!-- قائمة التنقل -->
        <nav class="flex-1 px-3 py-6 space-y-1 overflow-y-auto">
            <?php
            $current_page = basename($_SERVER['PHP_SELF']);
            $nav_items = [
                ['href'=>'index.php',    'icon'=>'fa-chart-pie',    'label'=>'لوحة الإحصائيات'],
                ['href'=>'products.php', 'icon'=>'fa-box-open',     'label'=>'إدارة المنتجات'],
                ['href'=>'orders.php',   'icon'=>'fa-receipt',      'label'=>'إدارة الطلبات'],
                ['href'=>'users.php',    'icon'=>'fa-users',        'label'=>'إدارة المستخدمين'],
                ['href'=>'messages.php', 'icon'=>'fa-envelope',     'label'=>'رسائل العملاء'],
            ];
            foreach ($nav_items as $nav):
                $is_active = ($current_page === $nav['href']) ? 'active' : '';
            ?>
            <a href="<?= $nav['href'] ?>" class="nav-item <?= $is_active ?>">
                <i class="fas <?= $nav['icon'] ?> nav-icon w-4 text-center"></i>
                <span><?= $nav['label'] ?></span>
            </a>
            <?php endforeach; ?>

            <div class="h-px bg-white/5 my-4"></div>

            <a href="../index.php" target="_blank" class="nav-item">
                <i class="fas fa-external-link-alt nav-icon w-4 text-center"></i>
                <span class="text-xs">تصفح المتجر</span>
            </a>

            <a href="../logout.php" class="nav-item" style="color:#f87171">
                <i class="fas fa-sign-out-alt nav-icon w-4 text-center" style="color:#f87171;text-shadow:0 0 10px rgba(248,113,113,0.7)"></i>
                <span class="text-sm">تسجيل الخروج</span>
            </a>
        </nav>

        <!-- معلومات المدير الحالية -->
        <div class="p-4 border-t border-slate-800 bg-slate-900/60 flex items-center gap-3">
            <div class="w-9 h-9 rounded-full bg-indigo-600 flex items-center justify-center text-white font-bold text-sm">
                <?= mb_substr(htmlspecialchars($_SESSION['user_name']), 0, 1) ?>
            </div>
            <div class="overflow-hidden">
                <span class="block text-xs font-bold text-white truncate"><?= htmlspecialchars($_SESSION['user_name']) ?></span>
                <span class="block text-[10px] text-slate-500 truncate"><?= htmlspecialchars($_SESSION['user_email']) ?></span>
            </div>
        </div>
    </aside>

    <!-- الجسد الرئيسي للصفحة (Main Content Wrapper) -->
    <div class="flex-1 flex flex-col overflow-hidden">
        <!-- شريط علوي للمدير (Top Header) -->
        <header class="h-20 admin-topbar flex items-center justify-between px-6 flex-shrink-0">
            <div class="flex items-center gap-4">
                <!-- زر القائمة للهواتف -->
                <button id="admin-menu-btn" class="md:hidden p-2 rounded-lg bg-slate-800/60 text-slate-400 hover:text-white">
                    <i class="fas fa-bars"></i>
                </button>
                <h2 class="text-xl font-bold hidden sm:block neon-text">لوحة التحكم والتحليل المتقدم</h2>
            </div>
            
            <div class="flex items-center gap-4">
                <!-- Notifications Bell -->
                <div class="relative group">
                    <button class="relative p-2.5 text-slate-400 hover:text-white transition-colors duration-200">
                        <i class="fas fa-bell text-lg"></i>
                        <?php if ($admin_notifications_count > 0): ?>
                            <span class="absolute top-1 right-1 flex h-3 w-3 rounded-full bg-red-500 animate-pulse"></span>
                        <?php endif; ?>
                    </button>
                    <!-- Dropdown -->
                    <div class="absolute left-0 mt-2 w-80 bg-slate-900/90 backdrop-blur-md border border-gray-800 rounded-xl shadow-2xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 transform origin-top-left z-50">
                        <div class="p-4 border-b border-gray-800 flex justify-between items-center">
                            <h4 class="text-sm font-bold text-white flex items-center gap-2"><i class="fas fa-bell text-red-500"></i> الإشعارات</h4>
                            <?php if ($admin_notifications_count > 0): ?>
                                <span class="text-[10px] bg-red-500/20 text-red-400 px-2 py-0.5 rounded-full font-bold border border-red-500/30"><?= $admin_notifications_count ?> جديد</span>
                            <?php endif; ?>
                        </div>
                        <div class="max-h-80 overflow-y-auto custom-scrollbar">
                            <?php if (empty($admin_notifications)): ?>
                                <div class="p-8 text-center text-slate-500 text-xs">لا توجد إشعارات حالياً.</div>
                            <?php else: ?>
                                <div class="divide-y divide-gray-800">
                                    <?php foreach ($admin_notifications as $note): 
                                        // Dynamic icon & badge based on type or title keywords
                                        $is_stock_alert = ($note['type'] ?? '') === 'stock_alert'
                                            || mb_strpos($note['title'], 'مخزون') !== false
                                            || mb_strpos($note['title'], 'تنبيه') !== false;

                                        if ($is_stock_alert) {
                                            $a_icon     = '<i class="fas fa-exclamation-triangle text-amber-500 animate-pulse"></i>';
                                            $a_badge_bg = 'bg-amber-500/10 border-amber-500/30';
                                            $a_dot_color = 'bg-amber-500 shadow-[0_0_5px_#f59e0b]';
                                        } elseif (($note['type'] ?? '') === 'order') {
                                            $a_icon     = '<i class="fas fa-wallet text-emerald-400"></i>';
                                            $a_badge_bg = 'bg-emerald-500/10 border-emerald-500/30';
                                            $a_dot_color = 'bg-emerald-500 shadow-[0_0_5px_#10b981]';
                                        } elseif (($note['type'] ?? '') === 'support') {
                                            $a_icon     = '<i class="fas fa-comment-dots text-purple-400"></i>';
                                            $a_badge_bg = 'bg-purple-500/10 border-purple-500/30';
                                            $a_dot_color = 'bg-purple-500 shadow-[0_0_5px_#a855f7]';
                                        } else {
                                            $a_icon     = '<i class="fas fa-bell text-blue-400"></i>';
                                            $a_badge_bg = 'bg-blue-500/10 border-blue-500/30';
                                            $a_dot_color = 'bg-red-500 shadow-[0_0_5px_#ef4444]';
                                        }
                                    ?>
                                        <div class="p-4 hover:bg-slate-800/50 transition-colors <?= $note['is_read'] ? 'opacity-60' : ($is_stock_alert ? 'bg-amber-950/20' : 'bg-slate-800/20') ?>">
                                            <div class="flex items-start gap-3">
                                                <div class="flex items-center justify-center w-9 h-9 rounded-xl border <?= $a_badge_bg ?> shadow-sm shrink-0 mt-0.5">
                                                    <?= $a_icon ?>
                                                </div>
                                                <div class="flex-1 min-w-0">
                                                    <h5 class="text-xs font-bold text-slate-200 mb-1 flex items-center gap-2">
                                                        <?php if (!$note['is_read']): ?><span class="w-1.5 h-1.5 rounded-full <?= $a_dot_color ?>"></span><?php endif; ?>
                                                        <?= htmlspecialchars($note['title']) ?>
                                                    </h5>
                                                    <p class="text-[11px] text-slate-400 leading-relaxed mb-2 line-clamp-2"><?= htmlspecialchars($note['message']) ?></p>
                                                    <div class="flex justify-between items-center">
                                                        <span class="text-[9px] text-slate-500"><i class="far fa-clock mr-1"></i><?= date('M d, Y H:i', strtotime($note['created_at'])) ?></span>
                                                        <?php if (!$note['is_read']): ?>
                                                            <form method="POST" action="">
                                                                <input type="hidden" name="mark_admin_read_id" value="<?= $note['id'] ?>">
                                                                <button type="submit" class="text-[10px] text-indigo-400 hover:text-indigo-300 font-bold transition-colors bg-indigo-500/10 px-2 py-1 rounded">تحديد كالمقروء</button>
                                                            </form>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <span class="px-3 py-1 rounded-full text-[10px] font-bold bg-indigo-500/10 text-indigo-400 border border-indigo-500/20">الوضع النشط: مدير</span>
                <span class="text-xs text-slate-400" id="current-time"></span>
            </div>
        </header>

        <!-- نافذة القائمة للهاتف (Dropdown Mobile Menu) -->
        <div id="admin-mobile-menu" class="hidden md:hidden fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-md">
            <div class="w-64 h-full bg-slate-900 p-6 flex flex-col justify-between border-l border-slate-800">
                <div class="space-y-6">
                    <div class="flex items-center justify-between">
                        <span class="text-base font-bold text-white">القائمة الرئيسية</span>
                        <button id="admin-close-btn" class="p-1 text-slate-400 hover:text-white">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <nav class="space-y-2">
                        <a href="index.php" class="block px-4 py-3 rounded-xl text-slate-300 hover:bg-slate-800 hover:text-white">لوحة الإحصائيات</a>
                        <a href="products.php" class="block px-4 py-3 rounded-xl text-slate-300 hover:bg-slate-800 hover:text-white">إدارة المنتجات</a>
                        <a href="orders.php" class="block px-4 py-3 rounded-xl text-slate-300 hover:bg-slate-800 hover:text-white">إدارة الطلبات</a>
                        <hr class="border-slate-800 my-2">
                        <a href="../index.php" class="block px-4 py-3 rounded-xl text-slate-400 hover:bg-slate-800">تصفح المتجر</a>
                        <a href="../logout.php" class="block px-4 py-3 rounded-xl text-rose-400 hover:bg-rose-950/30">تسجيل الخروج</a>
                    </nav>
                </div>
            </div>
        </div>

        <!-- محتوى الصفحة القابل للتمرير (Scrollable Content Container) -->
        <div class="flex-grow overflow-y-auto p-6 md:p-8 space-y-8">
