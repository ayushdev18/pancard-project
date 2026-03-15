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
    <title>Login | INSTANT E PAN</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --brand-navy: #10243d;
            --brand-blue: #1b5fd1;
            --brand-blue-deep: #174fb0;
            --brand-teal: #0f766e;
            --brand-orange: #f59e0b;
            --ink: #1f2d3d;
            --muted: #5f7286;
            --field-bg: #f8fbff;
            --field-border: #d5e2ec;
        }
        html {
            scrollbar-gutter: stable;
        }
        @supports not (scrollbar-gutter: stable) {
            html { overflow-y: auto; }
        }
        body {
            min-height: 100vh;
            background:
                radial-gradient(circle at 8% 6%, rgba(20, 184, 166, .12) 0%, transparent 22%),
                radial-gradient(circle at 94% 8%, rgba(27, 95, 209, .13) 0%, transparent 24%),
                linear-gradient(180deg, #f3f9fd 0%, #edf4fa 100%);
            overflow-x: hidden;
            position: relative;
        }
        body::before,
        body::after {
            content: '';
            position: fixed;
            width: 260px;
            height: 260px;
            border-radius: 50%;
            z-index: 0;
            pointer-events: none;
            filter: blur(6px);
        }
        body::before {
            top: -110px;
            left: -90px;
            background: radial-gradient(circle, rgba(15, 118, 110, .2) 0%, rgba(15, 118, 110, 0) 72%);
        }
        body::after {
            bottom: -130px;
            right: -70px;
            background: radial-gradient(circle, rgba(27, 95, 209, .22) 0%, rgba(27, 95, 209, 0) 72%);
        }
        .container { position: relative; z-index: 1; }
        .login-page { min-height: 100vh; }
        .login-col { max-width: 860px; }
        .login-card {
            border-radius: 1.4rem;
            overflow: hidden;
            border: 1px solid #d8e5ef;
            background: rgba(255,255,255,.95);
            box-shadow: 0 24px 44px rgba(10, 30, 56, .16);
        }
        .login-brand { background: linear-gradient(132deg, #0d223d 0%, #123659 45%, #0f766e 100%); color: white; }
        .brand-logo-wrap {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(255,255,255,.96);
            border: none;
            border-radius: 14px;
            padding: 10px 14px;
            box-shadow: none;
        }
        .brand-logo {
            width: 188px;
            height: 68px;
            object-fit: contain;
            filter: none;
        }
        .login-panel {
            background: rgba(255,255,255,.97);
            backdrop-filter: blur(8px);
        }
        .mobile-brand-logo { display: none; }
        .mobile-brand-shell {
            display: inline-block;
            padding: 10px 12px 8px;
            border-radius: 16px;
            background: linear-gradient(135deg, rgba(27, 95, 209, .08) 0%, rgba(245, 158, 11, .1) 100%);
            border: 1px solid rgba(27, 95, 209, .12);
            box-shadow: inset 0 1px 0 rgba(255,255,255,.8);
        }
        .mobile-brand-caption {
            margin-top: 8px;
            font-size: .64rem;
            letter-spacing: .11em;
            text-transform: uppercase;
            color: #56708b;
            font-weight: 700;
        }
        .security-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: .69rem;
            letter-spacing: .08em;
            text-transform: uppercase;
            font-weight: 700;
            color: #40607f;
            background: #eef7ff;
            border: 1px solid #d5e9ff;
            border-radius: 999px;
            padding: 6px 12px;
            margin-bottom: 12px;
        }
        .security-chip i { color: var(--brand-blue); font-size: .72rem; }
        .welcome-title {
            font-size: 1.9rem;
            line-height: 1.1;
            letter-spacing: -.02em;
            color: var(--brand-navy);
            margin-bottom: 8px;
        }
        .welcome-subtitle {
            color: var(--muted);
            font-size: 1rem;
            margin-bottom: 0;
        }
        .field-label {
            font-size: .85rem;
            font-weight: 700;
            color: var(--brand-navy);
            margin-bottom: 7px;
            letter-spacing: .01em;
        }
        .login-input-group {
            position: relative;
            display: flex;
            align-items: center;
            background: var(--field-bg);
            border: 1.5px solid var(--field-border);
            border-radius: 13px;
            transition: border-color .2s ease, box-shadow .2s ease, background .2s ease;
        }
        .login-input-group:focus-within {
            border-color: #9cc2eb;
            box-shadow: 0 0 0 4px rgba(27, 95, 209, .12);
            background: #fff;
        }
        .login-input-icon {
            width: 48px;
            text-align: center;
            color: #67809c;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .login-input {
            flex: 1;
            border: none;
            background: transparent;
            min-height: 50px;
            padding: 12px 44px 12px 2px;
            color: var(--ink);
            font-size: 1rem;
        }
        .login-input::placeholder { color: #8ea3b8; }
        .login-input:focus {
            outline: none;
            box-shadow: none;
        }
        .password-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: #7a91a9;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background .2s ease, color .2s ease;
        }
        .password-toggle:hover {
            background: #e8f0f8;
            color: var(--brand-blue);
        }
        .login-btn {
            border: none;
            background: linear-gradient(140deg, var(--brand-blue) 0%, var(--brand-blue-deep) 100%);
            color: #fff;
            font-weight: 700;
            border-radius: 999px;
            min-height: 50px;
            font-size: 1.03rem;
            box-shadow: 0 12px 24px rgba(27, 95, 209, .3);
            transition: transform .2s ease, box-shadow .2s ease, filter .2s ease;
        }
        .login-btn:hover {
            filter: brightness(1.02);
            transform: translateY(-1px);
            box-shadow: 0 16px 28px rgba(27, 95, 209, .34);
        }
        .login-btn:active { transform: translateY(0); }
        .back-home-link {
            color: #4f657d;
            font-size: 1.03rem;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: color .2s ease;
        }
        .back-home-link:hover { color: var(--brand-blue-deep); }
        .error-alert {
            border: 1px solid #fecaca;
            background: #fff1f2;
            color: #9f1239;
            border-radius: 12px;
            font-size: .88rem;
        }
        @media (max-width: 767.98px) {
            .login-page {
                min-height: 100svh;
                align-items: center !important;
                justify-content: center !important;
                padding: 16px 12px;
            }
            .login-col { max-width: 420px; }
            .login-card {
                border-radius: 1.25rem;
                margin-inline: 0;
                background: #ffffff;
                box-shadow: 0 16px 32px rgba(10, 30, 56, .14);
            }
            .login-panel {
                background: #ffffff;
                padding: 1.35rem 1.05rem 1.15rem !important;
                position: relative;
            }
            .login-panel::before {
                content: '';
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                height: 4px;
                background: linear-gradient(90deg, #1b5fd1 0%, #f59e0b 100%);
            }
            .mobile-brand-logo {
                display: flex;
                justify-content: center;
                margin-top: .15rem;
                margin-bottom: .85rem;
            }
            .mobile-brand-shell {
                padding: 0;
                border: none;
                background: transparent;
                box-shadow: none;
            }
            .mobile-brand-logo .brand-logo-wrap {
                padding: 8px 10px;
                border-radius: 10px;
                background: #ffffff;
                border: none;
                box-shadow: none;
            }
            .mobile-brand-logo .brand-logo { width: 154px; height: 54px; }
            .mobile-brand-caption { display: none; }
            .security-chip { display: none; }
            .welcome-title { font-size: 1.62rem; margin-bottom: 5px; }
            .welcome-subtitle { font-size: .93rem; }
            .field-label { font-size: .78rem; letter-spacing: .02em; }
            .login-input-group { background: #ffffff; }
            .login-input { min-height: 47px; font-size: .97rem; }
            .login-btn { min-height: 49px; font-size: 1rem; }
            .back-home-link { font-size: .93rem; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center align-items-center login-page">
            <div class="col-lg-8 col-md-10 login-col">
                <div class="card login-card border-0">
                    <div class="row g-0">
                        <div class="col-md-5 d-none d-md-flex flex-column login-brand p-5 justify-content-center text-center">
                            <div class="brand-logo-wrap mb-3 mx-auto">
                                <img src="assets/img/mojssam-logo.svg" alt="INSTANT E PAN" class="brand-logo">
                            </div>
                            <h3 class="fw-bold">INSTANT E PAN</h3>
                            <p class="opacity-75 fs-6 mt-2">Secure staff login portal.</p>
                        </div>
                        <div class="col-md-7 p-4 p-md-5 login-panel">
                            <div class="mobile-brand-logo">
                                <div class="text-center mobile-brand-shell">
                                    <div class="brand-logo-wrap">
                                        <img src="assets/img/mojssam-logo.svg" alt="INSTANT E PAN" class="brand-logo">
                                    </div>
                                    <div class="mobile-brand-caption">Instant e PAN staff portal</div>
                                </div>
                            </div>
                            <div class="text-center mb-4">
                                <span class="security-chip"><i class="fa-solid fa-shield-halved"></i>Secure Login</span>
                                <h4 class="fw-bold welcome-title">Welcome Back</h4>
                                <p class="welcome-subtitle">Please login to your account</p>
                            </div>
                            
                            <?php if (!empty($error)): ?>
                            <div class="alert error-alert py-2 px-3 mb-3">
                                <i class="fa-solid fa-circle-exclamation me-1"></i> <?= htmlspecialchars($error) ?>
                            </div>
                            <?php endif; ?>

                            <form method="POST" action="login.php">
                                <div class="mb-3">
                                    <label for="email" class="form-label field-label">Email Address</label>
                                    <div class="login-input-group">
                                        <span class="login-input-icon"><i class="fa-solid fa-envelope"></i></span>
                                        <input type="email" class="login-input" id="email" name="email" required autocomplete="username" inputmode="email" placeholder="Enter email Address">
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label for="password" class="form-label field-label mb-2">Password</label>
                                    <div class="login-input-group">
                                        <span class="login-input-icon"><i class="fa-solid fa-lock"></i></span>
                                        <input type="password" class="login-input" id="password" name="password" required autocomplete="current-password" placeholder="********">
                                        <button type="button" class="password-toggle" data-target="password" aria-label="Show password">
                                            <i class="fa-regular fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <button type="submit" class="btn w-100 login-btn mb-3">Login</button>
                                
                                <div class="text-center">
                                    <a href="index.php" class="back-home-link"><i class="fa-solid fa-arrow-left"></i> Return to Homepage</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        document.querySelectorAll('.password-toggle').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var targetId = btn.getAttribute('data-target');
                var input = document.getElementById(targetId);
                if (!input) return;

                var isPassword = input.type === 'password';
                input.type = isPassword ? 'text' : 'password';

                var icon = btn.querySelector('i');
                if (!icon) return;
                icon.classList.toggle('fa-eye', !isPassword);
                icon.classList.toggle('fa-eye-slash', isPassword);
                btn.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
            });
        });
    </script>
</body>
</html>
