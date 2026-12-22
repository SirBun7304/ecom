<?php
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function orderStatusLabel(string $status): array
{
    return match ($status) {
        'pending' => ['รอดำเนินการ', 'bg-amber-100 text-amber-800'],
        'confirmed' => ['ยืนยันแล้ว', 'bg-blue-100 text-blue-800'],
        'shipped' => ['จัดส่งแล้ว', 'bg-emerald-100 text-emerald-800'],
        'cancelled' => ['ยกเลิก', 'bg-rose-100 text-rose-800'],
        default => [$status, 'bg-slate-100 text-slate-800'],
    };
}

function paymentStatusLabel(string $status): array
{
    return match ($status) {
        'pending' => ['รอตรวจสอบ', 'bg-amber-100 text-amber-800'],
        'paid' => ['ชำระแล้ว', 'bg-emerald-100 text-emerald-800'],
        'rejected' => ['ไม่ผ่าน/ปฏิเสธ', 'bg-rose-100 text-rose-800'],
        default => [$status, 'bg-slate-100 text-slate-800'],
    };
}
