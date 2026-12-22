<?php
require_once 'config/db.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$flashError = '';
$flashOk = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $productId = (int)($_POST['product_id'] ?? 0);

    if ($action === 'add' && $productId > 0) {
        $qty = max(1, (int)($_POST['qty'] ?? 1));
        $stmt = $pdo->prepare('SELECT id, name, stock FROM products WHERE id = ? LIMIT 1');
        $stmt->execute([$productId]);
        $prod = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$prod) {
            $flashError = 'ไม่พบสินค้าที่ต้องการเพิ่ม';
        } elseif ((int)$prod['stock'] <= 0) {
            $flashError = 'สินค้า "' . $prod['name'] . '" หมดสต็อก';
        } else {
            $current = (int)($_SESSION['cart'][$productId] ?? 0);
            $newQty = min((int)$prod['stock'], $current + $qty);
            $_SESSION['cart'][$productId] = $newQty;
            $_SESSION['cart_flash_ok'] = 'เพิ่ม "' . $prod['name'] . '" ลงตะกร้าแล้ว (' . $newQty . ' ชิ้น)';
        }
        header('Location: cart.php');
        exit;
    }

    if ($action === 'update' && isset($_POST['qty']) && is_array($_POST['qty'])) {
        foreach ($_POST['qty'] as $pid => $q) {
            $pid = (int)$pid;
            $q = (int)$q;
            if ($q <= 0) {
                unset($_SESSION['cart'][$pid]);
            } else {
                $stmt = $pdo->prepare('SELECT stock FROM products WHERE id = ? LIMIT 1');
                $stmt->execute([$pid]);
                $prod = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($prod && (int)$prod['stock'] > 0) {
                    $_SESSION['cart'][$pid] = min((int)$prod['stock'], $q);
                } else {
                    unset($_SESSION['cart'][$pid]);
                }
            }
        }
        $_SESSION['cart_flash_ok'] = 'อัปเดตจำนวนสินค้าในตะกร้าแล้ว';
        header('Location: cart.php');
        exit;
    }

    if ($action === 'remove' && $productId > 0) {
        unset($_SESSION['cart'][$productId]);
        $_SESSION['cart_flash_ok'] = 'ลบสินค้าออกจากตะกร้าแล้ว';
        header('Location: cart.php');
        exit;
    }
}

if (!empty($_SESSION['cart_flash_ok'])) {
    $flashOk = $_SESSION['cart_flash_ok'];
    unset($_SESSION['cart_flash_ok']);
}

$items = [];
$total = 0.0;
if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT id, name, price, stock, image FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        $pid = (int)$row['id'];
        $qty = min((int)$_SESSION['cart'][$pid], (int)$row['stock']);
        if ($qty <= 0) {
            unset($_SESSION['cart'][$pid]);
            continue;
        }
        $_SESSION['cart'][$pid] = $qty;
        $subtotal = (float)$row['price'] * $qty;
        $total += $subtotal;
        $items[] = [
            'id' => $pid,
            'name' => $row['name'],
            'price' => (float)$row['price'],
            'stock' => (int)$row['stock'],
            'image' => $row['image'],
            'qty' => $qty,
            'subtotal' => $subtotal,
        ];
    }
}
$cartCount = array_sum($_SESSION['cart']);
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>ตะกร้าสินค้า</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <div class="wrapper">
        <header class="topbar">
            <a class="logo" href="index.php">logo</a>
            <a class="nav-tab" href="index.php">หน้าหลัก</a>
            <a class="nav-tab active" href="cart.php">ตะกร้าสินค้า <?php if ($cartCount > 0): ?><span class="badge"><?= $cartCount ?></span><?php endif; ?></a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a class="nav-tab" href="orders.php">ประวัติคำสั่งซื้อ</a>
            <?php endif; ?>
            <div class="spacer"></div>
            <div class="profile-area">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="auth-links">
                        <span><?= htmlspecialchars($_SESSION['user_name']) ?></span>
                        <a href="auth/logout.php">ออก</a>
                    </div>
                    <a class="avatar" href="profile.php">👤</a>
                <?php else: ?>
                    <div class="auth-links"><a href="auth/login.php">เข้าสู่ระบบ</a></div>
                <?php endif; ?>
            </div>
        </header>

        <main class="content-box">
            <h2>ตะกร้าสินค้า</h2>
            <?php if ($flashError): ?><div class="alert-err"><?= htmlspecialchars($flashError) ?></div><?php endif; ?>
            <?php if ($flashOk): ?><div class="alert-ok"><?= htmlspecialchars($flashOk) ?></div><?php endif; ?>

            <?php if (!$items): ?>
                <p>ยังไม่มีสินค้าในตะกร้า <a href="index.php">กลับไปเลือกสินค้า</a></p>
            <?php else: ?>
                <form method="POST">
                    <input type="hidden" name="action" value="update">
                    <table>
                        <thead>
                            <tr>
                                <th>สินค้า</th>
                                <th>ราคา</th>
                                <th>จำนวน</th>
                                <th>รวม</th>
                                <th>จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $it): ?>
                                <tr>
                                    <td><?= htmlspecialchars($it['name']) ?></td>
                                    <td><?= number_format($it['price'], 2) ?> บาท</td>
                                    <td><input type="number" name="qty[<?= $it['id'] ?>]" value="<?= $it['qty'] ?>" min="0" max="<?= $it['stock'] ?>" style="width:76px;"></td>
                                    <td><?= number_format($it['subtotal'], 2) ?> บาท</td>
                                    <td>
                                        <button class="btn btn-red" type="submit" formaction="cart.php" name="action" value="remove" onclick="this.form.product_id.value='<?= $it['id'] ?>'">ลบ</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <input type="hidden" name="product_id" value="0">
                    <div style="margin-top:16px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                        <div>
                            <button class="btn btn-muted" type="submit">อัปเดตจำนวน</button>
                            <a class="btn btn-muted" href="index.php">เลือกซื้อเพิ่ม</a>
                        </div>
                        <div style="font-size:20px; font-weight:bold;">
                            ยอดรวม: <?= number_format($total, 2) ?> บาท
                            <a class="btn btn-green" href="checkout.php" style="margin-left:12px;">ดำเนินการสั่งซื้อ</a>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </main>
    </div>
</body>

</html>