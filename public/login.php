<?php
// public/login.php
session_start();
require_once __DIR__ . '/../config/database.php'; // loads .env + constants

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard.php");
        exit;
    } else {
        header("Location: operator/dashboard.php");
        exit;
    }
}

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['login'])) {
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
                        header("Location: admin/dashboard.php");
                    } else {
                        header("Location: operator/dashboard.php");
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
    } elseif (isset($_POST['register'])) {
        // Registration logic would go here. For now, just show a success message.
        // In a real app, you would handle file uploads and save to DB.
        $success = 'Registration request submitted successfully! Please wait for admin approval.';
    }
}
?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Authentication | PAN Card Services</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root {
            --brand-navy: #10243d;
            --brand-teal: #0f766e;
            --brand-blue: #1b5fd1;
            --white: #ffffff;
            --gray-light: #f8fbff;
            --gray-border: #d5e2ec;
            --text-main: #1f2d3d;
            --text-muted: #5f7286;
        }

        /* 1. Global Reset & Box Sizing */
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html, body {
            height: 100%;
            width: 100%;
            overflow-x: hidden; /* Prevent horizontal scroll */
        }

        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, var(--brand-navy) 0%, var(--brand-teal) 100%);
            background-attachment: fixed;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start; /* Start from top to prevent cut-off */
            padding: 20px 10px;
            color: var(--text-main);
        }

        /* 2. Responsive Container */
        .auth-container {
            width: 100%;
            max-width: 500px; /* Default for login */
            margin: 20px auto;
            background: var(--white);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.25);
            display: flex;
            flex-direction: column;
            animation: fadeIn 0.6s ease-out;
            transition: max-width 0.4s ease;
        }

        .auth-container.register-active {
            max-width: 900px;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateX(10px); }
            to { opacity: 1; transform: translateX(0); }
        }

        .auth-col-left, .auth-col-right {
            width: 100%;
            padding: 40px;
        }

        .auth-col-left {
            background: var(--white);
            display: block;
            animation: slideIn 0.4s ease;
        }

        .auth-col-right {
            background: var(--gray-light);
            display: none; /* Hidden by default */
            max-height: 90vh;
            overflow-y: auto;
            animation: slideIn 0.4s ease;
        }

        /* Custom Scrollbar Styling */
        .auth-col-right::-webkit-scrollbar {
            width: 6px;
        }
        .auth-col-right::-webkit-scrollbar-track {
            background: var(--gray-light);
        }
        .auth-col-right::-webkit-scrollbar-thumb {
            background: var(--brand-teal);
            border-radius: 10px;
            opacity: 0.5;
        }
        .auth-col-right::-webkit-scrollbar-thumb:hover {
            background: #0d615b;
        }

        /* Toggle Classes */
        .auth-container.register-active .auth-col-left {
            display: none;
        }
        .auth-container.register-active .auth-col-right {
            display: block;
        }

        /* 4. Mobile Stacking */
        @media (max-width: 991px) {
            .auth-container {
                max-width: 95%;
                margin: 10px auto;
            }
            .auth-col-left, .auth-col-right {
                padding: 30px 20px;
            }
            .auth-col-right {
                max-height: none;
                overflow-y: visible;
            }
        }

        /* Form Styling */
        .form-header {
            margin-bottom: 30px;
        }

        .form-header h2 {
            font-weight: 800;
            font-size: 1.75rem;
            color: var(--brand-navy);
            margin-bottom: 8px;
        }

        .form-header p {
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        .section-title {
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            color: var(--brand-teal);
            font-weight: 700;
            margin: 25px 0 15px;
            border-bottom: 1px solid var(--gray-border);
            padding-bottom: 5px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 0.85rem;
            margin-bottom: 6px;
            color: var(--brand-navy);
        }

        .form-control {
            width: 100%;
            padding: 10px 14px;
            border-radius: 10px;
            border: 1.5px solid var(--gray-border);
            background: var(--white);
            transition: all 0.2s;
            font-size: 0.9rem;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--brand-blue);
            box-shadow: 0 0 0 3px rgba(27, 95, 209, 0.1);
        }

        .btn-auth {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 10px;
            font-weight: 700;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.2s;
            margin-top: 8px;
        }

        .btn-login {
            background: var(--brand-navy);
            color: var(--white);
        }

        .btn-login:hover {
            background: #1a3a5e;
            box-shadow: 0 4px 12px rgba(16, 36, 61, 0.15);
        }

        .btn-register {
            background: var(--brand-teal);
            color: var(--white);
        }

        .btn-register:hover {
            background: #0d615b;
            box-shadow: 0 4px 12px rgba(15, 118, 110, 0.15);
        }

        .auth-footer {
            margin-top: 20px;
            text-align: center;
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        .auth-footer a {
            color: var(--brand-blue);
            text-decoration: none;
            font-weight: 600;
        }

        .note-badge {
            display: inline-block;
            background: rgba(15, 118, 110, 0.1);
            color: var(--brand-teal);
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-bottom: 15px;
        }

        /* Form Feedback */
        .invalid-feedback {
            display: none;
            color: #dc3545;
            font-size: 0.75rem;
            margin-top: 4px;
            font-weight: 500;
        }

        .is-invalid + .invalid-feedback {
            display: block;
        }

        .is-invalid {
            border-color: #dc3545 !important;
        }

        /* Alerts */
        .alert {
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 0.85rem;
        }

        /* Removed scaling animation as requested to prevent layout shifts */
        .focus-form {
            transition: all 0.3s ease;
        }
        
        /* Subtle highlight for active side without scaling */
        .auth-col-left.focus-active {
            background: #fff;
            box-shadow: inset 0 0 0 2px var(--brand-blue);
        }
        
        .auth-col-right.focus-active {
            background: #fff;
            box-shadow: inset 0 0 0 2px var(--brand-teal);
        }
        
        .row-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        @media (max-width: 576px) {
            .row-grid { grid-template-columns: 1fr; }
            .auth-col-left, .auth-col-right { padding: 25px 15px; }
            .form-header h2 { font-size: 1.5rem; }
        }
    </style>

</head>
<body>

<div class="auth-container">
    <!-- LEFT SIDE: LOGIN -->
    <div class="auth-col-left focus-form" id="loginSide">
        <div class="form-header">
            <div class="note-badge">Only registered operators can access services</div>
            <h2>Operator Login</h2>
            <p>Welcome back! Please enter your credentials.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i><?= $error ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php" id="loginForm" novalidate>
            <div class="form-group">
                <label for="login_email">Email / Username</label>
                <input type="text" name="email" id="login_email" class="form-control" placeholder="Enter your email" required>
                <div class="invalid-feedback">Email or username is required.</div>
            </div>

            <div class="form-group">
                <label for="login_password">Password</label>
                <input type="password" name="password" id="login_password" class="form-control" placeholder="••••••••" required>
                <div class="invalid-feedback">Password is required.</div>
            </div>

            <button type="submit" name="login" class="btn-auth btn-login">Login to Dashboard</button>
            
            <div class="auth-footer">
                New operator? <a href="javascript:void(0)" onclick="toggleForms()">Register here</a>
            </div>
        </form>
    </div>

    <!-- RIGHT SIDE: REGISTRATION -->
    <div class="auth-col-right focus-form" id="registerSide">
        <div class="form-header">
            <h2>Operator Registration</h2>
            <p>Create an account to start managing PAN applications.</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i><?= $success ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php" id="registerForm" enctype="multipart/form-data" novalidate>
            <div class="section-title">1. Personal Details</div>
            <div class="row-grid">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="reg_name" class="form-control" placeholder="As per Aadhaar" required>
                    <div class="invalid-feedback">Full name is required.</div>
                </div>
                <div class="form-group">
                    <label>Mobile Number</label>
                    <input type="tel" name="reg_mobile" class="form-control" placeholder="10-digit mobile" maxlength="10" pattern="[0-9]{10}" required>
                    <div class="invalid-feedback">Enter a valid 10-digit mobile.</div>
                </div>
            </div>
            <div class="row-grid">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="reg_email" class="form-control" placeholder="name@example.com" required>
                    <div class="invalid-feedback">Enter a valid email address.</div>
                </div>
                <div class="form-group">
                    <label>Date of Birth</label>
                    <input type="date" name="reg_dob" class="form-control" required>
                    <div class="invalid-feedback">DOB is required.</div>
                </div>
            </div>

            <div class="section-title">2. Address Details</div>
            <div class="form-group">
                <label>Full Address</label>
                <textarea name="reg_address" class="form-control" rows="2" placeholder="House No, Building, Area..." required></textarea>
                <div class="invalid-feedback">Address is required.</div>
            </div>
            <div class="row-grid">
                <div class="form-group">
                    <label>City</label>
                    <input type="text" name="reg_city" class="form-control" required>
                    <div class="invalid-feedback">City is required.</div>
                </div>
                <div class="form-group">
                    <label>State</label>
                    <input type="text" name="reg_state" class="form-control" required>
                    <div class="invalid-feedback">State is required.</div>
                </div>
            </div>
            <div class="form-group">
                <label>Pincode</label>
                <input type="text" name="reg_pincode" class="form-control" maxlength="6" pattern="[0-9]{6}" required>
                <div class="invalid-feedback">Enter valid 6-digit pincode.</div>
            </div>

            <div class="section-title">3. Identity Details</div>
            <div class="row-grid">
                <div class="form-group">
                    <label>Aadhaar Number</label>
                    <input type="text" name="reg_aadhaar" class="form-control" maxlength="12" pattern="[0-9]{12}" placeholder="12-digit number" required>
                    <div class="invalid-feedback">Enter valid 12-digit Aadhaar number.</div>
                </div>
                <div class="form-group">
                    <label>PAN Card Number</label>
                    <input type="text" name="reg_pan" class="form-control" maxlength="10" placeholder="ABCDE1234F" style="text-transform: uppercase;" pattern="[A-Z]{5}[0-9]{4}[A-Z]{1}" required>
                    <div class="invalid-feedback">Enter valid PAN (e.g. ABCDE1234F).</div>
                </div>
            </div>

            <div class="section-title">4. Document Upload</div>
            <div class="form-group">
                <label>Upload Aadhaar Card (PDF/JPG)</label>
                <input type="file" name="doc_aadhaar" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                <div class="invalid-feedback">Please upload Aadhaar.</div>
            </div>
            <div class="row-grid">
                <div class="form-group">
                    <label>Upload PAN Card</label>
                    <input type="file" name="doc_pan" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                    <div class="invalid-feedback">Please upload PAN.</div>
                </div>
                <div class="form-group">
                    <label>Passport Photo</label>
                    <input type="file" name="doc_photo" class="form-control" accept=".jpg,.jpeg,.png" required>
                    <div class="invalid-feedback">Please upload photo.</div>
                </div>
            </div>

            <div class="section-title">5. Account Security</div>
            <div class="row-grid">
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="reg_pass" id="reg_pass" class="form-control" minlength="8" required>
                    <div class="invalid-feedback">Min. 8 characters required.</div>
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="reg_confirm" id="reg_confirm" class="form-control" required>
                    <div class="invalid-feedback">Passwords do not match.</div>
                </div>
            </div>

            <div class="form-group mt-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="confirmCheck" required>
                    <label class="form-check-label" for="confirmCheck" style="font-size: 0.85rem; color: var(--text-muted);">
                        I confirm all details are correct and agree to the terms of service.
                    </label>
                    <div class="invalid-feedback">You must confirm your details.</div>
                </div>
            </div>

            <button type="submit" name="register" class="btn-auth btn-register">Register as Operator</button>
            
            <div class="auth-footer">
                Already have an account? <a href="javascript:void(0)" onclick="toggleForms()">Login here</a>
            </div>
        </form>
    </div>
</div>

<script>
    const authContainer = document.querySelector('.auth-container');
    const loginSide = document.getElementById('loginSide');
    const registerSide = document.getElementById('registerSide');
    const loginForm = document.getElementById('loginForm');
    const registerForm = document.getElementById('registerForm');

    // Toggle function
    function toggleForms() {
        authContainer.classList.toggle('register-active');
        
        // Smoothly scroll to top when switching to registration
        if (authContainer.classList.contains('register-active')) {
            registerSide.scrollTop = 0;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } else {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    }

    // Replace the old scrollToRegister helper
    function scrollToRegister() {
        toggleForms();
    }

    // Login Validation
    loginForm.addEventListener('submit', function(e) {
        if (!this.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
        }
        this.classList.add('was-validated');
        
        // Add manual feedback classes
        Array.from(this.elements).forEach(input => {
            if (!input.checkValidity()) {
                input.classList.add('is-invalid');
            } else {
                input.classList.remove('is-invalid');
            }
        });
    });

    // Registration Validation
    registerForm.addEventListener('submit', function(e) {
        let isValid = true;
        const pass = document.getElementById('reg_pass');
        const confirm = document.getElementById('reg_confirm');

        // Reset
        Array.from(this.elements).forEach(input => input.classList.remove('is-invalid'));

        // Basic HTML5 validation
        if (!this.checkValidity()) {
            isValid = false;
        }

        // Custom Password Match Validation
        if (pass.value !== confirm.value) {
            confirm.setCustomValidity('Passwords do not match');
            confirm.classList.add('is-invalid');
            isValid = false;
        } else {
            confirm.setCustomValidity('');
        }

        // PAN Card Validation (ABCDE1234F)
        const panInput = this.querySelector('[name="reg_pan"]');
        const panRegex = /^[A-Z]{5}[0-9]{4}[A-Z]{1}$/;
        if (!panRegex.test(panInput.value.toUpperCase())) {
            panInput.classList.add('is-invalid');
            isValid = false;
        }

        // Aadhaar Validation (12 digits)
        const aadhaarInput = this.querySelector('[name="reg_aadhaar"]');
        const aadhaarRegex = /^[0-9]{12}$/;
        if (!aadhaarRegex.test(aadhaarInput.value)) {
            aadhaarInput.classList.add('is-invalid');
            isValid = false;
        }

        if (!isValid) {
            e.preventDefault();
            e.stopPropagation();
            
            // Highlight empty required fields
            Array.from(this.elements).forEach(input => {
                if (input.hasAttribute('required') && !input.value) {
                    input.classList.add('is-invalid');
                }
            });
        }
        
        this.classList.add('was-validated');
    });

    // Live Validation for PAN format
    const panInput = document.querySelector('[name="reg_pan"]');
    panInput.addEventListener('input', function() {
        this.value = this.value.toUpperCase();
    });
</script>

</body>
</html>
