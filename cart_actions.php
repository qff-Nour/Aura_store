<?php
session_start();
require_once 'includes/config.php';

// التحقق من نوع الطلب
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: cart.php");
    exit;
}

$action = isset($_POST['action']) ? trim($_POST['action']) : '';
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

if ($quantity < 1) {
    $quantity = 1;
}

// دالة للتحقق من الكمية المتوفرة في المخزون
function get_product_stock($pdo, $pid) {
    $stmt = $pdo->prepare("SELECT stock_quantity FROM products WHERE product_id = ?");
    $stmt->execute([$pid]);
    return $stmt->fetchColumn();
}

// 1. إضافة منتج للسلة
if ($action === 'add' && $product_id > 0) {
    $stock = get_product_stock($pdo, $product_id);
    if ($stock === false) {
        // المنتج غير موجود
        header("Location: products.php");
        exit;
    }

    if (isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
        // التحقق مما إذا كان المنتج موجود مسبقاً في السلة بقاعدة البيانات
        $stmt = $pdo->prepare("SELECT quantity FROM cart_items WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$user_id, $product_id]);
        $existing_qty = $stmt->fetchColumn();

        if ($existing_qty !== false) {
            $new_qty = $existing_qty + $quantity;
            if ($new_qty > $stock) {
                $new_qty = $stock; // حد المخزون الأقصى
            }
            $update_stmt = $pdo->prepare("UPDATE cart_items SET quantity = ? WHERE user_id = ? AND product_id = ?");
            $update_stmt->execute([$new_qty, $user_id, $product_id]);
        } else {
            if ($quantity > $stock) {
                $quantity = $stock;
            }
            if ($quantity > 0) {
                $insert_stmt = $pdo->prepare("INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)");
                $insert_stmt->execute([$user_id, $product_id, $quantity]);
            }
        }
    } else {
        // المستخدم غير مسجل - التخزين في الجلسة (Session)
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        
        $new_qty = (isset($_SESSION['cart'][$product_id]) ? $_SESSION['cart'][$product_id] : 0) + $quantity;
        
        if ($new_qty > $stock) {
            $new_qty = $stock;
        }
        
        // As requested by user: safely register the product ID and quantity
        $_SESSION['cart'][$product_id] = $new_qty;
    }
}

// 2. تحديث الكمية في السلة
elseif ($action === 'update' && $product_id > 0) {
    $stock = get_product_stock($pdo, $product_id);
    if ($stock !== false) {
        if ($quantity > $stock) {
            $quantity = $stock;
        }

        if (isset($_SESSION['user_id'])) {
            $user_id = $_SESSION['user_id'];
            if ($quantity > 0) {
                $stmt = $pdo->prepare("UPDATE cart_items SET quantity = ? WHERE user_id = ? AND product_id = ?");
                $stmt->execute([$quantity, $user_id, $product_id]);
            } else {
                // إذا أصبحت الكمية 0 يتم حذف المنتج من السلة
                $stmt = $pdo->prepare("DELETE FROM cart_items WHERE user_id = ? AND product_id = ?");
                $stmt->execute([$user_id, $product_id]);
            }
        } else {
            if ($quantity > 0) {
                $_SESSION['cart'][$product_id] = $quantity;
            } else {
                unset($_SESSION['cart'][$product_id]);
            }
        }
    }
}

// 3. حذف منتج معين من السلة
elseif ($action === 'remove' && $product_id > 0) {
    if (isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
        $stmt = $pdo->prepare("DELETE FROM cart_items WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$user_id, $product_id]);
    } else {
        if (isset($_SESSION['cart'][$product_id])) {
            unset($_SESSION['cart'][$product_id]);
        }
    }
}

// 4. تفريغ السلة بالكامل
elseif ($action === 'clear') {
    if (isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
        $stmt = $pdo->prepare("DELETE FROM cart_items WHERE user_id = ?");
        $stmt->execute([$user_id]);
    } else {
        unset($_SESSION['cart']);
    }
}

// التوجيه التلقائي إلى صفحة السلة بعد إتمام أي عملية
header("Location: cart.php");
exit;
?>
