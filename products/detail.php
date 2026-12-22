<?php
require_once '../config/db.php';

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
    <title><?= htmlspecialchars($product['name']) ?> - ร้านค้าไอทีและโน้ตบุ๊ก</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">
<header class="bg-slate-900 text-white shadow">
    <div class="max-w-6xl mx-auto px-4 py-4 flex flex-wrap items-center justify-between gap-3">
        <a href="../index.php" class="text-lg font-bold tracking-tight">IT &amp; Notebook Shop</a>
        <nav class="flex flex-wrap items-center gap-4 text-sm">
            <a href="../index.php" class="text-slate-300 hover:text-white">หน้าหลัก</a>
            <a href="../cart.php" class="text-slate-300 hover:text-white">ตะกร้าสินค้า (<?= (int)$cartCount ?>)</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="../orders.php" class="text-slate-300 hover:text-white">คำสั่งซื้อของฉัน</a>
                <a href="../profile.php" class="text-slate-300 hover:text-white">โปรไฟล์</a>
                <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                    <a href="../admin/index.php" class="px-3 py-1 rounded bg-indigo-600 hover:bg-indigo-700 text-white">หลังบ้าน</a>
                <?php endif; ?>
                <a href="../auth/logout.php" class="text-rose-300 hover:text-rose-200">ออกจากระบบ</a>
            <?php else: ?>
                <a href="../auth/login.php" class="text-slate-300 hover:text-white">เข้าสู่ระบบ</a>
                <a href="../auth/register.php" class="px-3 py-1 rounded bg-indigo-600 hover:bg-indigo-700 text-white">สมัครสมาชิก</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="max-w-5xl mx-auto px-4 py-8">
    <a href="../index.php" class="inline-flex items-center text-sm text-indigo-600 hover:text-indigo-800 mb-6">← กลับไปหน้ารายการสินค้า</a>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 md:p-8 grid grid-cols-1 md:grid-cols-2 gap-8">
        <div class="bg-slate-100 rounded-xl overflow-hidden flex items-center justify-center min-h-[300px]">
            <?php if (!empty($product['image'])): ?>
                <img src="../uploads/products/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="w-full h-full max-h-[420px] object-cover">
            <?php else: ?>
                <span class="text-slate-400 text-sm">ไม่มีรูปภาพสินค้า</span>
            <?php endif; ?>
        </div>

        <div class="flex flex-col justify-between space-y-6">
            <div>
                <span class="inline-block px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 text-xs font-medium mb-3">
                    <?= htmlspecialchars($product['category_name'] ?? 'อุปกรณ์ไอที') ?>
                </span>
                <h1 class="text-2xl font-bold text-slate-900"><?= htmlspecialchars($product['name']) ?></h1>
                <p class="text-3xl font-bold text-indigo-600 mt-3">฿<?= number_format((float)$product['price'], 2) ?></p>
                <p class="text-sm mt-2">
                    สถานะสต็อก:
                    <?php if ((int)$product['stock'] > 0): ?>
                        <span class="text-emerald-600 font-semibold">มีสินค้าพร้อมส่ง (<?= (int)$product['stock'] ?> ชิ้น)</span>
                    <?php else: ?>
                        <span class="text-rose-600 font-semibold">สินค้าหมด</span>
                    <?php endif; ?>
                </p>

                <div class="mt-6 border-t border-slate-100 pt-4">
                    <h2 class="text-sm font-semibold text-slate-900 mb-2">รายละเอียดสินค้า</h2>
                    <p class="text-sm text-slate-600 whitespace-pre-line leading-relaxed">
                        <?= htmlspecialchars($product['description'] ?: 'ไม่มีรายละเอียดเพิ่มเติม') ?>
                    </p>
                </div>
            </div>

            <?php if ((int)$product['stock'] > 0): ?>
                <form method="POST" action="../cart.php" class="flex flex-wrap items-center gap-3 pt-4 border-t border-slate-100">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                    <div class="flex items-center gap-2">
                        <label class="text-sm font-medium text-slate-700">จำนวน:</label>
                        <input type="number" name="qty" value="1" min="1" max="<?= (int)$product['stock'] ?>"
                               class="w-20 rounded-lg border border-slate-300 px-3 py-2 text-sm text-center">
                    </div>
                    <button type="submit" class="flex-1 px-6 py-2.5 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 transition">
                        เพิ่มลงตะกร้าสินค้า
                    </button>
                </form>
            <?php else: ?>
                <button disabled class="w-full px-6 py-2.5 rounded-lg bg-slate-200 text-slate-500 text-sm font-semibold cursor-not-allowed">
                    สินค้าหมดชั่วคราว
                </button>
            <?php endif; ?>
        </div>
    </div>
</main>
</body>
</html>
