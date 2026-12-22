<?php
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_layout.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $paymentStatus = $_POST['payment_status'] ?? '';
    if ($orderId > 0 && in_array($paymentStatus, ['pending', 'paid', 'rejected'], true)) {
        $upd = $pdo->prepare('UPDATE orders SET payment_status = ? WHERE id = ?');
        $upd->execute([$paymentStatus, $orderId]);
        if ($paymentStatus === 'paid') {
            $pdo->prepare("UPDATE orders SET order_status = 'confirmed' WHERE id = ? AND order_status = 'pending'")->execute([$orderId]);
        }
        $msg = 'อัปเดตสถานะการชำระเงินของคำสั่งซื้อ #' . $orderId . ' เรียบร้อยแล้ว';
    }
}

$methodFilter = $_GET['method'] ?? '';
$statusFilter = $_GET['payment_status'] ?? '';

$sql = 'SELECT o.*, u.name AS customer_name, u.phone AS customer_phone
        FROM orders o
        JOIN users u ON o.user_id = u.id
        WHERE 1=1';
$params = [];
if (in_array($methodFilter, ['COD', 'QR'], true)) {
    $sql .= ' AND o.payment_method = ?';
    $params[] = $methodFilter;
}
if (in_array($statusFilter, ['pending', 'paid', 'rejected'], true)) {
    $sql .= ' AND o.payment_status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY o.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

renderAdminHeader('จัดการข้อมูลการชำระเงิน (QR / COD)', 'payments');
?>

<?php if ($msg): ?>
    <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-emerald-800 text-sm"><?= e($msg) ?></div>
<?php endif; ?>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <h2 class="text-lg font-semibold text-slate-900">รายการชำระเงินและหลักฐานการโอน (<?= count($orders) ?>)</h2>
        <form method="GET" class="flex flex-wrap gap-2">
            <select name="method" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <option value="">ทุกช่องทาง (QR &amp; COD)</option>
                <option value="QR" <?= $methodFilter === 'QR' ? 'selected' : '' ?>>สแกน QR Code</option>
                <option value="COD" <?= $methodFilter === 'COD' ? 'selected' : '' ?>>เก็บเงินปลายทาง (COD)</option>
            </select>
            <select name="payment_status" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <option value="">ทุกสถานะชำระเงิน</option>
                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>รอตรวจสอบ</option>
                <option value="paid" <?= $statusFilter === 'paid' ? 'selected' : '' ?>>ชำระแล้ว</option>
                <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>ปฏิเสธ</option>
            </select>
            <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-sm">กรอง</button>
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">คำสั่งซื้อ</th>
                    <th class="px-4 py-3">ลูกค้า</th>
                    <th class="px-4 py-3">ยอดชำระ</th>
                    <th class="px-4 py-3">วิธีชำระ</th>
                    <th class="px-4 py-3">หลักฐาน/สลิป</th>
                    <th class="px-4 py-3">สถานะชำระเงิน</th>
                    <th class="px-4 py-3 text-right">อัปเดตสถานะ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (!$orders): ?>
                    <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">ไม่พบรายการชำระเงิน</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $o): ?>
                        <?php [$pText, $pCls] = paymentStatusLabel($o['payment_status']); ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium">
                                <a href="orders.php?view=<?= (int)$o['id'] ?>" class="text-indigo-600 hover:underline">#<?= (int)$o['id'] ?></a>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium"><?= e($o['customer_name']) ?></div>
                                <div class="text-xs text-slate-500"><?= e($o['customer_phone'] ?: '-') ?></div>
                            </td>
                            <td class="px-4 py-3 font-semibold">฿<?= number_format((float)$o['total_price'], 2) ?></td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded text-xs font-medium <?= $o['payment_method'] === 'QR' ? 'bg-sky-100 text-sky-800' : 'bg-purple-100 text-purple-800' ?>">
                                    <?= e($o['payment_method']) ?>
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <?php if (!empty($o['payment_slip'])): ?>
                                    <a href="../uploads/slips/<?= e($o['payment_slip']) ?>" target="_blank" class="inline-flex items-center gap-1 text-indigo-600 hover:underline font-medium">
                                        ดูสลิป ↗
                                    </a>
                                <?php elseif ($o['payment_method'] === 'COD'): ?>
                                    <span class="text-xs text-slate-500">เก็บเงินปลายทาง</span>
                                <?php else: ?>
                                    <span class="text-xs text-rose-500">ยังไม่แนบสลิป</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium <?= $pCls ?>"><?= e($pText) ?></span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" class="inline-flex items-center gap-1.5">
                                    <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                                    <select name="payment_status" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                        <option value="pending" <?= $o['payment_status'] === 'pending' ? 'selected' : '' ?>>รอตรวจสอบ</option>
                                        <option value="paid" <?= $o['payment_status'] === 'paid' ? 'selected' : '' ?>>ชำระแล้ว</option>
                                        <option value="rejected" <?= $o['payment_status'] === 'rejected' ? 'selected' : '' ?>>ไม่ผ่าน/ปฏิเสธ</option>
                                    </select>
                                    <button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 text-white text-xs font-medium hover:bg-emerald-700">บันทึก</button>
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
