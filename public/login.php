<?php
// public/login.php
session_start();
require_once __DIR__ . '/../config/database.php'; // loads .env + constants

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: ../admin/dashboard.php");
        exit;
    } else {
        header("Location: ../operator/dashboard.php");
        exit;
    }
}

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!empty($email) && !empty($password)) {
        try {
            $conn = getDBConnection();
            $stmt = $conn->prepare("SELECT id, name, password, role FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['name']    = $user['name'];
                $_SESSION['role']    = $user['role'];
                
                if ($user['role'] === 'admin') {
                    header("Location: ../admin/dashboard.php");
                } else {
                    // Operator dashboard wasn't created yet, so fallback to admin dashboard for now 
                    // or wherever the operator portal lands
                    header("Location: ../admin/dashboard.php");
                }
                exit;
            } else {
                $error = 'Invalid email or password.';
            }
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    } else {
        $error = 'Please enter both email and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | PAN Card Services Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { background-color: #f1f5f9; }
        .login-card { border-radius: 1rem; overflow: hidden; }
        .login-brand { background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%); color: white;}
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center align-items-center" style="min-height: 100vh;">
            <div class="col-lg-8 col-md-10">
                <div class="card login-card shadow-lg border-0">
                    <div class="row g-0">
                        <div class="col-md-5 d-none d-md-flex flex-column login-brand p-5 justify-content-center text-center">
                            <i class="fa-solid fa-id-card fs-1 mb-3"></i>
                            <h3 class="fw-bold">Operator Portal</h3>
                            <p class="opacity-75 fs-6 mt-2">Secure access for authorized personnel only.</p>
                        </div>
                        <div class="col-md-7 p-4 p-md-5 bg-white">
                            <div class="text-center mb-4">
                                <h4 class="fw-bold text-dark">Welcome Back</h4>
                                <p class="text-muted small">Please login to your account</p>
                            </div>
                            
                            <?php if (!empty($error)): ?>
                            <div class="alert alert-danger py-2 px-3 border-0 small">
                                <i class="fa-solid fa-circle-exclamation me-1"></i> <?= htmlspecialchars($error) ?>
                            </div>
                            <?php endif; ?>

                            <form method="POST" action="login.php">
                                <div class="mb-3">
                                    <label for="email" class="form-label fw-semibold text-dark">Email Address</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light pe-1"><i class="fa-solid fa-envelope text-muted"></i></span>
                                        <input type="email" class="form-control bg-light" id="email" name="email" required placeholder="admin@pancardservices.local">
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <label for="password" class="form-label fw-semibold text-dark mb-0">Password</label>
                                    </div>
                                    <div class="input-group mt-2">
                                        <span class="input-group-text bg-light pe-1"><i class="fa-solid fa-lock text-muted"></i></span>
                                        <input type="password" class="form-control bg-light" id="password" name="password" required placeholder="********">
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary w-100 py-2 rounded-pill fw-bold shadow-sm mb-3">Login</button>
                                
                                <div class="text-center">
                                    <a href="index.php" class="text-decoration-none text-muted small"><i class="fa-solid fa-arrow-left me-1"></i> Return to Homepage</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
