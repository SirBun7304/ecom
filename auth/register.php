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
    <title>สมัครสมาชิก</title>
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
            width: 380px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .08);
        }

        input,
        textarea,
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

        .ok {
            color: #15803d;
            margin-bottom: 12px;
        }
    </style>
</head>

<body>
    <div class="box">
        <h2>สมัครสมาชิก</h2>
        <?php if ($error): ?><div class="err"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="ok"><?= htmlspecialchars($success) ?></div><?php endif; ?>
        <form method="POST">
            <label>ชื่อ-นามสกุล</label>
            <input type="text" name="name" required>
            <label>อีเมล</label>
            <input type="email" name="email" required>
            <label>รหัสผ่าน</label>
            <input type="password" name="password" required>
            <label>เบอร์โทร</label>
            <input type="text" name="phone">
            <label>ที่อยู่จัดส่ง</label>
            <textarea name="address" rows="2"></textarea>
            <button type="submit">สมัครสมาชิก</button>
        </form>
        <a href="login.php">มีบัญชีอยู่แล้ว? เข้าสู่ระบบ</a>
    </div>
</body>

</html>