<?php
ob_start();
// 1. بدء الجلسة إذا لم تكن بدأت بعد
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. تضمين ملف الاتصال بقاعدة البيانات بشكل آمن ومطلق
require_once __DIR__ . '/config.php';

// 3. حساب عدد المنتجات في السلة ديناميكياً
$cart_count = 0;
if (isset($_SESSION['user_id'])) {
    // للمستخدم المسجل: نحسبها من قاعدة البيانات
    try {
        $stmt = $pdo->prepare("SELECT SUM(quantity) FROM cart_items WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $cart_count = (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        $cart_count = 0;
    }
} else {
    // للزائر: نحسبها من الجلسة (Session)
    if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
        $cart_count = array_sum($_SESSION['cart']);
    }
}

// 4. نظام الإشعارات الذكي
$unread_notifications_count = 0;
$user_notifications = [];
if (isset($_SESSION['user_id'])) {
    try {
        // إنشاء الجدول إن لم يكن موجوداً لضمان استقرار النظام (تم نقله إلى config.php، لكن لا بأس من إبقائه للضمان أو إزالته)
        // معالجة قراءة الإشعار (تحديد كالمقروء)
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read_id'])) {
            $read_id = (int)$_POST['mark_read_id'];
            $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
            $stmt->execute([$read_id, $_SESSION['user_id']]);
            // إعادة التوجيه لنفس الصفحة لتجنب إعادة إرسال النموذج
            header("Location: " . $_SERVER['REQUEST_URI']);
            exit;
        }

        // جلب الإشعارات غير المقروءة والحديثة
        $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
        $stmt->execute([$_SESSION['user_id']]);
        $user_notifications = $stmt->fetchAll();

        // حساب عدد الإشعارات غير المقروءة
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$_SESSION['user_id']]);
        $unread_notifications_count = (int)$stmt->fetchColumn();

        // جلب صورة المستخدم واسمه
        try {
            $pdo->exec("ALTER TABLE users ADD COLUMN avatar VARCHAR(255) DEFAULT NULL");
        } catch(PDOException $e) {}
        
        $stmt = $pdo->prepare("SELECT full_name, avatar FROM users WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user_nav_info = $stmt->fetch(PDO::FETCH_ASSOC);
        $nav_user_name = $user_nav_info['full_name'] ?? $_SESSION['user_name'];
        $nav_user_avatar = $user_nav_info['avatar'] ?? null;

    } catch (PDOException $e) {}
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>متجر إلكتروني متكامل | متجرنا المميز</title>
    
    <!-- خطوط جوجل: Cairo للغة العربية و Outfit للأرقام والعناصر الإنجليزية -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800&family=Outfit:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    
    <!-- أيقونات FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- مكتبة Tailwind CSS الإصدار الرابع عبر الـ CDN -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    
    <style>
        body {
            font-family: 'Cairo', 'Outfit', sans-serif;
            background-color: #080a11;
        }
        /* Aura Glass Base */
        .aura-glass {
            background: rgba(255, 255, 255, 0.03) !important;
            backdrop-filter: blur(12px) !important;
            -webkit-backdrop-filter: blur(12px) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1) !important;
        }
        /* تأثيرات الخلفية الزجاجية وتدرجات الألوان المخصصة */
        .glass-nav {
            background: rgba(15, 23, 42, 0.75);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }
        .hero-gradient {
            background: radial-gradient(circle at top right, rgba(99, 102, 241, 0.15), transparent 40%),
                        radial-gradient(circle at bottom left, rgba(168, 85, 247, 0.15), transparent 40%),
                        #080a11;
        }
        .text-glow {
            text-shadow: 0 0 20px rgba(147, 51, 234, 0.5);
        }
        /* --- Cart Badge Glow & Animation --- */
        @keyframes aura-pulse {
            0%, 100% { box-shadow: 0 0 6px 2px rgba(147, 51, 234, 0.7); }
            50%       { box-shadow: 0 0 14px 4px rgba(147, 51, 234, 0.95); }
        }
        .aura-glow {
            animation: aura-pulse 1.8s ease-in-out infinite;
        }
        .count-badge {
            min-width: 18px;
            line-height: 1;
            text-align: center;
            font-weight: 700;
            font-size: 10px;
        }
        /* Dynamic Animated Background Blobs */
        @keyframes move-blob {
            0% { transform: translate(0, 0) scale(1); }
            33% { transform: translate(30px, -50px) scale(1.1); }
            66% { transform: translate(-20px, 20px) scale(0.9); }
            100% { transform: translate(0, 0) scale(1); }
        }
        .bg-blob-purple {
            position: fixed;
            top: 5%;
            left: 15%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(147,51,234,0.12) 0%, transparent 60%);
            filter: blur(60px);
            z-index: -1;
            animation: move-blob 20s infinite alternate ease-in-out;
            pointer-events: none;
        }
        .bg-blob-cyan {
            position: fixed;
            bottom: 5%;
            right: 15%;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(6,182,212,0.08) 0%, transparent 60%);
            filter: blur(70px);
            z-index: -1;
            animation: move-blob 25s infinite alternate-reverse ease-in-out;
            pointer-events: none;
        }
    </style>
</head>
<body class="bg-[#080a11] text-slate-100 min-h-screen flex flex-col relative overflow-x-hidden">
    
    <!-- Dynamic Background Blobs -->
    <div class="bg-blob-purple"></div>
    <div class="bg-blob-cyan"></div>

    <!-- شريط التنقل (Navbar) بتصميم Stripe/Apple زجاجي ناعم -->
    <header class="aura-glass sticky top-0 z-50 w-full transition-all duration-300 border-none">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20 w-full">
                
                <!-- اليمين (الشعار) -->
                <div class="flex-1 flex items-center justify-start">
                    <a href="index.php" class="flex items-center gap-2 group">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-indigo-500 to-purple-500 flex items-center justify-center shadow-lg shadow-indigo-500/30 group-hover:scale-105 transition-transform duration-300">
                            <i class="fas fa-shopping-bag text-white text-lg"></i>
                        </div>
                        <span class="text-xl font-bold bg-gradient-to-r from-indigo-400 to-purple-400 bg-clip-text text-transparent group-hover:opacity-90 transition-opacity">أورا <span class="text-white">ستور</span></span>
                    </a>
                </div>
                
                <!-- المنتصف (روابط التنقل الأساسية للشاشات الكبيرة) -->
                <?php
                $current_page = basename($_SERVER['PHP_SELF']);
                $active_class = "text-white drop-shadow-[0_0_10px_rgba(147,51,234,0.9)] border-b-2 border-[#9333ea]";
                $inactive_class = "text-slate-300 hover:text-[#9333ea] hover:drop-shadow-[0_0_8px_rgba(147,51,234,0.6)] border-b-2 border-transparent hover:border-[#9333ea]/50";
                ?>
                <nav class="hidden md:flex items-center justify-center gap-6">
                    <a href="index.php" class="<?= ($current_page == 'index.php') ? $active_class : $inactive_class ?> font-medium transition-all duration-300 py-1.5">الرئيسية</a>
                    <a href="products.php" class="<?= ($current_page == 'products.php' || $current_page == 'product_detail.php') ? $active_class : $inactive_class ?> font-medium transition-all duration-300 py-1.5">المنتجات</a>
                    <a href="contact.php" class="<?= ($current_page == 'contact.php') ? $active_class : $inactive_class ?> font-medium transition-all duration-300 py-1.5">اتصل بنا</a>
                </nav>
                
                <!-- اليسار (أدوات المستخدم وسلة التسوق للشاشات الكبيرة) -->
                <div class="hidden md:flex items-center justify-end gap-6 flex-1">
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <!-- نظام الإشعارات (Bell Icon) -->
                        <div class="relative group">
                            <button class="relative p-2.5 text-slate-300 hover:text-white transition-colors duration-200">
                                <i class="fas fa-bell text-lg"></i>
                                <?php if ($unread_notifications_count > 0): ?>
                                    <span class="absolute top-1 right-1 flex h-3 w-3">
                                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-purple-400 opacity-75"></span>
                                        <span class="relative inline-flex rounded-full h-3 w-3 bg-purple-500 shadow-[0_0_10px_rgba(168,85,247,0.8)]"></span>
                                    </span>
                                <?php endif; ?>
                            </button>
                            
                            <!-- القائمة المنسدلة للإشعارات -->
                            <div class="absolute left-0 mt-2 w-80 backdrop-blur-md bg-[#0b0f19]/90 border border-gray-800 rounded-xl shadow-[0_10px_40px_rgba(0,0,0,0.5)] opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 transform origin-top-left z-50">
                                <div class="p-4 border-b border-gray-800 flex justify-between items-center">
                                    <h4 class="text-sm font-bold text-white flex items-center gap-2"><i class="fas fa-bell text-purple-500"></i> الإشعارات</h4>
                                    <?php if ($unread_notifications_count > 0): ?>
                                        <span class="text-[10px] bg-purple-500/20 text-purple-400 px-2 py-0.5 rounded-full font-bold border border-purple-500/30"><?= $unread_notifications_count ?> جديد</span>
                                    <?php endif; ?>
                                </div>
                                <div class="max-h-80 overflow-y-auto custom-scrollbar">
                                    <?php if (empty($user_notifications)): ?>
                                        <div class="p-8 text-center text-slate-500 text-xs">لا توجد إشعارات حالياً.</div>
                                    <?php else: ?>
                                        <div class="divide-y divide-slate-800">
                                            <?php foreach ($user_notifications as $note): 
                                                switch($note['type'] ?? 'general') {
                                                    case 'support':
                                                        $icon = '<i class="fas fa-comment-dots text-purple-400"></i>';
                                                        $badge_bg = 'bg-purple-500/10 border-purple-500/30';
                                                        break;
                                                    case 'order':
                                                        $icon = '<i class="fas fa-wallet text-emerald-400"></i>';
                                                        $badge_bg = 'bg-emerald-500/10 border-emerald-500/30';
                                                        break;
                                                    case 'promo':
                                                        $icon = '<i class="fas fa-fire text-amber-500 animate-pulse"></i>';
                                                        $badge_bg = 'bg-amber-500/10 border-amber-500/30';
                                                        break;
                                                    default:
                                                        $icon = '<i class="fas fa-bell text-blue-400"></i>';
                                                        $badge_bg = 'bg-blue-500/10 border-blue-500/30';
                                                }
                                            ?>
                                                <div class="notification-item p-4 hover:bg-slate-900/50 transition-colors cursor-pointer <?= $note['is_read'] ? 'opacity-60' : 'bg-slate-800/20' ?>"
                                                     data-title="<?= htmlspecialchars($note['title']) ?>"
                                                     data-full-msg="<?= htmlspecialchars($note['message']) ?>"
                                                     data-id="<?= $note['id'] ?>">
                                                    <div class="flex items-start gap-3">
                                                        <div class="flex items-center justify-center w-9 h-9 rounded-xl border <?php echo $badge_bg; ?> shadow-sm shrink-0">
                                                            <?php echo $icon; ?>
                                                        </div>
                                                        <div class="flex-1 min-w-0">
                                                            <h5 class="text-xs font-bold text-slate-200 mb-1 flex items-center justify-between">
                                                                <span><?= htmlspecialchars($note['title']) ?></span>
                                                                <?php if (!$note['is_read']): ?>
                                                                    <span class="w-1.5 h-1.5 rounded-full bg-purple-500 shadow-[0_0_5px_#a855f7]"></span>
                                                                <?php endif; ?>
                                                            </h5>
                                                            <p class="text-[11px] text-slate-400 leading-relaxed mb-1 line-clamp-2"><?= htmlspecialchars($note['message']) ?></p>
                                                            <div class="flex justify-between items-center mt-1.5">
                                                                <span class="text-[9px] text-slate-500"><i class="far fa-clock mr-1"></i><?= date('M d, Y H:i', strtotime($note['created_at'])) ?></span>
                                                                <span class="view-reply-btn text-[10px] text-purple-400 hover:underline font-bold">عرض الرد</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <a href="notifications_center.php" class="block w-full text-center py-2.5 text-xs font-bold text-indigo-400 hover:text-white hover:bg-slate-800/60 transition-colors border-t border-gray-800 rounded-b-xl">عرض كل الإشعارات</a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- أيقونة السلة -->
                    <a href="cart.php" class="relative text-gray-300 hover:text-purple-400 transition duration-300">
                        <i class="fas fa-shopping-cart text-xl"></i>
                        <span class="absolute -top-2 -right-3 bg-purple-600 text-white text-xs rounded-full px-1.5 py-0.5 count-badge aura-glow">
                            <?= $cart_count ?>
                        </span>
                    </a>
                    
                    <!-- التحكم بظهور زر تسجيل الدخول أو الخروج -->
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <!-- قائمة المستخدم المنسدلة الزجاجية الفخمة -->
                        <div class="relative group">
                            <button type="button" class="flex items-center gap-2 focus:outline-none cursor-pointer">
                                <?php if (!empty($nav_user_avatar)): ?>
                                    <img src="uploads/avatars/<?= htmlspecialchars($nav_user_avatar) ?>" alt="Avatar" class="w-9 h-9 rounded-full object-cover border-2 border-purple-500/60 shadow-[0_0_12px_rgba(168,85,247,0.7)]">
                                <?php else: ?>
                                    <div class="w-9 h-9 rounded-full bg-gradient-to-tr from-indigo-600 to-purple-600 border-2 border-purple-500/60 shadow-[0_0_12px_rgba(168,85,247,0.7)] flex items-center justify-center">
                                        <i class="fas fa-user text-white text-sm"></i>
                                    </div>
                                <?php endif; ?>
                                <span class="text-slate-300 text-sm font-medium hidden lg:block group-hover:text-indigo-400 transition-colors"><?= htmlspecialchars($nav_user_name) ?></span>
                                <i class="fas fa-chevron-down text-slate-500 text-xs hidden lg:block group-hover:text-indigo-400 transition-all group-hover:rotate-180 duration-300"></i>
                            </button>
                            <!-- القائمة المنسدلة -->
                            <div class="absolute right-0 mt-3 w-56 bg-[#0b0f19]/95 backdrop-blur-md border border-gray-800 rounded-xl shadow-[0_10px_40px_rgba(0,0,0,0.6)] opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 transform origin-top-right z-50">
                                <ul class="py-2">
                                    <li>
                                        <a href="profile.php" class="flex items-center gap-3 px-4 py-2.5 text-sm text-slate-300 hover:text-indigo-400 hover:bg-slate-800/40 transition-colors">
                                            <span class="text-base">👤</span> تعديل الحساب
                                        </a>
                                    </li>
                                    <li>
                                        <a href="purchase_history.php" class="flex items-center gap-3 px-4 py-2.5 text-sm text-slate-300 hover:text-indigo-400 hover:bg-slate-800/40 transition-colors">
                                            <span class="text-base">📦</span> سجل مشترياتي
                                        </a>
                                    </li>
                                    <li class="border-t border-gray-800 mt-1 pt-1">
                                        <a href="logout.php" class="flex items-center gap-3 px-4 py-2.5 text-sm text-rose-400 hover:text-rose-300 hover:bg-rose-500/10 transition-colors">
                                            <span class="text-base">🚪</span> تسجيل الخروج
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- زر تسجيل الدخول / إنشاء حساب -->
                        <a href="login.php" class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 shadow-lg shadow-indigo-600/20 hover:shadow-indigo-600/30 transition-all duration-200 hover:-translate-y-0.5">
                            <i class="fas fa-user-circle ml-2 text-base"></i>
                            تسجيل الدخول
                        </a>
                    <?php endif; ?>
                </div>

                <!-- زر القائمة للهواتف (Mobile Menu Button) -->
                <div class="md:hidden flex items-center gap-4">
                    <!-- سلة المشتريات للهاتف -->
                    <a href="cart.php" class="relative text-gray-300 hover:text-purple-400 transition duration-300 p-2">
                        <i class="fas fa-shopping-cart text-xl"></i>
                        <span class="absolute -top-2 -right-3 bg-purple-600 text-white text-xs rounded-full px-1.5 py-0.5 count-badge aura-glow">
                            <?= $cart_count ?>
                        </span>
                    </a>
                    <button id="mobile-menu-btn" class="p-2 rounded-xl bg-slate-800/50 text-slate-400 hover:text-white border border-slate-700/50 focus:outline-none">
                        <i class="fas fa-bars text-xl" id="menu-icon"></i>
                    </button>
                </div>

            </div>
        </div>

        <!-- القائمة الجانبية المنسدلة للهواتف (Mobile Menu) -->
        <div id="mobile-menu" class="hidden md:hidden border-t border-slate-800 bg-slate-950/95 backdrop-blur-lg px-4 pt-2 pb-6 space-y-3 transition-all duration-300">
            <a href="index.php" class="block px-4 py-3 rounded-xl text-slate-300 hover:bg-slate-900 hover:text-white transition-colors">الرئيسية</a>
            <a href="products.php" class="block px-4 py-3 rounded-xl text-slate-300 hover:bg-slate-900 hover:text-white transition-colors">المنتجات</a>
            <a href="contact.php" class="block px-4 py-3 rounded-xl text-slate-300 hover:bg-slate-900 hover:text-white transition-colors">اتصل بنا</a>
            <hr class="border-slate-800 my-2">
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="block px-4 py-2 text-slate-400 text-sm">
                    مرحباً، <?= htmlspecialchars($_SESSION['user_name'] ?? 'مستخدم') ?>
                </div>
                <a href="logout.php" class="block w-full text-center px-4 py-3 rounded-xl bg-rose-950/40 border border-rose-900/30 text-rose-400 font-semibold">
                    <i class="fas fa-sign-out-alt ml-2"></i>تسجيل الخروج
                </a>
            <?php else: ?>
                <a href="login.php" class="block w-full text-center px-4 py-3 rounded-xl bg-gradient-to-r from-indigo-600 to-purple-600 text-white font-semibold shadow-lg shadow-indigo-600/20">
                    <i class="fas fa-user-circle ml-2"></i>تسجيل الدخول / حساب جديد
                </a>
            <?php endif; ?>
        </div>
    </header>

    <script>
        // كود بسيط للتحكم بالقائمة الجانبية في الهاتف
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const mobileMenu = document.getElementById('mobile-menu');
        const menuIcon = document.getElementById('menu-icon');

        mobileMenuBtn.addEventListener('click', () => {
            mobileMenu.classList.toggle('hidden');
            if (mobileMenu.classList.contains('hidden')) {
                menuIcon.className = 'fas fa-bars text-xl';
            } else {
                menuIcon.className = 'fas fa-times text-xl';
            }
        });
    </script>

    <!-- واجهة الشات بوت الذكي (AI Chatbot Interface) -->
    <!-- زر الشات بوت العائم -->
    <button id="chatbot-toggle-btn" class="fixed bottom-6 right-6 z-50 w-14 h-14 rounded-full bg-gradient-to-tr from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white flex items-center justify-center shadow-[0_0_20px_rgba(99,102,241,0.4)] hover:shadow-[0_0_25px_rgba(168,85,247,0.6)] transition-all duration-300 hover:scale-105 cursor-pointer">
        <i class="fas fa-comments text-2xl" id="chatbot-btn-icon"></i>
    </button>

    <!-- نافذة الدردشة الزجاجية -->
    <div id="chatbot-window" class="fixed bottom-24 right-6 z-50 w-[360px] max-w-[calc(100vw-2rem)] h-[480px] max-h-[calc(100vh-8rem)] bg-[#0b0f19]/95 backdrop-blur-xl border border-slate-800 rounded-2xl shadow-2xl flex flex-col overflow-hidden hidden transition-all duration-300 transform translate-y-4 opacity-0">
        <!-- رأسية النافذة -->
        <div class="px-4 py-3 bg-gradient-to-r from-slate-900 to-indigo-950/80 border-b border-slate-800 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="relative flex h-2.5 w-2.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                </span>
                <div>
                    <h4 class="text-sm font-bold text-white">مساعد أورا الذكي</h4>
                    <p class="text-[10px] text-slate-400">متصل ومستعد للمساعدة</p>
                </div>
            </div>
            <button id="chatbot-close-btn" class="text-slate-400 hover:text-white transition-colors p-1 cursor-pointer">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>

        <!-- منطقة الرسائل المتبادلة -->
        <div id="chatbot-messages" class="flex-grow overflow-y-auto p-4 space-y-3.5 flex flex-col select-text" style="scroll-behavior: smooth;">
            <!-- رسالة الترحيب الافتراضية -->
            <div class="flex items-start gap-2">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-indigo-500 to-purple-500 flex items-center justify-center text-white text-xs shrink-0 font-bold">أورا</div>
                <div class="bg-slate-800/80 text-slate-200 text-xs rounded-2xl rounded-tr-none px-3.5 py-2.5 max-w-[80%] leading-relaxed">
                    مرحباً بك! أنا مساعد أورا الذكي. كيف يمكنني مساعدتك اليوم؟ يمكنك سؤالي عن أسعار المنتجات، توفر المخزون، أو الشحن والدفع! 🌟
                </div>
            </div>
        </div>

        <!-- مؤشر التحميل والكتابة (Typing Indicator) -->
        <div id="chatbot-typing" class="px-4 py-2 flex items-start gap-2 hidden">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-indigo-500 to-purple-500 flex items-center justify-center text-white text-xs shrink-0 font-bold">أورا</div>
            <div class="bg-slate-800/80 text-slate-400 text-xs rounded-2xl rounded-tr-none px-3.5 py-2.5 max-w-[80%] flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-slate-400 animate-bounce" style="animation-delay: 0ms;"></span>
                <span class="w-1.5 h-1.5 rounded-full bg-slate-400 animate-bounce" style="animation-delay: 150ms;"></span>
                <span class="w-1.5 h-1.5 rounded-full bg-slate-400 animate-bounce" style="animation-delay: 300ms;"></span>
            </div>
        </div>

        <!-- صندوق المدخلات والإرسال -->
        <form id="chatbot-form" class="p-3 bg-slate-950/60 border-t border-slate-900 flex items-center gap-2" autocomplete="off">
            <input type="text" id="chatbot-input" placeholder="اكتب استفسارك هنا..." class="flex-grow bg-slate-900/80 border border-slate-800 focus:border-indigo-500 focus:outline-none rounded-xl px-3.5 py-2 text-xs text-slate-100 placeholder-slate-500 transition-colors">
            <button type="submit" class="w-9 h-9 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white flex items-center justify-center shadow-lg shadow-indigo-600/10 hover:shadow-indigo-600/25 transition-colors cursor-pointer shrink-0">
                <i class="fas fa-paper-plane text-xs rotate-180"></i>
            </button>
        </form>
    </div>

    <!-- كود الجافا سكريبت للتحكم بالشات بوت -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const toggleBtn = document.getElementById('chatbot-toggle-btn');
            const closeBtn = document.getElementById('chatbot-close-btn');
            const chatWindow = document.getElementById('chatbot-window');
            const btnIcon = document.getElementById('chatbot-btn-icon');
            const form = document.getElementById('chatbot-form');
            const input = document.getElementById('chatbot-input');
            const messagesContainer = document.getElementById('chatbot-messages');
            const typingIndicator = document.getElementById('chatbot-typing');

            // فتح/إغلاق نافذة الشات
            function toggleChat() {
                if (chatWindow.classList.contains('hidden')) {
                    chatWindow.classList.remove('hidden');
                    // تأثير الحركة الناعمة
                    setTimeout(() => {
                        chatWindow.classList.remove('translate-y-4', 'opacity-0');
                    }, 50);
                    btnIcon.className = 'fas fa-times text-2xl';
                    input.focus();
                } else {
                    chatWindow.classList.add('translate-y-4', 'opacity-0');
                    btnIcon.className = 'fas fa-comments text-2xl';
                    setTimeout(() => {
                        chatWindow.classList.add('hidden');
                    }, 300);
                }
            }

            toggleBtn.addEventListener('click', toggleChat);
            closeBtn.addEventListener('click', toggleChat);

            // دالة لتنظيف وتنسيق النصوص (تحويل المارك داون البسيط لـ HTML)
            function formatMessageText(text) {
                // استبدال كود الروابط [text](url)
                text = text.replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a href="$2" class="text-indigo-400 hover:text-indigo-300 underline font-semibold transition-colors">$1</a>');
                // استبدال النص العريض **text**
                text = text.replace(/\*\*([^*]+)\*\*/g, '<strong class="font-bold text-white">$1</strong>');
                // استبدال السطور الجديدة بـ <br>
                text = text.replace(/\n/g, '<br>');
                return text;
            }

            // دالة لإرسال الرسائل
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const message = input.value.trim();
                if (!message) return;

                // إضافة رسالة المستخدم للواجهة
                const userMessageHTML = `
                    <div class="flex items-start gap-2 justify-end">
                        <div class="bg-indigo-600 text-white text-xs rounded-2xl rounded-tl-none px-3.5 py-2.5 max-w-[80%] leading-relaxed">
                            ${escapeHtml(message)}
                        </div>
                    </div>
                `;
                messagesContainer.insertAdjacentHTML('beforeend', userMessageHTML);
                input.value = '';
                messagesContainer.scrollTop = messagesContainer.scrollHeight;

                // إظهار مؤشر التحميل
                typingIndicator.classList.remove('hidden');
                messagesContainer.scrollTop = messagesContainer.scrollHeight;

                try {
                    // إرسال الطلب لـ الباك إند
                    const response = await fetch('chatbot_api.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({ message: message })
                    });

                    const data = await response.json();
                    
                    // إخفاء مؤشر التحميل
                    typingIndicator.classList.add('hidden');

                    if (data.status === 'success') {
                        const botMessageHTML = `
                            <div class="flex items-start gap-2" dir="${data.dir || 'rtl'}">
                                <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-indigo-500 to-purple-500 flex items-center justify-center text-white text-xs shrink-0 font-bold">أورا</div>
                                <div class="bg-slate-800/80 text-slate-200 text-xs rounded-2xl rounded-tr-none px-3.5 py-2.5 max-w-[80%] leading-relaxed" style="text-align: start;">
                                    ${formatMessageText(data.reply)}
                                </div>
                            </div>
                        `;
                        messagesContainer.insertAdjacentHTML('beforeend', botMessageHTML);
                    } else {
                        throw new Error(data.reply || 'خطأ غير معروف');
                    }
                } catch (error) {
                    typingIndicator.classList.add('hidden');
                    const errorHTML = `
                        <div class="flex items-start gap-2">
                            <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-indigo-500 to-purple-500 flex items-center justify-center text-white text-xs shrink-0 font-bold">أورا</div>
                            <div class="bg-slate-800/80 text-rose-400 text-xs rounded-2xl rounded-tr-none px-3.5 py-2.5 max-w-[80%] leading-relaxed">
                                عذراً، واجهت مشكلة في الاتصال بالخادم. يرجى التحقق من الاتصال والمحاولة لاحقاً.
                            </div>
                        </div>
                    `;
                    messagesContainer.insertAdjacentHTML('beforeend', errorHTML);
                }
                messagesContainer.scrollTop = messagesContainer.scrollHeight;
            });

            // دالة مساعدة لتطهير مدخلات المستخدم من الأكواد الخبيثة
            function escapeHtml(text) {
                const map = {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                };
                return text.replace(/[&<>"']/g, function(m) { return map[m]; });
            }
        });
    </script>

    <!-- Premium Dark Glassmorphic Reply Modal -->
    <div id="user_reply_modal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm hidden animate-fade-in">
        <div class="backdrop-blur-lg bg-[#0b0f19]/95 border border-gray-800 rounded-2xl max-w-md w-full p-6 shadow-2xl relative">
            <div class="flex justify-between items-center mb-4">
                <h3 id="modal_notif_title" class="text-lg font-bold text-white">رد الدعم الفني</h3>
                <button id="close_reply_modal" class="text-gray-400 hover:text-white text-xl cursor-pointer">&times;</button>
            </div>
            <div class="mb-6">
                <p class="text-sm text-gray-400 mb-2">نص الرد والإشعار:</p>
                <div class="bg-gray-900/60 border border-gray-800 p-4 rounded-xl">
                    <p id="modal_response_text_target" class="text-gray-200 text-sm leading-relaxed whitespace-pre-line"></p>
                </div>
            </div>
            <div class="flex justify-end">
                <button id="close_reply_modal_btn" class="bg-purple-600 hover:bg-purple-500 text-white font-medium rounded-xl px-5 py-2 text-sm transition-all shadow-lg shadow-purple-600/20 cursor-pointer">
                    إغلاق
                </button>
            </div>
        </div>
    </div>

    <!-- Real-time Toast Notification Container -->
    <div id="realtime_toast" class="fixed bottom-5 right-5 z-50 transform translate-x-72 opacity-0 transition-all duration-500 ease-out max-w-sm w-full bg-[#0b0f19]/95 backdrop-blur-xl border border-purple-500/40 rounded-2xl p-4 shadow-2xl shadow-purple-600/10 flex items-start gap-3 pointer-events-none">
        <div class="bg-purple-500/20 p-2 rounded-xl text-purple-400">
            <i class="fas fa-bell animate-bounce"></i>
        </div>
        <div class="flex-1">
            <h4 id="toast_title" class="text-sm font-bold text-white mb-1"></h4>
            <p id="toast_msg" class="text-xs text-gray-400 leading-relaxed"></p>
        </div>
        <button onclick="dismissToast()" class="text-gray-500 hover:text-gray-300 text-sm cursor-pointer pointer-events-auto">&times;</button>
    </div>

    <script>
        function dismissToast() {
            const toast = document.getElementById('realtime_toast');
            if(toast) {
                toast.classList.remove('translate-x-0', 'opacity-100');
                toast.classList.add('translate-x-72', 'opacity-0');
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.notification-item').forEach(item => {
                item.addEventListener('click', function(e) {
                    if(e.target.tagName.toLowerCase() === 'button' && e.target.type === 'submit') return;
                    
                    const title = this.getAttribute('data-title');
                    const adminReply = this.getAttribute('data-full-msg');
                    const notifId = this.getAttribute('data-id');

                    // Inject text into the modal
                    document.getElementById('modal_notif_title').innerText = title;
                    
                    // Direct injection into the cleared target element
                    const textTarget = document.getElementById('modal_response_text_target');
                    if (textTarget) {
                        textTarget.textContent = adminReply;
                    }

                    // Open the modal
                    document.getElementById('user_reply_modal').classList.remove('hidden');

                    // Trigger background AJAX to mark as read so the badge updates
                    fetch('mark_read.php?id=' + notifId).catch(err => console.log(err));
                    
                    // visually update it as read
                    this.classList.remove('bg-slate-800/20');
                    this.classList.add('opacity-60');
                    const dot = this.querySelector('.bg-purple-500');
                    if(dot) dot.remove();
                });
            });

            // Modal Close Controls
            const closeModal = () => document.getElementById('user_reply_modal').classList.add('hidden');
            document.getElementById('close_reply_modal').addEventListener('click', closeModal);
            document.getElementById('close_reply_modal_btn').addEventListener('click', closeModal);

            // AJAX Polling for Real-time Notifications
            function checkNotificationsRealtime() {
                fetch('ajax/check_new_notifications.php')
                    .then(res => res.json())
                    .then(data => {
                        if (data.new) {
                            // 1. Set text contents dynamically
                            document.getElementById('toast_title').innerText = data.title;
                            document.getElementById('toast_msg').innerText = data.message;
                            
                            // 2. Trigger sleek Tailwind slide-in animation
                            const toast = document.getElementById('realtime_toast');
                            if(toast) {
                                toast.classList.remove('translate-x-72', 'opacity-0');
                                toast.classList.add('translate-x-0', 'opacity-100');
                            }
                            
                            // 3. Automatically slide-out and dismiss after 6 seconds
                            setTimeout(() => { dismissToast(); }, 6000);
                        }
                    }).catch(err => console.log("Polling error:", err));
            }

            // Fire the interval checker strictly every 10 seconds safely
            setInterval(checkNotificationsRealtime, 10000);
        });
    </script>

