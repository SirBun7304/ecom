<?php
require_once 'config/db.php';
require_once 'includes/store_header.php';

if (!isset($_SESSION['user_id'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['ajax'] ?? '') === '1')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'requireAuth' => true,
            'message' => 'กรุณาเข้าสู่ระบบหรือสมัครสมาชิกก่อนเพิ่มสินค้าลงตะกร้า',
        ]);
        exit;
    }
    header('Location: auth/login.php');
    exit;
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$flashError = '';
$flashOk = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $productId = (int)($_POST['product_id'] ?? 0);

    if ($action === 'add' && $productId > 0) {
        $isAjax = (($_POST['ajax'] ?? '') === '1');
        $qty = max(1, (int)($_POST['qty'] ?? 1));
        $stmt = $pdo->prepare('SELECT id, name, stock FROM products WHERE id = ? LIMIT 1');
        $stmt->execute([$productId]);
        $prod = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$prod) {
            $errMsg = 'ไม่พบสินค้าที่ต้องการเพิ่ม';
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => false, 'message' => $errMsg]);
                exit;
            }
            $_SESSION['cart_flash_err'] = $errMsg;
        } elseif ((int)$prod['stock'] <= 0) {
            $errMsg = 'สินค้า "' . $prod['name'] . '" หมดสต็อก';
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => false, 'message' => $errMsg]);
                exit;
            }
            $_SESSION['cart_flash_err'] = $errMsg;
        } else {
            $current = (int)($_SESSION['cart'][$productId] ?? 0);
            $newQty = min((int)$prod['stock'], $current + $qty);
            $_SESSION['cart'][$productId] = $newQty;
            $okMsg = 'เพิ่ม "' . $prod['name'] . '" ลงตะกร้าแล้ว (' . $newQty . ' ชิ้น)';
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'ok' => true,
                    'message' => $okMsg,
                    'productName' => $prod['name'],
                    'qtyAdded' => $qty,
                    'itemQty' => $newQty,
                    'cartCount' => array_sum($_SESSION['cart']),
                ]);
                exit;
            }
            $_SESSION['cart_flash_ok'] = $okMsg;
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

renderStoreHead('ตะกร้าสินค้า', '');
renderStoreNavbar($pdo, '');
?>

<main class="wrap narrow">
    <h1>ตะกร้าสินค้า</h1>
    <?php if ($flashOk): ?><p class="msg" role="status"><?= htmlspecialchars($flashOk) ?></p><?php endif; ?>
    <?php if ($flashError): ?><p class="msg bad" role="alert"><?= htmlspecialchars($flashError) ?></p><?php endif; ?>
    <?php if (!$items): ?>
        <p>ยังไม่มีสินค้าในตะกร้า <a href="index.php">ไปเลือกสินค้า</a></p>
    <?php else: ?>
        <div class="scroll"><table>
            <thead><tr><th>สินค้า</th><th>จำนวน</th><th class="num">รวม</th></tr></thead>
            <tbody>
            <?php foreach ($items as $it): ?>
                <tr>
                    <td><a href="products/detail.php?id=<?= (int)$it['id'] ?>"><?= htmlspecialchars($it['name']) ?></a>
                        <div class="muted">ชิ้นละ ฿<?= number_format($it['price'], 2) ?></div>
                        <form method="POST" style="display:inline">
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="product_id" value="<?= (int)$it['id'] ?>">
                        <button class="btn alt small" type="submit">เอาออก</button>
                    </form>
                    </td>
                    <td class="num">
                        <form method="POST" style="display:inline">
                        <input type="hidden" name="action" value="decrease">
                        <input type="hidden" name="product_id" value="<?= (int)$it['id'] ?>">
                        <button class="btn alt small" type="submit">−</button>
                    </form>
                        <b> <?= (int)$it['qty'] ?> </b>
                        <form method="POST" style="display:inline">
                        <input type="hidden" name="action" value="increase">
                        <input type="hidden" name="product_id" value="<?= (int)$it['id'] ?>">
                        <button class="btn alt small" type="submit">+</button>
                    </form>
                    </td>
                    <td class="num">฿<?= number_format($it['subtotal'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><td colspan="2">ยอดรวม</td><td class="num"><span class="price">฿<?= number_format($total, 2) ?></span></td></tr></tfoot>
        </table></div>
        <div class="actions">
            <a class="btn" href="checkout.php">สั่งซื้อ</a>
            <a href="index.php">เลือกสินค้าต่อ</a>
        </div>
    <?php endif; ?>
</main>
<?php renderStoreFooter(); ?>
