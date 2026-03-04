<?php
/**
 * migrate.php — Run once to apply DB schema changes.
 * Visit: http://localhost/pancard-project/migrate.php
 * DELETE this file after successful run.
 */
require_once __DIR__ . '/config/database.php';

$db      = getDBConnection();
$results = [];

$migrations = [
    'Modify status ENUM (add Under Review, Completed)' =>
        "ALTER TABLE applications MODIFY COLUMN status ENUM('Submitted','Under Review','Approved','Rejected','Completed') DEFAULT 'Submitted'",

    'Add payment_status column' =>
        "ALTER TABLE applications ADD COLUMN IF NOT EXISTS payment_status ENUM('Pending','Success','Failed') DEFAULT 'Pending' AFTER status",

    'Add payment_txn_id column' =>
        "ALTER TABLE applications ADD COLUMN IF NOT EXISTS payment_txn_id VARCHAR(100) DEFAULT NULL AFTER payment_status",

    'Add rejection_reason column' =>
        "ALTER TABLE applications ADD COLUMN IF NOT EXISTS rejection_reason TEXT DEFAULT NULL AFTER payment_txn_id",

    'Add api_status column' =>
        "ALTER TABLE applications ADD COLUMN IF NOT EXISTS api_status ENUM('Not Submitted','Submitted','Failed') DEFAULT 'Not Submitted' AFTER rejection_reason",

    'Add pdf_path column' =>
        "ALTER TABLE applications ADD COLUMN IF NOT EXISTS pdf_path VARCHAR(255) DEFAULT NULL AFTER api_status",

    'Create storage/pdfs directory' => null,
    'Create storage/pan_forms directory' => null,
];

// Create storage directories
foreach (['storage/pdfs', 'storage/pan_forms'] as $dir) {
    $path = __DIR__ . '/' . $dir . '/';
    if (!is_dir($path)) {
        mkdir($path, 0755, true)
            ? $results[] = ['ok' => true,  'msg' => "Create $dir directory"]
            : $results[] = ['ok' => false, 'msg' => "Create $dir directory — FAILED (check permissions)"];
    } else {
        $results[] = ['ok' => true, 'msg' => "Create $dir directory — Already exists ✓"];
    }
}

foreach ($migrations as $desc => $sql) {
    if ($sql === null) continue; // handled above
    try {
        $db->exec($sql);
        $results[] = ['ok' => true,  'msg' => $desc];
    } catch (PDOException $e) {
        $results[] = ['ok' => false, 'msg' => $desc . ' — ' . $e->getMessage()];
    }
}

// Verify columns
$cols   = $db->query("SHOW COLUMNS FROM applications")->fetchAll(PDO::FETCH_COLUMN);
$needed = ['payment_status', 'payment_txn_id', 'rejection_reason', 'api_status', 'pdf_path'];
$allOk  = count(array_diff($needed, $cols)) === 0 && is_dir($pdfDir);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>DB Migration | PAN Card Services</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>body{font-family:Inter,sans-serif;background:#f8f9fa;}</style>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
<div class="container" style="max-width:640px;">
    <div class="card shadow-sm border-0 rounded-4 p-4">
        <h4 class="fw-bold mb-1"><i class="fa-solid fa-database me-2 text-primary"></i>DB Migration</h4>
        <p class="text-muted small mb-4">PAN Card Services — v4 Schema Update (Operator Role + PDF Support)</p>

        <?php foreach ($results as $r): ?>
        <div class="d-flex align-items-start gap-2 mb-2">
            <i class="fa-solid <?= $r['ok'] ? 'fa-circle-check text-success' : 'fa-circle-xmark text-danger' ?> mt-1 flex-shrink-0"></i>
            <span class="small"><?= htmlspecialchars($r['msg']) ?></span>
        </div>
        <?php endforeach; ?>

        <hr>

        <?php if ($allOk): ?>
        <div class="alert alert-success mb-3">
            <i class="fa-solid fa-circle-check me-2"></i>
            <strong>All migrations successful!</strong> Your database is up to date.
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="operator/dashboard.php" class="btn btn-primary"><i class="fa-solid fa-headset me-2"></i>Operator Dashboard</a>
            <a href="admin/dashboard.php" class="btn btn-outline-secondary"><i class="fa-solid fa-shield me-2"></i>Admin Dashboard</a>
            <a href="public/index.php" class="btn btn-outline-success"><i class="fa-solid fa-house me-2"></i>Home</a>
        </div>
        <p class="text-danger small mt-3 mb-0">
            <i class="fa-solid fa-triangle-exclamation me-1"></i>
            <strong>Security:</strong> Delete <code>migrate.php</code> from your server after migration.
        </p>
        <?php else: ?>
        <div class="alert alert-warning mb-3">
            <i class="fa-solid fa-triangle-exclamation me-2"></i>
            <strong>Some steps failed.</strong> Check error messages above. Ensure MySQL is running and XAMPP has permissions.
        </div>
        <button onclick="location.reload()" class="btn btn-primary">
            <i class="fa-solid fa-rotate me-2"></i>Retry Migration
        </button>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
