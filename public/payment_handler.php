<?php
// public/payment_handler.php — Verify payment (mock sandbox) + update session
if (session_status() === PHP_SESSION_NONE) session_start();

// CSRF check
$token = $_POST['csrf_token'] ?? '';
if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
    http_response_code(403);
    die('Invalid CSRF token.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Guard: must have pre-form
$preForm = $_SESSION['pre_pan'] ?? [];
if (empty($preForm['service_type'])) {
    header('Location: index.php#services');
    exit;
}

require_once __DIR__ . '/../config/database.php';
loadEnv(__DIR__ . '/../.env');

$mode       = $_ENV['PAYMENT_GW_MODE'] ?? 'sandbox';
$payMethod  = $_POST['pay_method'] ?? 'upi';
$amount     = (int)($_POST['amount'] ?? 107);

// ── Sandbox / Mock Payment Processing ────────────────────────
// In production: integrate Razorpay / PayU / CCAvenue here
if ($mode === 'sandbox') {
    // Always succeed in sandbox
    $txnId = 'TXN' . strtoupper(bin2hex(random_bytes(6)));
    $_SESSION['payment_status'] = 'Success';
    $_SESSION['payment_txn_id'] = $txnId;
    $_SESSION['payment_method'] = $payMethod;
    $_SESSION['payment_amount']  = $amount;

    // Merge pre_pan into pan_form for the 8-step wizard to continue
    $existing = $_SESSION['pan_form'] ?? [];
    $_SESSION['pan_form'] = array_merge($existing, $preForm, [
        'payment_status' => 'Success',
        'payment_txn_id' => $txnId,
    ]);

    // Redirect to apply.php (wizard) with payment=done flag
    $service = $preForm['service_type'] === 'Apply New PAN Card' ? 'new' : 'correction';
    header('Location: apply.php?service=' . urlencode($service) . '&payment=done&txn=' . urlencode($txnId));
    exit;
}

// ── Real Gateway (placeholder) ────────────────────────────────
// TODO: Replace with actual gateway callback validation
header('Location: payment.php?error=gateway_not_configured');
exit;
