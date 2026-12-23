<?php
require_once 'config/db.php';
require_once 'includes/store_header.php';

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
        'pending' => ['รอดำเนินการ', ''],
        'confirmed' => ['ยืนยันแล้ว', ''],
        'shipped' => ['จัดส่งแล้ว', 'ok'],
        'cancelled' => ['ยกเลิก', 'bad'],
        default => [$status, ''],
    };
}

function userPaymentBadge(string $status): array
{
    return match ($status) {
        'pending' => ['รอตรวจสอบ', ''],
        'paid' => ['ชำระแล้ว', 'ok'],
        'rejected' => ['ไม่ผ่าน/กรุณาแนบใหม่', 'bad'],
        default => [$status, ''],
    };
}

renderStoreHead('ประวัติคำสั่งซื้อ', '');
renderStoreNavbar($pdo, '');
?>

<main class="wrap">
    <h1>คำสั่งซื้อของฉัน</h1>
    <?php if ($createdId > 0): ?><p class="msg" role="status">สั่งซื้อแล้ว หมายเลข #<?= $createdId ?></p><?php endif; ?>
    <?php if ($msg): ?><p class="msg" role="status"><?= htmlspecialchars($msg) ?></p><?php endif; ?>
    <?php if ($err): ?><p class="msg bad" role="alert"><?= htmlspecialchars($err) ?></p><?php endif; ?>

    <?php if ($viewOrder): ?>
        <h2>คำสั่งซื้อ #<?= (int)$viewOrder['id'] ?> <a class="muted" href="orders.php">ปิด</a></h2>
        <p>ส่งที่: <?= nl2br(htmlspecialchars($viewOrder['shipping_address'])) ?></p><br>
        <div class="scroll"><table>
            <thead><tr><th>สินค้า</th><th class="num">ราคา</th><th class="num">จำนวน</th><th class="num">รวม</th></tr></thead>
            <?php foreach ($viewItems as $it): ?>
                <tr>
                    <td><?= htmlspecialchars($it['product_name'] ?? 'สินค้าถูกลบ') ?></td>
                    <td class="num">฿<?= number_format((float)$it['price'], 2) ?></td>
                    <td class="num"><?= (int)$it['quantity'] ?></td>
                    <td class="num">฿<?= number_format((float)$it['price'] * (int)$it['quantity'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
        </table></div>
    <?php endif; ?>

    <?php if (!$orders): ?>
        <p>ยังไม่มีคำสั่งซื้อ <a href="index.php">ไปเลือกสินค้า</a></p>
    <?php else: ?>
        <div class="scroll"><table>
            <thead><tr><th>เลขที่ / วันที่</th><th class="num">ยอดรวม</th><th>การชำระเงิน</th><th>สถานะ</th><th>สลิป</th></tr></thead>
            <?php foreach ($orders as $o): ?>
                <?php [$pText, $pCls] = userPaymentBadge($o['payment_status']); ?>
                <?php [$oText, $oCls] = userOrderBadge($o['order_status']); ?>
                <tr>
                    <td><a href="orders.php?view=<?= (int)$o['id'] ?>">#<?= (int)$o['id'] ?></a><div class="muted"><?= htmlspecialchars($o['created_at']) ?></div></td>
                    <td class="num">฿<?= number_format((float)$o['total_price'], 2) ?></td>
                    <td><?= htmlspecialchars($o['payment_method']) ?><div class="<?= $pCls ?>"><?= htmlspecialchars($pText) ?></div></td>
                    <td class="<?= $oCls ?>"><?= htmlspecialchars($oText) ?></td>
                    <td>
                        <?php if (!empty($o['payment_slip'])): ?>
                            <a href="uploads/slips/<?= htmlspecialchars($o['payment_slip']) ?>" target="_blank">ดูสลิป</a>
                        <?php endif; ?>
                        <?php if ($o['payment_method'] === 'QR' && $o['payment_status'] !== 'paid' && $o['order_status'] !== 'cancelled'): ?>
                            <form method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="action" value="upload_slip">
                                <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                                <input type="file" name="payment_slip" accept=".jpg,.jpeg,.png,.webp" required aria-label="ไฟล์สลิป">
                                <button class="btn small" type="submit">อัปโหลด</button>
                            </form>
                        <?php elseif (empty($o['payment_slip'])): ?>-<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table></div>
    <?php endif; ?>
</main>
<?php renderStoreFooter(); ?>
