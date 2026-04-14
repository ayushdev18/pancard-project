<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['operator', 'admin'])) {
    header("Location: ../login.php");
    exit;
}
require_once __DIR__ . '/../app/models/Application.php';

$appModel = new Application();

// Collect filters from GET
$filters = [
    'service_type' => trim($_GET['service_type'] ?? ''),
    'status'       => trim($_GET['status']       ?? ''),
    'date_from'    => trim($_GET['date_from']    ?? ''),
    'date_to'      => trim($_GET['date_to']      ?? ''),
    'search'       => trim($_GET['search']       ?? ''),
];

// Operators ONLY see db_track applications — API track goes to PAN portal, no operator action needed
$applications = $appModel->getByTrack('db_track', array_filter($filters));

// Only db_track service types shown to operator
$serviceTypes = [
    'Duplicate PAN Card', 'Lost / Damaged PAN',
    'Minor to Major PAN', 'PAN After Marriage', 'PAN 2.0 with QR Code'
];
$statuses = ['Submitted', 'Under Review', 'Approved', 'Rejected', 'Completed'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Applications | Operator Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #F8F9FA; }
        .op-navbar { background:#0056D2; min-height:60px; position:sticky; top:0; z-index:1030; box-shadow:0 2px 10px rgba(0,86,210,.25); }
        .op-navbar .navbar-brand { font-weight:800; font-size:1.1rem; color:#fff !important; }
        .op-navbar .nav-user-text { font-size:.85rem; color:rgba(255,255,255,.8); }
        @media(min-width:992px){.op-layout{display:flex}.sidebar-static{width:220px;min-height:calc(100vh - 60px);background:#fff;box-shadow:2px 0 10px rgba(0,0,0,.06);flex-shrink:0;position:sticky;top:60px;height:calc(100vh - 60px);overflow-y:auto}.main-content{flex:1;min-width:0}}
        @media(max-width:991.98px){.sidebar-static{display:none}}
        .sidebar-offcanvas{width:240px;background:#fff}
        .sidebar-offcanvas .offcanvas-header{background:#0056D2;padding:16px 20px}
        .sidebar-offcanvas .offcanvas-title{color:#fff;font-weight:700}
        .sidebar-offcanvas .btn-close{filter:invert(1)}
        .table-card{border:none;border-radius:14px;box-shadow:0 4px 15px rgba(0,0,0,.07);overflow:hidden}
        .table-card .card-header{background:#fff;border-bottom:1px solid #F3F4F6;padding:16px 20px}
        .table thead th{background:#F8F9FA;font-size:.77rem;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#6B7280;border-bottom:2px solid #E5E7EB;white-space:nowrap;padding:11px 14px}
        .table tbody td{padding:11px 14px;vertical-align:middle;font-size:.875rem}
        .table-hover tbody tr:hover{background:#F0F6FF}
        .badge-status{font-size:.71rem;font-weight:600;padding:4px 10px;border-radius:20px}
        .btn-action{font-size:.75rem;padding:4px 10px;border-radius:6px}
        .filter-bar{background:#fff;border-radius:12px;padding:16px;box-shadow:0 2px 8px rgba(0,0,0,.05);margin-bottom:20px}
        .filter-bar .form-control,.filter-bar .form-select{font-size:.875rem;border:1.5px solid #E5E7EB;border-radius:8px}
        .filter-bar .form-control:focus,.filter-bar .form-select:focus{border-color:#0056D2;box-shadow:none}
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
            <span class="nav-user-text d-none d-sm-inline"><i class="fa-solid fa-circle-user me-1"></i><?= htmlspecialchars($_SESSION['name']) ?></span>
            <a href="../logout.php" class="btn btn-sm btn-outline-light">
                <i class="fa-solid fa-right-from-bracket me-1 d-none d-sm-inline"></i>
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
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h4 class="fw-bold mb-0 text-dark">Applications Queue</h4>
                <p class="text-muted small mb-0">Only paid (Payment Success) applications are shown.</p>
            </div>
        </div>

        <!-- Filter Bar -->
        <form method="GET" action="applications.php" class="filter-bar">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label fw-semibold small text-muted mb-1">Search</label>
                    <input type="text" name="search" class="form-control" placeholder="ACK No. / Name..." value="<?= htmlspecialchars($filters['search']) ?>">
                </div>
                <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label fw-semibold small text-muted mb-1">Service Type</label>
                    <select name="service_type" class="form-select">
                        <option value="">All Services</option>
                        <?php foreach ($serviceTypes as $st): ?>
                        <option value="<?= htmlspecialchars($st) ?>" <?= $filters['service_type'] === $st ? 'selected' : '' ?>><?= htmlspecialchars($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label fw-semibold small text-muted mb-1">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <?php foreach ($statuses as $st): ?>
                        <option value="<?= $st ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label fw-semibold small text-muted mb-1">From Date</label>
                    <input type="date" name="date_from" class="form-control" value="<?= htmlspecialchars($filters['date_from']) ?>">
                </div>
                <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label fw-semibold small text-muted mb-1">To Date</label>
                    <input type="date" name="date_to" class="form-control" value="<?= htmlspecialchars($filters['date_to']) ?>">
                </div>
                <div class="col-12 col-sm-6 col-md-4 col-lg-1 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100" title="Filter"><i class="fa-solid fa-filter"></i></button>
                    <a href="applications.php" class="btn btn-outline-secondary w-100" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </div>
        </form>

        <!-- Applications Table -->
        <div class="card table-card">
            <div class="card-header">
                <span class="fw-bold text-dark"><i class="fa-solid fa-list me-2 text-primary"></i>
                    <?= count($applications) ?> application(s) found
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>ACK No.</th>
                                <th>Applicant Name</th>
                                <th>Service Type</th>
                                <th>Status</th>
                                <th>Application PDF</th>
                                <th>Applied On</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($applications)): ?>
                            <?php foreach ($applications as $app): ?>
                            <?php
                                $stClass = match($app['status']) {
                                    'Approved'     => 'bg-success',
                                    'Rejected'     => 'bg-danger',
                                    'Under Review' => 'bg-primary',
                                    default        => 'bg-warning text-dark',
                                };
                                $appId  = $app['id'];
                                $pdfFile = $app['pdf_path'] ?? '';
                                // Support both old and new filename formats
                                $pdfUrl  = !empty($pdfFile)
                                    ? '../public/download_pdf.php?file=' . urlencode($pdfFile) . '&action=view'
                                    : null;
                                $pdfDl   = !empty($pdfFile)
                                    ? '../public/download_pdf.php?file=' . urlencode($pdfFile)
                                    : null;
                            ?>
                            <tr>
                                <td><span class="fw-semibold text-primary"><?= htmlspecialchars($app['ack_no']) ?></span></td>
                                <td><?= htmlspecialchars($app['full_name']) ?></td>
                                <td><small><?= htmlspecialchars($app['service_type']) ?></small></td>
                                <td><span class="badge badge-status <?= $stClass ?>"><?= htmlspecialchars($app['status']) ?></span></td>
                                <td>
                                    <div class="d-flex gap-1 flex-wrap">
                                        <a href="../view_pan_form.php?id=<?= $appId ?>" target="_blank"
                                           class="btn btn-action btn-outline-danger" title="View PDF">
                                            <i class="fa-solid fa-file-pdf"></i> View
                                        </a>
                                        <a href="../view_pan_form.php?id=<?= $appId ?>&print=1" target="_blank"
                                           class="btn btn-action btn-outline-success" title="Print/Save PDF">
                                            <i class="fa-solid fa-print"></i> Print
                                        </a>
                                    </div>
                                </td>
                                <td><small class="text-muted"><?= date('d M Y', strtotime($app['created_at'])) ?></small></td>
                                <td>
                                    <div class="d-flex gap-1 flex-wrap">
                                        <a href="view_application.php?id=<?= $appId ?>" class="btn btn-action btn-outline-primary" title="View & Manage">
                                            <i class="fa-solid fa-eye"></i> View
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="8" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-folder-open fa-2x mb-2 d-block opacity-35"></i>
                                No paid applications match your filters.
                            </td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div><!-- /main-content -->
</div><!-- /op-layout -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
