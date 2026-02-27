<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../public/login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Operators | Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body class="bg-light">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="dashboard.php"><i class="fa-solid fa-users-gear me-2"></i> Admin Portal</a>
            <div class="ms-auto">
                <a href="../public/logout.php" class="btn btn-outline-light btn-sm"><i class="fa-solid fa-right-from-bracket me-1"></i> Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-md-2">
                <div class="list-group">
                    <a href="dashboard.php" class="list-group-item list-group-item-action"><i class="fa-solid fa-house me-2"></i> Dashboard</a>
                    <a href="applications.php" class="list-group-item list-group-item-action"><i class="fa-solid fa-file-lines me-2"></i> Applications</a>
                    <a href="operators.php" class="list-group-item list-group-item-action active"><i class="fa-solid fa-user-tie me-2"></i> Operators</a>
                </div>
            </div>
            
            <div class="col-md-10">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3>Manage Operators</h3>
                    <button class="btn btn-primary btn-sm"><i class="fa-solid fa-plus me-1"></i> Add Operator</button>
                </div>
                
                <div class="alert alert-info">
                    Operator management module is to be implemented.
                </div>
            </div>
        </div>
    </div>
</body>
</html>
