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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'IBM Plex Sans Thai', system-ui, -apple-system, sans-serif;
            background-color: #F6F7F9;
            color: #0F172A;
        }
        .font-num {
            font-family: 'Space Grotesk', 'IBM Plex Sans Thai', sans-serif;
            font-variant-numeric: tabular-nums;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col">
<?php
}

function renderStoreNavbar(PDO $pdo, string $basePath = '', string $keyword = '', int $categoryId = 0): void
{
    $categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);
    $cartCount = (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) ? array_sum($_SESSION['cart']) : 0;
?>
<header class="sticky top-0 z-40 bg-[#0A0F1A]/95 backdrop-blur border-b border-slate-800 text-white">
    <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between gap-3">
        <a href="<?= $basePath ?>index.php" class="shrink-0 whitespace-nowrap flex items-center gap-2.5 font-bold tracking-tight text-base sm:text-lg">
            <span class="w-8 h-8 rounded-lg bg-[#0D9488] text-white flex items-center justify-center text-sm font-num font-bold">CS</span>
            <span class="hidden sm:inline">ComSpec Store</span>
        </a>

        <form method="GET" action="<?= $basePath ?>index.php" class="flex-1 min-w-0 max-w-xl flex items-center gap-1.5 bg-slate-900 border border-slate-700/80 rounded-lg p-1 focus-within:border-[#0D9488] transition">
            <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>"
                   placeholder="ค้นหาคอมพิวเตอร์, โน้ตบุ๊ก, การ์ดจอ, อุปกรณ์ไอที..."
                   class="min-w-0 flex-1 bg-transparent px-3 py-1.5 text-sm text-white placeholder-slate-400 focus:outline-none">
            <select name="category"
                    class="hidden md:block shrink-0 max-w-[150px] bg-slate-800 text-slate-200 text-xs rounded-md px-2.5 py-1.5 border border-slate-700 focus:outline-none">
                <option value="">ทุกหมวดหมู่</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= ($categoryId === (int)$c['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit"
                    class="shrink-0 whitespace-nowrap px-3.5 py-1.5 rounded-md bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs sm:text-sm font-medium transition">
                ค้นหา
            </button>
        </form>

        <nav class="shrink-0 flex items-center gap-2 sm:gap-3 text-xs sm:text-sm whitespace-nowrap">
            <a href="<?= $basePath ?>cart.php"
               class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-white font-medium transition">
                <span>ตะกร้า</span>
                <span id="nav-cart-count" class="font-num px-1.5 py-0.5 rounded-full bg-[#0D9488] text-xs font-bold"><?= (int)$cartCount ?></span>
            </a>

            <div class="hidden lg:flex items-center gap-3">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="<?= $basePath ?>orders.php" class="text-slate-300 hover:text-white transition">คำสั่งซื้อ</a>
                    <a href="<?= $basePath ?>profile.php" class="text-slate-300 hover:text-white transition">โปรไฟล์</a>
                    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                        <a href="<?= $basePath ?>admin/index.php" class="px-3 py-1.5 rounded-lg bg-slate-800 border border-slate-700 hover:border-[#0D9488] text-white font-medium transition">หลังบ้าน</a>
                    <?php endif; ?>
                    <a href="<?= $basePath ?>auth/logout.php" class="text-rose-300 hover:text-rose-200 transition">ออกจากระบบ</a>
                <?php else: ?>
                    <a href="<?= $basePath ?>auth/login.php" class="text-slate-300 hover:text-white transition">เข้าสู่ระบบ</a>
                    <a href="<?= $basePath ?>auth/register.php" class="px-3 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-medium transition">สมัครสมาชิก</a>
                <?php endif; ?>
            </div>

            <button type="button" onclick="document.getElementById('mobileMenu').classList.toggle('hidden')"
                    class="lg:hidden p-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200" aria-label="เมนู">
                ☰
            </button>
        </nav>
    </div>

    <div id="mobileMenu" class="hidden lg:hidden border-t border-slate-800 bg-[#0A0F1A] px-4 py-3 space-y-2 text-sm">
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="<?= $basePath ?>orders.php" class="block py-1 text-slate-200 hover:text-white">คำสั่งซื้อของฉัน</a>
            <a href="<?= $basePath ?>profile.php" class="block py-1 text-slate-200 hover:text-white">โปรไฟล์</a>
            <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                <a href="<?= $basePath ?>admin/index.php" class="block py-1 text-[#2DD4BF] font-medium">ระบบหลังบ้าน</a>
            <?php endif; ?>
            <a href="<?= $basePath ?>auth/logout.php" class="block py-1 text-rose-400">ออกจากระบบ</a>
        <?php else: ?>
            <a href="<?= $basePath ?>auth/login.php" class="block py-1 text-slate-200 hover:text-white">เข้าสู่ระบบ</a>
            <a href="<?= $basePath ?>auth/register.php" class="block py-1 text-[#2DD4BF] font-medium">สมัครสมาชิก</a>
        <?php endif; ?>
    </div>
</header>
<?php
}

function renderStoreFooter(): void
{
?>
<footer class="mt-auto border-t border-slate-200 bg-white">
    <div class="max-w-7xl mx-auto px-4 py-6 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
        <p class="font-medium text-slate-700">ComSpec Store — ศูนย์รวมคอมพิวเตอร์ โน้ตบุ๊ก และอุปกรณ์ไอที</p>
        <p>รองรับการชำระเงินแบบเก็บเงินปลายทาง (COD) และสแกน QR Code</p>
    </div>
</footer>
</body>
</html>
<?php
}
