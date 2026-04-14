<?php
/**
 * public/razorpay_order.php
 * Creates a Razorpay Order and returns order_id + key to the front-end.
 * Called via AJAX (POST) from wizard.js before opening Razorpay checkout.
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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
    exit;
}

require_once __DIR__ . '/../config/database.php';
loadEnv(__DIR__ . '/../.env');

$keyId     = $_ENV['PAYMENT_GW_KEY']    ?? '';
$keySecret = $_ENV['PAYMENT_GW_SECRET'] ?? '';
$fee       = (int)($_ENV['PAYMENT_FEE'] ?? 107);

// Determine dynamic fee based on selected service
$selectedService = $_SESSION['pan_form']['service_type'] ?? '';
$serviceFees = [
    'Apply New PAN Card' => 130,
    'Below 18 Years Old' => 160,
    'Hindu Undivided Family' => 249,
    'Partnership Firm' => 249,
    'Limited Liability Partnership Firm' => 249,
    'Trust' => 499,
    'Co-Operative Society' => 499,
    'Association' => 499
];
if (isset($serviceFees[$selectedService])) {
    $fee = $serviceFees[$selectedService];
}

// Allow caller to override amount (e.g., instant PAN pages hardcode ₹107)
if (!empty($_POST['amount_override']) && (int)$_POST['amount_override'] > 0) {
    $amountPaisa = (int)$_POST['amount_override'];
    $fee = (int)($amountPaisa / 100);
} else {
    // Amount in paisa
    $amountPaisa = $fee * 100;
}

// Receipt ID from session (not stored yet, just a temp ref)
$receipt = 'rcpt_' . time() . '_' . substr(bin2hex(random_bytes(4)), 0, 8);

// Create Razorpay order via API
$url     = 'https://api.razorpay.com/v1/orders';
$payload = json_encode([
    'amount'   => $amountPaisa,
    'currency' => 'INR',
    'receipt'  => $receipt,
]);

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_USERPWD        => "$keyId:$keySecret",
    CURLOPT_TIMEOUT        => 15,
]);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($curlErr || $httpCode !== 200) {
    error_log("Razorpay order creation failed: HTTP $httpCode | cURL: $curlErr | Response: $response");
    echo json_encode(['status' => 'error', 'message' => 'Payment gateway error. Please try again.']);
    exit;
}

$order = json_decode($response, true);
if (empty($order['id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Could not create payment order.']);
    exit;
}

// Store order_id in session for verification
$_SESSION['rzp_order_id'] = $order['id'];
$_SESSION['rzp_amount']   = $amountPaisa;

echo json_encode([
    'status'   => 'ok',
    'order_id' => $order['id'],
    'amount'   => $amountPaisa,
    'key_id'   => $keyId,
    'currency' => 'INR',
    'fee_display' => $fee,
]);
