<?php
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_layout.php';

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $newStatus = $_POST['order_status'] ?? '';
    $newPaymentStatus = $_POST['payment_status'] ?? '';
    $allowedOrder = ['pending', 'confirmed', 'shipped', 'cancelled'];
    $allowedPay = ['pending', 'paid', 'rejected'];

    if ($orderId > 0 && in_array($newStatus, $allowedOrder, true)) {
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare('SELECT order_status FROM orders WHERE id = ? FOR UPDATE');
            $st->execute([$orderId]);
            $current = $st->fetch(PDO::FETCH_ASSOC);

            if (!$current) {
                throw new RuntimeException('ไม่พบคำสั่งซื้อ');
            }

            $oldStatus = $current['order_status'];
            if ($oldStatus !== 'cancelled' && $newStatus === 'cancelled') {
                $itemsStmt = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
                $itemsStmt->execute([$orderId]);
                $restoreStmt = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
                foreach ($itemsStmt->fetchAll(PDO::FETCH_ASSOC) as $it) {
                    if ($it['product_id']) {
                        $restoreStmt->execute([(int)$it['quantity'], (int)$it['product_id']]);
                    }
                }
            }

            if (in_array($newPaymentStatus, $allowedPay, true)) {
                $upd = $pdo->prepare('UPDATE orders SET order_status = ?, payment_status = ? WHERE id = ?');
                $upd->execute([$newStatus, $newPaymentStatus, $orderId]);
            } else {
                $upd = $pdo->prepare('UPDATE orders SET order_status = ? WHERE id = ?');
                $upd->execute([$newStatus, $orderId]);
            }
            $pdo->commit();
            $msg = 'อัปเดตสถานะคำสั่งซื้อและการชำระเงิน #' . $orderId . ' เรียบร้อยแล้ว';
        } catch (Throwable $e) {
            $pdo->rollBack();
            $err = $e->getMessage();
        }
    }
}

$statusFilter = $_GET['status'] ?? '';
$methodFilter = $_GET['method'] ?? '';
$payFilter = $_GET['payment_status'] ?? '';

$sql = 'SELECT o.*, u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone
        FROM orders o
        JOIN users u ON o.user_id = u.id
        WHERE 1=1';
$params = [];
if (in_array($statusFilter, ['pending', 'confirmed', 'shipped', 'cancelled'], true)) {
    $sql .= ' AND o.order_status = ?';
    $params[] = $statusFilter;
}
if (in_array($methodFilter, ['COD', 'QR'], true)) {
    $sql .= ' AND o.payment_method = ?';
    $params[] = $methodFilter;
}
if (in_array($payFilter, ['pending', 'paid', 'rejected'], true)) {
    $sql .= ' AND o.payment_status = ?';
    $params[] = $payFilter;
}
$sql .= ' ORDER BY o.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

$viewOrder = null;
$viewItems = [];
if (isset($_GET['view'])) {
    $viewId = (int)$_GET['view'];
    $st = $pdo->prepare(
        'SELECT o.*, u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone
         FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ? LIMIT 1'
    );
    $st->execute([$viewId]);
    $viewOrder = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($viewOrder) {
        $itStmt = $pdo->prepare(
            'SELECT oi.*, p.name AS product_name
             FROM order_items oi
             LEFT JOIN products p ON oi.product_id = p.id
             WHERE oi.order_id = ?'
        );
        $itStmt->execute([$viewId]);
        $viewItems = $itStmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

renderAdminHeader('ตรวจสอบและจัดการคำสั่งซื้อ', 'orders');
?>

<?php if ($msg): ?>
    <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-emerald-800 text-sm"><?= e($msg) ?></div>
<?php endif; ?>
<?php if ($err): ?>
    <div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-rose-800 text-sm"><?= e($err) ?></div>
<?php endif; ?>

<?php if ($viewOrder): ?>
    <div class="mb-6 bg-white rounded-xl border border-indigo-200 shadow-sm p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-slate-900">รายละเอียดคำสั่งซื้อ #<?= (int)$viewOrder['id'] ?></h2>
            <a href="orders.php" class="text-sm text-slate-500 hover:text-slate-800">ปิด ✕</a>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm mb-4">
            <div class="space-y-1">
                <p><span class="font-semibold">ลูกค้า:</span> <?= e($viewOrder['customer_name']) ?> (<?= e($viewOrder['customer_email']) ?>)</p>
                <p><span class="font-semibold">เบอร์โทร:</span> <?= e($viewOrder['customer_phone'] ?: '-') ?></p>
                <p><span class="font-semibold">ที่อยู่จัดส่ง:</span> <?= nl2br(e($viewOrder['shipping_address'])) ?></p>
            </div>
            <div class="space-y-1">
                <p><span class="font-semibold">วิธีชำระเงิน:</span> <?= e($viewOrder['payment_method']) ?></p>
                <p><span class="font-semibold">ยอดรวม:</span> ฿<?= number_format((float)$viewOrder['total_price'], 2) ?></p>
                <p><span class="font-semibold">วันที่สั่งซื้อ:</span> <?= e($viewOrder['created_at']) ?></p>
                <?php if (!empty($viewOrder['payment_slip'])): ?>
                    <p><a href="../uploads/slips/<?= e($viewOrder['payment_slip']) ?>" target="_blank" class="text-indigo-600 underline font-medium">ดูรูปสลิปการโอนเงิน</a></p>
                <?php endif; ?>
            </div>
        </div>
        <table class="w-full text-sm border border-slate-200 rounded-lg overflow-hidden">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-4 py-2 text-left">สินค้า</th>
                    <th class="px-4 py-2 text-right">ราคา/หน่วย</th>
                    <th class="px-4 py-2 text-right">จำนวน</th>
                    <th class="px-4 py-2 text-right">รวม</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($viewItems as $it): ?>
                    <tr>
                        <td class="px-4 py-2"><?= e($it['product_name'] ?? 'สินค้าถูกลบ') ?></td>
                        <td class="px-4 py-2 text-right">฿<?= number_format((float)$it['price'], 2) ?></td>
                        <td class="px-4 py-2 text-right"><?= (int)$it['quantity'] ?></td>
                        <td class="px-4 py-2 text-right font-medium">฿<?= number_format((float)$it['price'] * (int)$it['quantity'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <h2 class="text-lg font-semibold text-slate-900">รายการคำสั่งซื้อทั้งหมด (<?= count($orders) ?>)</h2>
        <form method="GET" class="flex flex-wrap gap-2">
            <select name="status" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <option value="">ทุกสถานะออเดอร์</option>
                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>รอดำเนินการ</option>
                <option value="confirmed" <?= $statusFilter === 'confirmed' ? 'selected' : '' ?>>ยืนยันแล้ว</option>
                <option value="shipped" <?= $statusFilter === 'shipped' ? 'selected' : '' ?>>จัดส่งแล้ว</option>
                <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>ยกเลิก</option>
            </select>
            <select name="method" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <option value="">ทุกวิธีชำระเงิน</option>
                <option value="COD" <?= $methodFilter === 'COD' ? 'selected' : '' ?>>COD</option>
                <option value="QR" <?= $methodFilter === 'QR' ? 'selected' : '' ?>>QR Code</option>
            </select>
            <select name="payment_status" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <option value="">ทุกสถานะชำระเงิน</option>
                <option value="pending" <?= $payFilter === 'pending' ? 'selected' : '' ?>>รอตรวจสอบ</option>
                <option value="paid" <?= $payFilter === 'paid' ? 'selected' : '' ?>>ชำระแล้ว</option>
                <option value="rejected" <?= $payFilter === 'rejected' ? 'selected' : '' ?>>ไม่ผ่าน/ปฏิเสธ</option>
            </select>
            <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-sm">กรอง</button>
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">เลขที่</th>
                    <th class="px-4 py-3">ลูกค้า</th>
                    <th class="px-4 py-3">ยอดรวม</th>
                    <th class="px-4 py-3">วิธีชำระ / สลิป</th>
                    <th class="px-4 py-3">สถานะชำระเงิน</th>
                    <th class="px-4 py-3">สถานะคำสั่งซื้อ</th>
                    <th class="px-4 py-3 text-right">ตรวจสอบ / อัปเดตสถานะ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (!$orders): ?>
                    <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">ไม่มีคำสั่งซื้อ</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $o): ?>
                        <?php [$pText, $pCls] = paymentStatusLabel($o['payment_status']); ?>
                        <?php [$oText, $oCls] = orderStatusLabel($o['order_status']); ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium">
                                <a href="orders.php?view=<?= (int)$o['id'] ?>" class="text-indigo-600 hover:underline">#<?= (int)$o['id'] ?></a>
                            </td>
                            <td class="px-4 py-3"><?= e($o['customer_name']) ?></td>
                            <td class="px-4 py-3 font-medium">฿<?= number_format((float)$o['total_price'], 2) ?></td>
                            <td class="px-4 py-3">
                                <span class="font-medium"><?= e($o['payment_method']) ?></span>
                                <?php if (!empty($o['payment_slip'])): ?>
                                    <a href="../uploads/slips/<?= e($o['payment_slip']) ?>" target="_blank" class="block text-xs text-indigo-600 hover:underline">ดูสลิป ↗</a>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3"><span class="px-2.5 py-0.5 rounded-full text-xs font-medium <?= $pCls ?>"><?= e($pText) ?></span></td>
                            <td class="px-4 py-3"><span class="px-2.5 py-0.5 rounded-full text-xs font-medium <?= $oCls ?>"><?= e($oText) ?></span></td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                    <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                                    <select name="payment_status" title="สถานะชำระเงิน" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                        <option value="pending" <?= $o['payment_status'] === 'pending' ? 'selected' : '' ?>>ชำระ: รอตรวจสอบ</option>
                                        <option value="paid" <?= $o['payment_status'] === 'paid' ? 'selected' : '' ?>>ชำระ: ชำระแล้ว</option>
                                        <option value="rejected" <?= $o['payment_status'] === 'rejected' ? 'selected' : '' ?>>ชำระ: ปฏิเสธ</option>
                                    </select>
                                    <select name="order_status" title="สถานะคำสั่งซื้อ" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                        <option value="pending" <?= $o['order_status'] === 'pending' ? 'selected' : '' ?>>ออเดอร์: รอดำเนินการ</option>
                                        <option value="confirmed" <?= $o['order_status'] === 'confirmed' ? 'selected' : '' ?>>ออเดอร์: ยืนยันแล้ว</option>
                                        <option value="shipped" <?= $o['order_status'] === 'shipped' ? 'selected' : '' ?>>ออเดอร์: จัดส่งแล้ว</option>
                                        <option value="cancelled" <?= $o['order_status'] === 'cancelled' ? 'selected' : '' ?>>ออเดอร์: ยกเลิก</option>
                                    </select>
                                    <button type="submit" class="px-2.5 py-1 rounded bg-indigo-600 text-white text-xs font-medium hover:bg-indigo-700">บันทึก</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php renderAdminFooter(); ?>
