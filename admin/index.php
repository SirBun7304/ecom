<?php
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_layout.php';

$totalProducts = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$totalCategories = (int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$totalOrders = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$pendingOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE order_status = 'pending'")->fetchColumn();
$pendingPayments = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE payment_status = 'pending' AND order_status != 'cancelled'")->fetchColumn();
$totalSales = (float)$pdo->query("SELECT COALESCE(SUM(total_price), 0) FROM orders WHERE order_status != 'cancelled' AND payment_status = 'paid'")->fetchColumn();

$recentOrders = $pdo->query(
    'SELECT o.id, o.total_price, o.payment_method, o.payment_status, o.order_status, o.created_at, u.name AS customer_name
     FROM orders o
     JOIN users u ON o.user_id = u.id
     ORDER BY o.id DESC
     LIMIT 8'
)->fetchAll(PDO::FETCH_ASSOC);

renderAdminHeader('แดชบอร์ดผู้ดูแลระบบ', 'dashboard');
?>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
        <p class="text-sm text-slate-500">ยอดขายที่ชำระแล้ว</p>
        <p class="text-2xl font-bold text-emerald-600 mt-1">฿<?= number_format($totalSales, 2) ?></p>
    </div>
    <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
        <p class="text-sm text-slate-500">คำสั่งซื้อทั้งหมด / รอดำเนินการ</p>
        <p class="text-2xl font-bold text-slate-900 mt-1"><?= $totalOrders ?> <span class="text-base font-medium text-amber-600">(รอ <?= $pendingOrders ?>)</span></p>
    </div>
    <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
        <p class="text-sm text-slate-500">รอตรวจสอบการชำระเงิน</p>
        <p class="text-2xl font-bold text-indigo-600 mt-1"><?= $pendingPayments ?> รายการ</p>
    </div>
    <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
        <p class="text-sm text-slate-500">สินค้า / หมวดหมู่ / สมาชิก</p>
        <p class="text-xl font-bold text-slate-900 mt-1"><?= $totalProducts ?> / <?= $totalCategories ?> / <?= $totalUsers ?></p>
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
        <h2 class="text-lg font-semibold text-slate-900">คำสั่งซื้อล่าสุด</h2>
        <a href="orders.php" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">ดูทั้งหมด →</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                <tr>
                    <th class="px-5 py-3">เลขที่</th>
                    <th class="px-5 py-3">ลูกค้า</th>
                    <th class="px-5 py-3">ยอดรวม</th>
                    <th class="px-5 py-3">ช่องทาง</th>
                    <th class="px-5 py-3">สถานะชำระเงิน</th>
                    <th class="px-5 py-3">สถานะคำสั่งซื้อ</th>
                    <th class="px-5 py-3">วันที่</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (!$recentOrders): ?>
                    <tr><td colspan="7" class="px-5 py-6 text-center text-slate-500">ยังไม่มีคำสั่งซื้อ</td></tr>
                <?php else: ?>
                    <?php foreach ($recentOrders as $o): ?>
                        <?php [$pText, $pCls] = paymentStatusLabel($o['payment_status']); ?>
                        <?php [$oText, $oCls] = orderStatusLabel($o['order_status']); ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-medium">#<?= (int)$o['id'] ?></td>
                            <td class="px-5 py-3"><?= e($o['customer_name']) ?></td>
                            <td class="px-5 py-3 font-medium">฿<?= number_format((float)$o['total_price'], 2) ?></td>
                            <td class="px-5 py-3"><?= e($o['payment_method']) ?></td>
                            <td class="px-5 py-3"><span class="px-2.5 py-1 rounded-full text-xs font-medium <?= $pCls ?>"><?= e($pText) ?></span></td>
                            <td class="px-5 py-3"><span class="px-2.5 py-1 rounded-full text-xs font-medium <?= $oCls ?>"><?= e($oText) ?></span></td>
                            <td class="px-5 py-3 text-slate-500"><?= e($o['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php renderAdminFooter(); ?>
