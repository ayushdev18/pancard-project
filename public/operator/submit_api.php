<?php
/**
 * operator/submit_api.php
 * POST-only handler: submit an approved, paid application to PAN Portal API.
 */
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['operator', 'admin'])) {
    header("Location: ../login.php");
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: applications.php");
    exit;
}

require_once __DIR__ . '/../app/models/Application.php';
$appModel = new Application();

$appId = (int)($_POST['app_id'] ?? 0);
$app   = $appModel->findById($appId);

// Security checks
if (!$app) {
    header("Location: applications.php?error=" . urlencode("Application not found."));
    exit;
}
if ($app['payment_status'] !== 'Success') {
    header("Location: view_application.php?id=$appId&error=" . urlencode("Payment not completed. Cannot submit to API."));
    exit;
}
if ($app['status'] !== 'Approved') {
    header("Location: view_application.php?id=$appId&error=" . urlencode("Application must be Approved before API submission."));
    exit;
}
if ($app['api_status'] === 'Submitted') {
    header("Location: view_application.php?id=$appId&error=" . urlencode("Application already submitted to PAN Portal."));
    exit;
}

/**
 * ── MOCK API CALL ────────────────────────────────────────────────────────────
 * Replace the block below with a real cURL/Guzzle call to the PAN Portal API.
 * Expected real usage:
 *   $response = callPanPortalApi($app);
 *   $ackNo    = $response['ack_no'];
 * ────────────────────────────────────────────────────────────────────────────
 */
$mockSuccess  = true;   // Set to false to simulate API failure
$generatedAck = 'PAN' . date('Y') . str_pad($appId, 6, '0', STR_PAD_LEFT);
$apiResponse  = json_encode(['status' => 'success', 'ack_no' => $generatedAck]);

if ($mockSuccess) {
    $ok = $appModel->markApiSubmitted($appId, $generatedAck, $apiResponse);
    if ($ok) {
        header("Location: view_application.php?id=$appId&success=" . urlencode("Application submitted to PAN Portal. ACK: $generatedAck"));
    } else {
        header("Location: view_application.php?id=$appId&error=" . urlencode("Database update failed. Please try again."));
    }
} else {
    header("Location: view_application.php?id=$appId&error=" . urlencode("PAN Portal API returned an error. Please try again later."));
}
exit;
