<?php
/**
 * public/razorpay_verify.php
 * Verifies Razorpay payment signature after checkout success.
 * Called via AJAX (POST) from wizard.js.
 * On success: stores payment_status=Success in session, so finalSubmit picks it up.
 */
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json');

// CSRF
$token = $_POST['csrf_token'] ?? '';
if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Invalid CSRF token.']);
    exit;
}

require_once __DIR__ . '/../config/database.php';
loadEnv(__DIR__ . '/../.env');

$keySecret = $_ENV['PAYMENT_GW_SECRET'] ?? '';

$razorpayOrderId   = trim($_POST['razorpay_order_id']   ?? '');
$razorpayPaymentId = trim($_POST['razorpay_payment_id'] ?? '');
$razorpaySignature = trim($_POST['razorpay_signature']  ?? '');
$sessionOrderId    = $_SESSION['rzp_order_id'] ?? '';

// Validate inputs
if (!$razorpayOrderId || !$razorpayPaymentId || !$razorpaySignature) {
    echo json_encode(['status' => 'error', 'message' => 'Missing payment parameters.']);
    exit;
}

// Verify order_id matches session (prevent tampering)
if ($razorpayOrderId !== $sessionOrderId) {
    echo json_encode(['status' => 'error', 'message' => 'Order ID mismatch. Payment cannot be verified.']);
    exit;
}

// Signature verification: HMAC-SHA256 of "order_id|payment_id" using key_secret
$expectedSignature = hash_hmac('sha256', $razorpayOrderId . '|' . $razorpayPaymentId, $keySecret);

if (!hash_equals($expectedSignature, $razorpaySignature)) {
    error_log("Razorpay signature mismatch. Expected: $expectedSignature | Got: $razorpaySignature");
    echo json_encode(['status' => 'error', 'message' => 'Payment verification failed. Please contact support.']);
    exit;
}

// ✅ Payment verified — save to session for finalSubmit()
$_SESSION['payment_status'] = 'Success';
$_SESSION['payment_txn_id'] = $razorpayPaymentId;
$_SESSION['payment_method'] = 'razorpay';

// Cleanup razorpay session keys
unset($_SESSION['rzp_order_id'], $_SESSION['rzp_amount']);

echo json_encode([
    'status'     => 'ok',
    'message'    => 'Payment verified successfully.',
    'payment_id' => $razorpayPaymentId,
]);
