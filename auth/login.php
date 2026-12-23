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
require_once '../includes/store_header.php';
renderStoreHead('เข้าสู่ระบบ', '../');
?>
<main class="auth">
    <p><a href="../index.php">ComSpec Store</a></p><br>
    <h1>เข้าสู่ระบบ</h1>
    <?php if ($error): ?><p class="msg bad" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <form method="POST">
        <label>อีเมล<input type="email" name="email" required></label>
        <label>รหัสผ่าน<input type="password" name="password" required></label>
        <button class="btn block" type="submit">เข้าสู่ระบบ</button>
    </form>
    <br><p>ยังไม่มีบัญชี? <a href="register.php">สมัครสมาชิก</a></p>
</main>
</body>
</html>
