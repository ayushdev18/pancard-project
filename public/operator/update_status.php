<?php
/**
 * operator/update_status.php
 * POST-only handler: validate + update application status with transition enforcement.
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

$appId       = (int)($_POST['app_id'] ?? 0);
$newStatus   = trim($_POST['new_status'] ?? '');
$rejectReason = trim($_POST['rejection_reason'] ?? '');

// Guard: application must exist and be paid
$app = $appModel->findById($appId);
if (!$app || $app['payment_status'] !== 'Success') {
    header("Location: applications.php?error=" . urlencode("Application not found or not paid."));
    exit;
}

// Guard: rejection reason required when rejecting
if ($newStatus === 'Rejected' && $rejectReason === '') {
    header("Location: view_application.php?id=$appId&error=" . urlencode("Rejection reason is mandatory when rejecting an application."));
    exit;
}

// Attempt status update (model enforces transition rules)
$success = $appModel->updateStatusByOperator($appId, $newStatus, $rejectReason);

if ($success) {
    header("Location: view_application.php?id=$appId&success=" . urlencode("Status updated to \"$newStatus\" successfully."));
} else {
    header("Location: view_application.php?id=$appId&error=" . urlencode("Status change not allowed. Current status does not permit this transition."));
}
exit;
