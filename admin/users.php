<?php
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_layout.php';

$msg = '';
$err = '';
$currentAdminId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'update' && $id > 0) {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $role = ($_POST['role'] ?? 'user') === 'admin' ? 'admin' : 'user';
        $newPass = $_POST['new_password'] ?? '';

        if ($name === '') {
            $err = 'กรุณากรอกชื่อสมาชิก';
        } elseif ($id === $currentAdminId && $role !== 'admin') {
            $err = 'ไม่สามารถลดสิทธิ์บัญชีผู้ดูแลระบบของตนเองได้';
        } else {
            if ($newPass !== '') {
                $hash = password_hash($newPass, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('UPDATE users SET name = ?, phone = ?, address = ?, role = ?, password = ? WHERE id = ?');
                $stmt->execute([$name, $phone, $address, $role, $hash, $id]);
            } else {
                $stmt = $pdo->prepare('UPDATE users SET name = ?, phone = ?, address = ?, role = ? WHERE id = ?');
                $stmt->execute([$name, $phone, $address, $role, $id]);
            }
            $msg = 'อัปเดตข้อมูลสมาชิก #' . $id . ' เรียบร้อยแล้ว';
        }
    } elseif ($action === 'delete' && $id > 0) {
        if ($id === $currentAdminId) {
            $err = 'ไม่สามารถลบบัญชีของตนเองได้';
        } else {
            try {
                $del = $pdo->prepare('DELETE FROM users WHERE id = ?');
                $del->execute([$id]);
                $msg = 'ลบข้อมูลสมาชิก #' . $id . ' เรียบร้อยแล้ว';
            } catch (PDOException $e) {
                $err = 'ไม่สามารถลบสมาชิกได้ เนื่องจากมีประวัติคำสั่งซื้ออยู่ในระบบ';
            }
        }
    }
}

$editUser = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $st = $pdo->prepare('SELECT id, name, email, phone, address, role FROM users WHERE id = ? LIMIT 1');
    $st->execute([$editId]);
    $editUser = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

$q = trim($_GET['q'] ?? '');
$sql = 'SELECT u.id, u.name, u.email, u.phone, u.address, u.role, u.created_at, COUNT(o.id) AS order_count
        FROM users u
        LEFT JOIN orders o ON o.user_id = u.id
        WHERE 1=1';
$params = [];
if ($q !== '') {
    $sql .= ' AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
$sql .= ' GROUP BY u.id, u.name, u.email, u.phone, u.address, u.role, u.created_at ORDER BY u.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

renderAdminHeader('จัดการข้อมูลสมาชิก', 'users');
?>

<?php if ($msg): ?>
    <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-emerald-800 text-sm"><?= e($msg) ?></div>
<?php endif; ?>
<?php if ($err): ?>
    <div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-rose-800 text-sm"><?= e($err) ?></div>
<?php endif; ?>

<?php if ($editUser): ?>
    <div class="mb-6 bg-white rounded-xl border border-indigo-200 shadow-sm p-6 max-w-2xl">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-semibold text-slate-900">แก้ไขข้อมูลสมาชิก #<?= (int)$editUser['id'] ?></h2>
            <a href="users.php" class="text-sm text-slate-500 hover:text-slate-800">ยกเลิก ✕</a>
        </div>
        <form method="POST" class="space-y-4">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= (int)$editUser['id'] ?>">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">อีเมล</label>
                    <input type="text" value="<?= e($editUser['email']) ?>" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">สิทธิ์การใช้งาน</label>
                    <select name="role" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="user" <?= $editUser['role'] === 'user' ? 'selected' : '' ?>>user (สมาชิกทั่วไป)</option>
                        <option value="admin" <?= $editUser['role'] === 'admin' ? 'selected' : '' ?>>admin (ผู้ดูแลระบบ)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">ชื่อ-นามสกุล</label>
                    <input type="text" name="name" required value="<?= e($editUser['name']) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">เบอร์โทรศัพท์</label>
                    <input type="text" name="phone" value="<?= e($editUser['phone'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">ที่อยู่</label>
                <textarea name="address" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><?= e($editUser['address'] ?? '') ?></textarea>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">ตั้งรหัสผ่านใหม่ (เว้นว่างไว้หากไม่ต้องการเปลี่ยน)</label>
                <input type="password" name="new_password" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700">บันทึกการเปลี่ยนแปลง</button>
                <a href="users.php" class="px-4 py-2 rounded-lg bg-slate-200 text-slate-700 text-sm font-medium hover:bg-slate-300">ยกเลิก</a>
            </div>
        </form>
    </div>
<?php endif; ?>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <h2 class="text-lg font-semibold text-slate-900">รายชื่อสมาชิกทั้งหมด (<?= count($users) ?>)</h2>
        <form method="GET" class="flex gap-2">
            <input type="text" name="q" value="<?= e($q) ?>" placeholder="ค้นหาชื่อ, อีเมล, เบอร์โทร..."
                   class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-sm">ค้นหา</button>
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">ID</th>
                    <th class="px-4 py-3">ชื่อ-นามสกุล</th>
                    <th class="px-4 py-3">อีเมล</th>
                    <th class="px-4 py-3">เบอร์โทร</th>
                    <th class="px-4 py-3">สิทธิ์</th>
                    <th class="px-4 py-3">คำสั่งซื้อ</th>
                    <th class="px-4 py-3 text-right">จัดการ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (!$users): ?>
                    <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">ไม่พบข้อมูลสมาชิก</td></tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 text-slate-500">#<?= (int)$u['id'] ?></td>
                            <td class="px-4 py-3 font-medium text-slate-900"><?= e($u['name']) ?></td>
                            <td class="px-4 py-3 text-slate-600"><?= e($u['email']) ?></td>
                            <td class="px-4 py-3 text-slate-600"><?= e($u['phone'] ?: '-') ?></td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium <?= $u['role'] === 'admin' ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-100 text-slate-700' ?>">
                                    <?= e($u['role']) ?>
                                </span>
                            </td>
                            <td class="px-4 py-3"><?= (int)$u['order_count'] ?> ครั้ง</td>
                            <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                                <a href="users.php?edit=<?= (int)$u['id'] ?>" class="inline-block px-2.5 py-1 rounded bg-amber-100 text-amber-800 hover:bg-amber-200 text-xs font-medium">แก้ไข</a>
                                <?php if ((int)$u['id'] !== $currentAdminId): ?>
                                    <form method="POST" class="inline" onsubmit="return confirm('ยืนยันการลบสมาชิกนี้?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                        <button type="submit" class="px-2.5 py-1 rounded bg-rose-100 text-rose-800 hover:bg-rose-200 text-xs font-medium">ลบ</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php renderAdminFooter(); ?>
