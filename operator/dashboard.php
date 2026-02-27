<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['operator', 'admin'])) {
    header("Location: ../public/login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Operator Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="../public/assets/css/style.css">
    <style>
        .admin-sidebar { min-height: calc(100vh - 70px); background: #fff; box-shadow: 2px 0 10px rgba(0,0,0,0.05); }
        .admin-sidebar .list-group-item { border: none; padding: 15px 20px; font-weight: 500; color: #555; border-radius: 8px; margin-bottom: 5px; }
        .admin-sidebar .list-group-item:hover, .admin-sidebar .list-group-item.active { background: #0A3D91; color: #fff; box-shadow: 0 4px 10px rgba(10, 61, 145, 0.3); }
        .stat-card { border-radius: 12px; border: none; overflow: hidden; position: relative; z-index: 1; transition: transform 0.3s ease, box-shadow 0.3s ease; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.15) !important; }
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
                <span class="text-white me-3 d-none d-sm-inline opacity-75">Welcome, <?= htmlspecialchars($_SESSION['name']) ?></span>
                <a href="../public/logout.php" class="btn btn-outline-light btn-sm"><i class="fa-solid fa-right-from-bracket d-none d-sm-inline me-1"></i><span class="d-sm-none"><i class="fa-solid fa-power-off"></i></span><span class="d-none d-sm-inline"> Logout</span></a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4 px-3 px-md-4">
        <div class="row m-0">
            <div class="col-12 col-md-3 col-lg-2 p-0 mb-4 mb-md-0">
                <div class="collapse d-md-block" id="sidebarCollapse">
                    <div class="list-group admin-sidebar">
                        <a href="dashboard.php" class="list-group-item list-group-item-action active"><i class="fa-solid fa-house me-2"></i> Dashboard</a>
                        <a href="applications.php" class="list-group-item list-group-item-action"><i class="fa-solid fa-file-lines me-2"></i> Applications</a>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-12 col-md-9 col-lg-10 px-0 px-md-4">
                <h3 class="mb-4 text-dark fw-bold">My Assigned Work</h3>
                <div class="row g-4 m-0">
                    <div class="col-md-4">
                        <div class="card bg-white shadow-sm border-0 border-start border-primary border-4 stat-card">
                            <div class="card-body p-4">
                                <h6 class="text-muted fw-bold text-uppercase mb-2">New Applications</h6>
                                <h3 class="mt-2 text-dark fw-bold">8</h3>
                            </div>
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
