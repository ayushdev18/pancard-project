<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['operator', 'admin'])) {
    header("Location: ../login.php");
    exit;
}
require_once __DIR__ . '/../app/models/Application.php';

$appModel = new Application();
$id  = (int)($_GET['id'] ?? 0);
$app = $appModel->findById($id);
$appDocs = $appModel->getDocuments($id);
if (!$app || $app['payment_status'] !== 'Success') {
    header("Location: applications.php");
    exit;
}

// Flash messages from POST redirects
$successMsg = $_GET['success'] ?? '';
$errorMsg   = $_GET['error']   ?? '';

// db_track (Other PAN Services) vs api_track use different transition rules
$track = $app['service_track'] ?? 'db_track';
if ($track === 'db_track') {
    $transitions = [
        'Submitted'    => ['Under Review'],
        'Under Review' => ['Approved', 'Rejected'],
        'Approved'     => ['Completed'],
    ];
} else {
    $transitions = [
        'Submitted'    => ['Under Review'],
        'Under Review' => ['Approved', 'Rejected'],
    ];
}
$allowedNext = $transitions[$app['status']] ?? [];

// Labels for display
$serviceLabel = $app['service_type'];
$statusColors = [
    'Submitted'    => ['bg'=>'#FFC107','txt'=>'#1A1A1A'],
    'Under Review' => ['bg'=>'#6366F1','txt'=>'#fff'],
    'Approved'     => ['bg'=>'#198754','txt'=>'#fff'],
    'Rejected'     => ['bg'=>'#DC3545','txt'=>'#fff'],
    'Completed'    => ['bg'=>'#0891B2','txt'=>'#fff'],
];
$sc = $statusColors[$app['status']] ?? ['bg'=>'#6B7280','txt'=>'#fff'];
$isDbTrack = ($track === 'db_track');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>View Application | Operator Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family:'Inter',sans-serif; background:#F8F9FA; }
        .op-navbar{background:#0056D2;min-height:60px;position:sticky;top:0;z-index:1030;box-shadow:0 2px 10px rgba(0,86,210,.25)}
        .op-navbar .navbar-brand{font-weight:800;font-size:1.1rem;color:#fff!important}
        @media(min-width:992px){.op-layout{display:flex}.sidebar-static{width:220px;min-height:calc(100vh - 60px);background:#fff;box-shadow:2px 0 10px rgba(0,0,0,.06);flex-shrink:0;position:sticky;top:60px;height:calc(100vh - 60px);overflow-y:auto}.main-content{flex:1;min-width:0}}
        @media(max-width:991.98px){.sidebar-static{display:none}}
        .sidebar-offcanvas{width:240px;background:#fff}
        .sidebar-offcanvas .offcanvas-header{background:#0056D2;padding:16px 20px}
        .sidebar-offcanvas .offcanvas-title{color:#fff;font-weight:700}
        .sidebar-offcanvas .btn-close{filter:invert(1)}
        .info-card{background:#fff;border-radius:14px;box-shadow:0 4px 15px rgba(0,0,0,.07);padding:20px;margin-bottom:18px}
        .info-card h6{font-size:.82rem;text-transform:uppercase;letter-spacing:.05em;color:#6B7280;font-weight:700;margin-bottom:14px;padding-bottom:8px;border-bottom:1px solid #F3F4F6}
        .field-row{display:flex;gap:8px;padding:8px 0;border-bottom:1px solid #F9FAFB;font-size:.875rem}
        .field-label{color:#6B7280;min-width:160px;flex-shrink:0;font-weight:500}
        .field-val{color:#111827;font-weight:600;word-break:break-word}
        .doc-thumb{width:80px;height:80px;object-fit:cover;border-radius:8px;border:1px solid #E5E7EB}
        .doc-link{display:inline-flex;align-items:center;gap:6px;font-size:.8rem;padding:5px 12px;border-radius:8px;background:#F3F4F6;color:#374151;text-decoration:none;transition:background .15s}
        .doc-link:hover{background:#DBEAFE;color:#1D4ED8}
        .action-card{background:#fff;border-radius:14px;box-shadow:0 4px 15px rgba(0,0,0,.07);padding:20px;position:sticky;top:80px}
        .status-pill{display:inline-block;padding:5px 14px;border-radius:50px;font-size:.82rem;font-weight:700}
        .form-select,.form-control{border:1.5px solid #E5E7EB;border-radius:8px;font-size:.875rem}
        .form-select:focus,.form-control:focus{border-color:#0056D2;box-shadow:none}
        .btn-api{background:#0D9488;color:#fff;border:none;font-weight:700;font-size:.88rem;border-radius:8px;padding:10px 18px;width:100%;transition:background .2s}
        .btn-api:hover{background:#0f766e}
        .btn-api:disabled{background:#94A3B8;cursor:not-allowed}
    </style>
</head>
<body>

<nav class="navbar op-navbar px-3">
    <div class="container-fluid px-0">
        <div class="d-flex align-items-center gap-2">
            <button class="btn btn-sm btn-outline-light d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas">
                <i class="fa-solid fa-bars"></i>
            </button>
            <a class="navbar-brand" href="dashboard.php"><i class="fa-solid fa-headset me-2"></i>Operator Portal</a>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="d-none d-sm-inline" style="font-size:.85rem;color:rgba(255,255,255,.8)">
                <i class="fa-solid fa-circle-user me-1"></i><?= htmlspecialchars($_SESSION['name']) ?>
            </span>
            <a href="../logout.php" class="btn btn-sm btn-outline-light">
                <span class="d-none d-sm-inline">Logout</span>
                <i class="fa-solid fa-power-off d-sm-none"></i>
            </a>
        </div>
    </div>
</nav>

<div class="offcanvas offcanvas-start sidebar-offcanvas" tabindex="-1" id="sidebarOffcanvas">
    <div class="offcanvas-header">
        <span class="offcanvas-title"><i class="fa-solid fa-headset me-2"></i>Operator Portal</span>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-0"><?php include __DIR__ . '/partials/sidebar_nav.php'; ?></div>
</div>

<div class="op-layout">
    <div class="sidebar-static d-none d-lg-block"><?php include __DIR__ . '/partials/sidebar_nav.php'; ?></div>

    <div class="main-content p-3 p-md-4">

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
                <div class="info-card d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3" style="border-left:4px solid #0056D2;">
                    <div>
                        <div class="text-muted small mb-1">ACK Number</div>
                        <div class="fw-bold fs-5 text-primary"><?= htmlspecialchars($app['ack_no']) ?></div>
                    </div>
                    <div>
                        <div class="text-muted small mb-1">Current Status</div>
                        <span class="status-pill" style="background:<?= $sc['bg'] ?>;color:<?= $sc['txt'] ?>">
                            <?= htmlspecialchars($app['status']) ?>
                        </span>
                    </div>
                    <div>
                        <div class="text-muted small mb-1">Payment</div>
                        <span class="badge bg-success px-3 py-2">✓ Success</span>
                    </div>
                    <div>
                        <div class="text-muted small mb-1">Applied On</div>
                        <div class="fw-semibold"><?= date('d M Y', strtotime($app['created_at'])) ?></div>
                    </div>
                </div>

                <!-- Personal Info -->
                <div class="info-card">
                    <h6><i class="fa-solid fa-user me-2 text-primary"></i>Personal Details</h6>
                    <?php $fields = [
                        'Full Name'=>$app['full_name'], 'Service Type'=>$app['service_type'],
                        'Date of Birth'=>$app['dob'], 'Gender'=>$app['gender'],
                        'Aadhaar No.'=>substr_replace($app['aadhaar']??'','XXXX-XXXX-',0,9),
                        'Nationality'=>$app['nationality']??'Indian',
                        'Father Name'=>$app['father_name']??'—', 'Mother Name'=>$app['mother_name']??'—',
                        'Spouse Name'=>$app['spouse_name']??'—',
                    ];
                    foreach($fields as $lbl=>$val): ?>
                    <div class="field-row">
                        <span class="field-label"><?= $lbl ?></span>
                        <span class="field-val"><?= htmlspecialchars($val??'—') ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Address -->
                <div class="info-card">
                    <h6><i class="fa-solid fa-location-dot me-2 text-primary"></i>Address Details</h6>
                    <?php $fields = [
                        'Address Line 1'=>$app['address_line1'], 'Address Line 2'=>$app['address_line2']??'—',
                        'City'=>$app['city'], 'State'=>$app['state'],
                        'PIN Code'=>$app['pincode'], 'Country'=>$app['country']??'India',
                    ];
                    foreach($fields as $lbl=>$val): ?>
                    <div class="field-row">
                        <span class="field-label"><?= $lbl ?></span>
                        <span class="field-val"><?= htmlspecialchars($val??'—') ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Contact -->
                <div class="info-card">
                    <h6><i class="fa-solid fa-phone me-2 text-primary"></i>Contact Details</h6>
                    <?php $fields = [
                        'Mobile'=>$app['mobile'], 'Alt. Mobile'=>$app['alt_mobile']??'—',
                        'Email'=>$app['email'], 'WhatsApp'=>$app['whatsapp_no']??'—',
                    ];
                    foreach($fields as $lbl=>$val): ?>
                    <div class="field-row">
                        <span class="field-label"><?= $lbl ?></span>
                        <span class="field-val"><?= htmlspecialchars($val??'—') ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Documents -->
                <div class="info-card">
                    <h6><i class="fa-solid fa-folder-open me-2 text-primary"></i>Uploaded Documents</h6>
                    <div class="d-flex flex-wrap gap-2 mt-2">
                    <?php if (empty($appDocs)): ?>
                        <span class="text-muted small">No documents uploaded.</span>
                    <?php else: ?>
                        <?php foreach ($appDocs as $doc): ?>
                            <a href="../<?= htmlspecialchars($doc['file_path']) ?>" target="_blank" class="doc-link" title="<?= htmlspecialchars($doc['document_type']) ?>">
                                <i class="fa-solid fa-file-image text-primary"></i> <?= htmlspecialchars($doc['document_category']) ?>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </div>
                </div>

                <!-- Rejection Reason (if rejected) -->
                <?php if ($app['status'] === 'Rejected' && !empty($app['rejection_reason'])): ?>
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
                    <h6 class="fw-bold mb-3 text-dark"><i class="fa-solid fa-sliders me-2 text-primary"></i>Actions</h6>

                    <!-- Change Status -->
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
                    <hr class="my-3">
                    <?php else: ?>
                    <div class="alert alert-secondary py-2 small mb-3">
                        <i class="fa-solid fa-lock me-1"></i>
                        No further status changes allowed for <strong><?= htmlspecialchars($app['status']) ?></strong>.
                    </div>
                    <?php endif; ?>

                    <!-- Submit to API / DB Track Notice -->
                    <?php if ($isDbTrack): ?>
                    <div class="alert py-2 small mb-0" style="background:#F0FDF4;border:1px solid #BBF7D0;border-radius:10px;">
                        <i class="fa-solid fa-database me-1 text-success"></i>
                        <strong>No API Call Required.</strong><br>
                        <span class="text-muted">This service is processed <strong>internally</strong>. Mark status as <strong>Completed</strong> once done.</span>
                    </div>
                    <?php else: ?>
                    <?php
                    $canSubmitApi = ($app['status'] === 'Approved' && $app['payment_status'] === 'Success' && $app['api_status'] !== 'Submitted');
                    ?>
                    <form action="submit_api.php" method="POST">
                        <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
                        <?php if ($app['api_status'] === 'Submitted'): ?>
                        <div class="alert alert-success py-2 small">
                            <i class="fa-solid fa-circle-check me-1"></i>
                            Already submitted to PAN Portal.
                        </div>
                        <?php else: ?>
                        <button type="submit" class="btn-api <?= !$canSubmitApi ? 'disabled' : '' ?>"
                                <?= !$canSubmitApi ? 'disabled' : '' ?>
                                onclick="return confirm('Submit this application to PAN Portal?')">
                            <i class="fa-solid fa-paper-plane me-2"></i>Submit to PAN Portal
                        </button>
                        <?php if (!$canSubmitApi): ?>
                        <p class="text-muted small mt-2 mb-0">
                            <i class="fa-solid fa-info-circle me-1"></i>
                            Application must be <strong>Approved</strong> and payment <strong>Success</strong> to submit.
                        </p>
                        <?php endif; ?>
                        <?php endif; ?>
                    </form>
                    <?php endif; ?>

                    <hr class="my-3">

                    <!-- Quick Info -->
                    <div class="small text-muted">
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
    </div><!-- /main-content -->
</div><!-- /op-layout -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Show rejection reason textarea when "Rejected" is selected
document.getElementById('newStatusSelect')?.addEventListener('change', function () {
    const block = document.getElementById('rejectionBlock');
    const reason = document.getElementById('rejectionReason');
    const isRejected = this.value === 'Rejected';
    block.style.display = isRejected ? 'block' : 'none';
    reason.required = isRejected;
});
</script>
</body>
</html>
