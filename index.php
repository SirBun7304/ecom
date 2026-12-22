<?php
require_once 'config/db.php';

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

$cartCount = 0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $cartCount = array_sum($_SESSION['cart']);
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>ร้านค้าไอทีและโน้ตบุ๊ก</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .shop-header {
            background: #111827;
            color: #fff;
            padding: 14px 24px;
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
        }

        .shop-header a {
            color: #e5e7eb;
            text-decoration: none;
            margin-left: 14px;
            font-size: 14px;
        }

        .shop-header a:hover {
            color: #fff;
        }

        .filters {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .filters input {
            flex: 1;
            min-width: 220px;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 16px;
        }

        .card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 14px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .card img {
            width: 100%;
            height: 155px;
            object-fit: cover;
            border-radius: 8px;
            background: #f1f5f9;
            margin-bottom: 10px;
        }

        .cat-label {
            font-size: 12px;
            color: #6b7280;
        }

        .card h3 {
            margin: 6px 0;
            font-size: 16px;
        }

        .price {
            font-size: 18px;
            font-weight: bold;
            margin: 8px 0;
            color: #111827;
        }

        .stock {
            font-size: 13px;
            color: #4b5563;
            margin-bottom: 10px;
        }

        .card-actions {
            display: flex;
            gap: 8px;
        }

        .card-actions .btn {
            flex: 1;
            text-align: center;
        }
    </style>
</head>

<body>
    <div class="wrapper">
        <header class="shop-header">
            <strong>ECOM IT SHOP</strong>
            <nav>
                <a href="index.php">หน้าหลัก</a>
                <a href="cart.php">ตะกร้าสินค้า (<?= $cartCount ?>)</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="orders.php">ประวัติคำสั่งซื้อ</a>
                    <a href="profile.php"><?= htmlspecialchars($_SESSION['user_name']) ?></a>
                    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                        <a href="admin/index.php">หลังบ้านแอดมิน</a>
                    <?php endif; ?>
                    <a href="auth/logout.php">ออกจากระบบ</a>
                <?php else: ?>
                    <a href="auth/login.php">เข้าสู่ระบบ</a>
                    <a href="auth/register.php">สมัครสมาชิก</a>
                <?php endif; ?>
            </nav>
        </header>

        <form class="filters" method="GET">
            <input type="text" name="q" placeholder="ค้นหาโน้ตบุ๊ก / เมาส์ / อุปกรณ์ไอที..." value="<?= htmlspecialchars($keyword) ?>">
            <select name="category" onchange="this.form.submit()">
                <option value="">ทุกหมวดหมู่</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>" <?= $categoryId === (int)$cat['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button class="btn" type="submit">ค้นหา</button>
        </form>

        <div class="grid">
            <?php if (!$products): ?>
                <p>ไม่พบสินค้าที่ค้นหา</p>
            <?php endif; ?>
            <?php foreach ($products as $p): ?>
                <div class="card">
                    <div>
                        <?php if (!empty($p['image'])): ?>
                            <img src="uploads/products/<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
                        <?php else: ?>
                            <img src="" alt="ไม่มีรูปสินค้า">
                        <?php endif; ?>
                        <div class="cat-label"><?= htmlspecialchars($p['category_name'] ?? 'ทั่วไป') ?></div>
                        <h3><?= htmlspecialchars($p['name']) ?></h3>
                    </div>
                    <div>
                        <div class="price"><?= number_format((float)$p['price'], 2) ?> บาท</div>
                        <div class="stock">คงเหลือ: <?= (int)$p['stock'] ?> ชิ้น</div>
                        <div class="card-actions">
                            <a class="btn btn-muted" href="products/detail.php?id=<?= (int)$p['id'] ?>">รายละเอียด</a>
                            <?php if ((int)$p['stock'] > 0): ?>
                                <form method="POST" action="cart.php" style="flex:1; display:flex;">
                                    <input type="hidden" name="action" value="add">
                                    <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                                    <input type="hidden" name="qty" value="1">
                                    <button class="btn btn-green" style="width:100%;" type="submit">ใส่ตะกร้า</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>

</html>