<?php
// public/apply.php — 8-Step PAN Card Application Wizard
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
loadEnv(__DIR__ . '/../.env');
$rzpKeyId = $_ENV['PAYMENT_GW_KEY'] ?? '';
$rzpFee   = (int)($_ENV['PAYMENT_FEE'] ?? 107);

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

// Pre-fill from session if user navigated back
$form = $_SESSION['pan_form'] ?? [];
$paymentDoneFlag = (($_SESSION['payment_status'] ?? '') === 'Success') ? '1' : '0';

// Optional service preselect from landing links
if (empty($form['service_type'])) {
    $serviceSlug = trim((string)($_GET['service'] ?? ''));
    $serviceMap = [
        'new'          => 'Apply New PAN Card',
        'correction'   => 'PAN Card Correction',
        'duplicate'    => 'Duplicate PAN Card',
        'lost'         => 'Lost / Damaged PAN',
        'damaged'      => 'Lost / Damaged PAN',
        'minor_major'  => 'Minor to Major PAN',
        'marriage'     => 'PAN After Marriage',
        'pan20'        => 'PAN 2.0 with QR',
        'new_minor'    => 'Below 18 Years Old',
        'huf'          => 'Hindu Undivided Family',
        'firm'         => 'Partnership Firm',
        'llp'          => 'Limited Liability Partnership Firm',
        'trust'        => 'Trust',
        'cooperative'  => 'Co-Operative Society',
        'association'  => 'Association',
    ];
    if (isset($serviceMap[$serviceSlug])) {
        $form['service_type'] = $serviceMap[$serviceSlug];
    }
}

// Indian states list
$states = [
    'Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chhattisgarh',
    'Goa','Gujarat','Haryana','Himachal Pradesh','Jharkhand','Karnataka',
    'Kerala','Madhya Pradesh','Maharashtra','Manipur','Meghalaya','Mizoram',
    'Nagaland','Odisha','Punjab','Rajasthan','Sikkim','Tamil Nadu','Telangana',
    'Tripura','Uttar Pradesh','Uttarakhand','West Bengal',
    'Andaman & Nicobar Islands','Chandigarh','Dadra & Nagar Haveli & Daman & Diu',
    'Delhi','Jammu & Kashmir','Ladakh','Lakshadweep','Puducherry'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for PAN Card | INSTANT E PAN</title>
    <meta name="description" content="Apply online for PAN Card — New, Correction, Duplicate, and more. Fast secure government-style 8-step application.">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/wizard.css">
    <style>
        html {
            scrollbar-gutter: stable;
        }
        @supports not (scrollbar-gutter: stable) {
            html { overflow-y: auto; }
        }
        /* ── Sticky Header ── */
        .sticky-header { position: sticky; top: 0; z-index: 1050; left: 0; right: 0; }
        .top-bar .container, .main-nav .container { max-width: 1080px; }

        .top-bar {
            background: linear-gradient(90deg, #0d223d 0%, #183556 100%); padding: 5px 0;
            font-size: .78rem; color: rgba(255,255,255,.55);
        }
        .top-bar a { color: rgba(255,255,255,.55); text-decoration: none; }
        .top-bar a:hover { color: #fff; }
        .top-bar strong { color: rgba(255,255,255,.85); }

        .main-nav {
            background: rgba(255,255,255,.93); padding: 6px 0;
            backdrop-filter: blur(8px);
            box-shadow: 0 1px 0 #e2e8f0, 0 8px 18px rgba(16,36,61,.07);
        }
        .site-logo {
            width: 60px; height: 60px;
            object-fit: contain; flex-shrink: 0;
            filter: drop-shadow(0 6px 14px rgba(15,118,110,.15));
        }
        .nav-logo-text strong { font-size: .92rem; color: #10243d; font-weight: 800; display: block; line-height: 1.2; }
        .nav-logo-text span { font-size: .58rem; letter-spacing: .09em; color: #7f91a8; font-weight: 600; text-transform: uppercase; }
        .main-nav .nav-link { color: #405169; font-weight: 600; font-size: .875rem; padding: 7px 13px; border-radius: 7px; transition: background .15s, color .15s; text-decoration: none; }
        .main-nav .nav-link:hover { background: #e8f8f6; color: #0f766e; }
        .nav-link-active { background: #0f766e !important; color: #fff !important; }
        .btn-get-started {
            background: #0f766e; color: #fff !important; padding: 8px 18px; border-radius: 8px;
            font-weight: 600; font-size: .875rem; text-decoration: none;
            display: inline-flex; align-items: center; gap: 5px; transition: background .2s, transform .2s;
            box-shadow: 0 8px 20px rgba(15,118,110,.28);
        }
        .btn-get-started:hover { background: #0b5f59; transform: translateY(-1px); }
        @media (max-width: 576px) {
            .site-logo { width: 46px; height: 46px; }
            .nav-logo-text strong { font-size: .85rem; }
            .nav-logo-text span { display: none; }
        }
    </style>
</head>
<body class="apply-page" data-payment-done="<?= $paymentDoneFlag ?>">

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
            <a href="index.php" class="d-flex align-items-center gap-2 text-decoration-none">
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
                <a href="index.php"     class="nav-link">Home</a>
                <a href="apply.php"     class="nav-link nav-link-active">Apply Now</a>
                <a href="track.php"     class="nav-link">Track Application</a>
                <a href="index.php#contact" class="nav-link">Contact</a>
                <a href="apply.php" class="btn-get-started ms-lg-2 mt-2 mt-lg-0">
                    Get Started <i class="fa-solid fa-chevron-right" style="font-size:.65rem;"></i>
                </a>
            </div>
        </div>
    </nav>
</div>

<!-- ── Step Indicator ─────────────────────────────────────────── -->
<div class="step-indicator-wrapper bg-white shadow-sm">
    <div class="container-xl px-3 px-md-4">
        <div class="step-indicator" id="stepIndicator">
            <?php
            $steps = [
                ['num'=>1,'label'=>'Service','icon'=>'fa-cog'],
                ['num'=>2,'label'=>'Changes','icon'=>'fa-edit'],
                ['num'=>3,'label'=>'Personal','icon'=>'fa-user'],
                ['num'=>4,'label'=>'Parents','icon'=>'fa-users'],
                ['num'=>5,'label'=>'Address','icon'=>'fa-map-marker-alt'],
                ['num'=>6,'label'=>'Contact','icon'=>'fa-phone'],
                ['num'=>7,'label'=>'Documents','icon'=>'fa-file-upload'],
                ['num'=>8,'label'=>'Review','icon'=>'fa-check-circle'],
            ];
            foreach ($steps as $s): ?>
                <div class="step-item" data-step="<?= $s['num'] ?>">
                    <div class="step-circle">
                        <span class="step-num"><?= $s['num'] ?></span>
                        <i class="fa-solid fa-check step-check d-none"></i>
                    </div>
                    <div class="step-label"><?= $s['label'] ?></div>
                </div>
                <?php if ($s['num'] < 8): ?>
                    <div class="step-line" data-after="<?= $s['num'] ?>"></div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- ── Main Wizard ─────────────────────────────────────────────── -->
<div class="container-xl px-3 px-md-4 py-4 pb-5">
    <div class="wizard-card">

        <!-- Alert Box -->
        <div id="wizardAlert" class="d-none"></div>

        <form id="panForm" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf_token" id="csrfToken" value="<?= htmlspecialchars($csrfToken) ?>">

            <!-- ════════════════════════════════════════════════
                 STEP 1 — Service Selection
            ════════════════════════════════════════════════ -->
            <div class="form-step active" id="step1">
                <div class="step-header">
                    <h4><i class="fa-solid fa-cog me-2 text-primary-blue"></i>Select Service Type</h4>
                    <p class="text-muted mb-0">Choose the PAN card service you need</p>
                </div>
                <div class="step-body">
                    <div class="service-grid" id="serviceGrid">
                        <?php
                        $services = [
                            ['val'=>'Apply New PAN Card',   'icon'=>'fa-id-card',              'label'=>'Apply New PAN Card',   'desc'=>'First-time PAN application'],
                            ['val'=>'Below 18 Years Old',   'icon'=>'fa-child-reaching',       'label'=>'Below 18 Years Old',   'desc'=>'New Minor PAN Card'],
                            ['val'=>'Hindu Undivided Family','icon'=>'fa-people-group',         'label'=>'Hindu Undivided Family','desc'=>'New HUF PAN Card'],
                            ['val'=>'Partnership Firm',      'icon'=>'fa-handshake',            'label'=>'Partnership Firm',      'desc'=>'New Firm PAN Card'],
                            ['val'=>'Limited Liability Partnership Firm','icon'=>'fa-city',      'label'=>'Limited Liability Partnership Firm', 'desc'=>'New LLP PAN Card'],
                            ['val'=>'Trust',                 'icon'=>'fa-hands-holding-circle', 'label'=>'Trust',                 'desc'=>'New Trust PAN Card'],
                            ['val'=>'Co-Operative Society',  'icon'=>'fa-hand-holding-heart',   'label'=>'Co-Operative Society',  'desc'=>'New PAN Card'],
                            ['val'=>'Association',           'icon'=>'fa-users',                'label'=>'Association',           'desc'=>'New PAN Card'],
                            ['val'=>'PAN Card Correction',  'icon'=>'fa-pen-to-square',        'label'=>'PAN Card Correction',  'desc'=>'Update existing PAN details'],
                            ['val'=>'Duplicate PAN Card',   'icon'=>'fa-copy',                 'label'=>'Duplicate PAN Card',   'desc'=>'Reprint existing PAN'],
                            ['val'=>'Lost / Damaged PAN',   'icon'=>'fa-triangle-exclamation', 'label'=>'Lost / Damaged PAN',   'desc'=>'Replace lost card'],
                            ['val'=>'Minor to Major PAN',   'icon'=>'fa-child-reaching',       'label'=>'Minor to Major PAN',   'desc'=>'Update on turning 18'],
                            ['val'=>'PAN After Marriage',   'icon'=>'fa-heart',                'label'=>'PAN After Marriage',   'desc'=>'Update after marriage'],
                            ['val'=>'PAN 2.0 with QR',      'icon'=>'fa-qrcode',               'label'=>'PAN 2.0 with QR Code', 'desc'=>'Upgrade to PAN 2.0'],
                        ];
                        foreach ($services as $svc):
                            $active = ($form['service_type'] ?? '') === $svc['val'] ? 'selected' : '';
                        ?>
                        <div class="service-option <?= $active ?>" data-value="<?= htmlspecialchars($svc['val']) ?>">
                            <div class="svc-icon"><i class="fa-solid <?= $svc['icon'] ?>"></i></div>
                            <div class="svc-text">
                                <div class="svc-label"><?= htmlspecialchars($svc['label']) ?></div>
                                <div class="svc-desc"><?= htmlspecialchars($svc['desc']) ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" name="service_type" id="service_type" value="<?= htmlspecialchars($form['service_type'] ?? '') ?>">
                </div>
            </div>

            <!-- ════════════════════════════════════════════════
                 STEP 2 — Changes (Dynamic)
            ════════════════════════════════════════════════ -->
            <div class="form-step" id="step2">
                <div class="step-header">
                    <h4><i class="fa-solid fa-edit me-2 text-primary-blue"></i>Application Details</h4>
                    <p class="text-muted mb-0">Provide additional details based on your service</p>
                </div>
                <div class="step-body" id="step2Body">
                    <!-- Dynamically populated by JS -->
                    <div class="text-center text-muted py-4">
                        <i class="fa-solid fa-rotate fa-spin fa-2x mb-3 text-primary-blue"></i>
                        <p>Loading fields based on your service selection...</p>
                    </div>
                </div>
            </div>

            <!-- ════════════════════════════════════════════════
                 STEP 3 — Personal Details
            ════════════════════════════════════════════════ -->
            <div class="form-step" id="step3">
                <div class="step-header">
                    <h4><i class="fa-solid fa-user me-2 text-primary-blue"></i>Personal Details</h4>
                    <p class="text-muted mb-0">Enter your personal information exactly as on Aadhaar</p>
                </div>
                <div class="step-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label req">Full Name <span class="hint">(as per Aadhaar)</span></label>
                            <input type="text" class="form-control" name="full_name" id="full_name"
                                   placeholder="E.g. Ramesh Kumar Sharma"
                                   value="<?= htmlspecialchars($form['full_name'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label req">Date of Birth</label>
                            <input type="date" class="form-control" name="dob" id="dob"
                                   value="<?= htmlspecialchars($form['dob'] ?? '') ?>"
                                   max="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label req">Gender</label>
                            <select class="form-select" name="gender" id="gender" required>
                                <option value="">-- Select --</option>
                                <?php foreach (['Male','Female','Other'] as $g): ?>
                                    <option value="<?= $g ?>" <?= ($form['gender'] ?? '') === $g ? 'selected' : '' ?>><?= $g ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label req">Nationality</label>
                            <select class="form-select" name="nationality" id="nationality">
                                <option value="Indian" <?= ($form['nationality'] ?? 'Indian') === 'Indian' ? 'selected' : '' ?>>Indian</option>
                                <option value="Other" <?= ($form['nationality'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label req">Aadhaar Number</label>
                            <input type="text" class="form-control" name="aadhaar" id="aadhaar"
                                   placeholder="12-digit Aadhaar number" maxlength="12" inputmode="numeric"
                                   value="<?= htmlspecialchars($form['aadhaar'] ?? '') ?>" required>
                            <div class="form-text"><i class="fa-solid fa-lock me-1"></i>Your Aadhaar is encrypted and secure</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ════════════════════════════════════════════════
                 STEP 4 — Parents Details
            ════════════════════════════════════════════════ -->
            <div class="form-step" id="step4">
                <div class="step-header">
                    <h4><i class="fa-solid fa-users me-2 text-primary-blue"></i>Parents / Family Details</h4>
                    <p class="text-muted mb-0">As required for PAN records</p>
                </div>
                <div class="step-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Father's Full Name</label>
                            <input type="text" class="form-control" name="father_name" id="father_name"
                                   placeholder="Father's name as per records"
                                   value="<?= htmlspecialchars($form['father_name'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Mother's Full Name</label>
                            <input type="text" class="form-control" name="mother_name" id="mother_name"
                                   placeholder="Mother's name as per records"
                                   value="<?= htmlspecialchars($form['mother_name'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Spouse Name <span class="text-muted">(if applicable)</span></label>
                            <input type="text" class="form-control" name="spouse_name" id="spouse_name"
                                   placeholder="Spouse's full name"
                                   value="<?= htmlspecialchars($form['spouse_name'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Guardian Address <span class="text-muted">(if minor)</span></label>
                            <textarea class="form-control" name="guardian_address" id="guardian_address"
                                      rows="2" placeholder="Guardian's address"><?= htmlspecialchars($form['guardian_address'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <div class="info-box mt-3">
                        <i class="fa-solid fa-circle-info me-2"></i>
                        Father's name is mandatory. Other fields may be required based on your application type.
                    </div>
                </div>
            </div>

            <!-- ════════════════════════════════════════════════
                 STEP 5 — Address Details
            ════════════════════════════════════════════════ -->
            <div class="form-step" id="step5">
                <div class="step-header">
                    <h4><i class="fa-solid fa-map-marker-alt me-2 text-primary-blue"></i>Address Details</h4>
                    <p class="text-muted mb-0">Physical PAN card will be delivered to this address</p>
                </div>
                <div class="step-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label req">Address Line 1</label>
                            <input type="text" class="form-control" name="address_line1" id="address_line1"
                                   placeholder="House/Flat No., Building, Street"
                                   value="<?= htmlspecialchars($form['address_line1'] ?? '') ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address Line 2 <span class="text-muted">(optional)</span></label>
                            <input type="text" class="form-control" name="address_line2" id="address_line2"
                                   placeholder="Area, Locality, Sector"
                                   value="<?= htmlspecialchars($form['address_line2'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label req">City / Town</label>
                            <input type="text" class="form-control" name="city" id="city"
                                   placeholder="City"
                                   value="<?= htmlspecialchars($form['city'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label req">State / UT</label>
                            <select class="form-select" name="state" id="state" required>
                                <option value="">-- Select State --</option>
                                <?php foreach ($states as $st): ?>
                                    <option value="<?= htmlspecialchars($st) ?>"
                                        <?= ($form['state'] ?? '') === $st ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($st) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label req">PIN Code</label>
                            <input type="text" class="form-control" name="pincode" id="pincode"
                                   placeholder="6 digits" maxlength="6" inputmode="numeric"
                                   value="<?= htmlspecialchars($form['pincode'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Country</label>
                            <input type="text" class="form-control" name="country" id="country"
                                   value="<?= htmlspecialchars($form['country'] ?? 'India') ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- ════════════════════════════════════════════════
                 STEP 6 — Contact Details
            ════════════════════════════════════════════════ -->
            <div class="form-step" id="step6">
                <div class="step-header">
                    <h4><i class="fa-solid fa-phone me-2 text-primary-blue"></i>Contact Details</h4>
                    <p class="text-muted mb-0">Updates and OTP will be sent to these contacts</p>
                </div>
                <div class="step-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label req">Mobile Number</label>
                            <div class="input-group">
                                <span class="input-group-text country-code"><img src="https://flagcdn.com/16x12/in.png" alt="IN"> +91</span>
                                <input type="tel" class="form-control" name="mobile" id="mobile"
                                       placeholder="10-digit mobile" maxlength="10" inputmode="numeric"
                                       value="<?= htmlspecialchars($form['mobile'] ?? '') ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Alternate Mobile <span class="text-muted">(optional)</span></label>
                            <div class="input-group">
                                <span class="input-group-text country-code"><img src="https://flagcdn.com/16x12/in.png" alt="IN"> +91</span>
                                <input type="tel" class="form-control" name="alt_mobile" id="alt_mobile"
                                       placeholder="10-digit mobile" maxlength="10" inputmode="numeric"
                                       value="<?= htmlspecialchars($form['alt_mobile'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label req">Email Address</label>
                            <input type="email" class="form-control" name="email" id="email"
                                   placeholder="example@email.com"
                                   value="<?= htmlspecialchars($form['email'] ?? '') ?>" required>
                            <div class="form-text">e-PAN will be sent to this email address</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">WhatsApp Number <span class="text-muted">(optional)</span></label>
                            <div class="input-group">
                                <span class="input-group-text country-code"><i class="fa-brands fa-whatsapp text-success"></i> +91</span>
                                <input type="tel" class="form-control" name="whatsapp_no" id="whatsapp_no"
                                       placeholder="10-digit number" maxlength="10" inputmode="numeric"
                                       value="<?= htmlspecialchars($form['whatsapp_no'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ════════════════════════════════════════════════
                 STEP 7 — Document Upload
            ════════════════════════════════════════════════ -->
            <div class="form-step" id="step7">
                <div class="step-header">
                    <h4><i class="fa-solid fa-file-upload me-2 text-primary-blue"></i>Document Upload</h4>
                    <p class="text-muted mb-0">Upload documents as per the categories below. Each file max 2MB.</p>
                </div>

                <!-- Document Requirements Info Panel Removed as requested -->

                <div class="step-body">
                    
                    <!-- SECTION 1: Document Type Selection -->
                    <h5 class="mb-3 text-primary border-bottom pb-2">Section 1: Select Document Types</h5>
                    <div class="row g-4 mb-5">
                        <div class="col-md-4" id="sel_id_proof" style="display:none;">
                            <label class="form-label">Identity Proof <span class="text-danger">*</span></label>
                            <select class="form-select" name="id_proof_type" id="id_proof_type" required>
                                <option value="">Select Document</option>
                                <option value="Aadhaar Card" <?= ($form['id_proof_type']??'')=='Aadhaar Card' ? 'selected':'' ?>>Aadhaar Card</option>
                                <option value="Passport" <?= ($form['id_proof_type']??'')=='Passport' ? 'selected':'' ?>>Passport</option>
                                <option value="Voter ID Card" <?= ($form['id_proof_type']??'')=='Voter ID Card' ? 'selected':'' ?>>Voter ID Card</option>
                                <option value="Driving Licence" <?= ($form['id_proof_type']??'')=='Driving Licence' ? 'selected':'' ?>>Driving Licence</option>
                                <option value="Ration Card" <?= ($form['id_proof_type']??'')=='Ration Card' ? 'selected':'' ?>>Ration Card</option>
                                <option value="Bank Certificate" <?= ($form['id_proof_type']??'')=='Bank Certificate' ? 'selected':'' ?>>Bank Certificate</option>
                            </select>
                        </div>
                        <div class="col-md-4" id="sel_address_proof" style="display:none;">
                            <label class="form-label">Address Proof <span class="text-danger">*</span></label>
                            <select class="form-select" name="address_proof_type" id="address_proof_type" required>
                                <option value="">Select Document</option>
                                <option value="Aadhaar Card" <?= ($form['address_proof_type']??'')=='Aadhaar Card' ? 'selected':'' ?>>Aadhaar Card</option>
                                <option value="Passport" <?= ($form['address_proof_type']??'')=='Passport' ? 'selected':'' ?>>Passport</option>
                                <option value="Voter ID Card" <?= ($form['address_proof_type']??'')=='Voter ID Card' ? 'selected':'' ?>>Voter ID Card</option>
                                <option value="Driving Licence" <?= ($form['address_proof_type']??'')=='Driving Licence' ? 'selected':'' ?>>Driving Licence</option>
                                <option value="Bank Statement" <?= ($form['address_proof_type']??'')=='Bank Statement' ? 'selected':'' ?>>Bank Statement</option>
                                <option value="Utility Bill" <?= ($form['address_proof_type']??'')=='Utility Bill' ? 'selected':'' ?>>Utility Bill</option>
                                <option value="Post Office Passbook" <?= ($form['address_proof_type']??'')=='Post Office Passbook' ? 'selected':'' ?>>Post Office Passbook</option>
                            </select>
                        </div>
                        <div class="col-md-4" id="sel_dob_proof" style="display:none;">
                            <label class="form-label">DOB Proof <span class="text-danger">*</span></label>
                            <select class="form-select" name="dob_proof_type" id="dob_proof_type" required>
                                <option value="">Select Document</option>
                                <option value="Aadhaar Card" <?= ($form['dob_proof_type']??'')=='Aadhaar Card' ? 'selected':'' ?>>Aadhaar Card</option>
                                <option value="Birth Certificate" <?= ($form['dob_proof_type']??'')=='Birth Certificate' ? 'selected':'' ?>>Birth Certificate</option>
                                <option value="10th Class Marksheet" <?= ($form['dob_proof_type']??'')=='10th Class Marksheet' ? 'selected':'' ?>>10th Class Marksheet</option>
                                <option value="Passport" <?= ($form['dob_proof_type']??'')=='Passport' ? 'selected':'' ?>>Passport</option>
                                <option value="Driving Licence" <?= ($form['dob_proof_type']??'')=='Driving Licence' ? 'selected':'' ?>>Driving Licence</option>
                                <option value="Marriage Certificate" <?= ($form['dob_proof_type']??'')=='Marriage Certificate' ? 'selected':'' ?>>Marriage Certificate</option>
                            </select>
                        </div>
                    </div>

                    <!-- SECTION 2: File Upload Area -->
                    <h5 class="mb-3 text-primary border-bottom pb-2">Section 2: Upload Documents</h5>
                    <div class="row g-4 mb-4" id="section2_uploads">
                        
                        <!-- ID Proof Upload -->
                        <div class="col-md-6 doc-card" id="doc_id_proof" style="display:none;">
                            <div class="upload-card required-doc">
                                <div class="upload-header">
                                    <i class="fa-solid fa-passport"></i>
                                    <div>
                                        <div class="upload-title">Identity Proof: <span id="lbl_id_proof" class="fw-bold text-primary"></span></div>
                                        <div class="upload-hint">JPG, PNG, PDF (Max 2MB)</div>
                                    </div>
                                </div>
                                <div class="upload-preview-area" id="previewIdProof">
                                    <?php if (!empty($form['id_proof'])): ?>
                                        <i class="fa-solid fa-check-circle text-success fa-2x"></i>
                                        <span>File uploaded: <?= htmlspecialchars($form['id_proof']) ?></span>
                                    <?php else: ?>
                                        <i class="fa-solid fa-cloud-upload-alt"></i>
                                        <span>Drag file here or Click to Upload</span>
                                    <?php endif; ?>
                                </div>
                                <input type="file" class="upload-input" name="id_proof" id="idProofInput"
                                       accept=".jpg,.jpeg,.png,.pdf" data-preview="previewIdProof">
                            </div>
                        </div>

                        <!-- Address Proof Upload -->
                        <div class="col-md-6 doc-card" id="doc_address_proof" style="display:none;">
                            <div class="upload-card required-doc">
                                <div class="upload-header">
                                    <i class="fa-solid fa-home"></i>
                                    <div>
                                        <div class="upload-title">Address Proof: <span id="lbl_address_proof" class="fw-bold text-primary"></span></div>
                                        <div class="upload-hint">JPG, PNG, PDF (Max 2MB)</div>
                                    </div>
                                </div>
                                <div class="upload-preview-area" id="previewAddressProof">
                                    <?php if (!empty($form['address_proof'])): ?>
                                        <i class="fa-solid fa-check-circle text-success fa-2x"></i>
                                        <span>File uploaded: <?= htmlspecialchars($form['address_proof']) ?></span>
                                    <?php else: ?>
                                        <i class="fa-solid fa-cloud-upload-alt"></i>
                                        <span>Drag file here or Click to Upload</span>
                                    <?php endif; ?>
                                </div>
                                <input type="file" class="upload-input" name="address_proof" id="addressProofInput"
                                       accept=".jpg,.jpeg,.png,.pdf" data-preview="previewAddressProof">
                            </div>
                        </div>

                        <!-- DOB Proof Upload -->
                        <div class="col-md-6 doc-card" id="doc_dob" style="display:none;">
                            <div class="upload-card required-doc">
                                <div class="upload-header">
                                    <i class="fa-solid fa-baby"></i>
                                    <div>
                                        <div class="upload-title">DOB Proof: <span id="lbl_dob_proof" class="fw-bold text-primary"></span></div>
                                        <div class="upload-hint">JPG, PNG, PDF (Max 2MB)</div>
                                    </div>
                                </div>
                                <div class="upload-preview-area" id="previewBirth">
                                    <?php if (!empty($form['birth_certificate'])): ?>
                                        <i class="fa-solid fa-check-circle text-success fa-2x"></i>
                                        <span>File uploaded: <?= htmlspecialchars($form['birth_certificate']) ?></span>
                                    <?php else: ?>
                                        <i class="fa-solid fa-cloud-upload-alt"></i>
                                        <span>Drag file here or Click to Upload</span>
                                    <?php endif; ?>
                                </div>
                                <input type="file" class="upload-input" name="birth_certificate" id="birthInput"
                                       accept=".jpg,.jpeg,.png,.pdf" data-preview="previewBirth">
                            </div>
                        </div>

                        <!-- Photo Upload (Always present) -->
                        <div class="col-md-6 doc-card" id="doc_photo">
                            <div class="upload-card required-doc">
                                <div class="upload-header">
                                    <i class="fa-solid fa-user-circle"></i>
                                    <div>
                                        <div class="upload-title">Applicant Photo <span class="badge bg-danger ms-1">Required</span></div>
                                        <div class="upload-hint">JPG/PNG (Max 2MB)</div>
                                    </div>
                                </div>
                                <div class="upload-preview-area" id="previewPhoto">
                                    <?php if (!empty($form['photo'])): ?>
                                        <img src="../storage/uploads/<?= htmlspecialchars($form['photo']) ?>" class="preview-img">
                                    <?php else: ?>
                                        <i class="fa-solid fa-cloud-upload-alt"></i>
                                        <span>Drag file here or Click to Upload</span>
                                    <?php endif; ?>
                                </div>
                                <input type="file" class="upload-input" name="photo" id="photoInput"
                                       accept=".jpg,.jpeg,.png" data-preview="previewPhoto">
                            </div>
                        </div>

                        <!-- Signature Upload (Always present) -->
                        <div class="col-md-6 doc-card" id="doc_signature">
                            <div class="upload-card required-doc">
                                <div class="upload-header">
                                    <i class="fa-solid fa-signature"></i>
                                    <div>
                                        <div class="upload-title">Signature <span class="badge bg-danger ms-1">Required</span></div>
                                        <div class="upload-hint">JPG/PNG (Max 2MB)</div>
                                    </div>
                                </div>
                                <div class="upload-preview-area" id="previewSig">
                                    <?php if (!empty($form['signature_file'])): ?>
                                        <img src="../storage/uploads/<?= htmlspecialchars($form['signature_file']) ?>" class="preview-img">
                                    <?php else: ?>
                                        <i class="fa-solid fa-cloud-upload-alt"></i>
                                        <span>Drag file here or Click to Upload</span>
                                    <?php endif; ?>
                                </div>
                                <input type="file" class="upload-input" name="signature_file" id="sigInput"
                                       accept=".jpg,.jpeg,.png" data-preview="previewSig">
                            </div>
                        </div>

                        <!-- Aadhaar Copy Upload (Backup/Alternative) -->
                        <div class="col-md-6 doc-card" id="doc_aadhaar" style="display:none;">
                            <div class="upload-card required-doc">
                                <div class="upload-header">
                                    <i class="fa-solid fa-id-card"></i>
                                    <div>
                                        <div class="upload-title">Aadhaar Copy <span class="badge bg-danger ms-1">Required</span></div>
                                        <div class="upload-hint">JPG, PNG, PDF (Max 2MB)</div>
                                    </div>
                                </div>
                                <div class="upload-preview-area" id="previewAadhaar">
                                    <?php if (!empty($form['aadhaar_file'])): ?>
                                        <i class="fa-solid fa-check-circle text-success fa-2x"></i>
                                        <span>File uploaded</span>
                                    <?php else: ?>
                                        <i class="fa-solid fa-cloud-upload-alt"></i>
                                        <span>Drag file here or Click to Upload</span>
                                    <?php endif; ?>
                                </div>
                                <input type="file" class="upload-input" name="aadhaar_file" id="aadhaarInput"
                                       accept=".jpg,.jpeg,.png,.pdf" data-preview="previewAadhaar">
                            </div>
                        </div>

                        <!-- Existing PAN Copy -->
                        <div class="col-md-6 doc-card" id="doc_pan_copy" style="display:none;">
                            <div class="upload-card">
                                <div class="upload-header">
                                    <i class="fa-solid fa-credit-card"></i>
                                    <div>
                                        <div class="upload-title">Existing PAN Copy <span class="badge bg-secondary ms-1">If Applicable</span></div>
                                        <div class="upload-hint">JPG, PNG, PDF (Max 2MB)</div>
                                    </div>
                                </div>
                                <div class="upload-preview-area" id="previewPanCopy">
                                    <?php if (!empty($form['pan_copy_file'])): ?>
                                        <i class="fa-solid fa-check-circle text-success fa-2x"></i>
                                        <span>File uploaded</span>
                                    <?php else: ?>
                                        <i class="fa-solid fa-cloud-upload-alt"></i>
                                        <span>Drag file here or Click to Upload</span>
                                    <?php endif; ?>
                                </div>
                                <input type="file" class="upload-input" name="pan_copy_file" id="panCopyInput"
                                       accept=".jpg,.jpeg,.png,.pdf" data-preview="previewPanCopy">
                            </div>
                        </div>

                        <!-- Supporting Document (Correction) -->
                        <div class="col-md-6 doc-card" id="doc_supporting" style="display:none;">
                            <div class="upload-card required-doc">
                                <div class="upload-header">
                                    <i class="fa-solid fa-file-invoice"></i>
                                    <div>
                                        <div class="upload-title">Supporting Document <span class="badge bg-danger ms-1">Required</span></div>
                                        <div class="upload-hint">Proof for Correction (JPG/PNG/PDF)</div>
                                    </div>
                                </div>
                                <div class="upload-preview-area" id="previewSupp">
                                    <?php if (!empty($form['supporting_doc'])): ?>
                                        <i class="fa-solid fa-check-circle text-success fa-2x"></i>
                                        <span>File uploaded</span>
                                    <?php else: ?>
                                        <i class="fa-solid fa-cloud-upload-alt"></i>
                                        <span>Drag file here or Click to Upload</span>
                                    <?php endif; ?>
                                </div>
                                <input type="file" class="upload-input" name="supporting_doc" id="suppInput"
                                       accept=".jpg,.jpeg,.png,.pdf" data-preview="previewSupp">
                            </div>
                        </div>

                        <!-- Guardian Aadhaar -->
                        <div class="col-md-6 doc-card" id="doc_guardian_aadhaar" style="display:none;">
                            <div class="upload-card required-doc">
                                <div class="upload-header">
                                    <i class="fa-solid fa-id-card-clip"></i>
                                    <div>
                                        <div class="upload-title">Guardian Aadhaar <span class="badge bg-danger ms-1">Required</span></div>
                                        <div class="upload-hint">JPG, PNG, PDF (Max 2MB)</div>
                                    </div>
                                </div>
                                <div class="upload-preview-area" id="previewGuardianAadhaar">
                                    <?php if (!empty($form['guardian_aadhaar'])): ?>
                                        <i class="fa-solid fa-check-circle text-success fa-2x"></i>
                                        <span>File uploaded</span>
                                    <?php else: ?>
                                        <i class="fa-solid fa-cloud-upload-alt"></i>
                                        <span>Drag file here or Click to Upload</span>
                                    <?php endif; ?>
                                </div>
                                <input type="file" class="upload-input" name="guardian_aadhaar" id="guardianAadhaarInput"
                                       accept=".jpg,.jpeg,.png,.pdf" data-preview="previewGuardianAadhaar">
                            </div>
                        </div>

                        <!-- Proof of Loss / FIR -->
                        <div class="col-md-6 doc-card" id="doc_proof_of_loss" style="display:none;">
                            <div class="upload-card">
                                <div class="upload-header">
                                    <i class="fa-solid fa-file-shield"></i>
                                    <div>
                                        <div class="upload-title">Proof of Loss / FIR <span class="badge bg-secondary ms-1">Optional</span></div>
                                        <div class="upload-hint">JPG, PNG, PDF (Max 2MB)</div>
                                    </div>
                                </div>
                                <div class="upload-preview-area" id="previewProofOfLoss">
                                    <?php if (!empty($form['proof_of_loss'])): ?>
                                        <i class="fa-solid fa-check-circle text-success fa-2x"></i>
                                        <span>File uploaded</span>
                                    <?php else: ?>
                                        <i class="fa-solid fa-cloud-upload-alt"></i>
                                        <span>Drag file here or Click to Upload</span>
                                    <?php endif; ?>
                                </div>
                                <input type="file" class="upload-input" name="proof_of_loss" id="proofOfLossInput"
                                       accept=".jpg,.jpeg,.png,.pdf" data-preview="previewProofOfLoss">
                            </div>
                        </div>

                        <!-- Marriage Certificate -->
                        <div class="col-md-6 doc-card" id="doc_marriage_certificate" style="display:none;">
                            <div class="upload-card required-doc">
                                <div class="upload-header">
                                    <i class="fa-solid fa-ring"></i>
                                    <div>
                                        <div class="upload-title">Marriage Certificate <span class="badge bg-danger ms-1">Required</span></div>
                                        <div class="upload-hint">JPG, PNG, PDF (Max 2MB)</div>
                                    </div>
                                </div>
                                <div class="upload-preview-area" id="previewMarriageCert">
                                    <?php if (!empty($form['marriage_certificate'])): ?>
                                        <i class="fa-solid fa-check-circle text-success fa-2x"></i>
                                        <span>File uploaded</span>
                                    <?php else: ?>
                                        <i class="fa-solid fa-cloud-upload-alt"></i>
                                        <span>Drag file here or Click to Upload</span>
                                    <?php endif; ?>
                                </div>
                                <input type="file" class="upload-input" name="marriage_certificate" id="marriageCertInput"
                                       accept=".jpg,.jpeg,.png,.pdf" data-preview="previewMarriageCert">
                            </div>
                        </div>

                    </div>
                    <!-- END Section 2 -->

                    <div class="info-box mt-4">
                        <i class="fa-solid fa-shield-halved me-2"></i>
                        All documents are encrypted with 256-bit SSL. Files are securely stored and used only for verification.
                    </div>
                </div>
            </div>

            <!-- ════════════════════════════════════════════════
                 STEP 8 — Review & Submit
            ════════════════════════════════════════════════ -->
            <div class="form-step" id="step8">
                <div class="step-header">
                    <h4><i class="fa-solid fa-check-circle me-2 text-primary-blue"></i>Review & Submit</h4>
                    <p class="text-muted mb-0">Please review all details carefully before submitting</p>
                </div>
                <div class="step-body">
                    <div id="reviewContent">
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status"></div>
                            <p class="mt-2 text-muted">Loading your details...</p>
                        </div>
                    </div>

                    <div class="review-declaration mt-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="declarationCheck">
                            <label class="form-check-label" for="declarationCheck">
                                I hereby declare that the information furnished above is true, correct and complete. I understand that any misrepresentation of facts may lead to rejection of the application.
                            </label>
                        </div>
                    </div>
                </div>
            </div>

        </form><!-- end #panForm -->

        <!-- ── Navigation Buttons ──────────────────────────────── -->
        <div class="wizard-footer">
            <button type="button" class="btn btn-outline-secondary btn-nav" id="prevBtn" disabled>
                <i class="fa-solid fa-arrow-left me-2"></i>Previous
            </button>
            <div class="step-counter" id="stepCounter">Step 1 of 8</div>
            <button type="button" class="btn btn-primary btn-nav" id="nextBtn">
                Next Step <i class="fa-solid fa-arrow-right ms-2"></i>
            </button>
            <button type="button" class="btn btn-success btn-nav d-none" id="submitBtn">
                <i class="fa-solid fa-paper-plane me-2"></i>Submit Application
            </button>
        </div>
    </div><!-- end .wizard-card -->
</div>

<!-- ── Success Modal ──────────────────────────────────────────── -->
<div class="modal fade" id="successModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content success-modal-content">
            <div class="modal-header border-0 pb-0">
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" onclick="window.location.href='index.php'"></button>
            </div>
            <div class="modal-body text-center p-5 pt-2">
                <div class="success-icon mb-4">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <h3 class="fw-bold text-success mb-2">Application Submitted!</h3>
                <p class="text-muted mb-3">Your PAN card application has been successfully submitted.</p>
                <div class="ack-box">
                    <div class="ack-label">Acknowledgment Number</div>
                    <div class="ack-number" id="modalAckNo">—</div>
                </div>
                <p class="text-muted small mt-3">Save this number to track your application status.</p>
                <div class="d-flex flex-wrap gap-2 justify-content-center mt-4">
                    <a href="#" id="downloadReceiptBtn" target="_blank" class="btn btn-success px-4"><i class="fa-solid fa-file-pdf me-2"></i>Download Form 49A</a>
                    <a href="track.php" class="btn btn-primary px-4"><i class="fa-solid fa-magnifying-glass me-2"></i>Track</a>
                    <a href="index.php" class="btn btn-outline-secondary px-4">Home</a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ══ RAZORPAY PAYMENT MODAL ══ -->
<div class="modal fade" id="rzpPayModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
        <div class="modal-content" style="border-radius:18px;overflow:hidden;border:none;">
            <!-- Header -->
            <div style="background:linear-gradient(135deg,#1a56db,#1e40af);padding:24px 28px 20px;">
                <div style="display:flex;align-items:center;gap:12px;">
                    <div style="width:44px;height:44px;background:rgba(255,255,255,.15);border-radius:12px;display:flex;align-items:center;justify-content:center;">
                        <i class="fa-solid fa-shield-halved" style="color:#fff;font-size:1.2rem;"></i>
                    </div>
                    <div>
                        <div style="font-weight:800;color:#fff;font-size:1.05rem;">Secure Payment</div>
                        <div style="font-size:.75rem;color:rgba(255,255,255,.7);">Powered by Razorpay</div>
                    </div>
                </div>
            </div>
            <!-- Body -->
            <div class="modal-body p-0">
                <!-- Fee Summary -->
                <div style="padding:20px 28px;background:#f8fafc;border-bottom:1px solid #e2e8f0;">
                    <div style="display:flex;justify-content:space-between;font-size:.82rem;color:#64748b;margin-bottom:8px;">
                        <span>Application Fee</span><span id="modalAppFee">₹93.00</span>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:.82rem;color:#64748b;margin-bottom:8px;">
                        <span>Processing Fee</span><span id="modalProcFee">₹9.00</span>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:.82rem;color:#64748b;margin-bottom:12px;">
                        <span>GST (18%)</span><span id="modalGstFee">₹5.00</span>
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:center;background:#eff6ff;border-radius:10px;padding:12px 14px;">
                        <span style="font-weight:700;color:#1e40af;font-size:.9rem;">Total Payable</span>
                        <span id="modalTotalFee" style="font-weight:800;color:#1a56db;font-size:1.3rem;">₹<?= $rzpFee ?>.00</span>
                    </div>
                </div>
                <!-- Info + Button -->
                <div style="padding:20px 28px;">
                    <div id="rzpPayStatus" style="display:none;" class="alert alert-danger py-2 small mb-3"></div>
                    <div style="font-size:.76rem;color:#64748b;margin-bottom:16px;line-height:1.6;">
                        <i class="fa-solid fa-circle-info me-1 text-primary"></i>
                        After payment, your application will be submitted for review by our team. You'll receive an acknowledgment number.
                    </div>
                    <button id="rzpPayBtn" type="button"
                        style="width:100%;background:linear-gradient(135deg,#1a56db,#1e40af);color:#fff;border:none;padding:14px;border-radius:12px;font-size:1rem;font-weight:800;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:10px;transition:opacity .2s;">
                        <i class="fa-solid fa-lock"></i>
                        Pay ₹<?= $rzpFee ?>.00 Securely
                    </button>
                    <div style="text-align:center;font-size:.7rem;color:#94a3b8;margin-top:10px;">
                        <i class="fa-solid fa-shield-halved me-1"></i>256-bit SSL · PCI DSS · RBI Compliant
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Pass config to JS -->
<div id="rzpConfig"
     data-key="<?= htmlspecialchars($rzpKeyId) ?>"
     data-fee="<?= $rzpFee ?>"
     data-csrf="<?= htmlspecialchars($csrfToken) ?>"
     style="display:none;"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script src="assets/js/wizard.js?v=<?= time() ?>"></script>
</body>
</html>
