<?php
require_once '../config/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT id, name, password, role FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['role'] = $user['role'];

        if ($user['role'] === 'admin') {
            header('Location: ../admin/index.php');
        } else {
            header('Location: ../index.php');
        }
        exit;
    } else {
        $error = 'อีเมลหรือรหัสผ่านไม่ถูกต้อง';
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ - ComSpec Store</title>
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
            <h1 class="text-2xl font-bold text-slate-900">เข้าสู่ระบบ</h1>
            <p class="text-sm text-slate-500 mt-1">เข้าสู่ระบบเพื่อสั่งซื้อสินค้าและติดตามคำสั่งซื้อ</p>
        </div>
        <?php if ($error): ?>
            <div class="rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-rose-700 text-sm"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">อีเมล</label>
                <input type="email" name="email" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#0D9488]">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">รหัสผ่าน</label>
                <input type="password" name="password" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#0D9488]">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-sm font-semibold transition">
                เข้าสู่ระบบ
            </button>
        </form>
        <p class="text-sm text-center text-slate-600 pt-2 border-t border-slate-100">
            ยังไม่มีบัญชี? <a href="register.php" class="text-[#0D9488] font-semibold hover:underline">สมัครสมาชิก</a>
        </p>
    </div>
</body>
</html>