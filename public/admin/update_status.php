<?php
/**
 * admin/update_status.php
 * POST-only handler: admin can change application status.
 * Admin has full override — can set any valid status regardless of current state.
 */
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: applications.php");
    exit;
}

require_once __DIR__ . '/../app/models/Application.php';
$appModel = new Application();

$appId        = (int)($_POST['app_id'] ?? 0);
$newStatus    = trim($_POST['new_status'] ?? '');
$rejectReason = trim($_POST['rejection_reason'] ?? '');

// Valid statuses admin can set
$validStatuses = ['Submitted', 'Under Review', 'Approved', 'Rejected', 'Completed'];

if (!$appId || !in_array($newStatus, $validStatuses, true)) {
    header("Location: applications.php?error=" . urlencode("Invalid request."));
    exit;
}

$app = $appModel->findById($appId);
if (!$app) {
    header("Location: applications.php?error=" . urlencode("Application not found."));
    exit;
}

// Rejection reason is mandatory when rejecting
if ($newStatus === 'Rejected' && $rejectReason === '') {
    header("Location: view_application.php?id=$appId&error=" . urlencode("Rejection reason is required when rejecting an application."));
    exit;
}

// Use the model's transition-aware updater
$success = $appModel->updateStatusByOperator($appId, $newStatus, $rejectReason);

// If transition was blocked by model, do a direct admin override
if (!$success) {
    // Admin override: directly update without transition checks
    require_once __DIR__ . '/../config/database.php';
    $db = getDBConnection();
    $stmt = $db->prepare(
        "UPDATE applications SET status = :status, rejection_reason = :reason WHERE id = :id"
    );
    $success = $stmt->execute([
        ':status' => $newStatus,
        ':reason' => $newStatus === 'Rejected' ? $rejectReason : null,
        ':id'     => $appId,
    ]);
}

if ($success) {
    header("Location: view_application.php?id=$appId&success=" . urlencode("Status updated to \"$newStatus\" successfully."));
} else {
    header("Location: view_application.php?id=$appId&error=" . urlencode("Failed to update status. Please try again."));
}
exit;
