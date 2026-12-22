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
    <title>เข้าสู่ระบบ</title>
    <style>
        body {
            font-family: sans-serif;
            background: #f4f5f7;
            display: flex;
            justify-content: center;
            padding: 40px;
        }

        .box {
            background: #fff;
            padding: 24px;
            border-radius: 8px;
            width: 360px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .08);
        }

        input,
        button {
            width: 100%;
            padding: 10px;
            margin-top: 8px;
            margin-bottom: 14px;
            box-sizing: border-box;
        }

        button {
            background: #111827;
            color: #fff;
            border: 0;
            border-radius: 6px;
            cursor: pointer;
        }

        .err {
            color: #b91c1c;
            margin-bottom: 12px;
        }
    </style>
</head>

<body>
    <div class="box">
        <h2>เข้าสู่ระบบ</h2>
        <?php if ($error): ?><div class="err"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="POST">
            <label>อีเมล</label>
            <input type="email" name="email" required>
            <label>รหัสผ่าน</label>
            <input type="password" name="password" required>
            <button type="submit">เข้าสู่ระบบ</button>
        </form>
        <a href="register.php">ยังไม่มีบัญชี? สมัครสมาชิก</a>
    </div>
</body>

</html>