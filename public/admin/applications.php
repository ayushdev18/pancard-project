<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}
require_once __DIR__ . '/../app/models/Application.php';

$appModel     = new Application();
$filterStatus = $_GET['status'] ?? '';
$filterTrack  = $_GET['track']  ?? '';  // 'api_track' | 'db_track' | ''
$allApps      = $appModel->getAll();

// Filter by status and/or track
$applications = array_filter($allApps, function($a) use ($filterStatus, $filterTrack) {
    $okStatus = !$filterStatus || $a['status'] === $filterStatus;
    $okTrack  = !$filterTrack  || ($a['service_track'] ?? 'db_track') === $filterTrack;
    return $okStatus && $okTrack;
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Applications | Admin</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Inter', sans-serif; background: #F8F9FA; }

        .admin-navbar {
            background: #0056D2;
            min-height: 60px;
            position: sticky;
            top: 0;
            z-index: 1030;
            box-shadow: 0 2px 10px rgba(0,86,210,0.25);
        }
        .admin-navbar .navbar-brand { font-weight: 800; font-size: 1.15rem; color: #fff !important; }

        .sidebar-offcanvas { width: 260px; background: #fff; }
        .sidebar-offcanvas .offcanvas-header { background: #0056D2; padding: 16px 20px; }
        .sidebar-offcanvas .offcanvas-title { color: #fff; font-weight: 700; font-size: 1rem; }
        .sidebar-offcanvas .btn-close { filter: invert(1); }

        @media (min-width: 992px) {
            .admin-layout { display: flex; }
            .sidebar-static {
                width: 240px;
                min-height: calc(100vh - 60px);
                background: #fff;
                box-shadow: 2px 0 10px rgba(0,0,0,0.06);
                flex-shrink: 0;
                position: sticky;
                top: 60px;
                height: calc(100vh - 60px);
                overflow-y: auto;
            }
            .main-content { flex: 1; min-width: 0; }
        }
        @media (max-width: 991.98px) { .sidebar-static { display: none; } }

        .sidebar-nav { padding: 12px 10px; }
        .sidebar-nav-item {
            display: flex; align-items: center; gap: 12px;
            padding: 11px 16px; border-radius: 10px;
            color: #4B5563; text-decoration: none;
            font-weight: 500; font-size: 0.9rem;
            margin-bottom: 3px; transition: all 0.2s ease;
        }
        .sidebar-nav-item i { font-size: 0.95rem; width: 18px; text-align: center; }
        .sidebar-nav-item:hover { background: #EBF3FF; color: #0056D2; }
        .sidebar-nav-item.active { background: #0056D2; color: #fff; box-shadow: 0 4px 12px rgba(0,86,210,0.3); }
        .sidebar-divider { border-top: 1px solid #F3F4F6; margin: 8px 16px; }

        .table-card { border: none; border-radius: 14px; box-shadow: 0 4px 15px rgba(0,0,0,0.07); overflow: hidden; }
        .table-card .card-header { background: #fff; border-bottom: 1px solid #F3F4F6; padding: 16px 20px; }
        .table thead th {
            background: #F8F9FA; font-size: 0.78rem; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.5px; color: #6B7280;
            border-bottom: 2px solid #E5E7EB; white-space: nowrap; padding: 12px 14px;
        }
        .table tbody td { padding: 12px 14px; vertical-align: middle; font-size: 0.875rem; }
        .table-hover tbody tr:hover { background: #F0F6FF; }
        .badge-status { font-size: 0.73rem; font-weight: 600; padding: 5px 10px; border-radius: 20px; }
        .btn-action { font-size: 0.75rem; padding: 4px 10px; border-radius: 6px; }
        .search-input { border: 2px solid #E5E7EB; border-radius: 8px; padding: 8px 14px; font-size: 0.875rem; transition: border-color 0.2s; }
        .search-input:focus { border-color: #0056D2; box-shadow: none; outline: none; }
        .filter-btn { font-size: 0.8rem; border-radius: 20px; }
    </style>
</head>
<body>

<!-- ═══════════════ TOP NAVBAR ═══════════════ -->
<nav class="navbar admin-navbar px-3">
    <div class="container-fluid px-0">
        <div class="d-flex align-items-center gap-2">
            <button class="btn btn-sm btn-outline-light d-lg-none" type="button"
                    data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas">
                <i class="fa-solid fa-bars"></i>
            </button>
            <a class="navbar-brand" href="dashboard.php">
                <i class="fa-solid fa-id-card-clip me-2"></i>PAN Admin
            </a>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="text-white opacity-75 small d-none d-sm-inline">
                <i class="fa-solid fa-circle-user me-1"></i><?= htmlspecialchars($_SESSION['name']) ?>
            </span>
            <a href="../logout.php" class="btn btn-sm btn-outline-light">
                <span class="d-none d-sm-inline"><i class="fa-solid fa-right-from-bracket me-1"></i> Logout</span>
                <i class="fa-solid fa-power-off d-sm-none"></i>
            </a>
        </div>
    </div>
</nav>

<!-- ════ OFFCANVAS SIDEBAR (mobile) ════ -->
<div class="offcanvas offcanvas-start sidebar-offcanvas" tabindex="-1" id="sidebarOffcanvas">
    <div class="offcanvas-header">
        <span class="offcanvas-title"><i class="fa-solid fa-id-card-clip me-2"></i>PAN Admin</span>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-0">
        <?php include __DIR__ . '/partials/sidebar_nav.php'; ?>
    </div>
</div>

<!-- ═══════════════ LAYOUT ═══════════════ -->
<div class="admin-layout">

    <!-- Static Sidebar (desktop) -->
    <div class="sidebar-static d-none d-lg-block">
        <?php include __DIR__ . '/partials/sidebar_nav.php'; ?>
    </div>

    <!-- Main Content -->
    <div class="main-content p-3 p-md-4">

        <!-- Page heading -->
        <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
            <div>
                <h4 class="fw-bold mb-0 text-dark">
                    <?= $filterTrack === 'api_track' ? '🔗 API Track Applications' : ($filterTrack === 'db_track' ? '📋 DB Track Applications' : 'All Applications') ?>
                </h4>
                <p class="text-muted small mb-0"><?= count($applications) ?> record(s) found</p>
            </div>
            <!-- Track + Status Filter Buttons -->
            <div class="d-flex gap-2 flex-wrap">
                <!-- Track tabs -->
                <a href="applications.php" class="btn btn-sm filter-btn <?= !$filterTrack ? 'btn-dark' : 'btn-outline-dark' ?>">All</a>
                <a href="applications.php?track=api_track" class="btn btn-sm filter-btn <?= $filterTrack === 'api_track' ? 'btn-primary' : 'btn-outline-primary' ?>">
                    <i class="fa-solid fa-link me-1"></i>API Track
                </a>
                <a href="applications.php?track=db_track" class="btn btn-sm filter-btn <?= $filterTrack === 'db_track' ? 'btn-success' : 'btn-outline-success' ?>">
                    <i class="fa-solid fa-database me-1"></i>DB Track
                </a>
                <span class="text-muted">|</span>
                <!-- Status filters -->
                <a href="applications.php<?= $filterTrack ? '?track='.$filterTrack.'&' : '?' ?>status=Submitted" class="btn btn-sm filter-btn <?= $filterStatus === 'Submitted' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' ?>">Pending</a>
                <a href="applications.php<?= $filterTrack ? '?track='.$filterTrack.'&' : '?' ?>status=Approved" class="btn btn-sm filter-btn <?= $filterStatus === 'Approved' ? 'btn-success' : 'btn-outline-success' ?>">Approved</a>
                <a href="applications.php<?= $filterTrack ? '?track='.$filterTrack.'&' : '?' ?>status=Rejected" class="btn btn-sm filter-btn <?= $filterStatus === 'Rejected' ? 'btn-danger' : 'btn-outline-danger' ?>">Rejected</a>
            </div>
        </div>

        <!-- Applications Table -->
        <div class="card table-card">
            <div class="card-header d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-file-lines me-2 text-primary"></i>Applications</h6>
                <input type="text" id="tableSearch" class="form-control search-input" placeholder="Search name or ACK No..." style="max-width: 280px;">
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle" id="appsTable">
                        <thead>
                            <tr>
                                <th>ACK No.</th>
                                <th>Name</th>
                                <th>Service Type</th>
                                <th>Track</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>API ACK / Portal</th>
                                <th>PDF</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($applications)): ?>
                            <?php foreach ($applications as $app): ?>
                            <?php
                                $statusClass = match($app['status']) {
                                    'Approved'  => 'bg-success',
                                    'Rejected'  => 'bg-danger',
                                    'Completed' => 'bg-info',
                                    'Submitted' => 'bg-warning text-dark',
                                    default     => 'bg-secondary',
                                };
                                $track = $app['service_track'] ?? 'db_track';
                                $trackBadge = $track === 'api_track'
                                    ? '<span class="badge bg-primary" title="API Track: PAN Portal submitted">🔗 API</span>'
                                    : '<span class="badge bg-success" title="DB Track: Admin/Operator review">📋 DB</span>';
                            ?>
                            <tr>
                                <td><span class="fw-semibold text-primary"><?= htmlspecialchars($app['ack_no']) ?></span></td>
                                <td><?= htmlspecialchars($app['full_name']) ?></td>
                                <td><small><?= htmlspecialchars($app['service_type']) ?></small></td>
                                <td><?= $trackBadge ?></td>
                                <td><small class="text-muted"><?= date('d M Y', strtotime($app['created_at'])) ?></small></td>
                                <td><span class="badge badge-status <?= $statusClass ?>"><?= htmlspecialchars($app['status']) ?></span></td>
                                <td>
                                    <?php if ($track === 'api_track' && !empty($app['api_ack_no'])): ?>
                                    <div>
                                        <small class="fw-semibold text-success"><?= htmlspecialchars($app['api_ack_no']) ?></small>
                                        <?php if (!empty($app['pan_portal_url'])): ?>
                                        <a href="<?= htmlspecialchars($app['pan_portal_url']) ?>" target="_blank"
                                           class="btn btn-action btn-outline-primary ms-1" title="View on PAN Portal">
                                            <i class="fa-solid fa-external-link"></i>
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex gap-1 flex-wrap">
                                        <a href="../view_pan_form.php?id=<?= $app['id'] ?>" target="_blank"
                                           class="btn btn-action btn-outline-danger" title="View PDF">
                                            <i class="fa-solid fa-file-pdf"></i>
                                        </a>
                                        <a href="../view_pan_form.php?id=<?= $app['id'] ?>&print=1" target="_blank"
                                           class="btn btn-action btn-outline-success" title="Print/Save PDF">
                                            <i class="fa-solid fa-print"></i>
                                        </a>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex gap-1 flex-wrap">
                                        <a href="view_application.php?id=<?= $app['id'] ?>" class="btn btn-action btn-outline-primary" title="View">
                                            <i class="fa-solid fa-eye"></i>
                                        </a>
                                        <form method="POST" action="delete_application.php" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this application permanently?');">
                                            <input type="hidden" name="id" value="<?= $app['id'] ?>">
                                            <button type="submit" class="btn btn-action btn-outline-danger" title="Delete">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-folder-open fa-2x mb-2 d-block opacity-35"></i>
                                No applications found.
                            </td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div><!-- /main-content -->
</div><!-- /admin-layout -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('tableSearch').addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#appsTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});
</script>
</body>
</html>
