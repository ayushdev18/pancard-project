<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // In a real app this would save to `.env` or `settings` table
    // For demo purposes, we just show a success message
    $success = 'Settings updated successfully.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Settings | Admin</title>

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

        .setting-card { background: #fff; border: 1px solid #E5E7EB; border-radius: 12px; padding: 24px; box-shadow: 0 4px 12px rgba(0,0,0,0.03); }
        .setting-card h5 { font-size: 1.05rem; font-weight: 700; color: #111827; margin-bottom: 20px; padding-bottom: 12px; border-bottom: 1px solid #F3F4F6; }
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
            <h4 class="fw-bold mb-0 text-dark">System Settings</h4>
            <p class="text-muted small mb-0">Configure website details and admin preferences</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success border-0 shadow-sm"><i class="fa-solid fa-check-circle me-2"></i><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="setting-card h-100">
                    <h5><i class="fa-solid fa-globe me-2 text-primary"></i>General Settings</h5>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Site Name</label>
                            <input type="text" class="form-control" name="site_name" value="PAN Card Services" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Helpline Number</label>
                            <input type="text" class="form-control" name="helpline" value="7400408812" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Support Email</label>
                            <input type="email" class="form-control" name="email" value="info@instantepan.com" required>
                        </div>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold shadow-sm">Save Changes</button>
                    </form>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="setting-card h-100">
                    <h5><i class="fa-solid fa-key me-2 text-primary"></i>Security</h5>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Current Password</label>
                            <input type="password" class="form-control" name="current_pwd" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">New Password</label>
                            <input type="password" class="form-control" name="new_pwd" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Confirm New Password</label>
                            <input type="password" class="form-control" name="confirm_pwd" required>
                        </div>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold shadow-sm">Update Password</button>
                    </form>
                </div>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
