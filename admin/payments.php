<?php
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_layout.php';

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS settings (
        setting_key VARCHAR(100) PRIMARY KEY,
        setting_value TEXT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
);

function getSetting(PDO $pdo, string $key, string $default = ''): string
{
    $st = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1');
    $st->execute([$key]);
    $val = $st->fetchColumn();
    return $val !== false && $val !== null ? (string)$val : $default;
}

function setSetting(PDO $pdo, string $key, ?string $value): void
{
    $st = $pdo->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $st->execute([$key, $value]);
}

$msg = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'update_payment';

    if ($action === 'save_qr') {
        $qrMode = ($_POST['payment_qr_mode'] ?? 'promptpay') === 'upload' ? 'upload' : 'promptpay';
        $promptpayNumber = preg_replace('/\D+/', '', trim($_POST['promptpay_number'] ?? ''));
        $bankInfo = trim($_POST['payment_bank_info'] ?? '');
        setSetting($pdo, 'payment_qr_mode', $qrMode);
        setSetting($pdo, 'promptpay_number', $promptpayNumber);
        setSetting($pdo, 'payment_bank_info', $bankInfo);

        if (isset($_POST['remove_qr']) && $_POST['remove_qr'] === '1') {
            $oldQr = getSetting($pdo, 'payment_qr_image');
            if ($oldQr !== '' && file_exists(__DIR__ . '/../uploads/qr/' . $oldQr)) {
                @unlink(__DIR__ . '/../uploads/qr/' . $oldQr);
            }
            setSetting($pdo, 'payment_qr_image', '');
            $msg = 'ลบภาพ QR Code ของร้านแล้ว';
        } elseif (isset($_FILES['qr_image']) && $_FILES['qr_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['qr_image']['error'] !== UPLOAD_ERR_OK) {
                $err = 'อัปโหลดรูป QR Code ไม่สำเร็จ';
            } else {
                $ext = strtolower(pathinfo($_FILES['qr_image']['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $err = 'รองรับเฉพาะไฟล์รูปภาพ JPG, JPEG, PNG หรือ WEBP';
                } elseif ($_FILES['qr_image']['size'] > 5 * 1024 * 1024) {
                    $err = 'ขนาดไฟล์ QR Code ต้องไม่เกิน 5MB';
                } else {
                    $qrDir = __DIR__ . '/../uploads/qr/';
                    if (!is_dir($qrDir)) {
                        mkdir($qrDir, 0777, true);
                    }
                    $filename = 'shop_qr_' . time() . '.' . $ext;
                    if (move_uploaded_file($_FILES['qr_image']['tmp_name'], $qrDir . $filename)) {
                        $oldQr = getSetting($pdo, 'payment_qr_image');
                        if ($oldQr !== '' && file_exists($qrDir . $oldQr)) {
                            @unlink($qrDir . $oldQr);
                        }
                        setSetting($pdo, 'payment_qr_image', $filename);
                        $msg = 'อัปเดตภาพ QR Code ของร้านเรียบร้อยแล้ว';
                    } else {
                        $err = 'ไม่สามารถบันทึกไฟล์ QR Code ได้';
                    }
                }
            }
        } else {
            $msg = 'บันทึกข้อมูลบัญชีรับเงินเรียบร้อยแล้ว';
        }
    } else {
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
}

$qrMode = getSetting($pdo, 'payment_qr_mode', 'promptpay');
$promptpayNumber = getSetting($pdo, 'promptpay_number', '0812345678');
$qrImage = getSetting($pdo, 'payment_qr_image');
$bankInfo = getSetting($pdo, 'payment_bank_info');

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
<?php if ($err): ?>
    <div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-rose-800 text-sm"><?= e($err) ?></div>
<?php endif; ?>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 mb-6">
    <h2 class="text-lg font-semibold text-slate-900 mb-4">ตั้งค่า QR Code รับเงินของร้าน</h2>
    <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-6 items-start">
        <input type="hidden" name="action" value="save_qr">
        <div class="flex flex-col items-center justify-center bg-slate-50 border border-slate-200 rounded-xl p-4">
            <?php if ($qrMode === 'upload' && $qrImage !== '' && file_exists(__DIR__ . '/../uploads/qr/' . $qrImage)): ?>
                <img src="../uploads/qr/<?= e($qrImage) ?>" alt="QR Code ร้านค้า" class="w-44 h-44 object-contain rounded-lg bg-white border p-1">
                <span class="mt-2 text-xs font-medium text-slate-600">โหมด: รูป QR ที่อัปโหลดเอง</span>
                <label class="mt-2 inline-flex items-center gap-1.5 text-xs text-rose-600 cursor-pointer">
                    <input type="checkbox" name="remove_qr" value="1"> ลบรูป QR Code นี้
                </label>
            <?php elseif ($promptpayNumber !== ''): ?>
                <img src="https://promptpay.io/<?= e($promptpayNumber) ?>.png" alt="PromptPay QR" class="w-44 h-44 object-contain rounded-lg bg-white border p-1">
                <span class="mt-2 text-xs font-medium text-emerald-700">โหมด: PromptPay (<?= e($promptpayNumber) ?>)</span>
            <?php else: ?>
                <div class="w-44 h-44 flex items-center justify-center text-xs text-slate-400 text-center border border-dashed border-slate-300 rounded-lg bg-white p-3">
                    กรุณาระบุเบอร์พร้อมเพย์หรืออัปโหลด QR Code
                </div>
            <?php endif; ?>
        </div>
        <div class="md:col-span-2 space-y-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-2">เลือกรูปแบบ QR Code ที่แสดงให้ลูกค้า</label>
                <div class="flex flex-wrap gap-4 text-sm">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="payment_qr_mode" value="promptpay" <?= $qrMode === 'promptpay' ? 'checked' : '' ?>>
                        <span>ใช้ PromptPay.io (สร้าง QR ตามยอดเงินอัตโนมัติ)</span>
                    </label>
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="payment_qr_mode" value="upload" <?= $qrMode === 'upload' ? 'checked' : '' ?>>
                        <span>ใช้รูป QR Code ที่อัปโหลดเอง</span>
                    </label>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">เบอร์โทรศัพท์พร้อมเพย์ (สำหรับ https://promptpay.io/[เบอร์โทรศัพท์])</label>
                <input type="text" name="promptpay_number" value="<?= e($promptpayNumber) ?>" placeholder="เช่น 0812345678"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">หรืออัปโหลดรูปภาพ QR Code ของคุณ (JPG, PNG, WEBP)</label>
                <input type="file" name="qr_image" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-sm text-slate-600">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">รายละเอียดบัญชี / ชื่อบัญชีรับเงิน (แสดงให้ลูกค้าเห็น)</label>
                <textarea name="payment_bank_info" rows="2" placeholder="เช่น ธนาคารกสิกรไทย 123-4-56789-0 ชื่อบัญชี บจก. ไอทีช็อป"
                          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"><?= e($bankInfo) ?></textarea>
            </div>
            <button type="submit" class="px-5 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700">
                บันทึกการตั้งค่า QR Code
            </button>
        </div>
    </form>
</div>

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
