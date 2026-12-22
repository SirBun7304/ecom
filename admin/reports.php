<?php
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_layout.php';

$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

$whereDate = 'DATE(o.created_at) BETWEEN ? AND ?';
$dateParams = [$startDate, $endDate];

$summaryStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_orders,
        SUM(CASE WHEN o.order_status = 'pending' THEN 1 ELSE 0 END) AS pending_orders,
        SUM(CASE WHEN o.order_status = 'confirmed' THEN 1 ELSE 0 END) AS confirmed_orders,
        SUM(CASE WHEN o.order_status = 'shipped' THEN 1 ELSE 0 END) AS shipped_orders,
        SUM(CASE WHEN o.order_status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_orders,
        COALESCE(SUM(CASE WHEN o.order_status != 'cancelled' AND o.payment_status = 'paid' THEN o.total_price ELSE 0 END), 0) AS paid_revenue,
        COALESCE(SUM(CASE WHEN o.order_status != 'cancelled' THEN o.total_price ELSE 0 END), 0) AS gross_revenue
     FROM orders o
     WHERE $whereDate"
);
$summaryStmt->execute($dateParams);
$summary = $summaryStmt->fetch(PDO::FETCH_ASSOC);

$productSalesStmt = $pdo->prepare(
    "SELECT
        COALESCE(p.name, 'สินค้าถูกลบ') AS product_name,
        COALESCE(c.name, 'ไม่ระบุ') AS category_name,
        SUM(oi.quantity) AS total_qty,
        SUM(oi.quantity * oi.price) AS total_amount
     FROM order_items oi
     JOIN orders o ON oi.order_id = o.id
     LEFT JOIN products p ON oi.product_id = p.id
     LEFT JOIN categories c ON p.category_id = c.id
     WHERE $whereDate AND o.order_status != 'cancelled'
     GROUP BY oi.product_id, p.name, c.name
     ORDER BY total_qty DESC, total_amount DESC"
);
$productSalesStmt->execute($dateParams);
$productSales = $productSalesStmt->fetchAll(PDO::FETCH_ASSOC);

$categorySalesStmt = $pdo->prepare(
    "SELECT
        COALESCE(c.name, 'ไม่ระบุ') AS category_name,
        SUM(oi.quantity) AS total_qty,
        SUM(oi.quantity * oi.price) AS total_amount
     FROM order_items oi
     JOIN orders o ON oi.order_id = o.id
     LEFT JOIN products p ON oi.product_id = p.id
     LEFT JOIN categories c ON p.category_id = c.id
     WHERE $whereDate AND o.order_status != 'cancelled'
     GROUP BY c.id, c.name
     ORDER BY total_amount DESC"
);
$categorySalesStmt->execute($dateParams);
$categorySales = $categorySalesStmt->fetchAll(PDO::FETCH_ASSOC);

renderAdminHeader('รายงานสถานการณ์สั่งซื้อและสรุปยอดขาย', 'reports');
?>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 mb-6">
    <form method="GET" class="flex flex-wrap items-end gap-4">
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">ตั้งแต่วันที่</label>
            <input type="date" name="start_date" value="<?= e($startDate) ?>" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">ถึงวันที่</label>
            <input type="date" name="end_date" value="<?= e($endDate) ?>" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
        </div>
        <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700">ดูรายงาน</button>
    </form>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
        <p class="text-sm text-slate-500">ยอดขายที่ชำระแล้ว</p>
        <p class="text-2xl font-bold text-emerald-600 mt-1">฿<?= number_format((float)$summary['paid_revenue'], 2) ?></p>
    </div>
    <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
        <p class="text-sm text-slate-500">ยอดสั่งซื้อรวม (ไม่รวมยกเลิก)</p>
        <p class="text-2xl font-bold text-slate-900 mt-1">฿<?= number_format((float)$summary['gross_revenue'], 2) ?></p>
    </div>
    <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
        <p class="text-sm text-slate-500">คำสั่งซื้อทั้งหมด</p>
        <p class="text-2xl font-bold text-indigo-600 mt-1"><?= (int)$summary['total_orders'] ?> รายการ</p>
    </div>
    <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
        <p class="text-sm text-slate-500">สถานะคำสั่งซื้อ</p>
        <div class="mt-2 flex flex-wrap gap-1.5 text-xs">
            <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800">รอ <?= (int)$summary['pending_orders'] ?></span>
            <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-800">ยืนยัน <?= (int)$summary['confirmed_orders'] ?></span>
            <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">ส่งแล้ว <?= (int)$summary['shipped_orders'] ?></span>
            <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800">ยกเลิก <?= (int)$summary['cancelled_orders'] ?></span>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200">
            <h2 class="text-lg font-semibold text-slate-900">รายงานสรุปยอดขายแยกตามสินค้า</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">สินค้า</th>
                        <th class="px-4 py-3">ประเภท</th>
                        <th class="px-4 py-3 text-right">จำนวนที่ขาย</th>
                        <th class="px-4 py-3 text-right">ยอดขายรวม</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (!$productSales): ?>
                        <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">ไม่มีข้อมูลยอดขายในช่วงเวลานี้</td></tr>
                    <?php else: ?>
                        <?php foreach ($productSales as $ps): ?>
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-medium text-slate-900"><?= e($ps['product_name']) ?></td>
                                <td class="px-4 py-3 text-slate-600"><?= e($ps['category_name']) ?></td>
                                <td class="px-4 py-3 text-right"><?= (int)$ps['total_qty'] ?> ชิ้น</td>
                                <td class="px-4 py-3 text-right font-semibold">฿<?= number_format((float)$ps['total_amount'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden h-fit">
        <div class="px-6 py-4 border-b border-slate-200">
            <h2 class="text-lg font-semibold text-slate-900">ยอดขายตามประเภทสินค้า</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">ประเภท</th>
                        <th class="px-4 py-3 text-right">จำนวน</th>
                        <th class="px-4 py-3 text-right">ยอดรวม</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (!$categorySales): ?>
                        <tr><td colspan="3" class="px-4 py-6 text-center text-slate-500">ไม่มีข้อมูล</td></tr>
                    <?php else: ?>
                        <?php foreach ($categorySales as $cs): ?>
                            <tr>
                                <td class="px-4 py-3 font-medium"><?= e($cs['category_name']) ?></td>
                                <td class="px-4 py-3 text-right"><?= (int)$cs['total_qty'] ?></td>
                                <td class="px-4 py-3 text-right font-semibold">฿<?= number_format((float)$cs['total_amount'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php renderAdminFooter(); ?>
