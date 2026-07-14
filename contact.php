<?php
// 1. تضمين الملفات الأساسية
include 'includes/config.php';
include 'includes/header.php';

$errors = [];
$success_message = "";

// 2. معالجة إرسال نموذج الاتصال (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $subject = isset($_POST['subject']) ? trim($_POST['subject']) : '';
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';

    // التحقق من صحة الحقول
    if (empty($name)) {
        $errors[] = "الاسم الكامل مطلوب.";
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "البريد الإلكتروني غير صالح.";
    }
    if (empty($message)) {
        $errors[] = "نص الرسالة مطلوب.";
    }

    // إدراج الرسالة في قاعدة البيانات
    if (empty($errors)) {
        try {
            $sql = "INSERT INTO contacts (name, email, subject, message, is_read) VALUES (?, ?, ?, ?, 0)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $email, $subject, $message]);
            
            $notif_query = "INSERT INTO notifications (user_id, title, message, is_read) VALUES (NULL, 'New Contact Message', 'A customer has sent a new inquiry from the Contact Us page.', 0)";
            $pdo->query($notif_query);
            
            $success_message = "شكراً لتواصلك معنا! تم إرسال رسالتك بنجاح وسيتواصل معك فريق الدعم قريباً.";
            
            // إفراغ القيم بعد النجاح
            $name = $email = $subject = $message = "";
        } catch (PDOException $e) {
            $errors[] = "حدث خطأ أثناء حفظ الرسالة. يرجى المحاولة لاحقاً.";
        }
    }
}
?>

<!-- عنوان ومسار الصفحة -->
<div class="bg-slate-900/30 border-b border-slate-900 py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-right">
        <h1 class="text-3xl font-extrabold text-white">اتصل بنا</h1>
        <p class="text-slate-400 mt-2 text-sm">يسعدنا الإجابة على استفساراتك وتلقي اقتراحاتك في أي وقت.</p>
    </div>
</div>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-12 items-start">
        
        <!-- اللوحة الجانبية لبيانات الاتصال (col-span-1) -->
        <aside class="space-y-6">
            <div class="bg-slate-900/40 border border-slate-800 rounded-2xl p-6 backdrop-blur-xl space-y-8">
                <div>
                    <h3 class="text-lg font-bold text-white mb-2">معلومات التواصل</h3>
                    <p class="text-xs text-slate-400">لا تتردد في الاتصال بنا عبر أي من القنوات المتاحة أدناه.</p>
                </div>

                <div class="space-y-6 text-sm">
                    <!-- البريد الإلكتروني -->
                    <div class="flex items-start gap-4">
                        <div class="w-10 h-10 rounded-xl bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center text-indigo-400 flex-shrink-0">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div>
                            <span class="block text-xs text-slate-500">البريد الإلكتروني</span>
                            <a href="mailto:support@aurastore.com" class="text-slate-200 hover:text-indigo-400 transition-colors font-semibold">support@aurastore.com</a>
                        </div>
                    </div>

                    <!-- رقم الهاتف -->
                    <div class="flex items-start gap-4">
                        <div class="w-10 h-10 rounded-xl bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center text-indigo-400 flex-shrink-0">
                            <i class="fas fa-phone-alt"></i>
                        </div>
                        <div>
                            <span class="block text-xs text-slate-500">رقم الهاتف</span>
                            <span class="text-slate-200 font-semibold dir-ltr inline-block">+966 50 123 4567</span>
                        </div>
                    </div>

                    <!-- العنوان -->
                    <div class="flex items-start gap-4">
                        <div class="w-10 h-10 rounded-xl bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center text-indigo-400 flex-shrink-0">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div>
                            <span class="block text-xs text-slate-500">مقر الشركة</span>
                            <span class="text-slate-200 font-semibold">طريق الملك فهد، برج الفيصلية، الرياض، المملكة العربية السعودية</span>
                        </div>
                    </div>
                </div>

                <!-- خريطة توضيحية افتراضية -->
                <div class="border-t border-slate-800 pt-6">
                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">ساعات العمل</h4>
                    <p class="text-xs text-slate-300 leading-relaxed">
                        الأحد - الخميس: 9:00 صباحاً - 6:00 مساءً<br>
                        الجمعة والسبت: مغلق
                    </p>
                </div>
            </div>
        </aside>

        <!-- نموذج الاتصال (col-span-2) -->
        <section class="lg:col-span-2">
            <div class="bg-slate-900/30 border border-slate-900 rounded-3xl p-8">
                <h3 class="text-xl font-bold text-white mb-6">أرسل لنا رسالة</h3>
                
                <!-- عرض رسالة النجاح -->
                <?php if ($success_message !== ""): ?>
                    <div class="bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-sm rounded-xl p-4 mb-6 flex items-start gap-3">
                        <i class="fas fa-check-circle text-lg mt-0.5"></i>
                        <p><?= htmlspecialchars($success_message) ?></p>
                    </div>
                <?php endif; ?>

                <!-- عرض الأخطاء -->
                <?php if (!empty($errors)): ?>
                    <div class="bg-rose-500/10 border border-rose-500/20 text-rose-400 text-xs rounded-xl p-4 mb-6 space-y-1">
                        <?php foreach ($errors as $err): ?>
                            <p class="flex items-center gap-1.5"><i class="fas fa-exclamation-circle text-[10px]"></i> <?= htmlspecialchars($err) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form action="contact.php" method="POST" class="space-y-6">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <!-- الاسم الكامل -->
                        <div>
                            <label for="name" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">الاسم الكامل</label>
                            <input type="text" name="name" id="name" value="<?= isset($name) ? htmlspecialchars($name) : '' ?>" required class="w-full bg-slate-950/60 border border-slate-800 focus:border-indigo-500 rounded-xl py-3 px-4 text-slate-100 text-sm focus:outline-none transition-all placeholder-slate-600" placeholder="اسمك الكريم...">
                        </div>

                        <!-- البريد الإلكتروني -->
                        <div>
                            <label for="email" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">البريد الإلكتروني</label>
                            <input type="email" name="email" id="email" value="<?= isset($email) ? htmlspecialchars($email) : '' ?>" required class="w-full bg-slate-950/60 border border-slate-800 focus:border-indigo-500 rounded-xl py-3 px-4 text-slate-100 text-sm focus:outline-none transition-all placeholder-slate-600" placeholder="name@example.com">
                        </div>
                    </div>

                    <!-- الموضوع -->
                    <div>
                        <label for="subject" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">الموضوع (اختياري)</label>
                        <input type="text" name="subject" id="subject" value="<?= isset($subject) ? htmlspecialchars($subject) : '' ?>" class="w-full bg-slate-950/60 border border-slate-800 focus:border-indigo-500 rounded-xl py-3 px-4 text-slate-100 text-sm focus:outline-none transition-all placeholder-slate-600" placeholder="عنوان استفسارك أو مشكلتك...">
                    </div>

                    <!-- نص الرسالة -->
                    <div>
                        <label for="message" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">نص الرسالة</label>
                        <textarea name="message" id="message" rows="6" required class="w-full bg-slate-950/60 border border-slate-800 focus:border-indigo-500 rounded-xl py-3 px-4 text-slate-100 text-sm focus:outline-none transition-all placeholder-slate-600" placeholder="اكتب تفاصيل رسالتك هنا..."><?= isset($message) ? htmlspecialchars($message) : '' ?></textarea>
                    </div>

                    <!-- زر الإرسال -->
                    <button type="submit" class="w-full sm:w-auto px-8 py-3.5 rounded-xl bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white font-semibold shadow-lg shadow-indigo-600/30 hover:shadow-indigo-600/40 hover:-translate-y-0.5 transition-all duration-200 cursor-pointer flex items-center justify-center gap-2">
                        <i class="fas fa-paper-plane text-sm"></i>
                        <span>إرسال الرسالة</span>
                    </button>
                </form>
            </div>
        </section>

    </div>
</main>

<!-- تذييل الصفحة -->
<footer class="border-t border-slate-900 bg-slate-950 py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center md:flex md:items-center md:justify-between text-slate-500">
        <p class="text-sm">
            &copy; 2026 متجر أورا (Aura Store). جميع الحقوق محفوظة.
        </p>
    </div>
</footer>

</body>
</html>
