<?php
session_start();
require_once __DIR__ . '/../includes/config.php';

// Protect admin access
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// Validate and fetch order ID
$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($orderId <= 0) {
    die('معرف الطلب غير صالح.');
}

// Fetch order and customer info
try {
    $stmt = $pdo->prepare(
        "SELECT o.order_id, o.total_amount, o.status, o.order_date, o.shipping_address, 
                u.full_name AS customer_name, u.email AS customer_email 
         FROM orders o 
         JOIN users u ON o.user_id = u.user_id 
         WHERE o.order_id = :id"
    );
    $stmt->execute([':id' => $orderId]);
    $order = $stmt->fetch();
    if (!$order) {
        die('الطلب غير موجود.');
    }

    // Temporary Debugging Block
    $p_check = $pdo->query("SHOW COLUMNS FROM products")->fetchAll(PDO::FETCH_COLUMN);
    $oi_check = $pdo->query("SHOW COLUMNS FROM order_items")->fetchAll(PDO::FETCH_COLUMN);

    // Determine the exact image column name
    $img_col = 'id'; // Default backup
    foreach(['product_image', 'image', 'img', 'main_image', 'image_url'] as $possible_img) {
        if (in_array($possible_img, $p_check)) { $img_col = $possible_img; break; }
    }

    // Determine the exact price column name inside order_items or fall back to products
    $price_select = "p.price as product_price";
    if (in_array('price', $oi_check)) { $price_select = "oi.price as product_price"; }
    elseif (in_array('product_price', $oi_check)) { $price_select = "oi.product_price as product_price"; }

    // Determine primary key for products to be safe
    $prod_pk = "id";
    if (in_array('product_id', $p_check)) { $prod_pk = 'product_id'; }

    // Determine product name column
    $name_col = "name";
    if (in_array('product_name', $p_check)) { $name_col = 'product_name'; }

    $query = "SELECT oi.*, p.{$name_col} as product_name, p.{$img_col} as product_image, {$price_select}
              FROM order_items oi
              JOIN products p ON oi.product_id = p.{$prod_pk}
              WHERE oi.order_id = ?";

    $stmtItems = $pdo->prepare($query);
    $stmtItems->execute([$orderId]);
    $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die('خطأ في جلب بيانات الطلب: ' . $e->getMessage());
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="admin-glass max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <h1 class="text-3xl font-extrabold text-white mb-8">تفاصيل الطلب #<?php echo htmlspecialchars($order['order_id']); ?></h1>
    <!-- Order Summary Card -->
    <div class="admin-glass bg-[#0b0f19] bg-opacity-80 border border-gray-800 rounded-2xl p-6 mb-8">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-white">
            <div>
                <p class="text-sm text-slate-400">العميل</p>
                <p class="font-medium"><?php echo htmlspecialchars($order['customer_name']); ?> (<?php echo htmlspecialchars($order['customer_email']); ?>)</p>
            </div>
            <div>
                <p class="text-sm text-slate-400">الحالة</p>
                <p class="font-medium capitalize"><?php echo htmlspecialchars($order['status']); ?></p>
            </div>
            <div>
                <p class="text-sm text-slate-400">العنوان</p>
                <p class="font-medium"><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
            </div>
            <div>
                <p class="text-sm text-slate-400">التاريخ</p>
                <p class="font-medium"><?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($order['order_date']))); ?></p>
            </div>
            <div class="col-span-2">
                <p class="text-sm text-slate-400">الإجمالي</p>
                <p class="text-xl font-bold text-emerald-400">$<?php echo number_format($order['total_amount'], 2); ?></p>
            </div>
        </div>
    </div>

    <!-- Items Table -->
    <div class="admin-glass bg-[#0b0f19] bg-opacity-80 border border-gray-800 rounded-2xl overflow-hidden">
        <div class="p-4 border-b border-slate-800">
            <h2 class="text-lg font-bold text-white flex items-center gap-2"><i class="fas fa-box-open text-indigo-400"></i> المنتجات المشتراة</h2>
        </div>
        <?php if (empty($items)): ?>
            <div class="p-8 text-center text-slate-500">لم يتم العثور على منتجات لهذا الطلب.</div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-right text-sm">
                    <thead class="text-slate-500 border-b border-slate-800 text-xs">
                        <tr>
                            <th class="p-4 font-bold uppercase">الصورة</th>
                            <th class="p-4 font-bold uppercase">اسم المنتج</th>
                            <th class="p-4 font-bold uppercase">الكمية</th>
                            <th class="p-4 font-bold uppercase">السعر عند الشراء</th>
                            <th class="p-4 font-bold uppercase">الإجمالي</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        <?php foreach ($items as $item): ?>
                            <tr class="hover:bg-slate-900/20 transition-colors">
                                <td class="p-4">
                                    <?php if (!empty($item['product_image']) && $item['product_image'] !== 'id'): ?>
                                        <img src="../uploads/<?php echo htmlspecialchars($item['product_image']); ?>" alt="<?php echo htmlspecialchars($item['product_name']); ?>" class="w-16 h-16 object-cover rounded" />
                                    <?php else: ?>
                                        <div class="w-16 h-16 bg-slate-700 flex items-center justify-center text-slate-400">N/A</div>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4 text-slate-200 font-medium"><?php echo htmlspecialchars($item['product_name']); ?></td>
                                <td class="p-4 text-slate-300"><?php echo (int)$item['quantity']; ?></td>
                                 <td class="p-4 text-slate-300">$<?php echo number_format($item['product_price'], 2); ?></td>
                                 <td class="p-4 text-emerald-400 font-medium">$<?php echo number_format($item['product_price'] * $item['quantity'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="mt-6">
        <a href="orders.php" class="inline-flex items-center px-4 py-2 bg-indigo-600/10 text-indigo-400 rounded hover:bg-indigo-600/20 transition-colors text-sm">
            <i class="fas fa-arrow-left mr-2"></i> عودة إلى الطلبات
        </a>
    </div>
</div>
<?php
require_once __DIR__ . '/includes/footer.php';
?>
