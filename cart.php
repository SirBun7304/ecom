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
            $_SESSION['cart_flash_err'] = 'ไม่พบสินค้าที่ต้องการเพิ่ม';
        } elseif ((int)$prod['stock'] <= 0) {
            $_SESSION['cart_flash_err'] = 'สินค้า "' . $prod['name'] . '" หมดสต็อก';
        } else {
            $current = (int)($_SESSION['cart'][$productId] ?? 0);
            $newQty = min((int)$prod['stock'], $current + $qty);
            $_SESSION['cart'][$productId] = $newQty;
            $_SESSION['cart_flash_ok'] = 'เพิ่ม "' . $prod['name'] . '" ลงตะกร้าแล้ว (' . $newQty . ' ชิ้น)';
        }
        header('Location: cart.php');
        exit;
    }

    if ($action === 'increase' && $productId > 0) {
        $stmt = $pdo->prepare('SELECT stock FROM products WHERE id = ? LIMIT 1');
        $stmt->execute([$productId]);
        $prod = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($prod && (int)$prod['stock'] > 0) {
            $current = (int)($_SESSION['cart'][$productId] ?? 0);
            $_SESSION['cart'][$productId] = min((int)$prod['stock'], $current + 1);
        }
        header('Location: cart.php');
        exit;
    }

    if ($action === 'decrease' && $productId > 0) {
        $current = (int)($_SESSION['cart'][$productId] ?? 0);
        if ($current <= 1) {
            unset($_SESSION['cart'][$productId]);
        } else {
            $_SESSION['cart'][$productId] = $current - 1;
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
if (!empty($_SESSION['cart_flash_err'])) {
    $flashError = $_SESSION['cart_flash_err'];
    unset($_SESSION['cart_flash_err']);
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
        if ($qty > 0) {
            $subtotal = (float)$row['price'] * $qty;
            $total += $subtotal;
            $items[] = [
                'id' => $pid,
                'name' => $row['name'],
                'price' => (float)$row['price'],
                'stock' => (int)$row['stock'],
                'qty' => $qty,
                'subtotal' => $subtotal,
            ];
        } else {
            unset($_SESSION['cart'][$pid]);
        }
    }
}

$cartCount = array_sum($_SESSION['cart']);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตะกร้าสินค้า - ร้านค้าไอทีและโน้ตบุ๊ก</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">
<header class="bg-slate-900 text-white shadow">
    <div class="max-w-6xl mx-auto px-4 py-4 flex flex-wrap items-center justify-between gap-3">
        <a href="index.php" class="text-lg font-bold tracking-tight">IT &amp; Notebook Shop</a>
        <nav class="flex flex-wrap items-center gap-4 text-sm">
            <a href="index.php" class="text-slate-300 hover:text-white">หน้าหลัก</a>
            <a href="cart.php" class="text-white font-semibold">ตะกร้าสินค้า (<?= (int)$cartCount ?>)</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="orders.php" class="text-slate-300 hover:text-white">คำสั่งซื้อของฉัน</a>
                <a href="profile.php" class="text-slate-300 hover:text-white">โปรไฟล์</a>
                <a href="auth/logout.php" class="text-rose-300 hover:text-rose-200">ออกจากระบบ</a>
            <?php else: ?>
                <a href="auth/login.php" class="text-slate-300 hover:text-white">เข้าสู่ระบบ</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="max-w-5xl mx-auto px-4 py-8">
    <a href="index.php" class="inline-flex items-center text-sm text-indigo-600 hover:text-indigo-800 mb-4">← เลือกซื้อสินค้าเพิ่มเติม</a>
    <h1 class="text-2xl font-bold text-slate-900 mb-6">ตะกร้าสินค้า</h1>

    <?php if ($flashOk): ?>
        <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-emerald-800 text-sm"><?= htmlspecialchars($flashOk) ?></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-rose-800 text-sm"><?= htmlspecialchars($flashError) ?></div>
    <?php endif; ?>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <?php if (!$items): ?>
            <div class="p-8 text-center text-slate-500 text-sm">
                ยังไม่มีสินค้าในตะกร้า <a href="index.php" class="text-indigo-600 font-medium hover:underline">ไปเลือกซื้อสินค้า</a>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3">สินค้า</th>
                            <th class="px-4 py-3 text-right">ราคา/หน่วย</th>
                            <th class="px-4 py-3 text-center">จำนวน</th>
                            <th class="px-4 py-3 text-right">รวม</th>
                            <th class="px-4 py-3 text-right">ลบ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($items as $it): ?>
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-900">
                                    <a href="products/detail.php?id=<?= (int)$it['id'] ?>" class="hover:text-indigo-600"><?= htmlspecialchars($it['name']) ?></a>
                                </td>
                                <td class="px-4 py-3 text-right">฿<?= number_format($it['price'], 2) ?></td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-center gap-2">
                                        <form method="POST" class="inline">
                                            <input type="hidden" name="action" value="decrease">
                                            <input type="hidden" name="product_id" value="<?= (int)$it['id'] ?>">
                                            <button type="submit" class="w-7 h-7 rounded bg-slate-200 hover:bg-slate-300 font-bold">-</button>
                                        </form>
                                        <span class="w-8 text-center font-medium"><?= (int)$it['qty'] ?></span>
                                        <form method="POST" class="inline">
                                            <input type="hidden" name="action" value="increase">
                                            <input type="hidden" name="product_id" value="<?= (int)$it['id'] ?>">
                                            <button type="submit" class="w-7 h-7 rounded bg-slate-200 hover:bg-slate-300 font-bold">+</button>
                                        </form>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold">฿<?= number_format($it['subtotal'], 2) ?></td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="product_id" value="<?= (int)$it['id'] ?>">
                                        <button type="submit" class="px-2.5 py-1 rounded bg-rose-100 text-rose-700 hover:bg-rose-200 text-xs font-medium">ลบ</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="p-6 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="text-lg font-bold text-slate-900">ยอดรวมทั้งหมด: <span class="text-indigo-600">฿<?= number_format($total, 2) ?></span></div>
                <a href="checkout.php" class="px-6 py-2.5 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 text-center">
                    ดำเนินการสั่งซื้อและชำระเงิน →
                </a>
            </div>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
