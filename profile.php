<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'profile';

    if ($action === 'profile') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        if ($name === '') {
            $err = 'กรุณากรอกชื่อ-นามสกุล';
        } else {
            $upd = $pdo->prepare('UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?');
            $upd->execute([$name, $phone, $address, $userId]);
            $_SESSION['user_name'] = $name;
            $msg = 'บันทึกข้อมูลส่วนตัวเรียบร้อยแล้ว';
        }
    } elseif ($action === 'password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        $pwStmt = $pdo->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
        $pwStmt->execute([$userId]);
        $row = $pwStmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || !password_verify($currentPassword, $row['password'])) {
            $err = 'รหัสผ่านปัจจุบันไม่ถูกต้อง';
        } elseif (strlen($newPassword) < 4) {
            $err = 'รหัสผ่านใหม่ต้องมีอย่างน้อย 4 ตัวอักษร';
        } elseif ($newPassword !== $confirmPassword) {
            $err = 'รหัสผ่านใหม่และการยืนยันรหัสผ่านไม่ตรงกัน';
        } else {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $upd = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            $upd->execute([$hash, $userId]);
            $msg = 'เปลี่ยนรหัสผ่านเรียบร้อยแล้ว';
        }
    }
}

$stmt = $pdo->prepare('SELECT name, email, phone, address, role FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$cartCount = !empty($_SESSION['cart']) && is_array($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการข้อมูลส่วนตัว - ร้านค้าไอทีและโน้ตบุ๊ก</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">
<header class="bg-slate-900 text-white shadow">
    <div class="max-w-6xl mx-auto px-4 py-4 flex flex-wrap items-center justify-between gap-3">
        <a href="index.php" class="text-lg font-bold tracking-tight">IT &amp; Notebook Shop</a>
        <nav class="flex flex-wrap items-center gap-4 text-sm">
            <a href="index.php" class="text-slate-300 hover:text-white">หน้าหลัก</a>
            <a href="cart.php" class="text-slate-300 hover:text-white">ตะกร้าสินค้า (<?= (int)$cartCount ?>)</a>
            <a href="orders.php" class="text-slate-300 hover:text-white">คำสั่งซื้อของฉัน</a>
            <a href="profile.php" class="text-white font-semibold">โปรไฟล์</a>
            <a href="auth/logout.php" class="text-rose-300 hover:text-rose-200">ออกจากระบบ</a>
        </nav>
    </div>
</header>

<main class="max-w-4xl mx-auto px-4 py-8">
    <a href="index.php" class="inline-flex items-center text-sm text-indigo-600 hover:text-indigo-800 mb-4">← กลับหน้าหลัก</a>
    <h1 class="text-2xl font-bold text-slate-900 mb-6">จัดการข้อมูลสมาชิก</h1>

    <?php if ($msg): ?>
        <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-emerald-800 text-sm"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>
    <?php if ($err): ?>
        <div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-rose-800 text-sm"><?= htmlspecialchars($err) ?></div>
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
            <h2 class="text-lg font-semibold text-slate-900 mb-4">แก้ไขข้อมูลส่วนตัว</h2>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="profile">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">อีเมล</label>
                    <input type="text" value="<?= htmlspecialchars($user['email'] ?? '') ?>" disabled
                           class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">ชื่อ-นามสกุล</label>
                    <input type="text" name="name" value="<?= htmlspecialchars($user['name'] ?? '') ?>" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">เบอร์โทร</label>
                    <input type="text" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">ที่อยู่จัดส่ง</label>
                    <textarea name="address" rows="3"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="w-full px-4 py-2.5 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700">
                    บันทึกข้อมูลส่วนตัว
                </button>
            </form>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 h-fit">
            <h2 class="text-lg font-semibold text-slate-900 mb-4">เปลี่ยนรหัสผ่าน</h2>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="password">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">รหัสผ่านปัจจุบัน</label>
                    <input type="password" name="current_password" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">รหัสผ่านใหม่</label>
                    <input type="password" name="new_password" required minlength="4"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">ยืนยันรหัสผ่านใหม่</label>
                    <input type="password" name="confirm_password" required minlength="4"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <button type="submit" class="w-full px-4 py-2.5 rounded-lg bg-slate-800 text-white text-sm font-semibold hover:bg-slate-900">
                    เปลี่ยนรหัสผ่าน
                </button>
            </form>
        </div>
    </div>
</main>
</body>
</html>
