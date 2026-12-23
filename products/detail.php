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

<main class="max-w-5xl mx-auto px-4 py-8 w-full">
    <a href="../index.php" class="inline-flex items-center text-sm font-medium text-[#0D9488] hover:underline mb-6">← กลับไปหน้ารายการสินค้า</a>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 md:p-8 grid grid-cols-1 md:grid-cols-2 gap-8">
        <div class="bg-slate-100 rounded-xl overflow-hidden flex items-center justify-center min-h-[300px] border border-slate-200/70">
            <?php if (!empty($product['image'])): ?>
                <img src="../uploads/products/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="w-full h-full max-h-[420px] object-cover">
            <?php else: ?>
                <div class="text-center p-6">
                    <div class="font-num text-2xl font-bold text-slate-300">COMSPEC</div>
                    <span class="text-slate-400 text-xs">ไม่มีรูปภาพสินค้า</span>
                </div>
            <?php endif; ?>
        </div>

        <div class="flex flex-col justify-between space-y-6">
            <div>
                <span class="inline-block px-3 py-1 rounded-md bg-teal-50 text-[#0D9488] border border-teal-200/70 text-xs font-semibold mb-3">
                    <?= htmlspecialchars($product['category_name'] ?? 'อุปกรณ์ไอที') ?>
                </span>
                <h1 class="text-2xl font-bold text-slate-900 leading-snug"><?= htmlspecialchars($product['name']) ?></h1>
                <p class="font-num text-3xl font-bold text-slate-900 mt-3">฿<?= number_format((float)$product['price'], 2) ?></p>
                <p class="text-sm mt-2">
                    สถานะสต็อก:
                    <?php if ((int)$product['stock'] > 0): ?>
                        <span class="text-emerald-700 font-semibold">มีสินค้าพร้อมส่ง (<?= (int)$product['stock'] ?> ชิ้น)</span>
                    <?php else: ?>
                        <span class="text-rose-600 font-semibold">สินค้าหมด</span>
                    <?php endif; ?>
                </p>

                <div class="mt-6 border-t border-slate-100 pt-4">
                    <h2 class="text-sm font-semibold text-slate-900 mb-2">รายละเอียดสินค้าโดยย่อ</h2>
                    <p class="text-sm text-slate-600 whitespace-pre-line leading-relaxed">
                        <?= htmlspecialchars($product['description'] ?: 'ไม่มีรายละเอียดเพิ่มเติม') ?>
                    </p>
                </div>
            </div>

            <?php if ((int)$product['stock'] > 0): ?>
                <form id="detail-add-cart-form" method="POST" action="../cart.php" class="flex flex-wrap items-center gap-3 pt-4 border-t border-slate-100">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                    <div class="flex items-center gap-2">
                        <label class="text-sm font-medium text-slate-700">จำนวน:</label>
                        <input type="number" name="qty" value="1" min="1" max="<?= (int)$product['stock'] ?>"
                               class="font-num w-20 rounded-lg border border-slate-300 px-3 py-2 text-sm text-center">
                    </div>
                    <button type="submit" class="flex-1 px-6 py-2.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-sm font-semibold transition">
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

    <section class="mt-8 bg-white rounded-xl border border-slate-200 shadow-sm p-6 md:p-8 space-y-6">
        <h2 class="text-xl font-bold text-slate-900 border-b border-slate-100 pb-3">ข้อมูลและรายละเอียดเพิ่มเติมของสินค้า</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
            <div class="space-y-2.5">
                <h3 class="font-semibold text-slate-900">สเปกและคุณสมบัติ</h3>
                <div class="text-slate-600 whitespace-pre-line leading-relaxed bg-slate-50 rounded-xl p-4 border border-slate-200/70">
                    <?= htmlspecialchars($product['description'] ?: 'ไม่มีรายละเอียดเพิ่มเติม') ?>
                </div>
            </div>
            <div class="space-y-3">
                <h3 class="font-semibold text-slate-900">ข้อมูลจำเพาะและการจัดส่ง</h3>
                <dl class="divide-y divide-slate-200/70 border border-slate-200/70 rounded-xl bg-slate-50 px-4">
                    <div class="py-2.5 flex justify-between">
                        <dt class="text-slate-500">รหัสสินค้า</dt>
                        <dd class="font-num font-medium text-slate-900">#<?= (int)$product['id'] ?></dd>
                    </div>
                    <div class="py-2.5 flex justify-between">
                        <dt class="text-slate-500">หมวดหมู่</dt>
                        <dd class="font-medium text-slate-900"><?= htmlspecialchars($product['category_name'] ?? 'อุปกรณ์ไอที') ?></dd>
                    </div>
                    <div class="py-2.5 flex justify-between">
                        <dt class="text-slate-500">จำนวนคงเหลือ</dt>
                        <dd class="font-num font-medium text-slate-900"><?= (int)$product['stock'] ?> ชิ้น</dd>
                    </div>
                    <div class="py-2.5 flex justify-between">
                        <dt class="text-slate-500">ช่องทางชำระเงิน</dt>
                        <dd class="font-medium text-slate-900">เก็บเงินปลายทาง (COD) / สแกน QR Code</dd>
                    </div>
                </dl>
            </div>
        </div>
    </section>

    <?php if ($relatedProducts): ?>
        <section class="mt-8">
            <h2 class="text-lg font-bold text-slate-900 mb-4">สินค้าในหมวดหมู่เดียวกัน</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <?php foreach ($relatedProducts as $rp): ?>
                    <a href="detail.php?id=<?= (int)$rp['id'] ?>" class="bg-white rounded-xl border border-slate-200 p-3 hover:border-slate-300 hover:shadow-sm transition block">
                        <div class="bg-slate-100 h-36 rounded-lg overflow-hidden mb-3 flex items-center justify-center">
                            <?php if (!empty($rp['image'])): ?>
                                <img src="../uploads/products/<?= htmlspecialchars($rp['image']) ?>" alt="" class="w-full h-full object-cover">
                            <?php else: ?>
                                <span class="font-num text-xs font-semibold text-slate-300">COMSPEC</span>
                            <?php endif; ?>
                        </div>
                        <h3 class="font-semibold text-sm text-slate-900 line-clamp-1"><?= htmlspecialchars($rp['name']) ?></h3>
                        <p class="font-num text-[#0D9488] font-bold text-sm mt-1">฿<?= number_format((float)$rp['price'], 2) ?></p>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</main>

<div id="cartModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 text-center space-y-4 border border-slate-200">
        <div class="mx-auto w-12 h-12 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl font-bold">✓</div>
        <h3 class="text-lg font-bold text-slate-900">เพิ่มสินค้าลงตะกร้าแล้ว</h3>
        <p id="cartModalMsg" class="text-sm text-slate-600"></p>
        <div class="flex flex-col sm:flex-row gap-2 pt-2">
            <a href="../cart.php" class="flex-1 px-4 py-2.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-sm font-semibold transition">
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
            <a href="../auth/login.php" class="flex-1 px-4 py-2.5 rounded-lg bg-[#0A0F1A] text-white text-sm font-semibold hover:bg-slate-800 transition">
                เข้าสู่ระบบ
            </a>
            <a href="../auth/register.php" class="flex-1 px-4 py-2.5 rounded-lg bg-[#0D9488] text-white text-sm font-semibold hover:bg-[#0F766E] transition">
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
const detailForm = document.getElementById('detail-add-cart-form');
if (detailForm) {
    detailForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        const formData = new FormData(detailForm);
        formData.append('ajax', '1');
        try {
            const res = await fetch('../cart.php', { method: 'POST', body: formData });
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
            detailForm.submit();
        }
    });
}
</script>
<?php renderStoreFooter(); ?>
