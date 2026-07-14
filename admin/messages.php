<?php
error_reporting(0);
ini_set('display_errors', 0);
/* ---------------------------------------------------------------
   admin/messages.php
   إدارة رسائل العملاء – لوحة تحكم المدير
   --------------------------------------------------------------- */

session_start();
require_once __DIR__ . '/../includes/config.php';

// حماية الوصول – يجب أن يكون المستخدم مديراً
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$errors   = [];
$messages = [];
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reply_message') {
    $submitted_id = (int)$_POST['id'];
    $reply_text = trim($_POST['reply_text']);
    if (!empty($reply_text)) {
        try {
            // 1. Fetch the actual column list of the contact table
            $table_check = $pdo->query("SHOW COLUMNS FROM contacts");
            $columns = $table_check->fetchAll(PDO::FETCH_COLUMN);

            // 2. Determine the correct primary identifier column automatically
            $id_column = 'id'; // default fallback
            if (in_array('message_id', $columns)) {
                $id_column = 'message_id';
            } elseif (in_array('msg_id', $columns)) {
                $id_column = 'msg_id';
            } elseif (in_array('contact_id', $columns)) {
                $id_column = 'contact_id';
            } elseif (!empty($columns)) {
                // If none of the above matches, use the very first column in the table as the identifier
                $id_column = $columns[0];
            }

            // 3. Execute the UPDATE query using the dynamically discovered column name securely
            $stmt = $pdo->prepare("UPDATE contacts SET is_read = 1 WHERE $id_column = ?");
            $stmt->execute([$submitted_id]);
            
            $stmt_msg = $pdo->prepare("SELECT email FROM contacts WHERE $id_column = ?");
            $stmt_msg->execute([$submitted_id]);
            $msg_email = $stmt_msg->fetchColumn();
            
            if ($msg_email) {
                $stmt_u = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
                $stmt_u->execute([$msg_email]);
                $user_id = $stmt_u->fetchColumn();
                
                if ($user_id) {
                    $notif_message = "قام الدعم الفني بالرد على رسالتك:\n\n" . $reply_text;
                    $stmt_n = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, is_read) VALUES (?, 'تم الرد على استفسارك', ?, 'support', 0)");
                    $stmt_n->execute([$user_id, $notif_message]);
                }
            }
            $success_message = "تم إرسال الرد بنجاح.";
        } catch (PDOException $e) {
            $errors[] = "حدث خطأ أثناء حفظ الرد: " . $e->getMessage();
        }
    }
}

// جلب جميع الرسائل من جدول contacts
try {
    $stmt = $pdo->prepare('SELECT * FROM contacts');
    $stmt->execute();
    $messages = $stmt->fetchAll();
} catch (PDOException $e) {
    $errors[] = 'خطأ في جلب الرسائل: ' . $e->getMessage();
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <h1 class="text-2xl font-extrabold text-white mb-6">رسائل العملاء</h1>

    <?php if ($success_message): ?>
        <div class="bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-sm rounded-xl p-4 mb-4">
            <p class="flex items-center gap-1.5"><i class="fas fa-check-circle text-[10px]"></i> <?= htmlspecialchars($success_message) ?></p>
        </div>
    <?php endif; ?>

    <?php if ($errors): ?>
        <div class="bg-rose-500/10 border border-rose-500/20 text-rose-400 text-sm rounded-xl p-4 mb-4">
            <?php foreach ($errors as $err): ?>
                <p class="flex items-center gap-1.5"><i class="fas fa-exclamation-circle text-[10px]"></i> <?= htmlspecialchars($err) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (empty($messages)): ?>
        <div class="p-8 text-center text-slate-500 bg-slate-900/30 border border-slate-800 rounded-2xl">
            لا توجد رسائل في الوقت الحالي.
        </div>
    <?php else: ?>
        <div class="bg-slate-900/30 border border-slate-800 rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-right text-sm">
                    <thead>
                        <tr class="text-slate-500 border-b border-slate-800 text-xs">
                            <th class="p-4 font-bold uppercase">المعرف</th>
                            <th class="p-4 font-bold uppercase">الاسم</th>
                            <th class="p-4 font-bold uppercase">البريد الإلكتروني</th>
                            <th class="p-4 font-bold uppercase">العنوان</th>
                            <th class="p-4 font-bold uppercase">التاريخ</th>
                            <th class="p-4 font-bold uppercase text-center">إجراء</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        <?php foreach ($messages as $msg): ?>
                            <tr class="hover:bg-slate-900/20 transition-colors">
                                <td class="p-4 text-slate-300">#<?= htmlspecialchars(reset($msg)) ?></td>
                                <td class="p-4 text-slate-200 font-medium">
                                    <?= htmlspecialchars($msg['name']) ?>
                                </td>
                                <td class="p-4 text-slate-400">
                                    <?= htmlspecialchars($msg['email']) ?>
                                </td>
                                <td class="p-4 text-slate-300">
                                    <?= nl2br(htmlspecialchars($msg['message'])) ?>
                                </td>
                                <td class="p-4 text-slate-500 text-xs">
                                    <?= isset($msg['created_at']) ? htmlspecialchars($msg['created_at']) : '—' ?>
                                </td>
                                <td class="p-4 text-center">
                                    <button type="button" 
                                            class="reply-btn inline-flex items-center gap-2 px-3 py-1.5 bg-purple-600/20 hover:bg-purple-600 text-purple-400 hover:text-white border border-purple-500/30 hover:border-purple-500 rounded-xl transition-all text-xs font-bold shadow-[0_0_10px_rgba(147,51,234,0.1)] hover:shadow-[0_0_15px_rgba(147,51,234,0.4)]"
                                            data-id="<?= htmlspecialchars(reset($msg)) ?>"
                                            data-name="<?= htmlspecialchars($msg['name'] ?? '') ?>"
                                            data-email="<?= htmlspecialchars($msg['email'] ?? '') ?>"
                                            data-message="<?= htmlspecialchars($msg['message'] ?? '') ?>">
                                        <i class="fas fa-reply"></i> الرد
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Premium Reply Modal -->
<div id="replyModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm transition-opacity opacity-0 duration-300">
    <div class="backdrop-blur-lg bg-[#0b0f19]/95 border border-gray-800 rounded-2xl max-w-lg w-full p-6 shadow-2xl transform scale-95 transition-transform duration-300" id="replyModalContent">
        <div class="flex justify-between items-center mb-5 border-b border-gray-800 pb-4">
            <h3 class="text-lg font-bold text-white flex items-center gap-2"><i class="fas fa-paper-plane text-purple-500"></i> الرد على الرسائل</h3>
            <button type="button" onclick="closeReplyModal()" class="text-gray-400 hover:text-white transition-colors"><i class="fas fa-times text-lg"></i></button>
        </div>
        
        <form action="" method="POST" class="space-y-4">
            <input type="hidden" name="action" value="reply_message">
            <input type="hidden" name="id" id="modal_message_id" value="">
            
            <div class="bg-gray-900/50 p-4 rounded-xl border border-gray-800">
                <div class="text-sm font-bold text-white mb-1" id="modal_customer_name"></div>
                <div class="text-xs text-gray-400 mb-3" id="modal_customer_email"></div>
                
                <label class="block text-xs font-bold text-gray-500 mb-1">الرسالة الأصلية:</label>
                <textarea id="modal_original_message" disabled class="w-full bg-transparent text-gray-300 text-sm resize-none focus:outline-none" rows="3"></textarea>
            </div>
            
            <div>
                <label class="block text-xs font-bold text-gray-400 mb-2">ردك:</label>
                <textarea name="reply_text" rows="4" required placeholder="اكتب ردك هنا للعميل..." class="w-full bg-gray-900 border border-gray-700 focus:border-purple-500 rounded-xl py-3 px-4 text-white text-sm focus:outline-none transition-all resize-none shadow-inner"></textarea>
            </div>
            
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="closeReplyModal()" class="px-4 py-2 rounded-xl text-sm font-bold text-gray-400 hover:text-white hover:bg-gray-800 transition-colors">إلغاء</button>
                <button type="submit" class="bg-purple-600 hover:bg-purple-500 text-white rounded-xl px-4 py-2 transition-all text-sm font-bold shadow-[0_0_15px_rgba(147,51,234,0.3)]">إرسال الرد</button>
            </div>
        </form>
    </div>
</div>

<script>
    const replyModal = document.getElementById('replyModal');
    const replyModalContent = document.getElementById('replyModalContent');

    document.querySelectorAll('.reply-btn').forEach(button => {
        button.addEventListener('click', function() {
            const msgId = this.getAttribute('data-id');
            const msgName = this.getAttribute('data-name');
            const msgEmail = this.getAttribute('data-email');
            const msgText = this.getAttribute('data-message');

            document.getElementById('modal_message_id').value = msgId;
            document.getElementById('modal_customer_name').textContent = msgName;
            document.getElementById('modal_customer_email').textContent = msgEmail;
            document.getElementById('modal_original_message').value = msgText;
            
            replyModal.classList.remove('hidden');
            setTimeout(() => {
                replyModal.classList.remove('opacity-0');
                replyModalContent.classList.remove('scale-95');
            }, 10);
        });
    });

    function closeReplyModal() {
        replyModal.classList.add('opacity-0');
        replyModalContent.classList.add('scale-95');
        setTimeout(() => {
            replyModal.classList.add('hidden');
        }, 300);
    }
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
