<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['operator', 'admin'])) {
    header("Location: ../public/login.php");
    exit;
}
require_once __DIR__ . '/../app/models/Application.php';

$appModel = new Application();
$applications = $appModel->getAll(); // For a real app, only assigned or department apps would show
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Applications | Operator</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="../public/assets/css/style.css">
    <style>
        .admin-sidebar { min-height: calc(100vh - 70px); background: #fff; box-shadow: 2px 0 10px rgba(0,0,0,0.05); }
        .admin-sidebar .list-group-item { border: none; padding: 15px 20px; font-weight: 500; color: #555; border-radius: 8px; margin-bottom: 5px; }
        .admin-sidebar .list-group-item:hover, .admin-sidebar .list-group-item.active { background: #0A3D91; color: #fff; box-shadow: 0 4px 10px rgba(10, 61, 145, 0.3); }
        .table-card { border-radius: 12px; border: none; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .table-hover tbody tr { transition: all 0.2s ease; cursor: pointer; }
        .table-hover tbody tr:hover { background-color: #f8fafe; transform: translateY(-1px); box-shadow: 0 4px 6px rgba(0,0,0,0.02); }
    </style>
</head>
<body class="bg-light">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm" style="background-color: var(--secondary-blue);">
        <div class="container-fluid px-3">
            <!-- Mobile Toggle -->
            <button class="btn btn-outline-light d-md-none me-2 p-1 px-2" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarCollapse" aria-expanded="false" aria-controls="sidebarCollapse">
                <i class="fa-solid fa-bars"></i>
            </button>
            <a class="navbar-brand fw-bold me-auto" href="dashboard.php"><i class="fa-solid fa-headset me-2"></i> Operator Portal</a>
            <div class="d-flex align-items-center">
                <a href="../public/logout.php" class="btn btn-outline-light btn-sm"><i class="fa-solid fa-right-from-bracket d-none d-sm-inline me-1"></i><span class="d-sm-none"><i class="fa-solid fa-power-off"></i></span><span class="d-none d-sm-inline"> Logout</span></a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4 px-3 px-md-4">
        <div class="row m-0">
            <div class="col-12 col-md-3 col-lg-2 p-0 mb-4 mb-md-0">
                <div class="collapse d-md-block" id="sidebarCollapse">
                    <div class="list-group admin-sidebar">
                        <a href="dashboard.php" class="list-group-item list-group-item-action"><i class="fa-solid fa-house me-2"></i> Dashboard</a>
                        <a href="applications.php" class="list-group-item list-group-item-action active"><i class="fa-solid fa-file-lines me-2"></i> Applications</a>
                    </div>
                </div>
            </div>
            
            <div class="col-12 col-md-9 col-lg-10 px-0 px-md-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
                    <h3 class="mb-0">Queue</h3>
                    <div class="d-flex gap-2">
                        <input type="text" class="form-control form-control-sm border-2" placeholder="Search Ack No." style="max-width: 250px;">
                        <button class="btn btn-sm btn-primary"><i class="fa-solid fa-magnifying-glass"></i></button>
                    </div>
                </div>
                
                <div class="card table-card">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 align-middle">
                                <thead style="background-color: #f8fafc;">
                                    <tr>
                                        <th>Ack. No.</th>
                                        <th>Applicant Name</th>
                                        <th>Doc Setup</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(count($applications) > 0): ?>
                                        <?php foreach($applications as $app): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($app['ack_no']) ?></strong></td>
                                            <td><?= htmlspecialchars($app['full_name']) ?></td>
                                            <td><i class="fa-solid fa-file-image text-success me-1"></i> <i class="fa-solid fa-file-pdf text-danger"></i></td>
                                            <td>
                                                <span class="badge bg-<?= $app['status'] == 'Submitted' ? 'primary' : ($app['status'] == 'Approved' ? 'success' : 'secondary') ?>">
                                                    <?= htmlspecialchars($app['status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-primary">Process</button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="5" class="text-center py-4 text-muted">No applications to process.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
