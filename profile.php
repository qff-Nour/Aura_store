<?php
/* ---------------------------------------------------------------
   profile.php
   إعدادات الملف الشخصي للزبائن والمديرين - أورا ستور
   --------------------------------------------------------------- */

session_start();
require_once __DIR__ . '/includes/config.php';

// حماية الوصول – يجب أن يكون المستخدم مسجلاً للدخول
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$errors = [];
$success = '';

// إنشاء حقل الصورة في جدول المستخدمين إذا لم يكن موجوداً (تهيئة تلقائية)
try {
    $pdo->exec("ALTER TABLE users ADD COLUMN avatar VARCHAR(255) DEFAULT NULL");
} catch(PDOException $e) {
    // تجاهل الخطأ إذا كان العمود موجوداً بالفعل
}

// جلب بيانات المستخدم الحالية
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// معالجة البيانات عند إرسال النموذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. معالجة رفع الصورة الشخصية (Avatar)
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $file_tmp  = $_FILES['avatar']['tmp_name'];
        $file_name = $_FILES['avatar']['name'];
        $file_size = $_FILES['avatar']['size'];
        $file_ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $max_size = 2 * 1024 * 1024; // 2 ميجابايت

        if (!in_array($file_ext, $allowed_exts)) {
            $errors[] = 'صيغة الصورة غير مدعومة. يرجى رفع صورة بصيغة JPG, PNG, GIF, أو WebP.';
        } elseif ($file_size > $max_size) {
            $errors[] = 'حجم الصورة كبير جداً. الحد الأقصى المسموح به هو 2 ميجابايت.';
        } else {
            // إنشاء مجلد الرفع إذا لم يكن موجوداً
            $upload_dir = __DIR__ . '/uploads/avatars/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            // توليد اسم فريد للصورة وتحديد مسار الحفظ
            $new_file_name = 'avatar_' . $user_id . '_' . time() . '.' . $file_ext;
            $upload_path = $upload_dir . $new_file_name;

            if (move_uploaded_file($file_tmp, $upload_path)) {
                // تحديث اسم الصورة في قاعدة البيانات
                $stmt_update_avatar = $pdo->prepare("UPDATE users SET avatar = ? WHERE user_id = ?");
                $stmt_update_avatar->execute([$new_file_name, $user_id]);
                
                // تحديث بيانات المستخدم الحالية في المتغير لعرضها فوراً
                $user['avatar'] = $new_file_name;
                $success = 'تم تحديث الصورة الشخصية بنجاح.';
            } else {
                $errors[] = 'حدث خطأ أثناء رفع الصورة.';
            }
        }
    }

    // 2. معالجة تحديث البيانات الشخصية وكلمة المرور
    if (isset($_POST['update_profile'])) {
        $full_name = trim($_POST['full_name'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $phone     = trim($_POST['phone'] ?? ''); // إذا كان لديك حقل رقم هاتف في قاعدة البيانات
        
        $current_password = $_POST['current_password'] ?? '';
        $new_password     = $_POST['new_password'] ?? '';

        if (empty($full_name) || empty($email)) {
            $errors[] = 'الاسم الكامل والبريد الإلكتروني حقول مطلوبة.';
        } else {
            // التأكد من أن حقل رقم الهاتف موجود في الجدول (تهيئة تلقائية)
            try {
                $pdo->exec("ALTER TABLE users ADD COLUMN phone VARCHAR(20) DEFAULT NULL");
            } catch(PDOException $e) {}

            // التحقق من تكرار البريد الإلكتروني
            $stmt_check = $pdo->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
            $stmt_check->execute([$email, $user_id]);
            if ($stmt_check->fetch()) {
                $errors[] = 'البريد الإلكتروني مسجل مسبقاً بحساب آخر.';
            } else {
                // تحديث البيانات النصية
                $stmt_update = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE user_id = ?");
                $stmt_update->execute([$full_name, $email, $phone, $user_id]);
                $_SESSION['user_name'] = $full_name; // تحديث الجلسة
                $user['full_name'] = $full_name;
                $user['email'] = $email;
                $user['phone'] = $phone;
                
                $success = 'تم تحديث البيانات الشخصية بنجاح.';

                // تغيير كلمة المرور إذا تم إدخالها
                if (!empty($current_password) && !empty($new_password)) {
                    if (password_verify($current_password, $user['password'])) {
                        if (strlen($new_password) < 6) {
                            $errors[] = 'كلمة المرور الجديدة يجب أن تتكون من 6 أحرف على الأقل.';
                        } else {
                            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                            $stmt_pass = $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?");
                            $stmt_pass->execute([$hashed_password, $user_id]);
                            $user['password'] = $hashed_password;
                            $success = 'تم تحديث البيانات وكلمة المرور بنجاح.';
                        }
                    } else {
                        $errors[] = 'كلمة المرور الحالية غير صحيحة.';
                    }
                }
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="mb-8">
        <h1 class="text-3xl font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-indigo-400 to-purple-400">الملف الشخصي</h1>
        <p class="text-slate-400 mt-2">إدارة إعدادات حسابك وصورتك الشخصية</p>
    </div>

    <?php if ($success): ?>
        <div class="bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-sm rounded-xl p-4 mb-6 flex items-center gap-2 shadow-[0_0_15px_rgba(16,185,129,0.1)]">
            <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="bg-rose-500/10 border border-rose-500/20 text-rose-400 text-sm rounded-xl p-4 mb-6 space-y-2 shadow-[0_0_15px_rgba(244,63,94,0.1)]">
            <?php foreach ($errors as $err): ?>
                <p class="flex items-center gap-2"><i class="fas fa-exclamation-circle text-xs"></i> <?= htmlspecialchars($err) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        
        <!-- القسم الأول: الصورة الشخصية -->
        <div class="md:col-span-1">
            <div class="bg-[#0b0f19]/80 backdrop-blur-xl border border-gray-800 rounded-2xl p-6 text-center shadow-lg relative overflow-hidden group">
                <div class="absolute inset-0 bg-gradient-to-br from-indigo-500/5 to-purple-500/5 z-0"></div>
                
                <h2 class="text-lg font-bold text-white mb-6 relative z-10">صورتك الشخصية</h2>
                
                <div class="relative w-32 h-32 mx-auto mb-6 z-10 group-hover:scale-105 transition-transform duration-300">
                    <div class="absolute inset-0 bg-gradient-to-tr from-indigo-500 to-purple-500 rounded-full blur opacity-40 group-hover:opacity-70 transition-opacity duration-300"></div>
                    <?php if (!empty($user['avatar'])): ?>
                        <img src="uploads/avatars/<?= htmlspecialchars($user['avatar']) ?>" alt="صورة المستخدم" class="w-full h-full object-cover rounded-full border-2 border-indigo-400/50 shadow-[0_0_15px_rgba(99,102,241,0.5)] relative z-10">
                    <?php else: ?>
                        <div class="w-full h-full rounded-full bg-slate-800 border-2 border-slate-700 flex items-center justify-center relative z-10">
                            <i class="fas fa-user text-4xl text-slate-500"></i>
                        </div>
                    <?php endif; ?>
                </div>

                <form method="POST" enctype="multipart/form-data" class="relative z-10 space-y-4">
                    <div class="relative">
                        <input type="file" name="avatar" id="avatar" class="hidden" accept="image/*" required onchange="document.getElementById('file-chosen').textContent = this.files[0].name">
                        <label for="avatar" class="cursor-pointer block w-full py-2 px-4 rounded-xl border border-dashed border-indigo-500/50 text-indigo-400 hover:bg-indigo-500/10 transition-colors text-sm font-medium">
                            <i class="fas fa-camera mr-2"></i>اختر صورة جديدة
                        </label>
                        <span id="file-chosen" class="block text-[10px] text-slate-500 mt-2 truncate">لم يتم اختيار ملف</span>
                    </div>
                    <button type="submit" class="w-full py-2 rounded-xl bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white font-semibold shadow-lg shadow-indigo-600/20 text-sm transition-all duration-200 hover:-translate-y-0.5">
                        <i class="fas fa-cloud-upload-alt mr-2"></i>رفع وحفظ
                    </button>
                </form>
            </div>
        </div>

        <!-- القسم الثاني: البيانات وتغيير كلمة المرور -->
        <div class="md:col-span-2">
            <div class="bg-[#0b0f19]/80 backdrop-blur-xl border border-gray-800 rounded-2xl p-6 shadow-lg relative">
                <h2 class="text-lg font-bold text-white mb-6 border-b border-gray-800 pb-4">تحديث البيانات الشخصية</h2>
                
                <form method="POST" class="space-y-5">
                    <input type="hidden" name="update_profile" value="1">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <!-- الاسم الكامل -->
                        <div>
                            <label class="block text-sm font-medium text-slate-400 mb-1.5">الاسم الكامل</label>
                            <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required
                                   class="w-full bg-slate-900/80 border border-slate-700 focus:border-indigo-500 rounded-xl px-4 py-2.5 text-slate-100 focus:outline-none focus:ring-1 focus:ring-indigo-500 transition-colors">
                        </div>
                        
                        <!-- البريد الإلكتروني -->
                        <div>
                            <label class="block text-sm font-medium text-slate-400 mb-1.5">البريد الإلكتروني</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required
                                   class="w-full bg-slate-900/80 border border-slate-700 focus:border-indigo-500 rounded-xl px-4 py-2.5 text-slate-100 focus:outline-none focus:ring-1 focus:ring-indigo-500 transition-colors">
                        </div>
                        
                        <!-- رقم الهاتف -->
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-slate-400 mb-1.5">رقم الهاتف (اختياري)</label>
                            <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>"
                                   class="w-full bg-slate-900/80 border border-slate-700 focus:border-indigo-500 rounded-xl px-4 py-2.5 text-slate-100 focus:outline-none focus:ring-1 focus:ring-indigo-500 transition-colors" placeholder="أدخل رقم هاتفك">
                        </div>
                    </div>

                    <div class="mt-8 pt-6 border-t border-gray-800">
                        <h3 class="text-md font-bold text-slate-200 mb-4"><i class="fas fa-lock text-slate-500 ml-2"></i>تغيير كلمة المرور (اختياري)</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-sm font-medium text-slate-400 mb-1.5">كلمة المرور الحالية</label>
                                <input type="password" name="current_password" placeholder="أدخل كلمة المرور الحالية"
                                       class="w-full bg-slate-900/80 border border-slate-700 focus:border-purple-500 rounded-xl px-4 py-2.5 text-slate-100 focus:outline-none focus:ring-1 focus:ring-purple-500 transition-colors">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-400 mb-1.5">كلمة المرور الجديدة</label>
                                <input type="password" name="new_password" placeholder="أدخل كلمة المرور الجديدة"
                                       class="w-full bg-slate-900/80 border border-slate-700 focus:border-purple-500 rounded-xl px-4 py-2.5 text-slate-100 focus:outline-none focus:ring-1 focus:ring-purple-500 transition-colors">
                            </div>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-2">اترك هذه الحقول فارغة إذا كنت لا ترغب في تغيير كلمة المرور.</p>
                    </div>

                    <div class="pt-4 flex justify-end">
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-semibold shadow-lg shadow-indigo-600/20 transition-all duration-200 hover:-translate-y-0.5">
                            حفظ التعديلات
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
