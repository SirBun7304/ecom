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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ร้านค้าไอทีและโน้ตบุ๊ก</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">
<header class="bg-slate-900 text-white shadow">
    <div class="max-w-6xl mx-auto px-4 py-4 flex flex-wrap items-center justify-between gap-3">
        <a href="index.php" class="text-lg font-bold tracking-tight">IT &amp; Notebook Shop</a>
        <nav class="flex flex-wrap items-center gap-4 text-sm">
            <a href="index.php" class="text-white font-semibold">หน้าหลัก</a>
            <a href="cart.php" class="text-slate-300 hover:text-white">ตะกร้าสินค้า (<?= (int)$cartCount ?>)</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="orders.php" class="text-slate-300 hover:text-white">คำสั่งซื้อของฉัน</a>
                <a href="profile.php" class="text-slate-300 hover:text-white">โปรไฟล์</a>
                <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                    <a href="admin/index.php" class="px-3 py-1 rounded bg-indigo-600 hover:bg-indigo-700 text-white">หลังบ้าน</a>
                <?php endif; ?>
                <a href="auth/logout.php" class="text-rose-300 hover:text-rose-200">ออกจากระบบ</a>
            <?php else: ?>
                <a href="auth/login.php" class="text-slate-300 hover:text-white">เข้าสู่ระบบ</a>
                <a href="auth/register.php" class="px-3 py-1 rounded bg-indigo-600 hover:bg-indigo-700 text-white">สมัครสมาชิก</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="max-w-6xl mx-auto px-4 py-8">
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4 mb-6">
        <form method="GET" class="flex flex-wrap gap-3">
            <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>" placeholder="ค้นหาโน้ตบุ๊ก, เมาส์, คีย์บอร์ด, อุปกรณ์ไอที..."
                   class="flex-1 min-w-[220px] rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <select name="category" class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="">ทุกหมวดหมู่</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= ($categoryId === (int)$c['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="px-5 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700">ค้นหา</button>
            <?php if ($categoryId > 0 || $keyword !== ''): ?>
                <a href="index.php" class="px-4 py-2 rounded-lg bg-slate-200 text-slate-700 text-sm font-medium hover:bg-slate-300">ล้างค่า</a>
            <?php endif; ?>
        </form>
        <div class="flex flex-wrap gap-2 mt-3 pt-3 border-t border-slate-100">
            <a href="index.php" class="px-3 py-1 rounded-full text-xs font-medium <?= $categoryId === 0 ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' ?>">ทั้งหมด</a>
            <?php foreach ($categories as $c): ?>
                <a href="index.php?category=<?= (int)$c['id'] ?>"
                   class="px-3 py-1 rounded-full text-xs font-medium <?= $categoryId === (int)$c['id'] ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' ?>">
                    <?= htmlspecialchars($c['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (!$products): ?>
        <div class="bg-white rounded-xl border border-slate-200 p-10 text-center text-slate-500">
            ไม่พบสินค้าที่ตรงกับเงื่อนไขการค้นหา
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
            <?php foreach ($products as $p): ?>
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden flex flex-col justify-between hover:shadow-md transition">
                    <div>
                        <a href="products/detail.php?id=<?= (int)$p['id'] ?>" class="block bg-slate-100 h-44 overflow-hidden">
                            <?php if (!empty($p['image'])): ?>
                                <img src="uploads/products/<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center text-slate-400 text-xs">ไม่มีรูปภาพ</div>
                            <?php endif; ?>
                        </a>
                        <div class="p-4">
                            <span class="text-xs font-medium text-indigo-600"><?= htmlspecialchars($p['category_name'] ?? 'ทั่วไป') ?></span>
                            <h3 class="font-semibold text-slate-900 mt-1 line-clamp-2">
                                <a href="products/detail.php?id=<?= (int)$p['id'] ?>" class="hover:text-indigo-600"><?= htmlspecialchars($p['name']) ?></a>
                            </h3>
                            <p class="text-lg font-bold text-slate-900 mt-2">฿<?= number_format((float)$p['price'], 2) ?></p>
                            <p class="text-xs mt-1 <?= (int)$p['stock'] > 0 ? 'text-emerald-600' : 'text-rose-600' ?>">
                                <?= (int)$p['stock'] > 0 ? 'คงเหลือ ' . (int)$p['stock'] . ' ชิ้น' : 'สินค้าหมด' ?>
                            </p>
                        </div>
                    </div>
                    <div class="p-4 pt-0 flex gap-2">
                        <a href="products/detail.php?id=<?= (int)$p['id'] ?>" class="flex-1 text-center px-3 py-2 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold hover:bg-slate-200">
                            รายละเอียด
                        </a>
                        <?php if ((int)$p['stock'] > 0): ?>
                            <form method="POST" action="cart.php" class="flex-1">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                                <input type="hidden" name="qty" value="1">
                                <button type="submit" class="w-full px-3 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700">
                                    + ใส่ตะกร้า
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
