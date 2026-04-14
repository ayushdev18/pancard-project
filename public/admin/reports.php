<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}
require_once '../config/database.php';
require_once '../app/models/Application.php';

$appModel = new Application();
$allApps  = $appModel->getAll();

// Basic aggregations
$total    = count($allApps);
$pending  = 0;
$approved = 0;
$rejected = 0;
$byService = [];

foreach ($allApps as $app) {
    if ($app['status'] === 'Submitted') $pending++;
    if ($app['status'] === 'Approved')  $approved++;
    if ($app['status'] === 'Rejected')  $rejected++;
    
    $svc = $app['service_type'] ?? 'Unknown';
    $byService[$svc] = ($byService[$svc] ?? 0) + 1;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reports | Admin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Inter', sans-serif; background: #F8F9FA; }
        .admin-navbar { background: #0056D2; min-height: 60px; position: sticky; top: 0; z-index: 1030; box-shadow: 0 2px 10px rgba(0,86,210,0.25); }
        .admin-navbar .navbar-brand { font-weight: 800; font-size: 1.15rem; color: #fff !important; }

        .sidebar-offcanvas { width: 260px; background: #fff; }
        .sidebar-offcanvas .offcanvas-header { background: #0056D2; padding: 16px 20px; }
        .sidebar-offcanvas .offcanvas-title { color: #fff; font-weight: 700; font-size: 1rem; }
        .sidebar-offcanvas .btn-close { filter: invert(1); }

        @media (min-width: 992px) {
            .admin-layout { display: flex; }
            .sidebar-static { width: 240px; min-height: calc(100vh - 60px); background: #fff; box-shadow: 2px 0 10px rgba(0,0,0,0.06); flex-shrink: 0; position: sticky; top: 60px; height: calc(100vh - 60px); overflow-y: auto; }
            .main-content { flex: 1; min-width: 0; }
        }
        @media (max-width: 991.98px) { .sidebar-static { display: none; } }

        .sidebar-nav { padding: 12px 10px; }
        .sidebar-nav-item { display: flex; align-items: center; gap: 12px; padding: 11px 16px; border-radius: 10px; color: #4B5563; text-decoration: none; font-weight: 500; font-size: 0.9rem; margin-bottom: 3px; transition: all 0.2s ease; }
        .sidebar-nav-item i { font-size: 0.95rem; width: 18px; text-align: center; }
        .sidebar-nav-item:hover { background: #EBF3FF; color: #0056D2; }
        .sidebar-nav-item.active { background: #0056D2; color: #fff; box-shadow: 0 4px 12px rgba(0,86,210,0.3); }
        .sidebar-divider { border-top: 1px solid #F3F4F6; margin: 8px 16px; }

        .stat-card { background: #fff; border-radius: 12px; border: 1px solid #E5E7EB; padding: 1.5rem; display: flex; align-items: center; gap: 16px; box-shadow: 0 4px 12px rgba(0,0,0,0.03); }
        .stat-icon { width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; flex-shrink: 0; }
        .stat-info h6 { color: #6B7280; font-size: 0.85rem; font-weight: 600; text-transform: uppercase; margin: 0 0 4px; letter-spacing: 0.5px; }
        .stat-info h3 { color: #111827; font-size: 1.5rem; font-weight: 800; margin: 0; }

        .table-card { border: none; border-radius: 14px; box-shadow: 0 4px 15px rgba(0,0,0,0.07); overflow: hidden; background: #fff; }
        .table-card .card-header { background: #fff; border-bottom: 1px solid #F3F4F6; padding: 16px 20px; }
        .table-card .card-header h6 { font-weight: 700; margin: 0; color: #111827; }
        .table thead th { background: #F8F9FA; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #6B7280; border-bottom: 2px solid #E5E7EB; padding: 12px 20px; border-top: 1px solid #E5E7EB; }
        .table tbody td { padding: 12px 20px; font-size: 0.875rem; vertical-align: middle; }
    </style>
</head>
<body>

<nav class="navbar admin-navbar px-3">
    <div class="container-fluid px-0">
        <div class="d-flex align-items-center gap-2">
            <button class="btn btn-sm btn-outline-light d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas"><i class="fa-solid fa-bars"></i></button>
            <a class="navbar-brand" href="dashboard.php"><i class="fa-solid fa-id-card-clip me-2"></i>PAN Admin</a>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="text-white opacity-75 small d-none d-sm-inline"><i class="fa-solid fa-circle-user me-1"></i><?= htmlspecialchars($_SESSION['name'] ?? 'Admin') ?></span>
            <a href="../logout.php" class="btn btn-sm btn-outline-light"><span class="d-none d-sm-inline"><i class="fa-solid fa-right-from-bracket me-1"></i> Logout</span><i class="fa-solid fa-power-off d-sm-none"></i></a>
        </div>
    </div>
</nav>

<div class="offcanvas offcanvas-start sidebar-offcanvas" tabindex="-1" id="sidebarOffcanvas">
    <div class="offcanvas-header"><span class="offcanvas-title"><i class="fa-solid fa-id-card-clip me-2"></i>PAN Admin</span><button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button></div>
    <div class="offcanvas-body p-0"><?php include __DIR__ . '/partials/sidebar_nav.php'; ?></div>
</div>

<div class="admin-layout">
    <div class="sidebar-static d-none d-lg-block"><?php include __DIR__ . '/partials/sidebar_nav.php'; ?></div>

    <div class="main-content p-3 p-md-4">
        <div class="mb-4">
            <h4 class="fw-bold mb-0 text-dark">System Reports</h4>
            <p class="text-muted small mb-0">Overview of application metrics and operations</p>
        </div>

        <!-- summary cards -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary"><i class="fa-solid fa-file-lines"></i></div>
                    <div class="stat-info"><h6>Total Applied</h6><h3><?= $total ?></h3></div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card">
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning"><i class="fa-solid fa-hourglass-half"></i></div>
                    <div class="stat-info"><h6>Pending</h6><h3><?= $pending ?></h3></div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card">
                    <div class="stat-icon bg-success bg-opacity-10 text-success"><i class="fa-solid fa-circle-check"></i></div>
                    <div class="stat-info"><h6>Approved</h6><h3><?= $approved ?></h3></div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card">
                    <div class="stat-icon bg-danger bg-opacity-10 text-danger"><i class="fa-solid fa-circle-xmark"></i></div>
                    <div class="stat-info"><h6>Rejected</h6><h3><?= $rejected ?></h3></div>
                </div>
            </div>
        </div>

        <!-- Breakdown table -->
        <div class="row">
            <div class="col-lg-8 border-end">
                <div class="table-card">
                    <div class="card-header"><h6 class="mb-0"><i class="fa-solid fa-chart-pie me-2 text-primary"></i>Applications by Service Type</h6></div>
                    <div class="table-responsive">
                        <table class="table mb-0 table-hover">
                            <thead><tr><th>Service Category</th><th class="text-end">Total Count</th><th class="text-end">% of Total</th></tr></thead>
                            <tbody>
                                <?php if (!empty($byService)): ?>
                                    <?php foreach ($byService as $svc => $count): ?>
                                    <tr>
                                        <td class="fw-semibold text-dark"><?= ucwords(str_replace('_', ' ', htmlspecialchars($svc))) ?></td>
                                        <td class="text-end"><strong><?= $count ?></strong></td>
                                        <td class="text-end text-muted"><?= round(($count / max(1, $total)) * 100, 1) ?>%</td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="3" class="text-center py-4 text-muted">No applications found to generate breakdown.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
