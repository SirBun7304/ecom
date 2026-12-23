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
require_once '../includes/store_header.php';
renderStoreHead('สมัครสมาชิก', '../');
?>
<main class="auth">
    <p><a href="../index.php">ComSpec Store</a></p><br>
    <h1>สมัครสมาชิก</h1>
    <?php if ($error): ?><p class="msg bad" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <?php if ($success): ?><p class="msg" role="status"><?= htmlspecialchars($success) ?></p><?php endif; ?>
    <form method="POST">
        <label>ชื่อ-นามสกุล<input type="text" name="name" required></label>
        <label>อีเมล<input type="email" name="email" required></label>
        <label>รหัสผ่าน<input type="password" name="password" required></label>
        <label>เบอร์โทร<input type="text" name="phone"></label>
        <label>ที่อยู่จัดส่ง<textarea name="address" rows="2"></textarea></label>
        <button class="btn block" type="submit">สมัครสมาชิก</button>
    </form>
    <br><p>มีบัญชีอยู่แล้ว? <a href="login.php">เข้าสู่ระบบ</a></p>
</main>
</body>
</html>
