<?php
require_once '../config/db.php';
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>หลังบ้านแอดมิน</title>
</head>

<body>
    <h1>แดชบอร์ดผู้ดูแลระบบ</h1>
    <p>ยินดีต้อนรับ, <?= htmlspecialchars($_SESSION['user_name']) ?></p>
    <a href="../auth/logout.php">ออกจากระบบ</a>
</body>

</html>