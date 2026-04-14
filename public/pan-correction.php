<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

require_once __DIR__ . '/../app/models/Application.php';
require_once __DIR__ . '/../app/services/PanApiService.php';

// ── Handle Form POST: Save to DB & Auto-redirect to PAN Portal ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token.');
    }

    // Validate PAN number format
    $panNum = strtoupper(trim($_POST['pan_number'] ?? ''));
    if (!preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/', $panNum)) {
        header('Location: pan-correction.php?error=invalid_pan');
        exit;
    }

    $ackNo = 'PAN' . date('Ymd') . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));

    $form = [
        'service_type'    => 'PAN Card Correction',
        'service_track'   => 'api_track',
        'app_mode'        => $_POST['app_mode']    ?? 'esign',
        'app_type'        => $_POST['app_type']    ?? '',
        'existing_pan'    => $panNum,
        'pan_number'      => $panNum,
        'category'        => $_POST['category']    ?? '',
        'pan_type'        => $_POST['pan_type']    ?? '',
        'applicant_name'  => htmlspecialchars(trim($_POST['full_name'] ?? '')),
        'full_name'       => htmlspecialchars(trim($_POST['full_name'] ?? '')),
        'dob'             => $_POST['dob']         ?? '',
        'mobile'          => preg_replace('/\D/', '', $_POST['mobile'] ?? ''),
        'email'           => filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL) ?: '',
        
        // Required by DB schema, fill with empty strings
        'gender'          => '',
        'aadhaar'         => '',
        'address_line1'   => '',
        'city'            => '',
        'state'           => '',
        'pincode'         => '',
        'ack_no'          => $ackNo,
        'payment_status'  => 'Success',
        'payment_txn_id'  => $_POST['payment_txn_id'] ?? 'DIRECT_API',
    ];

    try {
        $model = new Application();
        $insertId = $model->create($form);

        $panApi = new PanApiService();
        // Determine callback URL
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $dir    = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
        $callbackUrl = $scheme . '://' . $host . $dir . '/pan_api_callback.php';

        $apiResult = $panApi->submit($form, $callbackUrl);

        if ($apiResult['success']) {
            $model->updateApiResult($insertId, [
                'api_status'     => 'Submitted',
                'api_agent_tid'  => $apiResult['agent_tid'] ?? '',
                'pan_portal_url' => $apiResult['portal_url'],
                'status'         => 'Under Review',
            ]);

            // Auto-redirect to PAN portal
            echo "<!DOCTYPE html><html><head><title>Redirecting...</title></title></head><body style='font-family: sans-serif; text-align: center; margin-top: 50px;'>";
            echo "<h3>Redirecting securely to the PAN Portal...</h3>";
            echo "<p>Please do not refresh or close this window.</p>";
            echo "<form id='panAutoSubmit' method='POST' action='" . htmlspecialchars($apiResult['portal_url']) . "'>";
            echo "<input type='hidden' name='data' value='" . htmlspecialchars($apiResult['request_data']) . "'>";
            echo "</form>";
            echo "<script>document.getElementById('panAutoSubmit').submit();</script>";
            echo "</body></html>";
            exit;
        } else {
            $model->updateApiResult($insertId, [
                'api_status' => 'Failed',
                'status'     => 'Under Review',
            ]);
            die("Application saved, but instant portal redirect failed: " . htmlspecialchars($apiResult['message']) . " Your ACK No: " . htmlspecialchars($ackNo));
        }
    } catch (Exception $e) {
        die("Database error: " . htmlspecialchars($e->getMessage()));
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PAN Correction Application | INSTANT E PAN</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html {
            scrollbar-gutter: stable;
        }
        @supports not (scrollbar-gutter: stable) {
            html { overflow-y: auto; }
        }
        body { font-family: 'Inter', sans-serif; background: #f5fbfd; margin: 0; color: #1e293b; overflow-x: hidden; }

        /* ── Sticky Header ── */
        .sticky-header { position: sticky; top: 0; z-index: 1050; left: 0; right: 0; }
        .top-bar .container, .main-nav .container { max-width: 1080px; }
        .top-bar { background: linear-gradient(90deg, #0d223d 0%, #183556 100%); padding: 5px 0; font-size: .78rem; color: rgba(255,255,255,.55); }
        .top-bar a { color: rgba(255,255,255,.55); text-decoration: none; }
        .top-bar a:hover { color: #fff; }
        .top-bar strong { color: rgba(255,255,255,.85); }
        .main-nav { background: rgba(255,255,255,.93); padding: 6px 0; backdrop-filter: blur(8px); box-shadow: 0 1px 0 #e2e8f0, 0 8px 18px rgba(16,36,61,.07); }
        .site-logo { width: 60px; height: 60px; object-fit: contain; flex-shrink: 0; filter: drop-shadow(0 6px 14px rgba(15,118,110,.15)); }
        .nav-logo-text strong { font-size: .92rem; color: #10243d; font-weight: 800; display: block; line-height: 1.2; }
        .nav-logo-text span { font-size: .58rem; letter-spacing: .09em; color: #7f91a8; font-weight: 600; text-transform: uppercase; }
        .main-nav .nav-link { color: #405169; font-weight: 600; font-size: .875rem; padding: 7px 13px; border-radius: 7px; transition: background .15s, color .15s; text-decoration: none; }
        .main-nav .nav-link:hover { background: #e8f8f6; color: #0f766e; }
        .nav-link-active { background: #0f766e !important; color: #fff !important; }
        .btn-get-started { background: #0f766e; color: #fff !important; padding: 8px 18px; border-radius: 8px; font-weight: 600; font-size: .875rem; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; transition: background .2s, transform .2s; box-shadow: 0 8px 20px rgba(15,118,110,.28); }
        .btn-get-started:hover { background: #0b5f59; transform: translateY(-1px); }
        @media (max-width: 576px) {
            .site-logo { width: 46px; height: 46px; }
            .nav-logo-text strong { font-size: .85rem; }
            .nav-logo-text span { display: none; }
        }

        /* ── Page Banner ── */
        .page-banner { background: linear-gradient(132deg, #0d223d 0%, #123659 45%, #0f766e 100%); padding: 22px 0; border-bottom: 3px solid #f97316; }
        .page-banner h1 { font-size: 1.35rem; font-weight: 800; color: #fff; margin: 0; }
        .page-banner .breadcrumb { margin: 4px 0 0; font-size: .78rem; }
        .page-banner .breadcrumb-item a { color: rgba(255,255,255,.65); text-decoration: none; }
        .page-banner .breadcrumb-item.active { color: #f97316; }
        .page-banner .breadcrumb-item + .breadcrumb-item::before { color: rgba(255,255,255,.4); }

        /* ── Main Layout ── */
        .main-wrapper { padding: 30px 0 50px; }

        /* ── Form Card ── */
        .form-card { background: #fff; border-radius: 16px; border: 1px solid #d8e5ef; padding: 28px 28px 24px; box-shadow: 0 16px 34px rgba(16,36,61,.09); }
        .form-card-title { font-size: 1.1rem; font-weight: 800; color: #0f766e; margin-bottom: 4px; }
        .form-card-subtitle { font-size: .82rem; color: #22c55e; font-weight: 700; margin-bottom: 16px; }

        /* ── Mode Radio ── */
        .mode-group { display: flex; gap: 24px; flex-wrap: wrap; margin-bottom: 20px; }
        .mode-option { display: flex; align-items: center; gap: 8px; cursor: pointer; }
        .mode-option input[type="radio"] { width: 18px; height: 18px; accent-color: #0f766e; cursor: pointer; }
        .mode-option label { font-size: .88rem; font-weight: 500; color: #334155; cursor: pointer; }

        /* ── Form Controls ── */
        .form-group { margin-bottom: 14px; }
        .form-group label { display: block; font-size: .78rem; font-weight: 600; color: #374151; margin-bottom: 5px; }
        .form-group label .req { color: #ef4444; }
        .pan-input, .pan-select {
            width: 100%; padding: 10px 13px; border: 1px solid #cbd5e1;
            border-radius: 8px; font-size: .84rem; color: #0f172a;
            background: #fff; outline: none;
            transition: border-color .2s, box-shadow .2s;
            font-family: 'Inter', sans-serif;
        }
        .pan-input:focus, .pan-select:focus { border-color: #0f766e; box-shadow: 0 0 0 3px rgba(15,118,110,.1); }
        .pan-select { appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24'%3E%3Cpath fill='%2364748b' d='M7 10l5 5 5-5z'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 12px center; padding-right: 36px; cursor: pointer; }

        /* PAN Number field highlight */
        .pan-number-input { text-transform: uppercase; letter-spacing: .12em; font-weight: 600; }

        /* ── Submit Button ── */
        .btn-submit { background: linear-gradient(135deg,#0f766e,#14b8a6); color: #fff; border: none; padding: 11px 36px; border-radius: 8px; font-size: .9rem; font-weight: 700; cursor: pointer; transition: filter .2s, transform .15s; display: inline-flex; align-items: center; gap: 8px; }
        .btn-submit:hover { filter: brightness(1.06); transform: translateY(-1px); }

        /* ── Instructions Card ── */
        .instr-card { background: #fff; border-radius: 12px; border: 1px solid #dde5f0; padding: 24px 22px; box-shadow: 0 2px 16px rgba(0,0,0,.06); height: 100%; }
        .instr-title { font-size: 1rem; font-weight: 700; color: #0b1f40; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #e9eff8; }
        .instr-warning { background: #fff5f5; border-left: 4px solid #e03131; border-radius: 4px; padding: 10px 14px; margin-bottom: 16px; font-size: .82rem; color: #c92a2a; font-weight: 600; line-height: 1.6; }
        .instr-steps-title { font-size: .82rem; font-weight: 700; color: #1e293b; margin-bottom: 10px; }
        .instr-step { display: flex; align-items: flex-start; gap: 9px; margin-bottom: 10px; font-size: .8rem; color: #334155; line-height: 1.55; }
        .instr-step .arrow { color: #0f766e; font-size: .7rem; margin-top: 3px; flex-shrink: 0; }

        /* ── Divider ── */
        .form-divider { border: none; border-top: 1px solid #e9eff8; margin: 18px 0; }

        @media (max-width: 767px) {
            .form-card { padding: 20px 16px 18px; }
            .instr-card { margin-top: 20px; }
            .mode-group { gap: 16px; }
        }
    </style>
</head>
<body>

<!-- ══ STICKY HEADER ══ -->
<div class="sticky-header">
    <div class="top-bar">
        <div class="container d-flex justify-content-between">
            <span><i class="fa-solid fa-phone me-2" style="color:#f97316;font-size:.7rem;"></i>Helpline: <strong>7400408812</strong></span>
            <a href="login.php"><i class="fa-solid fa-user-lock me-1"></i>Login</a>
        </div>
    </div>
    <nav class="main-nav navbar navbar-expand-lg">
        <div class="container d-flex align-items-center justify-content-between gap-3">
            <a href="index.php" class="d-flex align-items-center gap-2 text-decoration-none flex-shrink-0">
                <img src="assets/img/mojssam-logo.svg" alt="INSTANT E PAN" class="site-logo">
                <div class="nav-logo-text">
                    <strong>INSTANT E PAN</strong>
                    <span>PAN Card Services</span>
                </div>
            </a>
            <button class="navbar-toggler border-0 d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
                <i class="fa-solid fa-bars" style="color:#475569;"></i>
            </button>
            <div class="collapse navbar-collapse d-lg-flex justify-content-end align-items-center gap-1" id="mainNav">
                <a href="index.php"         class="nav-link">Home</a>
                <a href="apply.php"         class="nav-link nav-link-active">Apply Now</a>
                <a href="track.php"         class="nav-link">Track Application</a>
                <a href="index.php#fees"    class="nav-link">Fees</a>
                <a href="index.php#contact" class="nav-link">Contact</a>
                <a href="apply.php" class="btn-get-started ms-lg-2 mt-2 mt-lg-0">
                    Get Started <i class="fa-solid fa-chevron-right" style="font-size:.65rem;"></i>
                </a>
            </div>
        </div>
    </nav>
</div>

<!-- ══ PAGE BANNER ══ -->
<div class="page-banner">
    <div class="container">
        <h1><i class="fa-solid fa-pen-to-square me-2" style="color:#f97316;"></i>PAN Card Correction / Update</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="apply.php">Apply Now</a></li>
                <li class="breadcrumb-item active">PAN Correction</li>
            </ol>
        </nav>
    </div>
</div>

<!-- ══ MAIN CONTENT ══ -->
<div class="main-wrapper">
    <div class="container">
        <div class="row g-4">

            <!-- LEFT: Form -->
            <div class="col-lg-8">
                <div class="form-card">
                    <div class="form-card-title">Update PAN Application</div>
                    <div class="form-card-subtitle">Online Application Mode</div>

                    <!-- Mode Radio -->
                    <div class="mode-group">
                        <label class="mode-option">
                            <input type="radio" name="app_mode" value="esign" id="modeEsign" checked>
                            <label for="modeEsign">Scan Based (e-Sign)</label>
                        </label>
                        <label class="mode-option">
                            <input type="radio" name="app_mode" value="ekyc" id="modeEkyc">
                            <label for="modeEkyc">e-KYC</label>
                        </label>
                    </div>

                    <hr class="form-divider">

                    <form id="correctionForm" action="pan-correction.php" method="POST" novalidate>
                        <input type="hidden" name="service" value="correction">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

                        <!-- Application Type + PAN Number -->
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label for="app_type">Select Application Type <span class="req">*</span></label>
                                    <select class="pan-select" id="app_type" name="app_type" required>
                                        <option value="">Select Application Type</option>
                                        <option value="correction_individual">PAN Correction – Individual / Indian Citizen</option>

                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label for="pan_number">Enter PAN Number <span class="req">*</span></label>
                                    <input type="text" class="pan-input pan-number-input" id="pan_number" name="pan_number"
                                           placeholder="e.g. ABCDE1234F"
                                           maxlength="10" required>
                                </div>
                            </div>
                        </div>

                        <!-- Category + PAN Type -->
                        <div class="row g-3 mt-1">
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label for="category">Select Category <span class="req">*</span></label>
                                    <select class="pan-select" id="category" name="category" required>
                                        <option value="">Select category</option>
                                        <option value="individual">Individual</option>
                                        
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label for="pan_type">Select PAN Type <span class="req">*</span></label>
                                    <select class="pan-select" id="pan_type" name="pan_type" required>
                                        <option value="">Select PAN type</option>
                                        <option value="physical">Physical PAN Card / E-PAN Card</option>
                                        <option value="epan">E-PAN Card Only</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <hr class="form-divider">

                        <!-- Name + DOB -->
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label for="full_name">Name (As in Aadhaar card) <span class="req">*</span></label>
                                    <input type="text" class="pan-input" id="full_name" name="full_name"
                                           placeholder="Full name as per Aadhaar" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label for="dob">Date of Birth <span class="req">*</span></label>
                                    <input type="date" class="pan-input" id="dob" name="dob"
                                           max="<?= date('Y-m-d') ?>" required>
                                </div>
                            </div>
                        </div>

                        <!-- Mobile + Email -->
                        <div class="row g-3 mt-1">
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label for="mobile">Mobile Number <span class="req">*</span></label>
                                    <input type="tel" class="pan-input" id="mobile" name="mobile"
                                           placeholder="10-digit mobile number"
                                           maxlength="10" inputmode="numeric" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label for="email">Email Id <span class="req">*</span></label>
                                    <input type="email" class="pan-input" id="email" name="email"
                                           placeholder="your@email.com" required>
                                </div>
                            </div>
                        </div>

                        <hr class="form-divider">

                        <!-- Error -->
                        <div id="formError" class="alert alert-danger d-none" role="alert" style="font-size:.82rem;padding:10px 14px;"></div>

                        <!-- Submit -->
                        <div class="text-center mt-2">
                            <button type="submit" class="btn-submit">
                                <i class="fa-solid fa-paper-plane"></i> Proceed to Full Application
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- RIGHT: Instructions -->
            <div class="col-lg-4">
                <div class="instr-card">
                    <div class="instr-title">
                        <i class="fa-solid fa-circle-info me-2" style="color:#7c3aed;"></i>Important Instructions
                    </div>

                    <div class="instr-warning">
                        VLE needs to explain the PAN Application process to the consumer before accepting the request for PAN Application.
                    </div>

                    <div class="instr-steps-title">Follow the given steps to fill the application form:</div>

                    <?php
                    $steps = [
                        'Select the Application Type and Category as per the applicant',
                        'Enter the existing PAN number of the applicant',
                        'Enter the Applicant\'s name and date of birth (dd-mm-yyyy) as per Aadhaar',
                        'Enter active mobile number',
                        'Enter your Email Id',
                        'Select the PAN Type',
                        'Provide the consent and click on Proceed to submit',
                    ];
                    foreach ($steps as $step):
                    ?>
                    <div class="instr-step">
                        <i class="fa-solid fa-arrow-right arrow"></i>
                        <span><?= $step ?></span>
                    </div>
                    <?php endforeach; ?>

                    <hr style="border-color:#e9eff8;margin:16px 0;">

                    <div style="font-size:.78rem;color:#64748b;line-height:1.65;">
                        <i class="fa-solid fa-shield-halved me-1" style="color:#22c55e;"></i>
                        <strong>Data Security:</strong> All your information is encrypted with AES-256 and stored securely.
                    </div>

                    <div style="font-size:.78rem;color:#64748b;line-height:1.65;margin-top:8px;">
                        <i class="fa-solid fa-headset me-1" style="color:#7c3aed;"></i>
                        <strong>Need Help?</strong> Call <a href="tel:7400408812" style="color:#7c3aed;font-weight:600;">7400408812</a> (Mon–Sat, 9 AM–7 PM)
                    </div>

                <a href="index.php#contact" class="nav-link">Contact</a>
                <a href="apply.php" class="btn-get-started ms-lg-2 mt-2 mt-lg-0">
                    Get Started <i class="fa-solid fa-chevron-right" style="font-size:.65rem;"></i>
                </a>
            </div>
        </div>
    </nav>
</div>

<!-- ══ PAGE BANNER ══ -->
<div class="page-banner">
    <div class="container">
        <h1><i class="fa-solid fa-pen-to-square me-2" style="color:#f97316;"></i>PAN Card Correction / Update</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="apply.php">Apply Now</a></li>
                <li class="breadcrumb-item active">PAN Correction</li>
            </ol>
        </nav>
    </div>
</div>

<!-- ══ MAIN CONTENT ══ -->
<div class="main-wrapper">
    <div class="container">
        <div class="row g-4">

            <!-- LEFT: Form -->
            <div class="col-lg-8">
                <div class="form-card">
                    <div class="form-card-title">Update PAN Application</div>
                    <div class="form-card-subtitle">Online Application Mode</div>

                    <!-- Mode Radio -->
                    <div class="mode-group">
                        <label class="mode-option">
                            <input type="radio" name="app_mode" value="esign" id="modeEsign" checked>
                            <label for="modeEsign">Scan Based (e-Sign)</label>
                        </label>
                        <label class="mode-option">
                            <input type="radio" name="app_mode" value="ekyc" id="modeEkyc">
                            <label for="modeEkyc">e-KYC</label>
                        </label>
                    </div>

                    <hr class="form-divider">

                    <form id="correctionForm" action="pan-correction.php" method="POST" novalidate>
                        <input type="hidden" name="service" value="correction">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

                        <!-- Application Type + PAN Number -->
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label for="app_type">Select Application Type <span class="req">*</span></label>
                                    <select class="pan-select" id="app_type" name="app_type" required>
                                        <option value="">Select Application Type</option>
                                        <option value="correction_individual">PAN Correction – Individual / Indian Citizen</option>

                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label for="pan_number">Enter PAN Number <span class="req">*</span></label>
                                    <input type="text" class="pan-input pan-number-input" id="pan_number" name="pan_number"
                                           placeholder="e.g. ABCDE1234F"
                                           maxlength="10" required>
                                </div>
                            </div>
                        </div>

                        <!-- Category + PAN Type -->
                        <div class="row g-3 mt-1">
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label for="category">Select Category <span class="req">*</span></label>
                                    <select class="pan-select" id="category" name="category" required>
                                        <option value="">Select category</option>
                                        <option value="individual">Individual</option>
                                        
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label for="pan_type">Select PAN Type <span class="req">*</span></label>
                                    <select class="pan-select" id="pan_type" name="pan_type" required>
                                        <option value="">Select PAN type</option>
                                        <option value="physical">Physical PAN Card / E-PAN Card</option>
                                        <option value="epan">E-PAN Card Only</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <hr class="form-divider">

                        <!-- Name + DOB -->
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label for="full_name">Name (As in Aadhaar card) <span class="req">*</span></label>
                                    <input type="text" class="pan-input" id="full_name" name="full_name"
                                           placeholder="Full name as per Aadhaar" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label for="dob">Date of Birth <span class="req">*</span></label>
                                    <input type="date" class="pan-input" id="dob" name="dob"
                                           max="<?= date('Y-m-d') ?>" required>
                                </div>
                            </div>
                        </div>

                        <!-- Mobile + Email -->
                        <div class="row g-3 mt-1">
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label for="mobile">Mobile Number <span class="req">*</span></label>
                                    <input type="tel" class="pan-input" id="mobile" name="mobile"
                                           placeholder="10-digit mobile number"
                                           maxlength="10" inputmode="numeric" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label for="email">Email Id <span class="req">*</span></label>
                                    <input type="email" class="pan-input" id="email" name="email"
                                           placeholder="your@email.com" required>
                                </div>
                            </div>
                        </div>

                        <hr class="form-divider">

                        <!-- Error -->
                        <div id="formError" class="alert alert-danger d-none" role="alert" style="font-size:.82rem;padding:10px 14px;"></div>

                        <!-- Submit -->
                        <div class="text-center mt-2">
                            <button type="submit" class="btn-submit">
                                <i class="fa-solid fa-paper-plane"></i> Proceed to Full Application
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- RIGHT: Instructions -->
            <div class="col-lg-4">
                <div class="instr-card">
                    <div class="instr-title">
                        <i class="fa-solid fa-circle-info me-2" style="color:#7c3aed;"></i>Important Instructions
                    </div>

                    <div class="instr-warning">
                        VLE needs to explain the PAN Application process to the consumer before accepting the request for PAN Application.
                    </div>

                    <div class="instr-steps-title">Follow the given steps to fill the application form:</div>

                    <?php
                    $steps = [
                        'Select the Application Type and Category as per the applicant',
                        'Enter the existing PAN number of the applicant',
                        'Enter the Applicant\'s name and date of birth (dd-mm-yyyy) as per Aadhaar',
                        'Enter active mobile number',
                        'Enter your Email Id',
                        'Select the PAN Type',
                        'Provide the consent and click on Proceed to submit',
                    ];
                    foreach ($steps as $step):
                    ?>
                    <div class="instr-step">
                        <i class="fa-solid fa-arrow-right arrow"></i>
                        <span><?= $step ?></span>
                    </div>
                    <?php endforeach; ?>

                    <hr style="border-color:#e9eff8;margin:16px 0;">

                    <div style="font-size:.78rem;color:#64748b;line-height:1.65;">
                        <i class="fa-solid fa-shield-halved me-1" style="color:#22c55e;"></i>
                        <strong>Data Security:</strong> All your information is encrypted with AES-256 and stored securely.
                    </div>

                    <div style="font-size:.78rem;color:#64748b;line-height:1.65;margin-top:8px;">
                        <i class="fa-solid fa-headset me-1" style="color:#7c3aed;"></i>
                        <strong>Need Help?</strong> Call <a href="tel:7400408812" style="color:#7c3aed;font-weight:600;">7400408812</a> (Mon–Sat, 9 AM–7 PM)
                    </div>

                    <div style="background:#faf5ff;border:1px solid #d8b4fe;border-radius:8px;padding:12px 14px;margin-top:14px;">
                        <div style="font-size:.78rem;font-weight:700;color:#6d28d9;margin-bottom:6px;">
                    <div style="font-size:.82rem;color:#0b1f40;font-weight:600;">
                            ₹ 107 <span style="font-size:.72rem;color:#64748b;font-weight:400;">(incl. processing + Govt. charges)</span>
                        </div>
                    </div>
                </div>
            </div>

        </div><!-- /row -->
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
document.getElementById('correctionForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const fields = ['app_type', 'pan_number', 'category', 'pan_type', 'full_name', 'dob', 'mobile', 'email'];
    let valid = true;
    fields.forEach(id => {
        const el = document.getElementById(id);
        if (el && !el.value.trim()) { el.style.borderColor = '#ef4444'; valid = false; }
        else if (el) el.style.borderColor = '#cbd5e1';
    });

    const pan = document.getElementById('pan_number').value.trim().toUpperCase();
    if (pan && !/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/.test(pan)) {
        document.getElementById('pan_number').style.borderColor = '#ef4444'; valid = false;
    }
    const mob = document.getElementById('mobile').value.trim();
    if (mob && !/^\d{10}$/.test(mob)) {
        document.getElementById('mobile').style.borderColor = '#ef4444'; valid = false;
    }

    const err = document.getElementById('formError');
    if (!valid) {
        err.textContent = 'Please fill all required fields correctly. PAN format: ABCDE1234F';
        err.classList.remove('d-none');
        err.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
    }
    err.classList.add('d-none');

    const btn  = document.querySelector('.btn-submit');
    const origHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i>Processing...';

    try {
        // Step 1: Create Razorpay order (₹107)
        const fd = new FormData();
        fd.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
        fd.append('amount_override', 10700); // 107 * 100 paise

        const res   = await fetch('razorpay_order.php', { method: 'POST', body: fd });
        const order = await res.json();
        if (order.status !== 'ok') throw new Error(order.message || 'Order creation failed.');

        // Step 2: Open Razorpay popup
        const formEl = document.getElementById('correctionForm');
        const rzp = new Razorpay({
            key: order.key_id,
            amount: order.amount,
            currency: 'INR',
            name: 'INSTANT E PAN',
            description: 'PAN Correction – ₹107',
            order_id: order.order_id,
            prefill: {
                name:    document.getElementById('full_name').value,
                email:   document.getElementById('email').value,
                contact: '91' + document.getElementById('mobile').value
            },
            theme: { color: '#0f766e' },
            handler: async function(response) {
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i>Verifying...';

                // Step 3: Verify signature
                const vfd = new FormData();
                vfd.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
                vfd.append('razorpay_order_id',  response.razorpay_order_id);
                vfd.append('razorpay_payment_id', response.razorpay_payment_id);
                vfd.append('razorpay_signature',  response.razorpay_signature);

                const vres  = await fetch('razorpay_verify.php', { method: 'POST', body: vfd });
                const vdata = await vres.json();

                if (vdata.status === 'ok') {
                    // Step 4: Attach payment ID & submit → triggers API call
                    const inp = document.createElement('input');
                    inp.type = 'hidden'; inp.name = 'payment_txn_id';
                    inp.value = response.razorpay_payment_id;
                    formEl.appendChild(inp);
                    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i>Redirecting...';
                    formEl.submit();
                } else {
                    alert(vdata.message || 'Payment verification failed.');
                    btn.disabled = false; btn.innerHTML = origHtml;
                }
            },
            modal: { ondismiss: () => { btn.disabled = false; btn.innerHTML = origHtml; } }
        });
        rzp.open();

    } catch(ex) {
        alert(ex.message || 'Payment gateway error. Please try again.');
        btn.disabled = false; btn.innerHTML = origHtml;
    }
});

// Auto uppercase PAN Number
document.getElementById('pan_number').addEventListener('input', function() {
    this.value = this.value.toUpperCase();
    this.style.borderColor = '#cbd5e1';
    document.getElementById('formError').classList.add('d-none');
});

document.querySelectorAll('.pan-input, .pan-select').forEach(el => {
    el.addEventListener('input', function() {
        this.style.borderColor = '#cbd5e1';
        document.getElementById('formError').classList.add('d-none');
    });
});
</script>
</body>
</html>
