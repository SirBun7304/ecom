<?php
function renderStoreHead(string $title, string $basePath = ''): void
{
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?> - ComSpec Store</title>
    <link href="https://fonts.googleapis.com/css2?family=Anuphan:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $basePath ?>assets/css/style.css">
</head>
<body>
<?php
}

function renderStoreNavbar(PDO $pdo, string $basePath = '', string $keyword = '', int $categoryId = 0): void
{
    $categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);
    $cartCount = (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) ? array_sum($_SESSION['cart']) : 0;
?>
<div class="utility"><div class="wrap">
    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?><a href="<?= $basePath ?>admin/index.php">หลังบ้าน</a><?php endif; ?>
    <?php if (isset($_SESSION['user_id'])): ?><a href="<?= $basePath ?>auth/logout.php">ออกจากระบบ</a>
    <?php else: ?><a href="<?= $basePath ?>auth/register.php">สมัครสมาชิก</a><?php endif; ?>
</div></div>
<header class="top">
    <div class="wrap">
        <a class="logo" href="<?= $basePath ?>index.php"><b>CS</b>ComSpec</a>
        <form class="search" method="GET" action="<?= $basePath ?>index.php" role="search">
            <select name="category" aria-label="หมวดหมู่">
                <option value="">ทั้งหมด</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= $categoryId === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>" placeholder="ค้นหารุ่นหรือสเปก เช่น RTX 4060" aria-label="ค้นหาสินค้า">
            <button type="submit">ค้นหา</button>
        </form>
        <nav>
            <a href="<?= $basePath ?>cart.php">ตะกร้า <span class="badge" id="nav-cart-count"><?= (int)$cartCount ?></span></a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="<?= $basePath ?>orders.php">คำสั่งซื้อ</a>
                <a href="<?= $basePath ?>profile.php">โปรไฟล์</a>
            <?php else: ?>
                <a href="<?= $basePath ?>auth/login.php">เข้าสู่ระบบ</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<?php
}

function renderStoreFooter(string $basePath = ''): void
{
?>
<footer><div class="wrap">
    <div class="perks"><b>เก็บเงินปลายทาง</b><b>สแกน QR Code</b><b>เช็กสต็อกก่อนสั่ง</b><b>ติดตามคำสั่งซื้อ</b></div>
    <p class="muted">ComSpec Store ร้านคอมพิวเตอร์และอุปกรณ์ไอที</p>
</div></footer>

<dialog id="popup">
    <p id="popupMsg"></p><br>
    <div class="actions">
        <a class="btn" id="popupLink" href="#"></a>
        <form method="dialog"><button class="btn alt">ปิด</button></form>
    </div>
</dialog>
<script>
// เพิ่มลงตะกร้าโดยไม่ต้องโหลดหน้าใหม่
document.querySelectorAll('.add-to-cart-form').forEach(form => {
    form.addEventListener('submit', async e => {
        e.preventDefault();
        const body = new FormData(form);
        body.append('ajax', '1');
        try {
            const data = await (await fetch('<?= $basePath ?>cart.php', { method: 'POST', body })).json();
            const link = document.getElementById('popupLink');
            link.textContent = data.requireAuth ? 'เข้าสู่ระบบ' : 'ไปที่ตะกร้า';
            link.href = '<?= $basePath ?>' + (data.requireAuth ? 'auth/login.php' : 'cart.php');
            document.getElementById('popupMsg').textContent = data.message;
            if (data.ok) document.getElementById('nav-cart-count').textContent = data.cartCount;
            document.getElementById('popup').showModal();
        } catch (err) {
            form.submit();
        }
    });
});
</script>
</body>
</html>
<?php
}
