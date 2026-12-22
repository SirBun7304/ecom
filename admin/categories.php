<?php
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_layout.php';

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            $err = 'กรุณากรอกชื่อประเภทสินค้า';
        } else {
            $stmt = $pdo->prepare('INSERT INTO categories (name) VALUES (?)');
            $stmt->execute([$name]);
            $msg = 'เพิ่มประเภทสินค้าเรียบร้อยแล้ว';
        }
    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        if ($id <= 0 || $name === '') {
            $err = 'ข้อมูลสำหรับแก้ไขไม่ถูกต้อง';
        } else {
            $stmt = $pdo->prepare('UPDATE categories SET name = ? WHERE id = ?');
            $stmt->execute([$name, $id]);
            $msg = 'แก้ไขประเภทสินค้าเรียบร้อยแล้ว';
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
            $cntStmt->execute([$id]);
            if ((int)$cntStmt->fetchColumn() > 0) {
                $err = 'ไม่สามารถลบได้ เนื่องจากยังมีสินค้าอยู่ในประเภทนี้';
            } else {
                $del = $pdo->prepare('DELETE FROM categories WHERE id = ?');
                $del->execute([$id]);
                $msg = 'ลบประเภทสินค้าเรียบร้อยแล้ว';
            }
        }
    }
}

$editCategory = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $st = $pdo->prepare('SELECT id, name FROM categories WHERE id = ? LIMIT 1');
    $st->execute([$editId]);
    $editCategory = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

$categories = $pdo->query(
    'SELECT c.id, c.name, c.created_at, COUNT(p.id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id
     GROUP BY c.id, c.name, c.created_at
     ORDER BY c.id DESC'
)->fetchAll(PDO::FETCH_ASSOC);

renderAdminHeader('จัดการข้อมูลประเภทสินค้า', 'categories');
?>

<?php if ($msg): ?>
    <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-emerald-800 text-sm"><?= e($msg) ?></div>
<?php endif; ?>
<?php if ($err): ?>
    <div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-rose-800 text-sm"><?= e($err) ?></div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 h-fit">
        <h2 class="text-lg font-semibold text-slate-900 mb-4">
            <?= $editCategory ? 'แก้ไขประเภทสินค้า #' . (int)$editCategory['id'] : 'เพิ่มประเภทสินค้าใหม่' ?>
        </h2>
        <form method="POST" class="space-y-4">
            <input type="hidden" name="action" value="<?= $editCategory ? 'update' : 'create' ?>">
            <?php if ($editCategory): ?>
                <input type="hidden" name="id" value="<?= (int)$editCategory['id'] ?>">
            <?php endif; ?>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">ชื่อประเภทสินค้า</label>
                <input type="text" name="name" required
                       value="<?= e($editCategory['name'] ?? '') ?>"
                       placeholder="เช่น โน้ตบุ๊กเกมมิ่ง"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700">
                    <?= $editCategory ? 'บันทึกการแก้ไข' : 'เพิ่มประเภทสินค้า' ?>
                </button>
                <?php if ($editCategory): ?>
                    <a href="categories.php" class="px-4 py-2 rounded-lg bg-slate-200 text-slate-700 text-sm font-medium hover:bg-slate-300">ยกเลิก</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200">
            <h2 class="text-lg font-semibold text-slate-900">รายการประเภทสินค้า (<?= count($categories) ?>)</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3">ID</th>
                        <th class="px-5 py-3">ชื่อประเภทสินค้า</th>
                        <th class="px-5 py-3">จำนวนสินค้า</th>
                        <th class="px-5 py-3 text-right">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (!$categories): ?>
                        <tr><td colspan="4" class="px-5 py-6 text-center text-slate-500">ยังไม่มีประเภทสินค้า</td></tr>
                    <?php else: ?>
                        <?php foreach ($categories as $c): ?>
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 text-slate-500">#<?= (int)$c['id'] ?></td>
                                <td class="px-5 py-3 font-medium text-slate-900"><?= e($c['name']) ?></td>
                                <td class="px-5 py-3"><?= (int)$c['product_count'] ?> รายการ</td>
                                <td class="px-5 py-3 text-right space-x-2">
                                    <a href="categories.php?edit=<?= (int)$c['id'] ?>" class="inline-block px-3 py-1 rounded bg-amber-100 text-amber-800 hover:bg-amber-200 text-xs font-medium">แก้ไข</a>
                                    <form method="POST" class="inline" onsubmit="return confirm('ยืนยันการลบประเภทสินค้านี้?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                        <button type="submit" class="px-3 py-1 rounded bg-rose-100 text-rose-800 hover:bg-rose-200 text-xs font-medium">ลบ</button>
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
