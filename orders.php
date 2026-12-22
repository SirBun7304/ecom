<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$createdId = isset($_GET['created']) ? (int)$_GET['created'] : 0;

$stmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC');
$stmt->execute([$userId]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>ประวัติคำสั่งซื้อ</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <div class="wrapper">
        <div style="background:#fff; padding:24px; border-radius:10px; border:1px solid #e5e7eb;">
            <a href="index.php">← กลับหน้าหลัก</a>
            <h2>ประวัติคำสั่งซื้อ</h2>

            <?php if ($createdId > 0): ?>
                <div class="alert-ok">สั่งซื้อสำเร็จ! หมายเลขคำสั่งซื้อ #<?= $createdId ?></div>
            <?php endif; ?>

            <?php if (!$orders): ?>
                <p>ยังไม่มีประวัติคำสั่งซื้อ</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>เลขที่</th>
                            <th>ยอดรวม</th>
                            <th>วิธีชำระ</th>
                            <th>สถานะชำระ</th>
                            <th>สถานะออเดอร์</th>
                            <th>สลิป</th>
                            <th>วันที่</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $o): ?>
                            <tr>
                                <td>#<?= (int)$o['id'] ?></td>
                                <td><?= number_format((float)$o['total_price'], 2) ?> บาท</td>
                                <td><?= htmlspecialchars($o['payment_method']) ?></td>
                                <td><?= htmlspecialchars($o['payment_status']) ?></td>
                                <td><?= htmlspecialchars($o['order_status']) ?></td>
                                <td>
                                    <?php if (!empty($o['payment_slip'])): ?>
                                        <a href="uploads/slips/<?= htmlspecialchars($o['payment_slip']) ?>" target="_blank">ดูสลิป</a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($o['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>