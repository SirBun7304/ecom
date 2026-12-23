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
?>

<?php if ($categoryId === 0 && $keyword === ''): ?>
<section class="bg-[#0A0F1A] text-white border-b border-slate-800">
    <div class="max-w-7xl mx-auto px-4 py-10 md:py-12 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
        <div class="lg:col-span-8 space-y-4">
            <h1 class="text-2xl sm:text-4xl font-bold tracking-tight leading-tight max-w-2xl">
                คอมพิวเตอร์ประกอบ โน้ตบุ๊ก และอุปกรณ์ไอทีคัดสเปกพร้อมส่ง
            </h1>
            <p class="text-slate-300 text-sm sm:text-base max-w-xl leading-relaxed">
                เลือกซื้อพีซีเกมมิ่ง เวิร์กสเตชัน โน้ตบุ๊ก การ์ดจอ ซีพียู จอภาพ และอุปกรณ์ต่อพ่วง พร้อมตรวจสอบสต็อกและสถานะคำสั่งซื้อได้ทันที
            </p>
            <div class="pt-2 flex flex-wrap gap-2.5">
                <a href="#catalog" class="px-5 py-2.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-sm font-semibold transition">
                    เลือกดูสินค้าทั้งหมด
                </a>
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <a href="auth/register.php" class="px-5 py-2.5 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-100 text-sm font-semibold transition">
                        สมัครสมาชิกเพื่อสั่งซื้อ
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <div class="lg:col-span-4 grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-1 gap-3">
            <div class="rounded-xl bg-slate-900/90 border border-slate-800 p-4">
                <p class="text-sm font-semibold text-white">สเปกชัดเจน ตรวจสต็อกจริง</p>
                <p class="text-xs text-slate-400 mt-1">แสดงจำนวนคงเหลือและรายละเอียดอุปกรณ์ครบถ้วน</p>
            </div>
            <div class="rounded-xl bg-slate-900/90 border border-slate-800 p-4">
                <p class="text-sm font-semibold text-white">ชำระเงินยืดหยุ่น</p>
                <p class="text-xs text-slate-400 mt-1">รองรับเก็บเงินปลายทาง (COD) และสแกน QR Code</p>
            </div>
            <div class="rounded-xl bg-slate-900/90 border border-slate-800 p-4">
                <p class="text-sm font-semibold text-white">ติดตามสถานะคำสั่งซื้อ</p>
                <p class="text-xs text-slate-400 mt-1">เช็กการตรวจสลิปและการจัดส่งได้จากบัญชีของคุณ</p>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<main id="catalog" class="max-w-7xl mx-auto px-4 py-8 w-full">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6 pb-4 border-b border-slate-200">
        <div class="flex flex-wrap items-center gap-2">
            <a href="index.php"
               class="px-3.5 py-1.5 rounded-lg text-xs font-medium transition <?= $categoryId === 0 ? 'bg-[#0A0F1A] text-white' : 'bg-white text-slate-700 border border-slate-200 hover:border-slate-400' ?>">
                ทั้งหมด (<?= count($products) ?>)
            </a>
            <?php foreach ($categories as $c): ?>
                <a href="index.php?category=<?= (int)$c['id'] ?><?= $keyword !== '' ? '&q=' . urlencode($keyword) : '' ?>"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-medium transition <?= $categoryId === (int)$c['id'] ? 'bg-[#0A0F1A] text-white' : 'bg-white text-slate-700 border border-slate-200 hover:border-slate-400' ?>">
                    <?= htmlspecialchars($c['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($categoryId > 0 || $keyword !== ''): ?>
            <a href="index.php" class="text-xs font-medium text-[#0D9488] hover:underline">ล้างตัวกรอง</a>
        <?php endif; ?>
    </div>

    <?php if (!$products): ?>
        <div class="bg-white rounded-xl border border-slate-200 p-12 text-center space-y-3">
            <p class="text-slate-600 font-medium">ไม่พบสินค้าที่ตรงกับเงื่อนไขการค้นหา</p>
            <a href="index.php" class="inline-block px-4 py-2 rounded-lg bg-[#0D9488] text-white text-sm font-medium">ดูสินค้าทั้งหมด</a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
            <?php foreach ($products as $p): ?>
                <article class="group bg-white rounded-xl border border-slate-200 hover:border-slate-300 shadow-sm hover:shadow-md transition flex flex-col justify-between overflow-hidden">
                    <div>
                        <a href="products/detail.php?id=<?= (int)$p['id'] ?>" class="relative block bg-slate-100 aspect-[4/3] overflow-hidden border-b border-slate-100">
                            <?php if (!empty($p['image'])): ?>
                                <img src="uploads/products/<?= htmlspecialchars($p['image']) ?>"
                                     alt="<?= htmlspecialchars($p['name']) ?>"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            <?php else: ?>
                                <div class="w-full h-full flex flex-col items-center justify-center text-slate-400 text-xs gap-1 px-4 text-center">
                                    <span class="font-num text-base font-semibold text-slate-300">COMSPEC</span>
                                    <span><?= htmlspecialchars($p['category_name'] ?? 'อุปกรณ์ไอที') ?></span>
                                </div>
                            <?php endif; ?>
                            <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-md bg-white/95 text-[11px] font-medium text-slate-700 border border-slate-200/80">
                                <?= htmlspecialchars($p['category_name'] ?? 'ทั่วไป') ?>
                            </span>
                        </a>

                        <div class="p-4">
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-medium <?= (int)$p['stock'] > 0 ? 'text-emerald-700' : 'text-rose-600' ?>">
                                    <span class="w-1.5 h-1.5 rounded-full <?= (int)$p['stock'] > 0 ? 'bg-emerald-500' : 'bg-rose-500' ?>"></span>
                                    <?= (int)$p['stock'] > 0 ? 'พร้อมส่ง ' . (int)$p['stock'] . ' ชิ้น' : 'สินค้าหมด' ?>
                                </span>
                            </div>

                            <h3 class="font-semibold text-slate-900 text-base leading-snug line-clamp-2 min-h-[2.75rem]">
                                <a href="products/detail.php?id=<?= (int)$p['id'] ?>" class="hover:text-[#0D9488] transition">
                                    <?= htmlspecialchars($p['name']) ?>
                                </a>
                            </h3>

                            <p class="text-xs text-slate-500 mt-1.5 line-clamp-2 min-h-[2rem]">
                                <?= htmlspecialchars($p['description'] ?: 'อุปกรณ์คอมพิวเตอร์และฮาร์ดแวร์มาตรฐาน') ?>
                            </p>

                            <p class="font-num text-xl font-bold text-slate-900 mt-3">
                                ฿<?= number_format((float)$p['price'], 2) ?>
                            </p>
                        </div>
                    </div>

                    <div class="px-4 pb-4 pt-1 flex gap-2">
                        <a href="products/detail.php?id=<?= (int)$p['id'] ?>"
                           class="flex-1 text-center px-3 py-2 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold hover:bg-slate-200 transition">
                            ดูรายละเอียด
                        </a>
                        <?php if ((int)$p['stock'] > 0): ?>
                            <form method="POST" action="cart.php" class="add-to-cart-form flex-1">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                                <input type="hidden" name="qty" value="1">
                                <button type="submit"
                                        class="w-full px-3 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold transition">
                                    ใส่ตะกร้า
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<div id="cartModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 text-center space-y-4 border border-slate-200">
        <div class="mx-auto w-12 h-12 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl font-bold">✓</div>
        <h3 class="text-lg font-bold text-slate-900">เพิ่มสินค้าลงตะกร้าแล้ว</h3>
        <p id="cartModalMsg" class="text-sm text-slate-600"></p>
        <div class="flex flex-col sm:flex-row gap-2 pt-2">
            <a href="cart.php" class="flex-1 px-4 py-2.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-sm font-semibold transition">
                เข้าไปที่ตะกร้าสินค้า
            </a>
            <button type="button" onclick="closeCartModal()" class="flex-1 px-4 py-2.5 rounded-lg bg-slate-100 text-slate-700 text-sm font-semibold hover:bg-slate-200 transition">
                เลือกซื้อสินค้าต่อ
            </button>
        </div>
    </div>
</div>

<div id="authModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 text-center space-y-4 border border-slate-200">
        <div class="mx-auto w-12 h-12 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center text-xl font-bold">!</div>
        <h3 class="text-lg font-bold text-slate-900">กรุณาเข้าสู่ระบบก่อน</h3>
        <p class="text-sm text-slate-600">คุณต้องเข้าสู่ระบบหรือสมัครสมาชิกก่อน จึงจะสามารถเพิ่มสินค้าลงตะกร้าได้</p>
        <div class="flex flex-col sm:flex-row gap-2 pt-2">
            <a href="auth/login.php" class="flex-1 px-4 py-2.5 rounded-lg bg-[#0A0F1A] text-white text-sm font-semibold hover:bg-slate-800 transition">
                เข้าสู่ระบบ
            </a>
            <a href="auth/register.php" class="flex-1 px-4 py-2.5 rounded-lg bg-[#0D9488] text-white text-sm font-semibold hover:bg-[#0F766E] transition">
                สมัครสมาชิก
            </a>
            <button type="button" onclick="closeAuthModal()" class="px-4 py-2.5 rounded-lg bg-slate-100 text-slate-700 text-sm font-semibold hover:bg-slate-200 transition">
                ปิด
            </button>
        </div>
    </div>
</div>

<script>
function closeCartModal() {
    document.getElementById('cartModal').classList.add('hidden');
}
function closeAuthModal() {
    document.getElementById('authModal').classList.add('hidden');
}
document.querySelectorAll('.add-to-cart-form').forEach(function (form) {
    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        const formData = new FormData(form);
        formData.append('ajax', '1');
        try {
            const res = await fetch('cart.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.requireAuth) {
                document.getElementById('authModal').classList.remove('hidden');
            } else if (data.ok) {
                document.getElementById('nav-cart-count').textContent = data.cartCount;
                document.getElementById('cartModalMsg').textContent =
                    'เพิ่ม "' + data.productName + '" เข้าไปในตะกร้าเรียบร้อยแล้ว (ในตะกร้ามี ' + data.itemQty + ' ชิ้น)';
                document.getElementById('cartModal').classList.remove('hidden');
            } else {
                alert(data.message || 'ไม่สามารถเพิ่มสินค้าลงตะกร้าได้');
            }
        } catch (err) {
            form.submit();
        }
    });
});
</script>
<?php renderStoreFooter(); ?>
