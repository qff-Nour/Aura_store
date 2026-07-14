<?php
// ========================================================
// مساعد أورا الذكي - Chatbot API
// يرد بناءً على قاعدة البيانات الحقيقية
// Aura Smart Assistant - Full DB-Driven Chatbot
// ========================================================

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/config.php';

$input_raw = file_get_contents('php://input');
$input     = json_decode($input_raw, true);
$user_message = isset($input['message']) ? trim($input['message']) : '';

if (empty($user_message)) {
    echo json_encode([
        'status' => 'error',
        'reply'  => 'عذراً، لم أستلم أي رسالة. كيف يمكنني مساعدتك اليوم؟',
        'dir'    => 'rtl'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$msg   = mb_strtolower($user_message, 'UTF-8');
$is_ar = (bool) preg_match('/[\x{0600}-\x{06FF}]/u', $user_message);
$dir   = $is_ar ? 'rtl' : 'ltr';

// المستخدم المسجّل
$logged_user_id   = isset($_SESSION['user_id'])   ? (int)$_SESSION['user_id']   : null;
$logged_user_name = isset($_SESSION['user_name'])  ? $_SESSION['user_name']      : '';

// ========================================================
// دوال مساعدة
// ========================================================

/**
 * هل تحتوي الرسالة على أيٍّ من الكلمات المفتاحية؟
 */
function has($msg, array $keywords): bool {
    foreach ($keywords as $kw) {
        if (mb_strpos($msg, $kw) !== false) return true;
    }
    return false;
}

/**
 * تنسيق حالة الطلب إلى نص جميل ثنائي اللغة
 */
function formatStatus(string $status, bool $is_ar): string {
    $map = [
        'pending'   => ['ar' => 'قيد الانتظار ⏳',   'en' => 'Pending ⏳'],
        'paid'      => ['ar' => 'مدفوع 💳',           'en' => 'Paid 💳'],
        'shipped'   => ['ar' => 'تم الشحن 🚚',        'en' => 'Shipped 🚚'],
        'delivered' => ['ar' => 'تم التوصيل ✅',      'en' => 'Delivered ✅'],
        'cancelled' => ['ar' => 'ملغي ❌',             'en' => 'Cancelled ❌'],
        'completed' => ['ar' => 'مكتمل ✅',            'en' => 'Completed ✅'],
    ];
    $lang = $is_ar ? 'ar' : 'en';
    return $map[$status][$lang] ?? ucfirst($status);
}

// ========================================================
// تعريف الكلمات المفتاحية لكل Intent
// ========================================================

$kw = [
    // تتبع طلب بالرقم
    'track' => [
        'ar' => ['تتبع', 'وين طلبي', 'حالة الطلب', 'رقم الطلب', 'طلبي', 'وين وصل', 'حالة شحنة'],
        'en' => ['track', 'order status', 'where is my order', 'check order', 'shipping status'],
    ],
    // طلباتي الأخيرة
    'my_orders' => [
        'ar' => ['طلباتي', 'مشترياتي', 'آخر طلباتي', 'كل طلباتي', 'سجل الطلبات', 'شو طلبت'],
        'en' => ['my orders', 'my purchases', 'order history', 'my recent orders', 'show my orders'],
    ],
    // سعر منتج
    'price' => [
        'ar' => ['كم سعر', 'بكم', 'سعر', 'كم ثمن', 'كم كلفة', 'كم تكلف', 'كم يكلف', 'كم السعر'],
        'en' => ['price', 'how much', 'cost', 'how much does', 'what is the price'],
    ],
    // مخزون / توفر
    'stock' => [
        'ar' => ['متوفر', 'موجود', 'في المخزن', 'كم كمية', 'مخزون', 'هل عندكم', 'في عندكم', 'بيوجد'],
        'en' => ['in stock', 'available', 'do you have', 'is available', 'stock', 'quantity'],
    ],
    // تصفح فئة
    'category' => [
        'ar' => ['قسم', 'فئة', 'صنف', 'شو عندكم من', 'منتجات قسم', 'إلكترونيات', 'ملابس', 'أثاث', 'رياضة', 'كتب'],
        'en' => ['category', 'section', 'electronics', 'clothing', 'furniture', 'sports', 'books', 'show me'],
    ],
    // الأكثر مبيعاً
    'bestsellers' => [
        'ar' => ['أكثر مبيعاً', 'الأكثر مبيعاً', 'بيتباع أكثر', 'شعبية', 'أشهر منتج', 'الأشهر', 'ترند'],
        'en' => ['best sellers', 'bestsellers', 'most sold', 'popular', 'trending', 'top selling'],
    ],
    // توصيات وعروض
    'recommend' => [
        'ar' => ['توصية', 'تنصحني', 'عروض', 'أرخص', 'أفضل', 'شو أشتري', 'بماذا تنصحني', 'اقتراح'],
        'en' => ['recommend', 'best deal', 'cheapest', 'offers', 'deals', 'what to buy', 'suggestion'],
    ],
    // بحث عن منتج
    'product_search' => [
        'ar' => ['أبي', 'أريد', 'أبحث عن', 'دورني على', 'هل عندكم', 'أشتري', 'بدي', 'فيه عندكم'],
        'en' => ['looking for', 'search for', 'find', 'buy', 'i want', 'do you sell'],
    ],
    // تحية
    'greeting' => [
        'ar' => ['مرحبا', 'مرحباً', 'سلام', 'السلام عليكم', 'هلا', 'هاي', 'كيفك', 'مساعدة', 'مساعد', 'أهلاً', 'صباح', 'مساء', 'مين أنت'],
        'en' => ['hello', 'hi', 'hey', 'good morning', 'good evening', 'who are you', 'help', 'assist'],
    ],
];

// ========================================================
// استخراج اسم المنتج / الكلمة المفتاحية من الرسالة
// يزيل الكلمات الوظيفية ويأخذ ما تبقى للبحث في DB
// ========================================================
function extractSearchTerm(string $msg, array $stopWords): string {
    $cleaned = $msg;
    foreach ($stopWords as $sw) {
        $cleaned = str_replace($sw, '', $cleaned);
    }
    return trim(preg_replace('/\s+/', ' ', $cleaned));
}

$stopWords_ar = ['كم سعر', 'سعر', 'كم ثمن', 'ثمن', 'بكم', 'كم كلفة', 'كلفة',
                 'هل عندكم', 'هل موجود', 'هل متوفر', 'متوفر', 'موجود',
                 'أبي', 'أريد', 'بدي', 'أشتري', 'أبحث عن', 'دورني على',
                 'في عندكم', 'فيه عندكم', 'عندكم', 'هل', 'في', 'من', 'عن',
                 'شو', 'وين', 'كيف', 'ليش', 'إيش', 'اي', 'الـ', 'ال'];

$stopWords_en = ['price of', 'price', 'how much is', 'how much does', 'how much',
                 'do you have', 'is available', 'looking for', 'search for',
                 'i want to buy', 'i want', 'buy', 'find', 'the', 'a', 'an',
                 'in stock', 'available', 'cost of', 'cost'];

$reply = '';

// ========================================================
// 1. تتبع الطلب برقمه (أولوية عالية)
// ========================================================
if (
    preg_match('/\d+/', $user_message, $num_match) &&
    (has($msg, $kw['track']['ar']) || has($msg, $kw['track']['en']))
) {
    $order_id = (int)$num_match[0];
    try {
        // إذا مسجّل، تحقق أن الطلب له
        if ($logged_user_id) {
            $stmt = $pdo->prepare("SELECT o.order_id, o.status, o.total_amount, o.created_at
                                   FROM orders o
                                   WHERE o.order_id = ? AND o.user_id = ?");
            $stmt->execute([$order_id, $logged_user_id]);
        } else {
            $stmt = $pdo->prepare("SELECT order_id, status, total_amount, created_at
                                   FROM orders WHERE order_id = ?");
            $stmt->execute([$order_id]);
        }
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($order) {
            $status = formatStatus($order['status'], $is_ar);
            $total  = number_format($order['total_amount'], 2);
            $date   = date('Y-m-d', strtotime($order['created_at']));

            // جلب عناصر الطلب
            $stmt2 = $pdo->prepare("SELECT p.name, oi.quantity, oi.unit_price
                                    FROM order_items oi
                                    JOIN products p ON p.product_id = oi.product_id
                                    WHERE oi.order_id = ?");
            $stmt2->execute([$order_id]);
            $items = $stmt2->fetchAll(PDO::FETCH_ASSOC);

            if ($is_ar) {
                $reply = "✅ **تفاصيل الطلب رقم #{$order_id}**\n\n";
                $reply .= "📌 **الحالة:** {$status}\n";
                $reply .= "💰 **الإجمالي:** \${$total}\n";
                $reply .= "📅 **التاريخ:** {$date}\n\n";
                if (!empty($items)) {
                    $reply .= "🛍️ **المنتجات:**\n";
                    foreach ($items as $item) {
                        $reply .= "• " . htmlspecialchars($item['name']) . " × {$item['quantity']} — \$" . number_format($item['unit_price'], 2) . "\n";
                    }
                }
            } else {
                $reply = "✅ **Order #{$order_id} Details**\n\n";
                $reply .= "📌 **Status:** {$status}\n";
                $reply .= "💰 **Total:** \${$total}\n";
                $reply .= "📅 **Date:** {$date}\n\n";
                if (!empty($items)) {
                    $reply .= "🛍️ **Items:**\n";
                    foreach ($items as $item) {
                        $reply .= "• " . htmlspecialchars($item['name']) . " × {$item['quantity']} — \$" . number_format($item['unit_price'], 2) . "\n";
                    }
                }
            }
        } else {
            $reply = $is_ar
                ? "🔍 لم أجد طلباً بالرقم **#{$order_id}**. تأكد من الرقم أو [تحقق من طلباتك](purchase_history.php)."
                : "🔍 No order found with ID **#{$order_id}**. Please verify or [check your orders](purchase_history.php).";
        }
    } catch (PDOException $e) {
        $reply = $is_ar ? "حدث خطأ أثناء البحث عن الطلب. حاول لاحقاً." : "An error occurred. Please try again later.";
    }

// ========================================================
// 2. طلباتي الأخيرة (يتطلب تسجيل الدخول)
// ========================================================
} elseif (has($msg, $kw['my_orders']['ar']) || has($msg, $kw['my_orders']['en'])) {

    if (!$logged_user_id) {
        $reply = $is_ar
            ? "🔒 يجب [تسجيل الدخول](login.php) أولاً لعرض طلباتك."
            : "🔒 Please [login](login.php) first to view your orders.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT order_id, status, total_amount, created_at
                                   FROM orders WHERE user_id = ?
                                   ORDER BY created_at DESC LIMIT 5");
            $stmt->execute([$logged_user_id]);
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($orders)) {
                $name = $logged_user_name ? " يا **" . htmlspecialchars($logged_user_name) . "**" : "";
                $name_en = $logged_user_name ? ", **" . htmlspecialchars($logged_user_name) . "**" : "";

                $reply = $is_ar
                    ? "📋 آخر طلباتك{$name}:\n\n"
                    : "📋 Your recent orders{$name_en}:\n\n";

                foreach ($orders as $o) {
                    $s = formatStatus($o['status'], $is_ar);
                    $d = date('Y-m-d', strtotime($o['created_at']));
                    $t = number_format($o['total_amount'], 2);
                    $reply .= "🧾 **#" . $o['order_id'] . "** — {$s} — \${$t} — {$d}\n";
                    $reply .= "   🔗 [" . ($is_ar ? "التفاصيل" : "Details") . "](order_detail.php?id=" . $o['order_id'] . ")\n\n";
                }
                $reply .= "📦 [" . ($is_ar ? "عرض كل الطلبات" : "View all orders") . "](purchase_history.php)";
            } else {
                $reply = $is_ar
                    ? "📭 لا تملك أي طلبات حتى الآن. [تصفح المنتجات](products.php) وابدأ التسوق!"
                    : "📭 You have no orders yet. [Browse products](products.php) and start shopping!";
            }
        } catch (PDOException $e) {
            $reply = $is_ar ? "حدث خطأ. حاول لاحقاً." : "An error occurred. Please try again.";
        }
    }

// ========================================================
// 3. سعر منتج
// ========================================================
} elseif (has($msg, $kw['price']['ar']) || has($msg, $kw['price']['en'])) {

    $term = $is_ar
        ? extractSearchTerm($msg, $stopWords_ar)
        : extractSearchTerm($msg, $stopWords_en);

    if (mb_strlen($term) >= 2) {
        try {
            $stmt = $pdo->prepare("SELECT p.product_id, p.name, p.price, p.stock_quantity, c.name as cat
                                   FROM products p
                                   LEFT JOIN categories c ON c.category_id = p.category_id
                                   WHERE p.name LIKE ? OR c.name LIKE ?
                                   LIMIT 5");
            $stmt->execute(["%{$term}%", "%{$term}%"]);
            $prods = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($prods)) {
                $reply = $is_ar ? "💰 وجدت هذه الأسعار:\n\n" : "💰 Here are the prices I found:\n\n";
                foreach ($prods as $p) {
                    $avail = $p['stock_quantity'] > 0
                        ? ($is_ar ? "✅ متوفر" : "✅ In Stock")
                        : ($is_ar ? "❌ غير متوفر" : "❌ Out of Stock");
                    $reply .= "🏷️ **" . htmlspecialchars($p['name']) . "**\n";
                    $reply .= ($is_ar ? "💵 السعر: " : "💵 Price: ") . "**\$" . number_format($p['price'], 2) . "** — {$avail}\n";
                    $reply .= "🔗 [" . ($is_ar ? "عرض المنتج" : "View Product") . "](product_detail.php?id=" . $p['product_id'] . ")\n\n";
                }
            } else {
                $reply = $is_ar
                    ? "🔍 لم أجد منتجاً باسم \"**{$term}**\". جرّب كلمة أخرى أو [تصفح كل المنتجات](products.php)."
                    : "🔍 No product found for \"**{$term}**\". Try another term or [browse all products](products.php).";
            }
        } catch (PDOException $e) {
            $reply = $is_ar ? "حدث خطأ. حاول لاحقاً." : "An error occurred. Please try again.";
        }
    } else {
        $reply = $is_ar
            ? "💬 ما اسم المنتج الذي تريد معرفة سعره؟"
            : "💬 What product's price would you like to know?";
    }

// ========================================================
// 4. توفر المخزون
// ========================================================
} elseif (has($msg, $kw['stock']['ar']) || has($msg, $kw['stock']['en'])) {

    $term = $is_ar
        ? extractSearchTerm($msg, $stopWords_ar)
        : extractSearchTerm($msg, $stopWords_en);

    if (mb_strlen($term) >= 2) {
        try {
            $stmt = $pdo->prepare("SELECT p.product_id, p.name, p.price, p.stock_quantity
                                   FROM products p
                                   LEFT JOIN categories c ON c.category_id = p.category_id
                                   WHERE p.name LIKE ? OR c.name LIKE ?
                                   LIMIT 5");
            $stmt->execute(["%{$term}%", "%{$term}%"]);
            $prods = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($prods)) {
                $reply = $is_ar ? "📦 نتائج التوفر:\n\n" : "📦 Availability results:\n\n";
                foreach ($prods as $p) {
                    if ($p['stock_quantity'] > 0) {
                        $avail = $is_ar
                            ? "✅ **متوفر** ({$p['stock_quantity']} قطعة)"
                            : "✅ **In Stock** ({$p['stock_quantity']} units)";
                    } else {
                        $avail = $is_ar ? "❌ **غير متوفر حالياً**" : "❌ **Out of Stock**";
                    }
                    $reply .= "🛒 **" . htmlspecialchars($p['name']) . "** — {$avail}\n";
                    $reply .= "💵 \$" . number_format($p['price'], 2) . "\n";
                    $reply .= "🔗 [" . ($is_ar ? "عرض المنتج" : "View") . "](product_detail.php?id=" . $p['product_id'] . ")\n\n";
                }
            } else {
                $reply = $is_ar
                    ? "🔍 لم أجد منتجاً بهذا الاسم. [تصفح كل المنتجات](products.php)."
                    : "🔍 No product found. [Browse all products](products.php).";
            }
        } catch (PDOException $e) {
            $reply = $is_ar ? "حدث خطأ. حاول لاحقاً." : "An error occurred.";
        }
    } else {
        $reply = $is_ar
            ? "💬 ما اسم المنتج الذي تريد معرفة توفره؟"
            : "💬 Which product would you like to check availability for?";
    }

// ========================================================
// 5. تصفح فئة
// ========================================================
} elseif (has($msg, $kw['category']['ar']) || has($msg, $kw['category']['en'])) {

    try {
        // جلب اسم الفئة المذكورة في الرسالة
        $stmt_cats = $pdo->query("SELECT category_id, name FROM categories ORDER BY name ASC");
        $all_cats  = $stmt_cats->fetchAll(PDO::FETCH_ASSOC);

        $matched_cat = null;
        foreach ($all_cats as $cat) {
            if (mb_strpos($msg, mb_strtolower($cat['name'], 'UTF-8')) !== false) {
                $matched_cat = $cat;
                break;
            }
        }

        if ($matched_cat) {
            $stmt = $pdo->prepare("SELECT product_id, name, price, stock_quantity
                                   FROM products
                                   WHERE category_id = ? AND stock_quantity > 0
                                   ORDER BY price ASC LIMIT 5");
            $stmt->execute([$matched_cat['category_id']]);
            $prods = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($prods)) {
                $catName = htmlspecialchars($matched_cat['name']);
                $reply   = $is_ar
                    ? "🗂️ منتجات قسم **{$catName}**:\n\n"
                    : "🗂️ Products in **{$catName}** category:\n\n";
                foreach ($prods as $p) {
                    $reply .= "• **" . htmlspecialchars($p['name']) . "** — \$" . number_format($p['price'], 2) . "\n";
                    $reply .= "  🔗 [" . ($is_ar ? "عرض" : "View") . "](product_detail.php?id=" . $p['product_id'] . ")\n";
                }
                $reply .= "\n[" . ($is_ar ? "عرض كل المنتجات" : "Browse all") . "](products.php)";
            } else {
                $reply = $is_ar
                    ? "📭 لا يوجد منتجات متاحة في هذا القسم حالياً."
                    : "📭 No products available in this category right now.";
            }
        } else {
            // عرض كل الفئات
            $reply = $is_ar ? "🗂️ الأقسام المتوفرة لدينا:\n\n" : "🗂️ Available categories:\n\n";
            foreach ($all_cats as $cat) {
                $reply .= "• **" . htmlspecialchars($cat['name']) . "**\n";
            }
            $reply .= "\n" . ($is_ar
                ? "💬 أخبرني بالقسم الذي تريده لأعرض لك منتجاته!"
                : "💬 Tell me which category you're interested in!");
        }
    } catch (PDOException $e) {
        $reply = $is_ar ? "حدث خطأ. حاول لاحقاً." : "An error occurred.";
    }

// ========================================================
// 6. الأكثر مبيعاً
// ========================================================
} elseif (has($msg, $kw['bestsellers']['ar']) || has($msg, $kw['bestsellers']['en'])) {

    try {
        $stmt = $pdo->query("SELECT p.product_id, p.name, p.price, SUM(oi.quantity) as total_sold
                             FROM order_items oi
                             JOIN products p ON p.product_id = oi.product_id
                             GROUP BY p.product_id, p.name, p.price
                             ORDER BY total_sold DESC
                             LIMIT 5");
        $top = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($top)) {
            $reply = $is_ar ? "🔥 **الأكثر مبيعاً لدينا:**\n\n" : "🔥 **Our Best Sellers:**\n\n";
            $i = 1;
            foreach ($top as $p) {
                $sold  = $is_ar ? "({$p['total_sold']} مبيعة)" : "({$p['total_sold']} sold)";
                $reply .= "{$i}. **" . htmlspecialchars($p['name']) . "** — \$" . number_format($p['price'], 2) . " {$sold}\n";
                $reply .= "   🔗 [" . ($is_ar ? "عرض" : "View") . "](product_detail.php?id=" . $p['product_id'] . ")\n";
                $i++;
            }
        } else {
            // إذا لا يوجد طلبات بعد، نجلب أعلى المنتجات سعراً كـ premium
            $stmt2 = $pdo->query("SELECT product_id, name, price FROM products WHERE stock_quantity > 0 ORDER BY price DESC LIMIT 5");
            $top2  = $stmt2->fetchAll(PDO::FETCH_ASSOC);
            $reply = $is_ar ? "⭐ **منتجاتنا المميزة:**\n\n" : "⭐ **Our Featured Products:**\n\n";
            foreach ($top2 as $p) {
                $reply .= "💎 **" . htmlspecialchars($p['name']) . "** — \$" . number_format($p['price'], 2) . "\n";
                $reply .= "   🔗 [" . ($is_ar ? "عرض" : "View") . "](product_detail.php?id=" . $p['product_id'] . ")\n";
            }
        }
    } catch (PDOException $e) {
        $reply = $is_ar ? "حدث خطأ. حاول لاحقاً." : "An error occurred.";
    }

// ========================================================
// 7. توصيات / أرخص المنتجات / عروض
// ========================================================
} elseif (has($msg, $kw['recommend']['ar']) || has($msg, $kw['recommend']['en'])) {

    try {
        $stmt = $pdo->query("SELECT p.product_id, p.name, p.price, c.name as category
                             FROM products p
                             LEFT JOIN categories c ON p.category_id = c.category_id
                             WHERE p.stock_quantity > 0
                             ORDER BY p.price ASC
                             LIMIT 5");
        $prods = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($prods)) {
            $reply = $is_ar
                ? "🌟 **أفضل العروض والأسعار حالياً:**\n\n"
                : "🌟 **Best Deals & Prices Right Now:**\n\n";
            foreach ($prods as $p) {
                $cat = $p['category'] ? " — " . htmlspecialchars($p['category']) : "";
                $reply .= "💎 **" . htmlspecialchars($p['name']) . "**{$cat}\n";
                $reply .= "   💵 \$" . number_format($p['price'], 2) . "\n";
                $reply .= "   🔗 [" . ($is_ar ? "اشترِ الآن" : "Buy Now") . "](product_detail.php?id=" . $p['product_id'] . ")\n\n";
            }
        } else {
            $reply = $is_ar
                ? "😔 لا تتوفر منتجات حالياً. [تواصل معنا](contact.php) لمزيد من المعلومات."
                : "😔 No products available right now. [Contact us](contact.php) for more info.";
        }
    } catch (PDOException $e) {
        $reply = $is_ar ? "حدث خطأ. حاول لاحقاً." : "An error occurred.";
    }

// ========================================================
// 8. بحث عام عن منتج
// ========================================================
} elseif (has($msg, $kw['product_search']['ar']) || has($msg, $kw['product_search']['en'])) {

    $term = $is_ar
        ? extractSearchTerm($msg, $stopWords_ar)
        : extractSearchTerm($msg, $stopWords_en);

    if (mb_strlen($term) >= 2) {
        try {
            $stmt = $pdo->prepare("SELECT p.product_id, p.name, p.price, p.stock_quantity, p.description, c.name as cat
                                   FROM products p
                                   LEFT JOIN categories c ON c.category_id = p.category_id
                                   WHERE p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?
                                   LIMIT 4");
            $stmt->execute(["%{$term}%", "%{$term}%", "%{$term}%"]);
            $prods = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($prods)) {
                $reply = $is_ar
                    ? "🛒 وجدت هذه المنتجات المتعلقة بـ \"**{$term}**\":\n\n"
                    : "🛒 Found products related to \"**{$term}**\":\n\n";
                foreach ($prods as $p) {
                    $avail = $p['stock_quantity'] > 0
                        ? ($is_ar ? "✅ متوفر" : "✅ In Stock")
                        : ($is_ar ? "❌ غير متوفر" : "❌ Out of Stock");
                    $cat = $p['cat'] ? " | " . htmlspecialchars($p['cat']) : "";
                    $reply .= "🏷️ **" . htmlspecialchars($p['name']) . "**{$cat}\n";
                    $reply .= "   💵 \$" . number_format($p['price'], 2) . " — {$avail}\n";
                    $reply .= "   🔗 [" . ($is_ar ? "عرض التفاصيل" : "View Details") . "](product_detail.php?id=" . $p['product_id'] . ")\n\n";
                }
            } else {
                $reply = $is_ar
                    ? "🔍 لم أجد منتجات لـ \"**{$term}**\". جرّب كلمة أخرى أو [تصفح كل المنتجات](products.php)."
                    : "🔍 No products found for \"**{$term}**\". Try another keyword or [browse all products](products.php).";
            }
        } catch (PDOException $e) {
            $reply = $is_ar ? "حدث خطأ. حاول لاحقاً." : "An error occurred.";
        }
    } else {
        $reply = $is_ar
            ? "💬 أخبرني ما الذي تبحث عنه بالتفصيل!"
            : "💬 Tell me what you're looking for!";
    }

// ========================================================
// 9. تحية وترحيب
// ========================================================
} elseif (has($msg, $kw['greeting']['ar']) || has($msg, $kw['greeting']['en'])) {

    $name_ar = $logged_user_name ? " يا **" . htmlspecialchars($logged_user_name) . "**" : "";
    $name_en = $logged_user_name ? ", **" . htmlspecialchars($logged_user_name) . "**" : "";

    if ($is_ar) {
        $reply  = "أهلاً وسهلاً بك{$name_ar} في **مساعد أورا الذكي**! 🌟\n\n";
        $reply .= "أنا هنا لمساعدتك في:\n\n";
        $reply .= "📦 **تتبع طلبك** — قل: \"تتبع الطلب 12\"\n";
        $reply .= "📋 **طلباتك** — قل: \"اعرضلي طلباتي\"\n";
        $reply .= "💰 **أسعار المنتجات** — قل: \"كم سعر اللابتوب\"\n";
        $reply .= "📦 **توفر المخزون** — قل: \"هل الشاشة متوفرة\"\n";
        $reply .= "🗂️ **تصفح الأقسام** — قل: \"شو عندكم من إلكترونيات\"\n";
        $reply .= "🔥 **الأكثر مبيعاً** — قل: \"شو بيتباع أكثر\"\n";
        $reply .= "💎 **أفضل العروض** — قل: \"تنصحني بشو أشتري\"\n\n";
        $reply .= "كيف يمكنني خدمتك؟ 😊";
    } else {
        $reply  = "Welcome to **Aura Smart Assistant**{$name_en}! 🌟\n\n";
        $reply .= "I can help you with:\n\n";
        $reply .= "📦 **Track Order** — Say: \"track order 12\"\n";
        $reply .= "📋 **My Orders** — Say: \"show my orders\"\n";
        $reply .= "💰 **Product Prices** — Say: \"price of laptop\"\n";
        $reply .= "📦 **Stock Check** — Say: \"is monitor available\"\n";
        $reply .= "🗂️ **Browse Categories** — Say: \"show me electronics\"\n";
        $reply .= "🔥 **Best Sellers** — Say: \"what's most popular\"\n";
        $reply .= "💎 **Best Deals** — Say: \"recommend something\"\n\n";
        $reply .= "How can I help you today? 😊";
    }

// ========================================================
// 10. Fallback ذكي — محاولة بحث عام أخيرة
// ========================================================
} else {
    // محاولة بحث أخيرة في اسم المنتجات
    $fallback_term = trim($msg);

    $found_products = [];
    if (mb_strlen($fallback_term) >= 2) {
        try {
            $stmt = $pdo->prepare("SELECT product_id, name, price FROM products
                                   WHERE name LIKE ? AND stock_quantity > 0 LIMIT 3");
            $stmt->execute(["%{$fallback_term}%"]);
            $found_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {}
    }

    if (!empty($found_products)) {
        $reply = $is_ar ? "🔍 وجدت هذه النتائج:\n\n" : "🔍 Here's what I found:\n\n";
        foreach ($found_products as $p) {
            $reply .= "🏷️ **" . htmlspecialchars($p['name']) . "** — \$" . number_format($p['price'], 2) . "\n";
            $reply .= "   🔗 [" . ($is_ar ? "عرض" : "View") . "](product_detail.php?id=" . $p['product_id'] . ")\n\n";
        }
    } else {
        if ($is_ar) {
            $reply  = "🤔 لم أفهم سؤالك تماماً. يمكنك سؤالي عن:\n\n";
            $reply .= "📦 **[1. تتبع طلب]** — \"تتبع الطلب 5\"\n";
            $reply .= "📋 **[2. طلباتي]** — \"اعرضلي طلباتي\"\n";
            $reply .= "💰 **[3. سعر منتج]** — \"كم سعر الشاشة\"\n";
            $reply .= "🔥 **[4. الأكثر مبيعاً]** — \"شو بيتباع أكثر\"\n";
            $reply .= "💎 **[5. عروض]** — \"تنصحني بشو أشتري\"\n\n";
            $reply .= "أو [تصفح كل المنتجات](products.php)";
        } else {
            $reply  = "🤔 I didn't quite understand. You can ask me about:\n\n";
            $reply .= "📦 **[1. Track Order]** — \"track order 5\"\n";
            $reply .= "📋 **[2. My Orders]** — \"show my orders\"\n";
            $reply .= "💰 **[3. Product Price]** — \"price of laptop\"\n";
            $reply .= "🔥 **[4. Best Sellers]** — \"what's most popular\"\n";
            $reply .= "💎 **[5. Deals]** — \"recommend something\"\n\n";
            $reply .= "Or [browse all products](products.php)";
        }
    }
}

// ========================================================
// إرجاع الاستجابة
// ========================================================
echo json_encode([
    'status' => 'success',
    'reply'  => $reply,
    'dir'    => $dir
], JSON_UNESCAPED_UNICODE);
exit;
