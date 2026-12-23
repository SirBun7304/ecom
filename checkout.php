<?php
require_once 'config/db.php';
require_once 'includes/store_header.php';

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

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS settings (
        setting_key VARCHAR(100) PRIMARY KEY,
        setting_value TEXT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
);
$qrMode = 'promptpay';
$promptpayNumber = '0812345678';
$qrImage = '';
$bankInfo = '';
$stQr = $pdo->prepare("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('payment_qr_mode', 'promptpay_number', 'payment_qr_image', 'payment_bank_info')");
$stQr->execute();
foreach ($stQr->fetchAll(PDO::FETCH_ASSOC) as $sRow) {
    if ($sRow['setting_key'] === 'payment_qr_mode') {
        $qrMode = (string)($sRow['setting_value'] ?? 'promptpay');
    } elseif ($sRow['setting_key'] === 'promptpay_number') {
        $val = preg_replace('/\D+/', '', (string)($sRow['setting_value'] ?? ''));
        if ($val !== '') {
            $promptpayNumber = $val;
        }
    } elseif ($sRow['setting_key'] === 'payment_qr_image') {
        $qrImage = (string)($sRow['setting_value'] ?? '');
    } elseif ($sRow['setting_key'] === 'payment_bank_info') {
        $bankInfo = (string)($sRow['setting_value'] ?? '');
    }
}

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

renderStoreHead('ยืนยันคำสั่งซื้อ', '');
renderStoreNavbar($pdo, '');
?>

<main class="wrap">
    <h1>ยืนยันคำสั่งซื้อ</h1>
    <?php if ($error): ?><p class="msg bad" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <div class="cols">
        <section>
            <h2>รายการสินค้า</h2>
            <table>
                <?php foreach ($items as $it): ?>
                    <tr>
                        <td><?= htmlspecialchars($it['name']) ?><div class="muted"><?= (int)$it['qty'] ?> × ฿<?= number_format($it['price'], 2) ?></div></td>
                        <td class="num">฿<?= number_format($it['subtotal'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
                <tfoot><tr><td>ยอดชำระ</td><td class="num"><span class="price">฿<?= number_format($total, 2) ?></span></td></tr></tfoot>
            </table>
        </section>

        <form method="POST" enctype="multipart/form-data">
            <label>ที่อยู่จัดส่ง
                <textarea name="shipping_address" rows="3" required><?= htmlspecialchars($userInfo['address'] ?? '') ?></textarea>
            </label>
            <h2>วิธีชำระเงิน</h2>
            <label class="pay"><input type="radio" name="payment_method" value="COD" checked onchange="toggleQR(false)"> เก็บเงินปลายทาง</label>
            <label class="pay"><input type="radio" name="payment_method" value="QR" onchange="toggleQR(true)"> สแกน QR แล้วแนบสลิป</label>

            <div id="qrBox" hidden>
                <?php if ($qrMode === 'upload' && $qrImage !== '' && file_exists(__DIR__ . '/uploads/qr/' . $qrImage)): ?>
                    <img src="uploads/qr/<?= htmlspecialchars($qrImage) ?>" alt="QR Code ชำระเงิน">
                <?php else: ?>
                    <img src="https://promptpay.io/<?= htmlspecialchars($promptpayNumber) ?>/<?= number_format($total, 2, '.', '') ?>.png" alt="QR PromptPay">
                    <p>พร้อมเพย์ <?= htmlspecialchars($promptpayNumber) ?></p>
                <?php endif; ?>
                <?php if ($bankInfo !== ''): ?><p class="pre muted"><?= htmlspecialchars($bankInfo) ?></p><?php endif; ?>
                <label>สลิปโอนเงิน <input type="file" name="payment_slip" accept=".jpg,.jpeg,.png,.webp"></label>
            </div>
            <div class="actions">
                <button class="btn" type="submit">ยืนยันการสั่งซื้อ</button>
                <a href="cart.php">กลับไปตะกร้า</a>
            </div>
        </form>
    </div>
</main>

<script>
function toggleQR(show) {
    document.getElementById('qrBox').hidden = !show;
}
</script>
<?php renderStoreFooter(); ?>
