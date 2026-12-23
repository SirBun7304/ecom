<?php
require_once 'config/db.php';
require_once 'includes/store_header.php';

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

renderStoreHead('จัดการข้อมูลส่วนตัว', '');
renderStoreNavbar($pdo, '');
?>

<main class="wrap narrow">
    <h1>โปรไฟล์</h1>
    <?php if ($msg): ?><p class="msg" role="status"><?= htmlspecialchars($msg) ?></p><?php endif; ?>
    <?php if ($err): ?><p class="msg bad" role="alert"><?= htmlspecialchars($err) ?></p><?php endif; ?>
    <div class="cols">
        <form method="POST">
            <h2>ข้อมูลส่วนตัว</h2>
            <input type="hidden" name="action" value="profile">
            <label>อีเมล<input type="text" value="<?= htmlspecialchars($user['email'] ?? '') ?>" disabled></label>
            <label>ชื่อ-นามสกุล<input type="text" name="name" value="<?= htmlspecialchars($user['name'] ?? '') ?>" required></label>
            <label>เบอร์โทร<input type="text" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>"></label>
            <label>ที่อยู่จัดส่ง<textarea name="address" rows="3"><?= htmlspecialchars($user['address'] ?? '') ?></textarea></label>
            <button class="btn" type="submit">บันทึกข้อมูล</button>
        </form>
        <form method="POST">
            <h2>เปลี่ยนรหัสผ่าน</h2>
            <input type="hidden" name="action" value="password">
            <label>รหัสผ่านปัจจุบัน<input type="password" name="current_password" required></label>
            <label>รหัสผ่านใหม่<input type="password" name="new_password" required minlength="4"></label>
            <label>ยืนยันรหัสผ่านใหม่<input type="password" name="confirm_password" required minlength="4"></label>
            <button class="btn alt" type="submit">เปลี่ยนรหัสผ่าน</button>
        </form>
    </div>
</main>
<?php renderStoreFooter(); ?>
