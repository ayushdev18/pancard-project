<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}
require_once __DIR__ . '/../app/models/Application.php';

$appModel = new Application();
$totalApps   = $appModel->countAll();
$pending     = $appModel->countByStatus('Submitted');
$approved    = $appModel->countByStatus('Approved');
$rejected    = $appModel->countByStatus('Rejected');
$todayApps   = $appModel->countToday();
$monthApps   = $appModel->countThisMonth();
$recentApps  = $appModel->getRecent(10);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard | PAN Card Services</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        /* ─── Base ───────────────────────────────── */
        body { font-family: 'Inter', sans-serif; background: #F8F9FA; }

        /* ─── Navbar ─────────────────────────────── */
        .admin-navbar {
            background: #0056D2;
            min-height: 60px;
            position: sticky;
            top: 0;
            z-index: 1030;
            box-shadow: 0 2px 10px rgba(0,86,210,0.25);
        }
        .admin-navbar .navbar-brand {
            font-weight: 800;
            font-size: 1.15rem;
            letter-spacing: -0.3px;
            color: #fff !important;
        }
        .admin-navbar .nav-user-text {
            font-size: 0.85rem;
            color: rgba(255,255,255,0.8);
        }

        /* ─── Offcanvas Sidebar ───────────────────── */
        .sidebar-offcanvas { width: 260px; background: #fff; border-right: none; }
        .sidebar-offcanvas .offcanvas-header {
            background: #0056D2;
            padding: 16px 20px;
        }
        .sidebar-offcanvas .offcanvas-title {
            color: #fff;
            font-weight: 700;
            font-size: 1rem;
        }
        .sidebar-offcanvas .btn-close { filter: invert(1); }

        /* Desktop static sidebar */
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
        @media (max-width: 991.98px) {
            .sidebar-static { display: none; }
        }

        /* ─── Sidebar Nav Items ───────────────────── */
        .sidebar-nav { padding: 12px 10px; }
        .sidebar-nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 16px;
            border-radius: 10px;
            color: #4B5563;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
            margin-bottom: 3px;
            transition: all 0.2s ease;
            white-space: nowrap;
        }
        .sidebar-nav-item i { font-size: 0.95rem; width: 18px; text-align: center; }
        .sidebar-nav-item:hover { background: #EBF3FF; color: #0056D2; }
        .sidebar-nav-item.active { background: #0056D2; color: #fff; box-shadow: 0 4px 12px rgba(0,86,210,0.3); }
        .sidebar-nav-item.active i { color: #fff; }
        .sidebar-divider { border-top: 1px solid #F3F4F6; margin: 8px 16px; }

        /* ─── Stat Cards ──────────────────────────── */
        .stat-card {
            border: none;
            border-radius: 14px;
            overflow: hidden;
            position: relative;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }
        .stat-card:hover { transform: translateY(-4px); box-shadow: 0 12px 25px rgba(0,0,0,0.13); }
        .stat-card .card-body { padding: 22px; position: relative; z-index: 1; }
        .stat-card .stat-icon {
            position: absolute;
            right: 18px; top: 18px;
            font-size: 2.8rem;
            opacity: 0.18;
        }
        .stat-card .stat-label { font-size: 0.82rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.6px; opacity: 0.88; margin-bottom: 8px; }
        .stat-card .stat-value { font-size: 2.2rem; font-weight: 800; line-height: 1; }
        .stat-card .stat-link { font-size: 0.78rem; opacity: 0.8; text-decoration: none; margin-top: 10px; display: inline-block; }
        .stat-card .stat-link:hover { opacity: 1; text-decoration: underline; }

        /* ─── Table Card ──────────────────────────── */
        .table-card {
            border: none;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.07);
            overflow: hidden;
        }
        .table-card .card-header {
            background: #fff;
            border-bottom: 1px solid #F3F4F6;
            padding: 16px 20px;
        }
        .table thead th {
            background: #F8F9FA;
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6B7280;
            border-bottom: 2px solid #E5E7EB;
            white-space: nowrap;
            padding: 12px 14px;
        }
        .table tbody td { padding: 12px 14px; vertical-align: middle; font-size: 0.875rem; }
        .table-hover tbody tr:hover { background: #F0F6FF; }
        .badge-status { font-size: 0.73rem; font-weight: 600; padding: 5px 10px; border-radius: 20px; }
        .btn-action { font-size: 0.75rem; padding: 4px 10px; border-radius: 6px; }

        /* ─── Search ──────────────────────────────── */
        .search-input {
            border: 2px solid #E5E7EB;
            border-radius: 8px;
            padding: 8px 14px;
            font-size: 0.875rem;
            transition: border-color 0.2s;
        }
        .search-input:focus { border-color: #0056D2; box-shadow: none; outline: none; }
    </style>
</head>
<body>

<!-- ═══════════════ TOP NAVBAR ═══════════════ -->
<nav class="navbar admin-navbar px-3">
    <div class="container-fluid px-0">
        <div class="d-flex align-items-center gap-2">
            <!-- Hamburger — mobile only (LG shows static sidebar) -->
            <button class="btn btn-sm btn-outline-light d-lg-none"
                    type="button"
                    data-bs-toggle="offcanvas"
                    data-bs-target="#sidebarOffcanvas"
                    aria-controls="sidebarOffcanvas">
                <i class="fa-solid fa-bars"></i>
            </button>
            <a class="navbar-brand" href="dashboard.php">
                <i class="fa-solid fa-id-card-clip me-2"></i>PAN Admin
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

<!-- ════════════ OFFCANVAS SIDEBAR (mobile) ════════════ -->
<div class="offcanvas offcanvas-start sidebar-offcanvas" tabindex="-1" id="sidebarOffcanvas" aria-labelledby="sidebarLabel">
    <div class="offcanvas-header">
        <span class="offcanvas-title" id="sidebarLabel"><i class="fa-solid fa-id-card-clip me-2"></i>PAN Admin</span>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body p-0">
        <?php include __DIR__ . '/partials/sidebar_nav.php'; ?>
    </div>
</div>

<!-- ═══════════════ PAGE LAYOUT ═══════════════ -->
<div class="admin-layout">

    <!-- Static Sidebar (desktop only) -->
    <div class="sidebar-static d-none d-lg-block">
        <?php include __DIR__ . '/partials/sidebar_nav.php'; ?>
    </div>

    <!-- Main Content -->
    <div class="main-content p-3 p-md-4">

        <!-- Page heading -->
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h4 class="fw-bold mb-0 text-dark">Dashboard Overview</h4>
                <p class="text-muted small mb-0"><?= date('l, d F Y') ?></p>
            </div>
            <a href="applications.php" class="btn btn-sm btn-primary d-none d-md-inline-flex align-items-center gap-2">
                <i class="fa-solid fa-list"></i> All Applications
            </a>
        </div>

        <!-- ───── STAT CARDS ───── -->
        <div class="row g-3 mb-4">

            <!-- Total -->
            <div class="col-6 col-md-4 col-lg-2">
                <div class="stat-card card text-white h-100" style="background:#0056D2;">
                    <div class="card-body">
                        <i class="fa-solid fa-file-lines stat-icon"></i>
                        <div class="stat-label">Total</div>
                        <div class="stat-value"><?= $totalApps ?></div>
                        <a href="applications.php" class="stat-link text-white">View all →</a>
                    </div>
                </div>
            </div>

            <!-- Pending -->
            <div class="col-6 col-md-4 col-lg-2">
                <div class="stat-card card h-100" style="background:#FFC107; color:#1A1A1A;">
                    <div class="card-body">
                        <i class="fa-solid fa-hourglass-half stat-icon"></i>
                        <div class="stat-label">Pending</div>
                        <div class="stat-value"><?= $pending ?></div>
                        <a href="applications.php?status=Submitted" class="stat-link" style="color:#1A1A1A;">View →</a>
                    </div>
                </div>
            </div>

            <!-- Approved -->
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

            <!-- Rejected -->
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

            <!-- Today -->
            <div class="col-6 col-md-4 col-lg-2">
                <div class="stat-card card text-white h-100" style="background:#6610F2;">
                    <div class="card-body">
                        <i class="fa-solid fa-calendar-day stat-icon"></i>
                        <div class="stat-label">Today</div>
                        <div class="stat-value"><?= $todayApps ?></div>
                    </div>
                </div>
            </div>

            <!-- This Month -->
            <div class="col-6 col-md-4 col-lg-2">
                <div class="stat-card card text-white h-100" style="background:#0D9488;">
                    <div class="card-body">
                        <i class="fa-solid fa-calendar-days stat-icon"></i>
                        <div class="stat-label">This Month</div>
                        <div class="stat-value"><?= $monthApps ?></div>
                    </div>
                </div>
            </div>

        </div><!-- /row stat cards -->

        <!-- ───── RECENT APPLICATIONS TABLE ───── -->
        <div class="card table-card">
            <div class="card-header d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-table-list me-2 text-primary"></i>Recent Applications</h6>
                <div class="d-flex gap-2 align-items-center">
                    <input type="text" id="tableSearch" class="form-control search-input" placeholder="Search by name or ACK No..." style="max-width: 280px;">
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
                                <th>Mobile</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($recentApps)): ?>
                            <?php foreach ($recentApps as $app): ?>
                            <?php
                                $statusClass = match($app['status']) {
                                    'Approved'  => 'bg-success',
                                    'Rejected'  => 'bg-danger',
                                    'Submitted' => 'bg-warning text-dark',
                                    default     => 'bg-secondary',
                                };
                            ?>
                            <tr>
                                <td><span class="fw-semibold text-primary"><?= htmlspecialchars($app['ack_no']) ?></span></td>
                                <td><?= htmlspecialchars($app['full_name']) ?></td>
                                <td><small><?= htmlspecialchars($app['service_type']) ?></small></td>
                                <td><small><?= htmlspecialchars($app['mobile'] ?? '—') ?></small></td>
                                <td><span class="badge badge-status <?= $statusClass ?>"><?= htmlspecialchars($app['status']) ?></span></td>
                                <td><small class="text-muted"><?= date('d M Y', strtotime($app['created_at'])) ?></small></td>
                                <td>
                                    <div class="d-flex gap-1 flex-wrap">
                                        <a href="view_application.php?id=<?= $app['id'] ?>" class="btn btn-action btn-outline-primary" title="View"><i class="fa-solid fa-eye"></i></a>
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
        </div><!-- /table card -->

    </div><!-- /main-content -->
</div><!-- /admin-layout -->

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Live search filter for the recent table
document.getElementById('tableSearch').addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#recentTable tbody tr').forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(q) ? '' : 'none';
    });
});
</script>

</body>
</html>
