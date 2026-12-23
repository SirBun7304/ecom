<?php
require_once 'config/db.php';
require_once 'includes/store_header.php';

$categoryId = isset($_GET['category']) && $_GET['category'] !== '' ? (int)$_GET['category'] : 0;
$keyword = trim($_GET['q'] ?? '');

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);

$sql = 'SELECT p.id, p.name, p.description, p.price, p.stock, p.image, c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE 1=1';
$params = [];

if ($categoryId > 0) {
    $sql .= ' AND p.category_id = ?';
    $params[] = $categoryId;
}
if ($keyword !== '') {
    $sql .= ' AND (p.name LIKE ? OR p.description LIKE ?)';
    $params[] = '%' . $keyword . '%';
    $params[] = '%' . $keyword . '%';
}
$sql .= ' ORDER BY p.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

renderStoreHead('ศูนย์รวมคอมพิวเตอร์และอุปกรณ์ไอที', '');
renderStoreNavbar($pdo, '', $keyword, $categoryId);
$q = $keyword !== '' ? '&q=' . urlencode($keyword) : '';
?>

<main class="wrap shop">
    <nav class="cats" aria-label="หมวดหมู่">
        <h2>หมวดหมู่สินค้า</h2>
        <a href="index.php<?= $keyword !== '' ? '?q=' . urlencode($keyword) : '' ?>" <?= $categoryId === 0 ? 'aria-current="page"' : '' ?>>สินค้าทั้งหมด</a>
        <?php foreach ($categories as $c): ?>
            <a href="index.php?category=<?= (int)$c['id'] . $q ?>" <?= $categoryId === (int)$c['id'] ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($c['name']) ?></a>
        <?php endforeach; ?>
    </nav>

    <section>
        <?php if ($categoryId === 0 && $keyword === ''): ?>
            <div class="banner"><h2>จัดสเปกคอมในแบบของคุณ</h2><p>คอมพิวเตอร์ โน้ตบุ๊ก และอุปกรณ์ไอที</p></div>
        <?php endif; ?>
        <h1><?= $keyword !== '' ? 'ผลค้นหา "' . htmlspecialchars($keyword) . '"' : 'คอมพิวเตอร์และอุปกรณ์ไอที' ?></h1>
        <p class="muted">พบ <?= count($products) ?> รายการ
            <?php if ($categoryId > 0 || $keyword !== ''): ?> <a href="index.php">ล้างตัวกรอง</a><?php endif; ?></p>

        <?php if (!$products): ?>
            <p>ไม่พบสินค้า ลองค้นด้วยคำที่สั้นลง หรือเลือกหมวดอื่น</p>
        <?php endif; ?>
        <div class="grid">
            <?php foreach ($products as $p): $url = 'products/detail.php?id=' . (int)$p['id']; ?>
                <article class="card">
                    <span class="muted"><?= htmlspecialchars($p['category_name'] ?? 'ทั่วไป') ?></span>
                    <a class="thumb" href="<?= $url ?>">
                        <?php if (!empty($p['image'])): ?>
                            <img src="uploads/products/<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
                        <?php else: ?>ไม่มีรูป<?php endif; ?>
                    </a>
                    <h3><a href="<?= $url ?>"><?= htmlspecialchars($p['name']) ?></a></h3>
                    <p class="specs"><?= htmlspecialchars(implode(' | ', array_filter(array_map('trim', explode("\n", (string)$p['description']))))) ?></p>
                    <div class="buy">
                        <span class="price">฿<?= number_format((float)$p['price'], fmod((float)$p['price'], 1) ? 2 : 0) ?></span>
                        <?php if ((int)$p['stock'] > 0): ?>
                            <span class="muted ok">เหลือ <?= (int)$p['stock'] ?> ชิ้น</span>
                        <?php else: ?>
                            <span class="muted bad">สินค้าหมด</span>
                        <?php endif; ?>
                    </div>
                    <?php if ((int)$p['stock'] > 0): ?>
                        <form class="add-to-cart-form" method="POST" action="cart.php">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                            <input type="hidden" name="qty" value="1">
                            <button class="btn block" type="submit">ใส่ตะกร้า</button>
                        </form>
                    <?php else: ?>
                        <button class="btn block" disabled>สินค้าหมด</button>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</main>
<?php renderStoreFooter(); ?>
