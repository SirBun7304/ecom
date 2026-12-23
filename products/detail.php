<?php
require_once '../config/db.php';
require_once '../includes/store_header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header('Location: ../index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT p.*, c.name AS category_name
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     WHERE p.id = ? LIMIT 1'
);
$stmt->execute([$id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    header('Location: ../index.php');
    exit;
}

$relatedProducts = [];
if (!empty($product['category_id'])) {
    $relStmt = $pdo->prepare(
        'SELECT id, name, price, stock, image FROM products WHERE category_id = ? AND id != ? ORDER BY id DESC LIMIT 4'
    );
    $relStmt->execute([(int)$product['category_id'], (int)$product['id']]);
    $relatedProducts = $relStmt->fetchAll(PDO::FETCH_ASSOC);
}

renderStoreHead($product['name'], '../');
renderStoreNavbar($pdo, '../');
?>

<main class="wrap">
    <p><a href="../index.php">กลับไปรายการสินค้า</a></p><br>
    <div class="detail">
        <div class="thumb">
            <?php if (!empty($product['image'])): ?>
                <img src="../uploads/products/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
            <?php else: ?>ไม่มีรูป<?php endif; ?>
        </div>
        <div>
            <h1><?= htmlspecialchars($product['name']) ?></h1>
            <p><span class="price">฿<?= number_format((float)$product['price'], 2) ?></span></p><br>
            <?php if ((int)$product['stock'] > 0): ?>
                <p class="ok">พร้อมส่ง <?= (int)$product['stock'] ?> ชิ้น</p><br>
                <form class="add-to-cart-form actions" method="POST" action="../cart.php">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                    <input class="qty" type="number" name="qty" value="1" min="1" max="<?= (int)$product['stock'] ?>" aria-label="จำนวน">
                    <button class="btn" type="submit">ใส่ตะกร้า</button>
                </form>
            <?php else: ?>
                <button class="btn" disabled>สินค้าหมด</button>
            <?php endif; ?>
            <br>
            <table>
                <tr><th>รหัสสินค้า</th><td>#<?= (int)$product['id'] ?></td></tr>
                <tr><th>หมวดหมู่</th><td><?= htmlspecialchars($product['category_name'] ?? 'อุปกรณ์ไอที') ?></td></tr>
                <tr><th>ชำระเงิน</th><td>ปลายทาง หรือ สแกน QR</td></tr>
            </table>
        </div>
    </div>

    <h2>สเปกและรายละเอียด</h2>
    <p class="pre"><?= htmlspecialchars($product['description'] ?: 'ไม่มีรายละเอียดเพิ่มเติม') ?></p><br>

    <?php if ($relatedProducts): ?>
        <h2>ในหมวดเดียวกัน</h2>
        <div class="grid">
            <?php foreach ($relatedProducts as $rp): ?>
                <div class="card">
                    <a class="thumb" href="detail.php?id=<?= (int)$rp['id'] ?>">
                        <?php if (!empty($rp['image'])): ?><img src="../uploads/products/<?= htmlspecialchars($rp['image']) ?>" alt=""><?php else: ?>ไม่มีรูป<?php endif; ?>
                    </a>
                    <h3><a href="detail.php?id=<?= (int)$rp['id'] ?>"><?= htmlspecialchars($rp['name']) ?></a></h3>
                    <div class="buy"><span class="price">฿<?= number_format((float)$rp['price'], 2) ?></span></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<?php renderStoreFooter('../'); ?>
