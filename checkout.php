<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit;
}

if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$uStmt = $pdo->prepare('SELECT name, phone, address FROM users WHERE id = ? LIMIT 1');
$uStmt->execute([$userId]);
$userInfo = $uStmt->fetch(PDO::FETCH_ASSOC);

$ids = array_keys($_SESSION['cart']);
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$pStmt = $pdo->prepare("SELECT id, name, price, stock FROM products WHERE id IN ($placeholders)");
$pStmt->execute($ids);
$rows = $pStmt->fetchAll(PDO::FETCH_ASSOC);

$items = [];
$total = 0.0;
foreach ($rows as $row) {
    $pid = (int)$row['id'];
    $qty = min((int)$_SESSION['cart'][$pid], (int)$row['stock']);
    if ($qty > 0) {
        $subtotal = (float)$row['price'] * $qty;
        $total += $subtotal;
        $items[] = [
            'id' => $pid,
            'name' => $row['name'],
            'price' => (float)$row['price'],
            'qty' => $qty,
            'subtotal' => $subtotal,
        ];
    }
}

if (!$items) {
    header('Location: cart.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shippingAddress = trim($_POST['shipping_address'] ?? '');
    $paymentMethod = $_POST['payment_method'] ?? 'COD';
    if (!in_array($paymentMethod, ['COD', 'QR'], true)) {
        $paymentMethod = 'COD';
    }

    $slipFilename = null;

    if ($shippingAddress === '') {
        $error = 'กรุณากรอกที่อยู่จัดส่ง';
    } elseif ($paymentMethod === 'QR') {
        if (!isset($_FILES['payment_slip']) || $_FILES['payment_slip']['error'] !== UPLOAD_ERR_OK) {
            $error = 'กรุณาแนบสลิปโอนเงินสำหรับการชำระแบบ QR Code';
        } else {
            $ext = strtolower(pathinfo($_FILES['payment_slip']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            if (!in_array($ext, $allowed, true)) {
                $error = 'รองรับเฉพาะไฟล์รูปภาพ JPG, JPEG, PNG หรือ WEBP';
            } elseif ($_FILES['payment_slip']['size'] > 5 * 1024 * 1024) {
                $error = 'ขนาดไฟล์สลิปต้องไม่เกิน 5MB';
            } else {
                $slipDir = __DIR__ . '/uploads/slips/';
                if (!is_dir($slipDir)) {
                    mkdir($slipDir, 0777, true);
                }
                $slipFilename = 'slip_' . $userId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $targetPath = $slipDir . $slipFilename;
                if (!move_uploaded_file($_FILES['payment_slip']['tmp_name'], $targetPath)) {
                    $error = 'อัปโหลดสลิปไม่สำเร็จ กรุณาลองใหม่';
                }
            }
        }
    }

    if ($error === '') {
        try {
            $pdo->beginTransaction();

            $stockCheck = $pdo->prepare('SELECT stock, name FROM products WHERE id = ? FOR UPDATE');
            $stockUpdate = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
            foreach ($items as $it) {
                $stockCheck->execute([$it['id']]);
                $prod = $stockCheck->fetch(PDO::FETCH_ASSOC);
                if (!$prod || (int)$prod['stock'] < $it['qty']) {
                    throw new RuntimeException('สินค้า "' . $it['name'] . '" มีสต็อกไม่เพียงพอ');
                }
                $stockUpdate->execute([$it['qty'], $it['id']]);
            }

            $insOrder = $pdo->prepare(
                'INSERT INTO orders (user_id, total_price, payment_method, payment_slip, payment_status, order_status, shipping_address)
                 VALUES (?, ?, ?, ?, "pending", "pending", ?)'
            );
            $insOrder->execute([$userId, $total, $paymentMethod, $slipFilename, $shippingAddress]);
            $orderId = (int)$pdo->lastInsertId();

            $insItem = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)'
            );
            foreach ($items as $it) {
                $insItem->execute([$orderId, $it['id'], $it['qty'], $it['price']]);
            }

            $pdo->commit();
            $_SESSION['cart'] = [];
            header('Location: orders.php?created=' . $orderId);
            exit;
        } catch (Throwable $e) {
            $pdo->rollBack();
            if ($slipFilename && file_exists(__DIR__ . '/uploads/slips/' . $slipFilename)) {
                @unlink(__DIR__ . '/uploads/slips/' . $slipFilename);
            }
            $error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ยืนยันคำสั่งซื้อ - ร้านค้าไอทีและโน้ตบุ๊ก</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">
<header class="bg-slate-900 text-white shadow">
    <div class="max-w-6xl mx-auto px-4 py-4 flex items-center justify-between">
        <a href="index.php" class="text-lg font-bold tracking-tight">IT &amp; Notebook Shop</a>
        <a href="cart.php" class="text-sm text-slate-300 hover:text-white">← กลับไปตะกร้าสินค้า</a>
    </div>
</header>

<main class="max-w-4xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold text-slate-900 mb-6">ยืนยันคำสั่งซื้อและชำระเงิน</h1>

    <?php if ($error): ?>
        <div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-rose-800 text-sm"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 mb-6">
        <h2 class="text-lg font-semibold text-slate-900 mb-4">สรุปรายการสินค้า</h2>
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-2">สินค้า</th>
                    <th class="px-4 py-2 text-right">จำนวน</th>
                    <th class="px-4 py-2 text-right">ราคา/หน่วย</th>
                    <th class="px-4 py-2 text-right">รวม</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($items as $it): ?>
                    <tr>
                        <td class="px-4 py-2"><?= htmlspecialchars($it['name']) ?></td>
                        <td class="px-4 py-2 text-right"><?= (int)$it['qty'] ?></td>
                        <td class="px-4 py-2 text-right">฿<?= number_format($it['price'], 2) ?></td>
                        <td class="px-4 py-2 text-right font-medium">฿<?= number_format($it['subtotal'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="mt-4 pt-4 border-t border-slate-200 text-right text-lg font-bold">
            ยอดชำระสุทธิ: <span class="text-indigo-600">฿<?= number_format($total, 2) ?></span>
        </div>
    </div>

    <form method="POST" enctype="multipart/form-data" class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-5">
        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-1">ที่อยู่จัดส่ง</label>
            <textarea name="shipping_address" rows="3" required
                      class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"><?= htmlspecialchars($userInfo['address'] ?? '') ?></textarea>
        </div>

        <div>
            <label class="block text-sm font-semibold text-slate-800 mb-2">เลือกวิธีการชำระเงิน</label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="flex items-center gap-3 p-3.5 rounded-lg border border-slate-300 cursor-pointer hover:bg-slate-50">
                    <input type="radio" name="payment_method" value="COD" checked onchange="toggleQR(false)">
                    <div>
                        <div class="font-medium text-sm">เก็บเงินปลายทาง (COD)</div>
                        <div class="text-xs text-slate-500">ชำระเงินเมื่อได้รับสินค้า</div>
                    </div>
                </label>
                <label class="flex items-center gap-3 p-3.5 rounded-lg border border-slate-300 cursor-pointer hover:bg-slate-50">
                    <input type="radio" name="payment_method" value="QR" onchange="toggleQR(true)">
                    <div>
                        <div class="font-medium text-sm">สแกน QR Code (โอนเงิน)</div>
                        <div class="text-xs text-slate-500">โอนเงินและแนบสลิปการโอน</div>
                    </div>
                </label>
            </div>
        </div>

        <div id="qrBox" class="hidden rounded-xl border border-indigo-200 bg-indigo-50/50 p-5 space-y-4">
            <div class="flex flex-col sm:flex-row items-center gap-5">
                <img src="https://promptpay.io/0812345678/<?= number_format($total, 2, '.', '') ?>.png"
                     alt="QR PromptPay" class="w-40 h-40 rounded-lg border bg-white p-1">
                <div class="text-sm space-y-1">
                    <p class="font-semibold text-slate-900">สแกน QR Code พร้อมเพย์เพื่อชำระเงิน</p>
                    <p class="text-slate-600">ยอดที่ต้องชำระ: <span class="font-bold text-indigo-600">฿<?= number_format($total, 2) ?></span></p>
                    <p class="text-xs text-slate-500">หลังโอนเงินเรียบร้อยแล้ว กรุณาอัปโหลดรูปสลิปด้านล่าง</p>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">แนบหลักฐานการโอนเงิน / สลิป</label>
                <input type="file" name="payment_slip" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-sm text-slate-600">
            </div>
        </div>

        <button type="submit" class="w-full py-3 rounded-lg bg-emerald-600 text-white font-semibold hover:bg-emerald-700 transition">
            ยืนยันการสั่งซื้อ
        </button>
    </form>
</main>

<script>
function toggleQR(show) {
    const box = document.getElementById('qrBox');
    if (show) {
        box.classList.remove('hidden');
    } else {
        box.classList.add('hidden');
    }
}
</script>
</body>
</html>
