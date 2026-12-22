<?php
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_layout.php';

$msg = '';
$err = '';

function uploadProductImage(array $file, ?string &$errorMsg): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorMsg = 'อัปโหลดรูปภาพไม่สำเร็จ';
        return null;
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        $errorMsg = 'รองรับเฉพาะไฟล์รูปภาพ JPG, JPEG, PNG หรือ WEBP';
        return null;
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        $errorMsg = 'ขนาดรูปภาพต้องไม่เกิน 5MB';
        return null;
    }
    $uploadDir = __DIR__ . '/../uploads/products/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    $filename = 'prod_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
        $errorMsg = 'ไม่สามารถบันทึกไฟล์รูปภาพได้';
        return null;
    }
    return $filename;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'create' || $action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $price = (float)($_POST['price'] ?? 0);
        $stock = max(0, (int)($_POST['stock'] ?? 0));
        $description = trim($_POST['description'] ?? '');

        if ($name === '' || $price < 0) {
            $err = 'กรุณากรอกชื่อสินค้าและราคาให้ถูกต้อง';
        } else {
            $uploadErr = null;
            $newImage = isset($_FILES['image']) ? uploadProductImage($_FILES['image'], $uploadErr) : null;
            if ($uploadErr !== null) {
                $err = $uploadErr;
            } elseif ($action === 'create') {
                $stmt = $pdo->prepare('INSERT INTO products (category_id, name, description, price, stock, image) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$categoryId > 0 ? $categoryId : null, $name, $description, $price, $stock, $newImage]);
                $msg = 'เพิ่มสินค้าเรียบร้อยแล้ว';
            } else {
                $oldStmt = $pdo->prepare('SELECT image FROM products WHERE id = ? LIMIT 1');
                $oldStmt->execute([$id]);
                $old = $oldStmt->fetch(PDO::FETCH_ASSOC);
                $finalImage = $newImage ?? ($old['image'] ?? null);

                $stmt = $pdo->prepare('UPDATE products SET category_id = ?, name = ?, description = ?, price = ?, stock = ?, image = ? WHERE id = ?');
                $stmt->execute([$categoryId > 0 ? $categoryId : null, $name, $description, $price, $stock, $finalImage, $id]);

                if ($newImage && !empty($old['image']) && file_exists(__DIR__ . '/../uploads/products/' . $old['image'])) {
                    @unlink(__DIR__ . '/../uploads/products/' . $old['image']);
                }
                $msg = 'แก้ไขข้อมูลสินค้าเรียบร้อยแล้ว';
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                $oldStmt = $pdo->prepare('SELECT image FROM products WHERE id = ? LIMIT 1');
                $oldStmt->execute([$id]);
                $old = $oldStmt->fetch(PDO::FETCH_ASSOC);

                $del = $pdo->prepare('DELETE FROM products WHERE id = ?');
                $del->execute([$id]);

                if (!empty($old['image']) && file_exists(__DIR__ . '/../uploads/products/' . $old['image'])) {
                    @unlink(__DIR__ . '/../uploads/products/' . $old['image']);
                }
                $msg = 'ลบสินค้าเรียบร้อยแล้ว';
            } catch (PDOException $e) {
                $err = 'ไม่สามารถลบสินค้าได้ เนื่องจากมีประวัติอยู่ในคำสั่งซื้อแล้ว';
            }
        }
    }
}

$editProduct = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $st = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
    $st->execute([$editId]);
    $editProduct = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

$viewProduct = null;
if (isset($_GET['view'])) {
    $viewId = (int)$_GET['view'];
    $st = $pdo->prepare('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ? LIMIT 1');
    $st->execute([$viewId]);
    $viewProduct = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

$q = trim($_GET['q'] ?? '');
$filterCat = (int)($_GET['category'] ?? 0);

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);

$sql = 'SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE 1=1';
$params = [];
if ($q !== '') {
    $sql .= ' AND (p.name LIKE ? OR p.description LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($filterCat > 0) {
    $sql .= ' AND p.category_id = ?';
    $params[] = $filterCat;
}
$sql .= ' ORDER BY p.id DESC';
$pStmt = $pdo->prepare($sql);
$pStmt->execute($params);
$products = $pStmt->fetchAll(PDO::FETCH_ASSOC);

renderAdminHeader('จัดการข้อมูลสินค้า', 'products');
?>

<?php if ($msg): ?>
    <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-emerald-800 text-sm"><?= e($msg) ?></div>
<?php endif; ?>
<?php if ($err): ?>
    <div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-rose-800 text-sm"><?= e($err) ?></div>
<?php endif; ?>

<?php if ($viewProduct): ?>
    <div class="mb-6 bg-white rounded-xl border border-indigo-200 shadow-sm p-6">
        <div class="flex items-start justify-between mb-4">
            <h2 class="text-lg font-bold text-slate-900">รายละเอียดสินค้า #<?= (int)$viewProduct['id'] ?></h2>
            <a href="products.php" class="text-sm text-slate-500 hover:text-slate-800">ปิดหน้าต่าง ✕</a>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <?php if (!empty($viewProduct['image'])): ?>
                    <img src="../uploads/products/<?= e($viewProduct['image']) ?>" alt="" class="w-full h-48 object-cover rounded-lg border">
                <?php else: ?>
                    <div class="w-full h-48 bg-slate-100 rounded-lg flex items-center justify-center text-slate-400 text-sm">ไม่มีรูปภาพ</div>
                <?php endif; ?>
            </div>
            <div class="md:col-span-2 space-y-2 text-sm">
                <p><span class="font-semibold">ชื่อสินค้า:</span> <?= e($viewProduct['name']) ?></p>
                <p><span class="font-semibold">ประเภท:</span> <?= e($viewProduct['category_name'] ?? 'ไม่ระบุ') ?></p>
                <p><span class="font-semibold">ราคา:</span> ฿<?= number_format((float)$viewProduct['price'], 2) ?></p>
                <p><span class="font-semibold">คงเหลือในสต็อก:</span> <?= (int)$viewProduct['stock'] ?> ชิ้น</p>
                <p><span class="font-semibold">รายละเอียด:</span></p>
                <p class="text-slate-600 whitespace-pre-line bg-slate-50 p-3 rounded-lg border border-slate-100"><?= e($viewProduct['description'] ?? '-') ?></p>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 h-fit">
        <h2 class="text-lg font-semibold text-slate-900 mb-4">
            <?= $editProduct ? 'แก้ไขสินค้า #' . (int)$editProduct['id'] : 'เพิ่มสินค้าใหม่' ?>
        </h2>
        <form method="POST" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="action" value="<?= $editProduct ? 'update' : 'create' ?>">
            <?php if ($editProduct): ?>
                <input type="hidden" name="id" value="<?= (int)$editProduct['id'] ?>">
            <?php endif; ?>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">ชื่อสินค้า</label>
                <input type="text" name="name" required value="<?= e($editProduct['name'] ?? '') ?>"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">ประเภทสินค้า</label>
                <select name="category_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="0">-- ไม่ระบุ --</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= ((int)($editProduct['category_id'] ?? 0) === (int)$c['id']) ? 'selected' : '' ?>>
                            <?= e($c['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">ราคา (บาท)</label>
                    <input type="number" step="0.01" min="0" name="price" required value="<?= e((string)($editProduct['price'] ?? '')) ?>"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">จำนวนสต็อก</label>
                    <input type="number" min="0" name="stock" required value="<?= e((string)($editProduct['stock'] ?? '0')) ?>"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">รายละเอียดสินค้า</label>
                <textarea name="description" rows="3"
                          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"><?= e($editProduct['description'] ?? '') ?></textarea>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">รูปภาพสินค้า (JPG, PNG, WEBP)</label>
                <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-sm text-slate-600">
                <?php if (!empty($editProduct['image'])): ?>
                    <p class="text-xs text-slate-500 mt-1">รูปปัจจุบัน: <?= e($editProduct['image']) ?></p>
                <?php endif; ?>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700">
                    <?= $editProduct ? 'บันทึกการแก้ไข' : 'เพิ่มสินค้า' ?>
                </button>
                <?php if ($editProduct): ?>
                    <a href="products.php" class="px-4 py-2 rounded-lg bg-slate-200 text-slate-700 text-sm font-medium hover:bg-slate-300">ยกเลิก</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="xl:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h2 class="text-lg font-semibold text-slate-900">รายการสินค้าทั้งหมด (<?= count($products) ?>)</h2>
            <form method="GET" class="flex gap-2">
                <input type="text" name="q" value="<?= e($q) ?>" placeholder="ค้นหาสินค้า..."
                       class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <select name="category" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    <option value="0">ทุกประเภท</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= ($filterCat === (int)$c['id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-sm">ค้นหา</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">รูป</th>
                        <th class="px-4 py-3">ชื่อสินค้า</th>
                        <th class="px-4 py-3">ประเภท</th>
                        <th class="px-4 py-3">ราคา</th>
                        <th class="px-4 py-3">สต็อก</th>
                        <th class="px-4 py-3 text-right">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (!$products): ?>
                        <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">ไม่พบข้อมูลสินค้า</td></tr>
                    <?php else: ?>
                        <?php foreach ($products as $p): ?>
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <?php if (!empty($p['image'])): ?>
                                        <img src="../uploads/products/<?= e($p['image']) ?>" alt="" class="w-12 h-12 object-cover rounded border">
                                    <?php else: ?>
                                        <div class="w-12 h-12 bg-slate-100 rounded flex items-center justify-center text-xs text-slate-400">ไม่มี</div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 font-medium text-slate-900"><?= e($p['name']) ?></td>
                                <td class="px-4 py-3 text-slate-600"><?= e($p['category_name'] ?? '-') ?></td>
                                <td class="px-4 py-3 font-medium">฿<?= number_format((float)$p['price'], 2) ?></td>
                                <td class="px-4 py-3">
                                    <span class="<?= (int)$p['stock'] > 0 ? 'text-emerald-700' : 'text-rose-600 font-semibold' ?>">
                                        <?= (int)$p['stock'] ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                                    <a href="products.php?view=<?= (int)$p['id'] ?>" class="inline-block px-2.5 py-1 rounded bg-slate-100 text-slate-700 hover:bg-slate-200 text-xs font-medium">ดู</a>
                                    <a href="products.php?edit=<?= (int)$p['id'] ?>" class="inline-block px-2.5 py-1 rounded bg-amber-100 text-amber-800 hover:bg-amber-200 text-xs font-medium">แก้ไข</a>
                                    <form method="POST" class="inline" onsubmit="return confirm('ยืนยันการลบสินค้านี้?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                        <button type="submit" class="px-2.5 py-1 rounded bg-rose-100 text-rose-800 hover:bg-rose-200 text-xs font-medium">ลบ</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php renderAdminFooter(); ?>
