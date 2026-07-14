<?php
session_start();
require_once __DIR__ . '/includes/config.php';

// Redirect if already logged in
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: admin/index.php');
        exit();
    } else {
        header('Location: index.php');
        exit();
    }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = trim($_POST['password'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $address   = trim($_POST['address'] ?? '');

    // Basic validation
    if ($full_name === '') {
        $errors[] = 'الاسم الكامل مطلوب.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'البريد الإلكتروني غير صالح.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'يجب أن تكون كلمة المرور مكوّنة من 6 أحرف على الأقل.';
    }

    // Check duplicate email
    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetchColumn()) {
            $errors[] = 'البريد الإلكتروني مسجل مسبقاً.';
        }
    }

    // Insert new user
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $insert = $pdo->prepare('INSERT INTO users (full_name, email, password, phone, address, role) VALUES (?, ?, ?, ?, ?, "customer")');
        $insert->execute([$full_name, $email, $hashed_password, $phone, $address]);
        $new_user_id = $pdo->lastInsertId();
        // Auto-login
        $_SESSION['user_id']    = $new_user_id;
        $_SESSION['user_name']  = $full_name;
        $_SESSION['user_email'] = $email;
        $_SESSION['role']       = 'customer';
        // Merge temporary cart if exists
        if (isset($_SESSION['cart']) && is_array($_SESSION['cart']) && !empty($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $pid => $qty) {
                $chk = $pdo->prepare('SELECT quantity FROM cart_items WHERE user_id = ? AND product_id = ?');
                $chk->execute([$new_user_id, $pid]);
                $exists = $chk->fetchColumn();
                if ($exists !== false) {
                    $new_qty = $exists + $qty;
                    $upd = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE user_id = ? AND product_id = ?');
                    $upd->execute([$new_qty, $new_user_id, $pid]);
                } else {
                    $ins = $pdo->prepare('INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)');
                    $ins->execute([$new_user_id, $pid, $qty]);
                }
            }
            unset($_SESSION['cart']);
        }
        header('Location: index.php');
        exit();
    }
}
?>
<?php include 'includes/header.php'; ?>
<div class="min-h-screen flex flex-col md:flex-row">
    <!-- Branding side (right on large screens) -->
    <div class="hidden md:flex w-1/2 bg-gray-900 relative items-center justify-center p-12 overflow-hidden">
        <div class="absolute inset-0 bg-purple-600/10 blur-[120px] opacity-20"></div>
        <div class="relative z-10 text-center text-white">
            <div class="flex items-center justify-center mb-6">
                <div class="text-7xl font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-purple-400 to-pink-600">A</div>
                <div class="ml-3 w-8 h-8 rounded-full border-2 border-purple-500 animate-pulse"></div>
            </div>
            <h1 class="text-5xl font-extrabold mb-4">أورا ستور</h1>
            <p class="text-lg max-w-md mx-auto flex items-center justify-center">
                <i class="fas fa-shopping-bag text-purple-400 mr-2"></i>
                أورا ستور: تجربة تسوق فريدة تجمع بين الأناقة والراحة. اكتشف أحدث المنتجات مع خدمة توصيل سريعة وإدارة سلة مرنة.
            </p>
            <div class="mt-8">
                <img src="https://images.unsplash.com/photo-1460925895917-afdab827c52f?q=80& w=2426&auto=format&fit=crop" alt="Aura Store Tech" class="w-full h-[350px] object-cover mt-auto opacity-80 rounded-t-2xl select-none pointer-events-none shadow-2xl" />
            </div>
        </div>
    </div>
    <!-- Form side -->
    <div class="flex w-full md:w-1/2 items-center justify-center p-8">
        <div class="w-full max-w-lg bg-[#0b0f19]/60 backdrop-blur-xl rounded-2xl border border-gray-700 p-8 shadow-lg">
            <h2 class="text-3xl font-bold text-white text-center mb-6">إنشاء حساب جديد</h2>
            <?php if (!empty($errors)): ?>
                <div class="bg-rose-500/10 border border-rose-500/20 text-rose-400 text-sm rounded-md p-4 mb-4">
                    <?php foreach ($errors as $err): ?>
                        <p class="flex items-center gap-1"><i class="fas fa-exclamation-circle text-xs"></i> <?= htmlspecialchars($err) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <form action="register.php" method="POST" class="space-y-5">
                <div>
                    <label for="full_name" class="block text-xs font-bold text-gray-300 uppercase mb-2">الاسم الكامل</label>
                    <input type="text" name="full_name" id="full_name" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" placeholder="الاسم الكامل" required class="w-full bg-gray-900/60 border border-gray-700 rounded-xl py-2 px-4 text-gray-100 placeholder-gray-500 focus:border-indigo-500" />
                </div>
                <div>
                    <label for="email" class="block text-xs font-bold text-gray-300 uppercase mb-2">البريد الإلكتروني</label>
                    <input type="email" name="email" id="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder="example@domain.com" required class="w-full bg-gray-900/60 border border-gray-700 rounded-xl py-2 px-4 text-gray-100 placeholder-gray-500 focus:border-indigo-500" />
                </div>
                <div>
                    <label for="password" class="block text-xs font-bold text-gray-300 uppercase mb-2">كلمة المرور</label>
                    <input type="password" name="password" id="password" placeholder="••••••••" required class="w-full bg-gray-900/60 border border-gray-700 rounded-xl py-2 px-4 text-gray-100 placeholder-gray-500 focus:border-indigo-500" />
                </div>
                <div>
                    <label for="phone" class="block text-xs font-bold text-gray-300 uppercase mb-2">رقم الهاتف (اختياري)</label>
                    <input type="text" name="phone" id="phone" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" placeholder="05xxxxxxxx" class="w-full bg-gray-900/60 border border-gray-700 rounded-xl py-2 px-4 text-gray-100 placeholder-gray-500 focus:border-indigo-500" />
                </div>
                <div>
                    <label for="address" class="block text-xs font-bold text-gray-300 uppercase mb-2">عنوان التوصيل (اختياري)</label>
                    <input type="text" name="address" id="address" value="<?= htmlspecialchars($_POST['address'] ?? '') ?>" placeholder="الشارع، الحي، المدينة..." class="w-full bg-gray-900/60 border border-gray-700 rounded-xl py-2 px-4 text-gray-100 placeholder-gray-500 focus:border-indigo-500" />
                </div>
                <button type="submit" class="w-full py-2 bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-xl font-semibold hover:from-indigo-700 hover:to-purple-700 transition">
                    إنشاء حساب
                </button>
            </form>
            <p class="text-sm text-gray-400 mt-4 text-center">
                لديك حساب بالفعل؟ <a href="login.php" class="text-indigo-400 hover:underline">تسجيل الدخول</a>
            </p>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
