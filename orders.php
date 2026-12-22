<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$createdId = isset($_GET['created']) ? (int)$_GET['created'] : 0;
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload_slip') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $check = $pdo->prepare('SELECT id, payment_method, payment_status, payment_slip FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
    $check->execute([$orderId, $userId]);
    $ord = $check->fetch(PDO::FETCH_ASSOC);

    if (!$ord || $ord['payment_method'] !== 'QR' || $ord['payment_status'] === 'paid') {
        $err = 'ไม่สามารถอัปโหลดสลิปสำหรับคำสั่งซื้อนี้ได้';
    } elseif (!isset($_FILES['payment_slip']) || $_FILES['payment_slip']['error'] !== UPLOAD_ERR_OK) {
        $err = 'กรุณาเลือกไฟล์รูปภาพสลิป';
    } else {
        $ext = strtolower(pathinfo($_FILES['payment_slip']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $err = 'รองรับเฉพาะไฟล์ JPG, JPEG, PNG หรือ WEBP';
        } elseif ($_FILES['payment_slip']['size'] > 5 * 1024 * 1024) {
            $err = 'ขนาดไฟล์สลิปต้องไม่เกิน 5MB';
        } else {
            $slipDir = __DIR__ . '/uploads/slips/';
            if (!is_dir($slipDir)) {
                mkdir($slipDir, 0777, true);
            }
            $slipFilename = 'slip_' . $userId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($_FILES['payment_slip']['tmp_name'], $slipDir . $slipFilename)) {
                if (!empty($ord['payment_slip']) && file_exists($slipDir . $ord['payment_slip'])) {
                    @unlink($slipDir . $ord['payment_slip']);
                }
                $upd = $pdo->prepare("UPDATE orders SET payment_slip = ?, payment_status = 'pending' WHERE id = ? AND user_id = ?");
                $upd->execute([$slipFilename, $orderId, $userId]);
                $msg = 'อัปโหลดสลิปสำหรับคำสั่งซื้อ #' . $orderId . ' เรียบร้อยแล้ว';
            } else {
                $err = 'อัปโหลดไฟล์ไม่สำเร็จ';
            }
        }
    }
}

$stmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC');
$stmt->execute([$userId]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

$viewOrder = null;
$viewItems = [];
if (isset($_GET['view'])) {
    $viewId = (int)$_GET['view'];
    $st = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
    $st->execute([$viewId, $userId]);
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

function userOrderBadge(string $status): array
{
    return match ($status) {
        'pending' => ['รอดำเนินการ', 'bg-amber-100 text-amber-800'],
        'confirmed' => ['ยืนยันแล้ว', 'bg-blue-100 text-blue-800'],
        'shipped' => ['จัดส่งแล้ว', 'bg-emerald-100 text-emerald-800'],
        'cancelled' => ['ยกเลิก', 'bg-rose-100 text-rose-800'],
        default => [$status, 'bg-slate-100 text-slate-800'],
    };
}

function userPaymentBadge(string $status): array
{
    return match ($status) {
        'pending' => ['รอตรวจสอบ', 'bg-amber-100 text-amber-800'],
        'paid' => ['ชำระแล้ว', 'bg-emerald-100 text-emerald-800'],
        'rejected' => ['ไม่ผ่าน/กรุณาแนบใหม่', 'bg-rose-100 text-rose-800'],
        default => [$status, 'bg-slate-100 text-slate-800'],
    };
}

$cartCount = !empty($_SESSION['cart']) && is_array($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ประวัติคำสั่งซื้อ - ร้านค้าไอทีและโน้ตบุ๊ก</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">
<header class="bg-slate-900 text-white shadow">
    <div class="max-w-6xl mx-auto px-4 py-4 flex flex-wrap items-center justify-between gap-3">
        <a href="index.php" class="text-lg font-bold tracking-tight">IT &amp; Notebook Shop</a>
        <nav class="flex flex-wrap items-center gap-4 text-sm">
            <a href="index.php" class="text-slate-300 hover:text-white">หน้าหลัก</a>
            <a href="cart.php" class="text-slate-300 hover:text-white">ตะกร้าสินค้า (<?= (int)$cartCount ?>)</a>
            <a href="orders.php" class="text-white font-semibold">คำสั่งซื้อของฉัน</a>
            <a href="profile.php" class="text-slate-300 hover:text-white">โปรไฟล์</a>
            <a href="auth/logout.php" class="text-rose-300 hover:text-rose-200">ออกจากระบบ</a>
        </nav>
    </div>
</header>

<main class="max-w-6xl mx-auto px-4 py-8">
    <a href="index.php" class="inline-flex items-center text-sm text-indigo-600 hover:text-indigo-800 mb-4">← กลับหน้าหลัก</a>
    <h1 class="text-2xl font-bold text-slate-900 mb-6">รายการคำสั่งซื้อและสถานะการชำระเงิน</h1>

    <?php if ($createdId > 0): ?>
        <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-emerald-800 text-sm">
            สั่งซื้อสำเร็จ! หมายเลขคำสั่งซื้อ #<?= $createdId ?>
        </div>
    <?php endif; ?>
    <?php if ($msg): ?>
        <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-emerald-800 text-sm"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>
    <?php if ($err): ?>
        <div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-rose-800 text-sm"><?= htmlspecialchars($err) ?></div>
    <?php endif; ?>

    <?php if ($viewOrder): ?>
        <div class="mb-6 bg-white rounded-xl border border-indigo-200 shadow-sm p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-bold text-slate-900">รายละเอียดคำสั่งซื้อ #<?= (int)$viewOrder['id'] ?></h2>
                <a href="orders.php" class="text-sm text-slate-500 hover:text-slate-800">ปิด ✕</a>
            </div>
            <p class="text-sm text-slate-600 mb-4"><span class="font-semibold text-slate-800">ที่อยู่จัดส่ง:</span> <?= nl2br(htmlspecialchars($viewOrder['shipping_address'])) ?></p>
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
                            <td class="px-4 py-2"><?= htmlspecialchars($it['product_name'] ?? 'สินค้าถูกลบ') ?></td>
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
        <?php if (!$orders): ?>
            <div class="p-8 text-center text-slate-500 text-sm">ยังไม่มีประวัติคำสั่งซื้อ</div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3">เลขที่</th>
                            <th class="px-4 py-3">ยอดรวม</th>
                            <th class="px-4 py-3">วิธีชำระ</th>
                            <th class="px-4 py-3">สถานะชำระเงิน</th>
                            <th class="px-4 py-3">สถานะคำสั่งซื้อ</th>
                            <th class="px-4 py-3">หลักฐาน/สลิป</th>
                            <th class="px-4 py-3">วันที่</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($orders as $o): ?>
                            <?php [$pText, $pCls] = userPaymentBadge($o['payment_status']); ?>
                            <?php [$oText, $oCls] = userOrderBadge($o['order_status']); ?>
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-medium">
                                    <a href="orders.php?view=<?= (int)$o['id'] ?>" class="text-indigo-600 hover:underline">#<?= (int)$o['id'] ?></a>
                                </td>
                                <td class="px-4 py-3 font-semibold">฿<?= number_format((float)$o['total_price'], 2) ?></td>
                                <td class="px-4 py-3"><?= htmlspecialchars($o['payment_method']) ?></td>
                                <td class="px-4 py-3"><span class="px-2.5 py-0.5 rounded-full text-xs font-medium <?= $pCls ?>"><?= htmlspecialchars($pText) ?></span></td>
                                <td class="px-4 py-3"><span class="px-2.5 py-0.5 rounded-full text-xs font-medium <?= $oCls ?>"><?= htmlspecialchars($oText) ?></span></td>
                                <td class="px-4 py-3">
                                    <?php if (!empty($o['payment_slip'])): ?>
                                        <a href="uploads/slips/<?= htmlspecialchars($o['payment_slip']) ?>" target="_blank" class="text-indigo-600 hover:underline block mb-1">ดูสลิป ↗</a>
                                    <?php endif; ?>
                                    <?php if ($o['payment_method'] === 'QR' && $o['payment_status'] !== 'paid' && $o['order_status'] !== 'cancelled'): ?>
                                        <form method="POST" enctype="multipart/form-data" class="flex items-center gap-1 mt-1">
                                            <input type="hidden" name="action" value="upload_slip">
                                            <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                                            <input type="file" name="payment_slip" accept=".jpg,.jpeg,.png,.webp" required class="text-xs w-40">
                                            <button type="submit" class="px-2 py-1 rounded bg-indigo-600 text-white text-xs">อัปโหลด</button>
                                        </form>
                                    <?php elseif (empty($o['payment_slip'])): ?>
                                        <span class="text-slate-400">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-slate-500"><?= htmlspecialchars($o['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
