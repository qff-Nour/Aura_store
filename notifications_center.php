<?php
session_start();
require_once __DIR__ . '/includes/config.php';

// Enforce logged-in user
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle "Mark all as read"
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {
    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->execute([$user_id]);
        header("Location: notifications_center.php");
        exit;
    } catch (PDOException $e) {
        $error = "حدث خطأ: " . $e->getMessage();
    }
}

// Fetch all notifications
try {
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    $notifications = $stmt->fetchAll();
} catch (PDOException $e) {
    $notifications = [];
    $error = "حدث خطأ في جلب الإشعارات.";
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="py-10 max-w-5xl mx-auto px-4 min-h-[70vh]">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row justify-between items-center mb-8 gap-4">
        <h1 class="text-2xl font-bold text-white flex items-center gap-3">
            <i class="fas fa-bell text-purple-500"></i> مركز الإشعارات
        </h1>
        <form method="POST" action="">
            <button type="submit" name="mark_all_read" class="border border-purple-500/30 bg-purple-500/10 text-purple-400 hover:bg-purple-600 hover:text-white rounded-xl px-4 py-2 text-sm transition-all duration-200 flex items-center gap-2 font-bold shadow-[0_0_15px_rgba(168,85,247,0.15)] hover:shadow-[0_0_20px_rgba(168,85,247,0.4)] cursor-pointer">
                <i class="fas fa-check-double"></i> تحديد الكل كمقروء
            </button>
        </form>
    </div>

    <!-- Filter & Search Bar Panel -->
    <div class="bg-[#0b0f19]/60 backdrop-blur-md border border-gray-800 rounded-xl p-4 mb-6 flex flex-col md:flex-row gap-4 items-center justify-between shadow-xl">
        <div class="relative w-full md:w-1/2">
            <i class="fas fa-search absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500"></i>
            <input type="text" id="notifSearch" placeholder="ابحث في الإشعارات..." class="w-full bg-slate-900/80 border border-gray-700 text-white text-sm rounded-lg pl-4 pr-10 py-2.5 focus:outline-none focus:border-purple-500 transition-colors">
        </div>
        <div class="flex items-center gap-2 w-full md:w-auto bg-slate-900/50 p-1 rounded-lg border border-gray-800">
            <button class="filter-tab active flex-1 md:flex-none px-4 py-1.5 text-sm rounded-md bg-purple-600 text-white font-bold transition-all shadow-md cursor-pointer" data-filter="all">الكل</button>
            <button class="filter-tab flex-1 md:flex-none px-4 py-1.5 text-sm rounded-md text-gray-400 hover:text-white hover:bg-slate-800 font-bold transition-all cursor-pointer" data-filter="unread">غير المقروءة</button>
            <button class="filter-tab flex-1 md:flex-none px-4 py-1.5 text-sm rounded-md text-gray-400 hover:text-white hover:bg-slate-800 font-bold transition-all cursor-pointer" data-filter="read">المقروءة</button>
        </div>
    </div>

    <?php if (isset($error)): ?>
        <div class="bg-rose-500/10 border border-rose-500/30 text-rose-400 p-4 rounded-xl mb-6 text-sm font-bold">
            <i class="fas fa-exclamation-triangle mr-2"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <!-- Notifications List Container -->
    <div class="space-y-4" id="notificationsList">
        <?php if (empty($notifications)): ?>
            <div class="bg-[#0b0f19]/40 backdrop-blur-md border border-gray-800 rounded-2xl p-12 text-center shadow-xl">
                <div class="w-20 h-20 mx-auto bg-slate-800/50 rounded-full flex items-center justify-center mb-4 border border-slate-700">
                    <i class="fas fa-bell-slash text-3xl text-slate-500"></i>
                </div>
                <h3 class="text-xl font-bold text-white mb-2">لا توجد إشعارات حالياً</h3>
                <p class="text-gray-400 text-sm">أنت على اطلاع دائم بكل جديد! لا يوجد شيء جديد لقرائته.</p>
            </div>
        <?php else: ?>
            <?php foreach ($notifications as $note): 
                $is_read = $note['is_read'] ? true : false;
                $status = $is_read ? 'read' : 'unread';
                $card_classes = $is_read ? 'opacity-70 bg-[#0b0f19]/40' : 'bg-[#0b0f19]/80 shadow-[0_0_15px_rgba(168,85,247,0.1)]';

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
                <div class="notif-card <?= $card_classes ?> backdrop-blur-md border border-gray-800 rounded-xl p-5 transition-all hover:bg-slate-900/80" 
                     data-status="<?= $status ?>">
                    <div class="flex items-start gap-4">
                        <!-- Icon Badge Wrapper -->
                        <div class="flex items-center justify-center w-10 h-10 rounded-xl border <?php echo $badge_bg; ?> shadow-sm shrink-0 mt-1">
                            <?php echo $icon; ?>
                        </div>
                        <div class="flex-1 w-full">
                            <div class="flex items-start justify-between gap-4">
                                <h4 class="text-base font-bold text-white mb-1 notif-title flex items-center gap-2">
                                    <?= htmlspecialchars($note['title']) ?>
                                    <?php if (!$is_read): ?>
                                        <span class="w-2 h-2 rounded-full bg-purple-500 shadow-[0_0_6px_#a855f7]"></span>
                                    <?php endif; ?>
                                </h4>
                            </div>
                            <p class="text-sm text-gray-300 leading-relaxed mb-3 notif-message"><?= nl2br(htmlspecialchars($note['message'])) ?></p>
                            <span class="text-xs text-gray-500 flex items-center gap-1.5 font-medium">
                                <i class="far fa-clock"></i> 
                                <?= date('d M Y - h:i A', strtotime($note['created_at'])) ?>
                            </span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <div id="noResultsMsg" class="hidden bg-[#0b0f19]/40 backdrop-blur-md border border-gray-800 rounded-2xl p-8 text-center text-gray-400 text-sm">
                <i class="fas fa-search text-2xl text-gray-600 mb-3 block"></i>
                لا توجد إشعارات تطابق بحثك.
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const searchInput = document.getElementById('notifSearch');
        const filterTabs = document.querySelectorAll('.filter-tab');
        const notifCards = document.querySelectorAll('.notif-card');
        const noResultsMsg = document.getElementById('noResultsMsg');
        
        let currentFilter = 'all';

        function filterNotifications() {
            const searchTerm = searchInput.value.toLowerCase().trim();
            let visibleCount = 0;

            notifCards.forEach(card => {
                const title = card.querySelector('.notif-title').textContent.toLowerCase();
                const message = card.querySelector('.notif-message').textContent.toLowerCase();
                const status = card.getAttribute('data-status');
                
                const matchesSearch = title.includes(searchTerm) || message.includes(searchTerm);
                const matchesFilter = currentFilter === 'all' || status === currentFilter;

                if (matchesSearch && matchesFilter) {
                    card.style.display = 'block';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            if (noResultsMsg && notifCards.length > 0) {
                noResultsMsg.style.display = visibleCount === 0 ? 'block' : 'none';
            }
        }

        if (searchInput) {
            searchInput.addEventListener('input', filterNotifications);
        }

        filterTabs.forEach(tab => {
            tab.addEventListener('click', function() {
                // Update active tab styles
                filterTabs.forEach(t => {
                    t.classList.remove('bg-purple-600', 'text-white', 'shadow-md');
                    t.classList.add('text-gray-400', 'hover:text-white', 'hover:bg-slate-800');
                });
                this.classList.add('bg-purple-600', 'text-white', 'shadow-md');
                this.classList.remove('text-gray-400', 'hover:text-white', 'hover:bg-slate-800');
                
                currentFilter = this.getAttribute('data-filter');
                filterNotifications();
            });
        });
    });
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
