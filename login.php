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

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if (empty($email) || empty($password)) {
        $error = 'يرجى ملء جميع الحقول المطلوبة.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            // Map fields
            $user['id'] = $user['user_id'];
            $user['username'] = $user['full_name'];
            // Session data
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_email'] = $user['email'];
            // Merge temporary cart if exists for customers
            if ($user['role'] === 'customer' && isset($_SESSION['cart']) && is_array($_SESSION['cart']) && !empty($_SESSION['cart'])) {
                foreach ($_SESSION['cart'] as $product_id => $quantity) {
                    $check_cart = $pdo->prepare("SELECT cart_id FROM cart_items WHERE user_id = ? AND product_id = ?");
                    $check_cart->execute([$user['id'], $product_id]);
                    if ($check_cart->fetch()) {
                        $update_cart = $pdo->prepare("UPDATE cart_items SET quantity = quantity + ? WHERE user_id = ? AND product_id = ?");
                        $update_cart->execute([$quantity, $user['id'], $product_id]);
                    } else {
                        $insert_cart = $pdo->prepare("INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)");
                        $insert_cart->execute([$user['id'], $product_id, $quantity]);
                    }
                }
                unset($_SESSION['cart']);
            }
            // Redirect based on role
            if ($user['role'] === 'admin') {
                header('Location: admin/index.php');
                exit();
            } else {
                header('Location: index.php');
                exit();
            }
        } else {
            $error = 'البريد الإلكتروني أو كلمة المرور غير صحيحة.';
        }
    }
}
?>
<?php include 'includes/header.php'; ?>
<div class="min-h-screen flex flex-col md:flex-row">
    <!-- Branding side -->
    <div class="hidden md:flex w-1/2 bg-gray-900 relative items-center justify-center p-12 overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-br from-purple-800 via-indigo-900 to-black opacity-70"></div>
        <div class="absolute inset-0 bg-purple-600/10 blur-[120px] opacity-20"></div>
        <div class="relative z-10 text-center text-white max-w-md">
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
                <img src="https://images.unsplash.com/photo-1460925895917-afdab827c52f?q=80&w=2426&auto=format&fit=crop" alt="Aura Store Tech" class="w-full h-[350px] object-cover mt-auto opacity-80 rounded-t-2xl select-none pointer-events-none shadow-2xl" />
            </div>
        </div>
    </div>
    <!-- Form side -->
    <div class="flex w-full md:w-1/2 items-center justify-center p-8">
        <div class="w-full max-w-md bg-[#0b0f19]/60 backdrop-blur-xl rounded-2xl border border-gray-700 p-8 shadow-lg">
            <h2 class="text-3xl font-bold text-white text-center mb-6">تسجيل الدخول</h2>
            <?php if (!empty($error)): ?>
                <div class="bg-red-900/50 text-red-200 rounded-md p-3 mb-4 text-center">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            <form action="login.php" method="POST" class="space-y-4">
                <div>
                    <label for="email" class="block text-sm text-gray-300 mb-1">البريد الإلكتروني</label>
                    <input type="email" name="email" id="email" required class="w-full rounded-xl bg-[#111827] text-white border border-gray-700 focus:ring-2 focus:ring-purple-500 focus:border-transparent px-4 py-2" placeholder="name@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" />
                </div>
                <div>
                    <label for="password" class="block text-sm text-gray-300 mb-1">كلمة المرور</label>
                    <input type="password" name="password" id="password" required class="w-full rounded-xl bg-[#111827] text-white border border-gray-700 focus:ring-2 focus:ring-purple-500 focus:border-transparent px-4 py-2" placeholder="••••••••" />
                </div>
                <button type="submit" class="w-full py-2 rounded-xl bg-gradient-to-r from-purple-600 to-indigo-600 text-white font-semibold hover:from-purple-700 hover:to-indigo-700 transition">دخول الحساب</button>
            </form>
            <p class="text-sm text-gray-400 mt-4 text-center">
                ليس لديك حساب؟ <a href="register.php" class="text-purple-400 hover:underline">سجّل الآن</a>
            </p>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>