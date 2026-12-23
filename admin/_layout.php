<?php
function renderAdminHeader(string $pageTitle, string $activeMenu): void
{
    $menus = [
        'dashboard' => ['href' => 'index.php', 'label' => 'แดชบอร์ด'],
        'products' => ['href' => 'products.php', 'label' => 'จัดการสินค้า'],
        'categories' => ['href' => 'categories.php', 'label' => 'ประเภทสินค้า'],
        'orders' => ['href' => 'orders.php', 'label' => 'คำสั่งซื้อ'],
        'payments' => ['href' => 'payments.php', 'label' => 'การชำระเงิน'],
        'users' => ['href' => 'users.php', 'label' => 'จัดการสมาชิก'],
        'reports' => ['href' => 'reports.php', 'label' => 'รายงานยอดขาย'],
    ];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - ระบบหลังบ้าน</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen">
<div class="flex min-h-screen flex-col md:flex-row">
    <aside class="w-full md:w-64 bg-slate-900 text-slate-100 flex-shrink-0 flex flex-col">
        <div class="p-5 border-b border-slate-800">
            <a href="index.php" class="text-lg font-bold tracking-tight text-white block">IT &amp; Notebook Admin</a>
            <p class="text-xs text-slate-400 mt-1">ผู้ดูแล: <?= e($_SESSION['user_name'] ?? 'Admin') ?></p>
        </div>
        <nav class="p-3 space-y-1 flex-1">
            <?php foreach ($menus as $key => $item): ?>
                <?php $isActive = ($activeMenu === $key); ?>
                <a href="<?= e($item['href']) ?>"
                   class="block px-3.5 py-2.5 rounded-lg text-sm font-medium transition <?= $isActive ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                    <?= e($item['label']) ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="p-3 border-t border-slate-800 space-y-1">
            <a href="../auth/logout.php" class="block px-3.5 py-2 rounded-lg text-sm text-rose-300 hover:bg-rose-950/60 hover:text-rose-200">
                ออกจากระบบ
            </a>
        </div>
    </aside>
    <main class="flex-1 p-5 md:p-8 overflow-x-hidden">
        <div class="max-w-7xl mx-auto">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
                <h1 class="text-2xl font-bold text-slate-900"><?= e($pageTitle) ?></h1>
                <?php if ($activeMenu !== 'dashboard'): ?>
                    <a href="index.php" class="px-3.5 py-1.5 rounded-lg bg-white border border-slate-300 text-slate-700 text-sm font-medium hover:bg-slate-50 transition">
                        ← กลับแดชบอร์ด
                    </a>
                <?php endif; ?>
            </div>
<?php
}

function renderAdminFooter(): void
{
?>
        </div>
    </main>
</div>
</body>
</html>
<?php
}
