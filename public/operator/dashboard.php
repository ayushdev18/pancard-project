<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['operator', 'admin'])) {
    header("Location: ../login.php");
    exit;
}
require_once __DIR__ . '/../app/models/Application.php';

$appModel = new Application();
$totalPaid    = $appModel->countByPaymentStatus('Success');
$underReview  = $appModel->countPaidByStatus('Under Review');
$approved     = $appModel->countPaidByStatus('Approved');
$rejected     = $appModel->countPaidByStatus('Rejected');
$submitted    = $appModel->countPaidByStatus('Submitted');
$apiSubmitted = $appModel->countByApiStatus('Submitted');
$recentApps   = array_slice($appModel->getPaidApplications(), 0, 10);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Operator Dashboard | PAN Card Services</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #F8F9FA; }

        /* Navbar */
        .op-navbar {
            background: #0056D2; min-height: 60px;
            position: sticky; top: 0; z-index: 1030;
            box-shadow: 0 2px 10px rgba(0,86,210,0.25);
        }
        .op-navbar .navbar-brand { font-weight: 800; font-size: 1.1rem; color: #fff !important; }
        .op-navbar .nav-user-text { font-size: 0.85rem; color: rgba(255,255,255,0.8); }

        /* Desktop sidebar */
        @media (min-width: 992px) {
            .op-layout { display: flex; }
            .sidebar-static {
                width: 220px; min-height: calc(100vh - 60px);
                background: #fff; box-shadow: 2px 0 10px rgba(0,0,0,0.06);
                flex-shrink: 0; position: sticky; top: 60px;
                height: calc(100vh - 60px); overflow-y: auto;
            }
            .main-content { flex: 1; min-width: 0; }
        }
        @media (max-width: 991.98px) { .sidebar-static { display: none; } }

        /* Offcanvas sidebar */
        .sidebar-offcanvas { width: 240px; background: #fff; }
        .sidebar-offcanvas .offcanvas-header { background: #0056D2; padding: 16px 20px; }
        .sidebar-offcanvas .offcanvas-title { color: #fff; font-weight: 700; }
        .sidebar-offcanvas .btn-close { filter: invert(1); }

        /* Stat cards */
        .stat-card { border: none; border-radius: 14px; overflow: hidden;
            transition: transform 0.25s, box-shadow 0.25s;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08); }
        .stat-card:hover { transform: translateY(-4px); box-shadow: 0 12px 25px rgba(0,0,0,0.13); }
        .stat-card .card-body { padding: 20px; position: relative; z-index: 1; }
        .stat-card .stat-icon { position: absolute; right: 16px; top: 16px; font-size: 2.5rem; opacity: 0.18; }
        .stat-card .stat-label { font-size: 0.8rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.88; margin-bottom: 6px; }
        .stat-card .stat-value { font-size: 2rem; font-weight: 800; line-height: 1; }
        .stat-card .stat-link { font-size: 0.78rem; opacity: 0.8; text-decoration: none; margin-top: 8px; display: inline-block; }
        .stat-card .stat-link:hover { opacity: 1; text-decoration: underline; }

        /* Table */
        .table-card { border: none; border-radius: 14px; box-shadow: 0 4px 15px rgba(0,0,0,0.07); overflow: hidden; }
        .table-card .card-header { background: #fff; border-bottom: 1px solid #F3F4F6; padding: 16px 20px; }
        .table thead th { background: #F8F9FA; font-size: 0.77rem; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.5px; color: #6B7280;
            border-bottom: 2px solid #E5E7EB; white-space: nowrap; padding: 11px 14px; }
        .table tbody td { padding: 11px 14px; vertical-align: middle; font-size: 0.875rem; }
        .table-hover tbody tr:hover { background: #F0F6FF; }
        .badge-status { font-size: 0.72rem; font-weight: 600; padding: 4px 10px; border-radius: 20px; }
        .btn-action { font-size: 0.75rem; padding: 4px 10px; border-radius: 6px; }
        .search-input { border: 2px solid #E5E7EB; border-radius: 8px; padding: 7px 13px; font-size: 0.875rem; transition: border-color 0.2s; }
        .search-input:focus { border-color: #0056D2; box-shadow: none; outline: none; }
    </style>
</head>
<body>

<!-- TOP NAVBAR -->
<nav class="navbar op-navbar px-3">
    <div class="container-fluid px-0">
        <div class="d-flex align-items-center gap-2">
            <button class="btn btn-sm btn-outline-light d-lg-none"
                    type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas">
                <i class="fa-solid fa-bars"></i>
            </button>
            <a class="navbar-brand" href="dashboard.php">
                <i class="fa-solid fa-headset me-2"></i>Operator Portal
            </a>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="nav-user-text d-none d-sm-inline">
                <i class="fa-solid fa-circle-user me-1"></i>
                <?= htmlspecialchars($_SESSION['name']) ?>
            </span>
            <a href="../logout.php" class="btn btn-sm btn-outline-light">
                <i class="fa-solid fa-right-from-bracket me-1 d-none d-sm-inline"></i>
                <span class="d-none d-sm-inline">Logout</span>
                <i class="fa-solid fa-power-off d-sm-none"></i>
            </a>
        </div>
    </div>
</nav>

<!-- OFFCANVAS SIDEBAR (mobile) -->
<div class="offcanvas offcanvas-start sidebar-offcanvas" tabindex="-1" id="sidebarOffcanvas">
    <div class="offcanvas-header">
        <span class="offcanvas-title"><i class="fa-solid fa-headset me-2"></i>Operator Portal</span>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-0">
        <?php include __DIR__ . '/partials/sidebar_nav.php'; ?>
    </div>
</div>

<!-- PAGE LAYOUT -->
<div class="op-layout">
    <!-- Static Sidebar (desktop) -->
    <div class="sidebar-static d-none d-lg-block">
        <?php include __DIR__ . '/partials/sidebar_nav.php'; ?>
    </div>

    <!-- Main Content -->
    <div class="main-content p-3 p-md-4">

        <!-- Heading -->
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h4 class="fw-bold mb-0 text-dark">Dashboard</h4>
                <p class="text-muted small mb-0"><?= date('l, d F Y') ?></p>
            </div>
            <a href="applications.php" class="btn btn-sm btn-primary d-none d-md-inline-flex align-items-center gap-2">
                <i class="fa-solid fa-list"></i> All Applications
            </a>
        </div>

        <!-- STAT CARDS -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-4 col-lg-2">
                <div class="stat-card card text-white h-100" style="background:#0056D2;">
                    <div class="card-body">
                        <i class="fa-solid fa-file-lines stat-icon"></i>
                        <div class="stat-label">Total Paid</div>
                        <div class="stat-value"><?= $totalPaid ?></div>
                        <a href="applications.php" class="stat-link text-white">View all →</a>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="stat-card card h-100" style="background:#FFC107;color:#1A1A1A;">
                    <div class="card-body">
                        <i class="fa-solid fa-hourglass-half stat-icon"></i>
                        <div class="stat-label">Submitted</div>
                        <div class="stat-value"><?= $submitted ?></div>
                        <a href="applications.php?status=Submitted" class="stat-link" style="color:#1A1A1A;">View →</a>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="stat-card card text-white h-100" style="background:#6366F1;">
                    <div class="card-body">
                        <i class="fa-solid fa-magnifying-glass stat-icon"></i>
                        <div class="stat-label">Under Review</div>
                        <div class="stat-value"><?= $underReview ?></div>
                        <a href="applications.php?status=Under+Review" class="stat-link text-white">View →</a>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="stat-card card text-white h-100" style="background:#198754;">
                    <div class="card-body">
                        <i class="fa-solid fa-circle-check stat-icon"></i>
                        <div class="stat-label">Approved</div>
                        <div class="stat-value"><?= $approved ?></div>
                        <a href="applications.php?status=Approved" class="stat-link text-white">View →</a>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="stat-card card text-white h-100" style="background:#DC3545;">
                    <div class="card-body">
                        <i class="fa-solid fa-circle-xmark stat-icon"></i>
                        <div class="stat-label">Rejected</div>
                        <div class="stat-value"><?= $rejected ?></div>
                        <a href="applications.php?status=Rejected" class="stat-link text-white">View →</a>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="stat-card card text-white h-100" style="background:#0D9488;">
                    <div class="card-body">
                        <i class="fa-solid fa-paper-plane stat-icon"></i>
                        <div class="stat-label">API Submitted</div>
                        <div class="stat-value"><?= $apiSubmitted ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- RECENT APPLICATIONS -->
        <div class="card table-card">
            <div class="card-header d-flex align-items-center justify-content-between gap-2 flex-wrap">
                <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-table-list me-2 text-primary"></i>Recent Paid Applications</h6>
                <div class="d-flex gap-2">
                    <input type="text" id="tableSearch" class="form-control search-input" placeholder="Search by name or ACK..." style="max-width:260px;">
                    <a href="applications.php" class="btn btn-sm btn-outline-primary text-nowrap">View All</a>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle" id="recentTable">
                        <thead>
                            <tr>
                                <th>ACK No.</th>
                                <th>Applicant Name</th>
                                <th>Service Type</th>
                                <th>Status</th>
                                <th>API Status</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($recentApps)): ?>
                            <?php foreach ($recentApps as $app): ?>
                            <?php
                                $stClass = match($app['status']) {
                                    'Approved'     => 'bg-success',
                                    'Rejected'     => 'bg-danger',
                                    'Under Review' => 'bg-primary',
                                    default        => 'bg-warning text-dark',
                                };
                                $apiClass = $app['api_status'] === 'Submitted' ? 'bg-success' : 'bg-secondary';
                            ?>
                            <tr>
                                <td><span class="fw-semibold text-primary"><?= htmlspecialchars($app['ack_no']) ?></span></td>
                                <td><?= htmlspecialchars($app['full_name']) ?></td>
                                <td><small><?= htmlspecialchars($app['service_type']) ?></small></td>
                                <td><span class="badge badge-status <?= $stClass ?>"><?= htmlspecialchars($app['status']) ?></span></td>
                                <td><span class="badge badge-status <?= $apiClass ?>"><?= htmlspecialchars($app['api_status'] ?? 'Not Submitted') ?></span></td>
                                <td><small class="text-muted"><?= date('d M Y', strtotime($app['created_at'])) ?></small></td>
                                <td>
                                    <a href="view_application.php?id=<?= $app['id'] ?>" class="btn btn-action btn-outline-primary" title="View">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-folder-open fa-2x mb-2 d-block opacity-35"></i>
                                No paid applications found.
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
<script>
document.getElementById('tableSearch').addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#recentTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});
</script>
</body>
</html>
