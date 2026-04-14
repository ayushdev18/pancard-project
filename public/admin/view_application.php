<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}
require_once __DIR__ . '/../app/models/Application.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { echo "Invalid Application ID."; exit; }

$appModel = new Application();
$app      = $appModel->findById($id);
$appDocs  = $appModel->getDocuments($id);

if (!$app) { echo "Application not found."; exit; }

// Flash messages
$successMsg = $_GET['success'] ?? '';
$errorMsg   = $_GET['error']   ?? '';

// Status transitions — admin sees all valid next states
$track   = $app['service_track'] ?? 'db_track';
$current = $app['status'];

if ($track === 'db_track') {
    $transitions = [
        'Submitted'    => ['Under Review'],
        'Under Review' => ['Approved', 'Rejected'],
        'Approved'     => ['Completed'],
        'Rejected'     => ['Submitted', 'Under Review'],   // admin override
        'Completed'    => [],
    ];
} else {
    $transitions = [
        'Submitted'    => ['Under Review'],
        'Under Review' => ['Approved', 'Rejected'],
        'Rejected'     => ['Submitted', 'Under Review'],
        'Approved'     => [],
        'Completed'    => [],
    ];
}
$allowedNext = $transitions[$current] ?? [];

$statusColors = [
    'Submitted'    => ['bg' => '#FFC107', 'txt' => '#1A1A1A'],
    'Under Review' => ['bg' => '#6366F1', 'txt' => '#fff'],
    'Approved'     => ['bg' => '#198754', 'txt' => '#fff'],
    'Rejected'     => ['bg' => '#DC3545', 'txt' => '#fff'],
    'Completed'    => ['bg' => '#0891B2', 'txt' => '#fff'],
];
$sc = $statusColors[$current] ?? ['bg' => '#6B7280', 'txt' => '#fff'];

function renderField($label, $value) {
    if (empty($value)) return '';
    return "<div class='mb-2'><strong>{$label}:</strong> " . htmlspecialchars($value) . "</div>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>View Application | Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #F8F9FA; }
        .admin-navbar { background: #0056D2; min-height: 60px; position: sticky; top: 0; z-index: 1030; box-shadow: 0 2px 10px rgba(0,86,210,.25); }
        .admin-navbar .navbar-brand { font-weight: 800; font-size: 1.1rem; color: #fff !important; }
        .info-card { background: #fff; border-radius: 14px; box-shadow: 0 4px 15px rgba(0,0,0,.07); padding: 20px; margin-bottom: 18px; }
        .info-card h6 { font-size: .82rem; text-transform: uppercase; letter-spacing: .05em; color: #6B7280; font-weight: 700; margin-bottom: 14px; padding-bottom: 8px; border-bottom: 1px solid #F3F4F6; }
        .field-row { display: flex; gap: 8px; padding: 8px 0; border-bottom: 1px solid #F9FAFB; font-size: .875rem; }
        .field-label { color: #6B7280; min-width: 150px; flex-shrink: 0; font-weight: 500; }
        .field-val { color: #111827; font-weight: 600; word-break: break-word; }
        .action-card { background: #fff; border-radius: 14px; box-shadow: 0 4px 15px rgba(0,0,0,.07); padding: 22px; position: sticky; top: 80px; }
        .status-pill { display: inline-block; padding: 5px 16px; border-radius: 50px; font-size: .82rem; font-weight: 700; }
        .form-select, .form-control { border: 1.5px solid #E5E7EB; border-radius: 8px; font-size: .875rem; }
        .form-select:focus, .form-control:focus { border-color: #0056D2; box-shadow: none; }
        .doc-link { display: inline-flex; align-items: center; gap: 6px; font-size: .8rem; padding: 5px 12px; border-radius: 8px; background: #F3F4F6; color: #374151; text-decoration: none; transition: background .15s; }
        .doc-link:hover { background: #DBEAFE; color: #1D4ED8; }
        .section-card { margin-bottom: 18px; border: none; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075); border-radius: 12px; }
        .section-header { background: #F8F9FA; padding: 10px 15px; border-bottom: 1px solid #dee2e6; font-weight: 700; border-radius: 12px 12px 0 0; font-size: .85rem; }
        .section-body { padding: 15px; background: white; border-radius: 0 0 12px 12px; }
    </style>
</head>
<body>

<!-- TOP NAVBAR -->
<nav class="navbar admin-navbar px-3">
    <div class="container-fluid px-0">
        <div class="d-flex align-items-center gap-2">
            <a class="navbar-brand" href="applications.php">
                <i class="fa-solid fa-arrow-left me-2"></i>Applications
            </a>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="text-white opacity-75 small d-none d-sm-inline">
                <i class="fa-solid fa-circle-user me-1"></i><?= htmlspecialchars($_SESSION['name']) ?>
            </span>
            <a href="../logout.php" class="btn btn-sm btn-outline-light">Logout</a>
        </div>
    </div>
</nav>

<div class="container-fluid px-3 px-md-4 py-4">

    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="applications.php">Applications</a></li>
            <li class="breadcrumb-item active"><?= htmlspecialchars($app['ack_no']) ?></li>
        </ol>
    </nav>

    <!-- Alerts -->
    <?php if ($successMsg): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fa-solid fa-circle-check me-2"></i><?= htmlspecialchars($successMsg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    <?php if ($errorMsg): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fa-solid fa-circle-exclamation me-2"></i><?= htmlspecialchars($errorMsg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="row g-4">

        <!-- LEFT: Application Details -->
        <div class="col-lg-8">

            <!-- Header card -->
            <div class="info-card d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3" style="border-left: 4px solid #0056D2;">
                <div>
                    <div class="text-muted small mb-1">ACK Number</div>
                    <div class="fw-bold fs-5 text-primary"><?= htmlspecialchars($app['ack_no']) ?></div>
                </div>
                <div>
                    <div class="text-muted small mb-1">Current Status</div>
                    <span class="status-pill" style="background:<?= $sc['bg'] ?>;color:<?= $sc['txt'] ?>">
                        <?= htmlspecialchars($current) ?>
                    </span>
                </div>
                <div>
                    <div class="text-muted small mb-1">Payment</div>
                    <?php if ($app['payment_status'] === 'Success'): ?>
                        <span class="badge bg-success px-3 py-2">✓ Success</span>
                    <?php else: ?>
                        <span class="badge bg-warning text-dark px-3 py-2"><?= htmlspecialchars($app['payment_status'] ?? 'Pending') ?></span>
                    <?php endif; ?>
                </div>
                <div>
                    <div class="text-muted small mb-1">Applied On</div>
                    <div class="fw-semibold"><?= date('d M Y', strtotime($app['created_at'])) ?></div>
                </div>
            </div>

            <!-- Service Details -->
            <div class="section-card">
                <div class="section-header"><i class="fa-solid fa-circle-info me-2 text-primary"></i>Service Details</div>
                <div class="section-body">
                    <?= renderField('Service Type', $app['service_type']) ?>
                    <?= renderField('Existing PAN', $app['existing_pan']) ?>
                    <?php if ($app['change_fields']): ?>
                        <div class='mb-2'><strong>Changes Requested:</strong> <?= implode(', ', json_decode($app['change_fields'], true)) ?></div>
                    <?php endif; ?>
                    <?= renderField('Previous Name', $app['previous_name']) ?>
                    <?= renderField('Guardian Name', $app['guardian_name']) ?>
                    <?= renderField('Guardian Relation', $app['guardian_relation']) ?>
                </div>
            </div>

            <!-- Personal Details -->
            <div class="section-card">
                <div class="section-header"><i class="fa-solid fa-user me-2 text-primary"></i>Personal Details</div>
                <div class="section-body">
                    <?= renderField('Full Name', $app['full_name']) ?>
                    <?= renderField('Date of Birth', $app['dob']) ?>
                    <?= renderField('Gender', $app['gender']) ?>
                    <?= renderField('Aadhaar', $app['aadhaar']) ?>
                    <?= renderField('Nationality', $app['nationality']) ?>
                    <?= renderField('Father Name', $app['father_name']) ?>
                    <?= renderField('Mother Name', $app['mother_name']) ?>
                    <?= renderField('Spouse Name', $app['spouse_name']) ?>
                </div>
            </div>

            <!-- Address & Contact -->
            <div class="section-card">
                <div class="section-header"><i class="fa-solid fa-map-marker-alt me-2 text-primary"></i>Address &amp; Contact</div>
                <div class="section-body">
                    <?= renderField('Address Line 1', $app['address_line1']) ?>
                    <?= renderField('Address Line 2', $app['address_line2']) ?>
                    <?= renderField('City', $app['city']) ?>
                    <?= renderField('State', $app['state']) ?>
                    <?= renderField('Pincode', $app['pincode']) ?>
                    <?= renderField('Country', $app['country']) ?>
                    <hr>
                    <?= renderField('Mobile', $app['mobile']) ?>
                    <?= renderField('Email', $app['email']) ?>
                    <?= renderField('WhatsApp', $app['whatsapp_no']) ?>
                </div>
            </div>

            <!-- Documents -->
            <div class="section-card">
                <div class="section-header"><i class="fa-solid fa-folder-open me-2 text-primary"></i>Uploaded Documents</div>
                <div class="section-body">
                    <?php if (empty($appDocs)): ?>
                        <span class="text-muted small">No documents uploaded.</span>
                    <?php else: ?>
                        <div class="d-flex flex-wrap gap-2 mt-1">
                        <?php foreach ($appDocs as $doc): ?>
                            <a href="../<?= htmlspecialchars($doc['file_path']) ?>" target="_blank" class="doc-link">
                                <i class="fa-solid fa-file-image text-primary"></i>
                                <?= htmlspecialchars($doc['document_category']) ?>
                                <small class="text-muted">(<?= htmlspecialchars($doc['document_type']) ?>)</small>
                            </a>
                        <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Rejection Reason (if rejected) -->
            <?php if ($current === 'Rejected' && !empty($app['rejection_reason'])): ?>
            <div class="alert alert-danger d-flex gap-2" style="border-radius:12px;">
                <i class="fa-solid fa-circle-exclamation mt-1"></i>
                <div>
                    <strong>Rejection Reason:</strong><br>
                    <?= htmlspecialchars($app['rejection_reason']) ?>
                </div>
            </div>
            <?php endif; ?>

        </div><!-- /left col -->

        <!-- RIGHT: Action Panel -->
        <div class="col-lg-4">
            <div class="action-card">
                <h6 class="fw-bold mb-3 text-dark"><i class="fa-solid fa-sliders me-2 text-primary"></i>Admin Actions</h6>

                <!-- ─── Change Status ─── -->
                <?php if (!empty($allowedNext)): ?>
                <form action="update_status.php" method="POST">
                    <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Change Status</label>
                        <select name="new_status" id="newStatusSelect" class="form-select" required>
                            <option value="">— Select New Status —</option>
                            <?php foreach ($allowedNext as $ns): ?>
                            <option value="<?= $ns ?>"><?= $ns ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3" id="rejectionBlock" style="display:none;">
                        <label class="form-label fw-semibold small">Rejection Reason <span class="text-danger">*</span></label>
                        <textarea name="rejection_reason" id="rejectionReason" class="form-control" rows="3"
                                  placeholder="Enter mandatory rejection reason..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 fw-bold">
                        <i class="fa-solid fa-check me-1"></i> Update Status
                    </button>
                </form>
                <?php else: ?>
                <div class="alert alert-secondary py-2 small mb-3">
                    <i class="fa-solid fa-lock me-1"></i>
                    No further status changes available for <strong><?= htmlspecialchars($current) ?></strong>.
                </div>
                <?php endif; ?>

                <hr class="my-3">

                <!-- Status Timeline -->
                <div class="mb-3">
                    <div class="fw-bold small text-muted mb-2 text-uppercase" style="letter-spacing:.04em;">
                        <i class="fa-solid fa-timeline me-1 text-primary"></i> Status History
                    </div>
                    <?php
                    $stepsOrder = ['Submitted', 'Under Review', 'Approved', 'Completed'];
                    $stepIdx    = array_search($current, $stepsOrder);
                    foreach ($stepsOrder as $i => $step):
                        $isDone   = ($stepIdx !== false && $i < $stepIdx);
                        $isActive = ($current === $step);
                        $isRejected = ($current === 'Rejected' && $step === 'Under Review');
                    ?>
                    <div class="d-flex align-items-center gap-2 mb-2" style="font-size:.82rem;">
                        <?php if ($isDone): ?>
                            <span style="width:22px;height:22px;border-radius:50%;background:#22c55e;flex-shrink:0;display:inline-flex;align-items:center;justify-content:center;">
                                <i class="fa-solid fa-check" style="color:#fff;font-size:.55rem;"></i>
                            </span>
                            <span class="text-muted text-decoration-line-through"><?= $step ?></span>
                        <?php elseif ($isActive): ?>
                            <span style="width:22px;height:22px;border-radius:50%;background:<?= $sc['bg'] ?>;flex-shrink:0;display:inline-flex;align-items:center;justify-content:center;">
                                <i class="fa-solid fa-circle" style="color:<?= $sc['txt'] ?>;font-size:.45rem;"></i>
                            </span>
                            <strong><?= $step ?></strong>
                        <?php else: ?>
                            <span style="width:22px;height:22px;border-radius:50%;background:#E5E7EB;flex-shrink:0;display:inline-flex;align-items:center;justify-content:center;">
                                <span style="font-size:.6rem;color:#9CA3AF;"><?= $i+1 ?></span>
                            </span>
                            <span class="text-muted"><?= $step ?></span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    <?php if ($current === 'Rejected'): ?>
                    <div class="d-flex align-items-center gap-2 mb-2" style="font-size:.82rem;">
                        <span style="width:22px;height:22px;border-radius:50%;background:#ef4444;flex-shrink:0;display:inline-flex;align-items:center;justify-content:center;">
                            <i class="fa-solid fa-xmark" style="color:#fff;font-size:.55rem;"></i>
                        </span>
                        <strong class="text-danger">Rejected</strong>
                    </div>
                    <?php endif; ?>
                </div>

                <hr class="my-3">

                <!-- Quick Info -->
                <div class="small text-muted mb-3">
                    <div class="mb-1"><i class="fa-solid fa-calendar me-1"></i> Applied: <strong><?= date('d M Y', strtotime($app['created_at'])) ?></strong></div>
                    <div><i class="fa-solid fa-clock-rotate-left me-1"></i> Updated: <strong><?= date('d M Y, h:i A', strtotime($app['updated_at'] ?? $app['created_at'])) ?></strong></div>
                </div>

                <!-- PAN Form 49A -->
                <hr class="my-3">
                <div>
                    <div class="fw-bold small text-muted mb-2 text-uppercase" style="letter-spacing:.04em;">
                        <i class="fa-solid fa-file-pdf me-1 text-danger"></i> PAN Application Form
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="../view_pan_form.php?id=<?= (int)$app['id'] ?>"
                           target="_blank" class="btn btn-outline-primary btn-sm fw-semibold">
                            <i class="fa-solid fa-eye me-1"></i> View Form 49A
                        </a>
                        <a href="../view_pan_form.php?id=<?= (int)$app['id'] ?>&print=1"
                           class="btn btn-outline-success btn-sm fw-semibold">
                            <i class="fa-solid fa-print me-1"></i> Print / Save PDF
                        </a>
                    </div>
                </div>

            </div>
        </div><!-- /right col -->

    </div><!-- /row -->
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Show rejection reason textarea when "Rejected" is selected
document.getElementById('newStatusSelect')?.addEventListener('change', function () {
    const block  = document.getElementById('rejectionBlock');
    const reason = document.getElementById('rejectionReason');
    const isRejected = this.value === 'Rejected';
    block.style.display = isRejected ? 'block' : 'none';
    reason.required = isRejected;
});
</script>
</body>
</html>
