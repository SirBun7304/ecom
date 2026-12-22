<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    if ($name !== '') {
        $upd = $pdo->prepare('UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?');
        $upd->execute([$name, $phone, $address, $userId]);
        $_SESSION['user_name'] = $name;
        $msg = 'บันทึกข้อมูลส่วนตัวเรียบร้อยแล้ว';
    }
}

$stmt = $pdo->prepare('SELECT name, email, phone, address, role FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>ข้อมูลส่วนตัว</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <div class="wrapper">
        <div style="background:#fff; padding:24px; border-radius:10px; border:1px solid #e5e7eb; max-width:560px;">
            <a href="index.php">← กลับหน้าหลัก</a>
            <h2>ข้อมูลส่วนตัว</h2>
            <?php if ($msg): ?><div class="alert-ok"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
            <form method="POST">
                <p><strong>อีเมล:</strong> <?= htmlspecialchars($user['email'] ?? '') ?> (สิทธิ์: <?= htmlspecialchars($user['role'] ?? 'user') ?>)</p>
                <label>ชื่อ-นามสกุล</label><br>
                <input type="text" name="name" value="<?= htmlspecialchars($user['name'] ?? '') ?>" style="width:100%; margin:6px 0 12px;" required><br>
                <label>เบอร์โทร</label><br>
                <input type="text" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" style="width:100%; margin:6px 0 12px;"><br>
                <label>ที่อยู่จัดส่ง</label><br>
                <textarea name="address" rows="3" style="width:100%; margin:6px 0 14px;"><?= htmlspecialchars($user['address'] ?? '') ?></textarea><br>
                <button class="btn btn-green" type="submit">บันทึกข้อมูล</button>
            </form>
        </div>
    </div>
</body>

</html>