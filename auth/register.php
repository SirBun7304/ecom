<?php
require_once '../config/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($name === '' || $email === '' || $password === '') {
        $error = 'กรุณากรอกชื่อ อีเมล และรหัสผ่านให้ครบถ้วน';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'รูปแบบอีเมลไม่ถูกต้อง';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'อีเมลนี้ถูกใช้งานแล้ว';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $insert = $pdo->prepare(
                'INSERT INTO users (name, email, password, phone, address, role) VALUES (?, ?, ?, ?, ?, "user")'
            );
            $insert->execute([$name, $email, $hashed, $phone, $address]);
            $success = 'สมัครสมาชิกสำเร็จ สามารถเข้าสู่ระบบได้เลย';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สมัครสมาชิก - ComSpec Store</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body { font-family: 'IBM Plex Sans Thai', system-ui, sans-serif; }</style>
</head>
<body class="bg-[#F6F7F9] text-slate-900 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm w-full max-w-md p-6 sm:p-8 space-y-5">
        <div class="flex items-center justify-between">
            <a href="../index.php" class="text-sm font-medium text-[#0D9488] hover:underline">← กลับหน้าหลัก</a>
            <span class="text-xs font-semibold px-2.5 py-1 rounded bg-slate-100 text-slate-700">ComSpec Store</span>
        </div>
        <div>
            <h1 class="text-2xl font-bold text-slate-900">สมัครสมาชิก</h1>
            <p class="text-sm text-slate-500 mt-1">สร้างบัญชีเพื่อสั่งซื้อคอมพิวเตอร์และอุปกรณ์ไอที</p>
        </div>
        <?php if ($error): ?>
            <div class="rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-rose-700 text-sm"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-emerald-700 text-sm"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <form method="POST" class="space-y-3.5">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">ชื่อ-นามสกุล</label>
                <input type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#0D9488]">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">อีเมล</label>
                <input type="email" name="email" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#0D9488]">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">รหัสผ่าน</label>
                <input type="password" name="password" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#0D9488]">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">เบอร์โทร</label>
                <input type="text" name="phone" class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#0D9488]">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">ที่อยู่จัดส่ง</label>
                <textarea name="address" rows="2" class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#0D9488]"></textarea>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-sm font-semibold transition">
                สมัครสมาชิก
            </button>
        </form>
        <p class="text-sm text-center text-slate-600 pt-2 border-t border-slate-100">
            มีบัญชีอยู่แล้ว? <a href="login.php" class="text-[#0D9488] font-semibold hover:underline">เข้าสู่ระบบ</a>
        </p>
    </div>
</body>
</html>