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
                $slipFilename = 'slip_' . $userId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $targetPath = __DIR__ . '/uploads/slips/' . $slipFilename;
                if (!move_uploaded_file($_FILES['payment_slip']['tmp_name'], $targetPath)) {
                    $error = 'อัปโหลดสลิปไม่สำเร็จ กรุณาลองใหม่';
                }
            }
        }
    }

    if ($error === '') {
        try {
            $pdo->beginTransaction();

            // ตรวจสต็อกและตัดสต็อกแบบ atomic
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

            $paymentStatus = ($paymentMethod === 'QR') ? 'pending' : 'pending';
            $insOrder = $pdo->prepare(
                'INSERT INTO orders (user_id, total_price, payment_method, payment_slip, payment_status, order_status, shipping_address)
                 VALUES (?, ?, ?, ?, ?, "pending", ?)'
            );
            $insOrder->execute([$userId, $total, $paymentMethod, $slipFilename, $paymentStatus, $shippingAddress]);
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
    <title>ยืนยันคำสั่งซื้อ</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <div class="wrapper">
        <div style="background:#fff; padding:24px; border-radius:10px; border:1px solid #e5e7eb;">
            <a href="cart.php">← กลับไปตะกร้าสินค้า</a>
            <h2>ยืนยันคำสั่งซื้อ</h2>

            <?php if ($error): ?>
                <div class="alert-err"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <table>
                <thead>
                    <tr>
                        <th>สินค้า</th>
                        <th>จำนวน</th>
                        <th>ราคาต่อหน่วย</th>
                        <th>รวม</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td><?= htmlspecialchars($it['name']) ?></td>
                            <td><?= (int)$it['qty'] ?></td>
                            <td><?= number_format($it['price'], 2) ?> บาท</td>
                            <td><?= number_format($it['subtotal'], 2) ?> บาท</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p style="font-size:20px; font-weight:bold;">ยอดรวมสุทธิ: <?= number_format($total, 2) ?> บาท</p>

            <form method="POST" enctype="multipart/form-data">
                <div style="margin-bottom:14px;">
                    <label><strong>ที่อยู่จัดส่ง</strong></label><br>
                    <textarea name="shipping_address" rows="3" style="width:100%; margin-top:6px;" required><?= htmlspecialchars($_POST['shipping_address'] ?? ($userInfo['address'] ?? '')) ?></textarea>
                </div>

                <div style="margin-bottom:14px;">
                    <label><strong>วิธีชำระเงิน</strong></label><br>
                    <label style="margin-right:16px;">
                        <input type="radio" name="payment_method" value="COD" <?= (($_POST['payment_method'] ?? 'COD') === 'COD') ? 'checked' : '' ?> onchange="toggleSlip()"> เก็บเงินปลายทาง (COD)
                    </label>
                    <label>
                        <input type="radio" name="payment_method" value="QR" <?= (($_POST['payment_method'] ?? '') === 'QR') ? 'checked' : '' ?> onchange="toggleSlip()"> โอนเงิน QR Code
                    </label>
                </div>

                <div id="qrBox" style="display:none; background:#f8fafc; border:1px dashed #94a3b8; padding:14px; border-radius:8px; margin-bottom:16px;">
                    <p style="margin-top:0;"><strong>สแกน QR Code สำหรับเดโมโอนเงิน</strong> (วางไฟล์รูป QR ที่ <code>assets/qr-demo.png</code> หรือเปลี่ยนข้อความบัญชีตามร้านจริง)</p>
                    <div style="margin-bottom:10px;">
                        <label>แนบสลิปโอนเงิน (JPG, PNG, WEBP ไม่เกิน 5MB)</label><br>
                        <input type="file" name="payment_slip" accept=".jpg,.jpeg,.png,.webp" style="margin-top:6px;">
                    </div>
                </div>

                <button class="btn btn-green" type="submit">ยืนยันการสั่งซื้อ</button>
            </form>
        </div>
    </div>
    <script>
        function toggleSlip() {
            const qr = document.querySelector('input[name="payment_method"][value="QR"]');
            document.getElementById('qrBox').style.display = qr.checked ? 'block' : 'none';
        }
        toggleSlip();
    </script>
</body>

</html>