<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config.php';

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$phone = preg_replace('/\\D+/', '', (string)($input['phone'] ?? ''));
if (!preg_match('/^91[6-9][0-9]{9}$/', $phone)) {
    http_response_code(400); echo json_encode(['ok'=>false,'error'=>'Invalid Indian mobile number']); exit;
}

// Basic per-number cooldown. Add IP/account-level rate limits before production use.
$stmt = $pdo->prepare('SELECT COUNT(*) FROM otp_requests WHERE phone=? AND created_at > (NOW() - INTERVAL 60 SECOND)');
$stmt->execute([$phone]);
if ((int)$stmt->fetchColumn() > 0) {
    http_response_code(429); echo json_encode(['ok'=>false,'error'=>'Please wait before requesting another OTP']); exit;
}
$otp = (string)random_int(100000, 999999);
$hash = password_hash($otp, PASSWORD_DEFAULT);
$expires = date('Y-m-d H:i:s', time() + 300);
$stmt = $pdo->prepare('INSERT INTO otp_requests(phone, otp_hash, expires_at) VALUES(?,?,?)');
$stmt->execute([$phone, $hash, $expires]);

// IMPORTANT: This endpoint only creates an OTP. It does NOT send SMS.
// Connect it to an authorized, compliant SMS provider or a separately secured,
// user-consented local device workflow. Do not expose an unauthenticated SMS relay.
echo json_encode(['ok'=>true,'message'=>'OTP created; delivery channel must be configured securely.']);
