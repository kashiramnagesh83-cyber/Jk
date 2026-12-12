<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config.php';
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$phone = preg_replace('/\\D+/', '', (string)($input['phone'] ?? ''));
$otp = (string)($input['otp'] ?? '');
if (!preg_match('/^91[6-9][0-9]{9}$/', $phone) || !preg_match('/^[0-9]{6}$/', $otp)) {
    http_response_code(400); echo json_encode(['ok'=>false,'error'=>'Invalid input']); exit;
}
$stmt = $pdo->prepare('SELECT id, otp_hash, expires_at, attempts FROM otp_requests WHERE phone=? ORDER BY id DESC LIMIT 1');
$stmt->execute([$phone]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row || strtotime($row['expires_at']) < time() || (int)$row['attempts'] >= 5) {
    http_response_code(400); echo json_encode(['ok'=>false,'error'=>'OTP expired or attempt limit reached']); exit;
}
if (!password_verify($otp, $row['otp_hash'])) {
    $u = $pdo->prepare('UPDATE otp_requests SET attempts=attempts+1 WHERE id=?');
    $u->execute([$row['id']]);
    http_response_code(400); echo json_encode(['ok'=>false,'error'=>'Incorrect OTP']); exit;
}
$pdo->prepare('DELETE FROM otp_requests WHERE id=?')->execute([$row['id']]);
echo json_encode(['ok'=>true,'verified'=>true]);
