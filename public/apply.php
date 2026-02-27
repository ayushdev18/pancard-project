<?php
// public/apply.php — 8-Step PAN Card Application Wizard
if (session_status() === PHP_SESSION_NONE) session_start();

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

// Pre-fill from session if user navigated back
$form = $_SESSION['pan_form'] ?? [];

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
    <title>Apply for PAN Card | PAN Card Services</title>
    <meta name="description" content="Apply online for PAN Card — New, Correction, Duplicate, and more. Fast secure government-style 8-step application.">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/wizard.css">
</head>
<body class="apply-page">

<!-- ── Navbar ──────────────────────────────────────────────────── -->
<nav class="navbar navbar-expand-lg gov-navbar sticky-top">
    <div class="container-fluid px-4">
        <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
            <div class="brand-icon"><i class="fa-solid fa-id-card"></i></div>
            <div>
                <div class="brand-name">PAN Card Services</div>
                <div class="brand-tagline">QUICK • SECURE • RELIABLE</div>
            </div>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMain">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-1">
                <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link active" href="apply.php">Apply Now</a></li>
                <li class="nav-item"><a class="nav-link" href="track.php">Track Application</a></li>
                <li class="nav-item"><a class="nav-link" href="#">Contact</a></li>
                <li class="nav-item ms-2">
                    <a class="btn btn-outline-primary btn-sm px-3" href="login.php">Login</a>
                </li>
            </ul>
        </div>
    </div>
    <div class="helpline-bar d-none d-lg-flex align-items-center px-4">
        <i class="fa-solid fa-phone-volume me-1"></i> 7400408812
    </div>
</nav>

<!-- ── Helpline Strip ─────────────────────────────────────────── -->
<div class="helpline-strip d-lg-none text-center py-1">
    <i class="fa-solid fa-phone-volume me-1"></i> Helpline: 7400408812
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
                            ['val'=>'Apply New PAN Card',   'icon'=>'fa-file-alt',      'label'=>'Apply New PAN Card',    'desc'=>'First-time application'],
                            ['val'=>'PAN Card Correction',  'icon'=>'fa-pen-to-square', 'label'=>'PAN Card Correction',   'desc'=>'Update existing details'],
                            ['val'=>'Duplicate PAN Card',   'icon'=>'fa-copy',          'label'=>'Duplicate PAN Card',    'desc'=>'Reprint existing PAN'],
                            ['val'=>'Lost / Damaged PAN',   'icon'=>'fa-triangle-exclamation', 'label'=>'Lost / Damaged PAN', 'desc'=>'Replace lost card'],
                            ['val'=>'Minor to Major PAN',   'icon'=>'fa-child-reaching','label'=>'Minor to Major PAN',    'desc'=>'Update on turning 18'],
                            ['val'=>'PAN After Marriage',   'icon'=>'fa-heart',         'label'=>'PAN After Marriage',    'desc'=>'Update after marriage'],
                            ['val'=>'PAN 2.0 with QR',      'icon'=>'fa-qrcode',        'label'=>'PAN 2.0 with QR Code',  'desc'=>'Upgrade to PAN 2.0'],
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
                    <p class="text-muted mb-0">Upload clear scanned copies. Max 2MB per file.</p>
                </div>
                <div class="step-body">
                    <div class="row g-4">
                        <!-- Applicant Photo -->
                        <div class="col-md-6 doc-card" id="doc_photo">
                            <div class="upload-card required-doc">
                                <div class="upload-header">
                                    <i class="fa-solid fa-user-circle"></i>
                                    <div>
                                        <div class="upload-title">Applicant Photo <span class="badge bg-danger ms-1">Required</span></div>
                                        <div class="upload-hint">JPG or PNG, Max 2MB</div>
                                    </div>
                                </div>
                                <div class="upload-preview-area" id="previewPhoto">
                                    <?php if (!empty($form['photo'])): ?>
                                        <img src="../storage/uploads/<?= htmlspecialchars($form['photo']) ?>" class="preview-img">
                                    <?php else: ?>
                                        <i class="fa-solid fa-cloud-upload-alt"></i>
                                        <span>Click or drag to upload</span>
                                    <?php endif; ?>
                                </div>
                                <input type="file" class="upload-input" name="photo" id="photoInput"
                                       accept=".jpg,.jpeg,.png" data-preview="previewPhoto">
                            </div>
                        </div>

                        <!-- Aadhaar Copy -->
                        <div class="col-md-6 doc-card" id="doc_aadhaar">
                            <div class="upload-card required-doc">
                                <div class="upload-header">
                                    <i class="fa-solid fa-id-card"></i>
                                    <div>
                                        <div class="upload-title">Aadhaar Copy <span class="badge bg-danger ms-1">Required</span></div>
                                        <div class="upload-hint">JPG, PNG or PDF, Max 2MB</div>
                                    </div>
                                </div>
                                <div class="upload-preview-area" id="previewAadhaar">
                                    <?php if (!empty($form['aadhaar_file'])): ?>
                                        <i class="fa-solid fa-check-circle text-success fa-2x"></i>
                                        <span>File uploaded</span>
                                    <?php else: ?>
                                        <i class="fa-solid fa-cloud-upload-alt"></i>
                                        <span>Click or drag to upload</span>
                                    <?php endif; ?>
                                </div>
                                <input type="file" class="upload-input" name="aadhaar_file" id="aadhaarInput"
                                       accept=".jpg,.jpeg,.png,.pdf" data-preview="previewAadhaar">
                            </div>
                        </div>

                        <!-- Signature -->
                        <div class="col-md-6 doc-card" id="doc_signature">
                            <div class="upload-card">
                                <div class="upload-header">
                                    <i class="fa-solid fa-signature"></i>
                                    <div>
                                        <div class="upload-title">Signature <span class="badge bg-secondary ms-1">Required</span></div>
                                        <div class="upload-hint">JPG or PNG, Max 2MB</div>
                                    </div>
                                </div>
                                <div class="upload-preview-area" id="previewSig">
                                    <?php if (!empty($form['signature_file'])): ?>
                                        <img src="../storage/uploads/<?= htmlspecialchars($form['signature_file']) ?>" class="preview-img">
                                    <?php else: ?>
                                        <i class="fa-solid fa-cloud-upload-alt"></i>
                                        <span>Click or drag to upload</span>
                                    <?php endif; ?>
                                </div>
                                <input type="file" class="upload-input" name="signature_file" id="sigInput"
                                       accept=".jpg,.jpeg,.png" data-preview="previewSig">
                            </div>
                        </div>

                        <!-- Existing PAN Copy -->
                        <div class="col-md-6 doc-card" id="doc_pan_copy">
                            <div class="upload-card">
                                <div class="upload-header">
                                    <i class="fa-solid fa-credit-card"></i>
                                    <div>
                                        <div class="upload-title">Existing PAN Copy <span class="badge bg-secondary ms-1">If Applicable</span></div>
                                        <div class="upload-hint">JPG, PNG or PDF, Max 2MB</div>
                                    </div>
                                </div>
                                <div class="upload-preview-area" id="previewPanCopy">
                                    <?php if (!empty($form['pan_copy_file'])): ?>
                                        <i class="fa-solid fa-check-circle text-success fa-2x"></i>
                                        <span>File uploaded</span>
                                    <?php else: ?>
                                        <i class="fa-solid fa-cloud-upload-alt"></i>
                                        <span>Click or drag to upload</span>
                                    <?php endif; ?>
                                </div>
                                <input type="file" class="upload-input" name="pan_copy_file" id="panCopyInput"
                                       accept=".jpg,.jpeg,.png,.pdf" data-preview="previewPanCopy">
                            </div>
                        </div>

                        <!-- Supporting Document -->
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
                                        <span>Click or drag to upload</span>
                                    <?php endif; ?>
                                </div>
                                <input type="file" class="upload-input" name="supporting_doc" id="suppInput"
                                       accept=".jpg,.jpeg,.png,.pdf" data-preview="previewSupp">
                            </div>
                        </div>

                        <!-- Birth Certificate -->
                        <div class="col-md-6 doc-card" id="doc_birth" style="display:none;">
                            <div class="upload-card required-doc">
                                <div class="upload-header">
                                    <i class="fa-solid fa-baby"></i>
                                    <div>
                                        <div class="upload-title">Birth Certificate <span class="badge bg-danger ms-1">Required</span></div>
                                        <div class="upload-hint">Proof of Age (JPG/PNG/PDF)</div>
                                    </div>
                                </div>
                                <div class="upload-preview-area" id="previewBirth">
                                    <?php if (!empty($form['birth_certificate'])): ?>
                                        <i class="fa-solid fa-check-circle text-success fa-2x"></i>
                                        <span>File uploaded</span>
                                    <?php else: ?>
                                        <i class="fa-solid fa-cloud-upload-alt"></i>
                                        <span>Click or drag to upload</span>
                                    <?php endif; ?>
                                </div>
                                <input type="file" class="upload-input" name="birth_certificate" id="birthInput"
                                       accept=".jpg,.jpeg,.png,.pdf" data-preview="previewBirth">
                            </div>
                        </div>

                        <!-- Guardian Aadhaar -->
                        <div class="col-md-6 doc-card" id="doc_guardian_aadhaar" style="display:none;">
                            <div class="upload-card required-doc">
                                <div class="upload-header">
                                    <i class="fa-solid fa-id-card-clip"></i>
                                    <div>
                                        <div class="upload-title">Guardian Aadhaar <span class="badge bg-danger ms-1">Required</span></div>
                                        <div class="upload-hint">JPG, PNG or PDF, Max 2MB</div>
                                    </div>
                                </div>
                                <div class="upload-preview-area" id="previewGuardianAadhaar">
                                    <?php if (!empty($form['guardian_aadhaar'])): ?>
                                        <i class="fa-solid fa-check-circle text-success fa-2x"></i>
                                        <span>File uploaded</span>
                                    <?php else: ?>
                                        <i class="fa-solid fa-cloud-upload-alt"></i>
                                        <span>Click or drag to upload</span>
                                    <?php endif; ?>
                                </div>
                                <input type="file" class="upload-input" name="guardian_aadhaar" id="guardianAadhaarInput"
                                       accept=".jpg,.jpeg,.png,.pdf" data-preview="previewGuardianAadhaar">
                            </div>
                        </div>

                        <!-- General ID Proof -->
                        <div class="col-md-6 doc-card" id="doc_id_proof" style="display:none;">
                            <div class="upload-card required-doc">
                                <div class="upload-header">
                                    <i class="fa-solid fa-passport"></i>
                                    <div>
                                        <div class="upload-title">Proof of Identity <span class="badge bg-danger ms-1">Required</span></div>
                                        <div class="upload-hint">JPG, PNG or PDF, Max 2MB</div>
                                    </div>
                                </div>
                                <div class="upload-preview-area" id="previewIdProof">
                                    <?php if (!empty($form['id_proof'])): ?>
                                        <i class="fa-solid fa-check-circle text-success fa-2x"></i>
                                        <span>File uploaded</span>
                                    <?php else: ?>
                                        <i class="fa-solid fa-cloud-upload-alt"></i>
                                        <span>Click or drag to upload</span>
                                    <?php endif; ?>
                                </div>
                                <input type="file" class="upload-input" name="id_proof" id="idProofInput"
                                       accept=".jpg,.jpeg,.png,.pdf" data-preview="previewIdProof">
                            </div>
                        </div>

                        <!-- Address Proof -->
                        <div class="col-md-6 doc-card" id="doc_address_proof" style="display:none;">
                            <div class="upload-card required-doc">
                                <div class="upload-header">
                                    <i class="fa-solid fa-home"></i>
                                    <div>
                                        <div class="upload-title">Address Proof <span class="badge bg-danger ms-1">Required</span></div>
                                        <div class="upload-hint">JPG, PNG or PDF, Max 2MB</div>
                                    </div>
                                </div>
                                <div class="upload-preview-area" id="previewAddressProof">
                                    <?php if (!empty($form['address_proof'])): ?>
                                        <i class="fa-solid fa-check-circle text-success fa-2x"></i>
                                        <span>File uploaded</span>
                                    <?php else: ?>
                                        <i class="fa-solid fa-cloud-upload-alt"></i>
                                        <span>Click or drag to upload</span>
                                    <?php endif; ?>
                                </div>
                                <input type="file" class="upload-input" name="address_proof" id="addressProofInput"
                                       accept=".jpg,.jpeg,.png,.pdf" data-preview="previewAddressProof">
                            </div>
                        </div>

                        <!-- Proof of Loss / FIR -->
                        <div class="col-md-6 doc-card" id="doc_proof_of_loss" style="display:none;">
                            <div class="upload-card">
                                <div class="upload-header">
                                    <i class="fa-solid fa-file-shield"></i>
                                    <div>
                                        <div class="upload-title">Proof of Loss / FIR <span class="badge bg-secondary ms-1">Optional</span></div>
                                        <div class="upload-hint">JPG, PNG or PDF, Max 2MB</div>
                                    </div>
                                </div>
                                <div class="upload-preview-area" id="previewProofOfLoss">
                                    <?php if (!empty($form['proof_of_loss'])): ?>
                                        <i class="fa-solid fa-check-circle text-success fa-2x"></i>
                                        <span>File uploaded</span>
                                    <?php else: ?>
                                        <i class="fa-solid fa-cloud-upload-alt"></i>
                                        <span>Click or drag to upload</span>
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
                                        <div class="upload-hint">JPG, PNG or PDF, Max 2MB</div>
                                    </div>
                                </div>
                                <div class="upload-preview-area" id="previewMarriageCert">
                                    <?php if (!empty($form['marriage_certificate'])): ?>
                                        <i class="fa-solid fa-check-circle text-success fa-2x"></i>
                                        <span>File uploaded</span>
                                    <?php else: ?>
                                        <i class="fa-solid fa-cloud-upload-alt"></i>
                                        <span>Click or drag to upload</span>
                                    <?php endif; ?>
                                </div>
                                <input type="file" class="upload-input" name="marriage_certificate" id="marriageCertInput"
                                       accept=".jpg,.jpeg,.png,.pdf" data-preview="previewMarriageCert">
                            </div>
                        </div>
                    </div>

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
            <div class="modal-body text-center p-5">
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
                    <a href="#" id="downloadReceiptBtn" target="_blank" class="btn btn-success px-4"><i class="fa-solid fa-file-pdf me-2"></i>Download Receipt</a>
                    <a href="track.php" class="btn btn-primary px-4"><i class="fa-solid fa-magnifying-glass me-2"></i>Track</a>
                    <a href="index.php" class="btn btn-outline-secondary px-4">Home</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/wizard.js"></script>
</body>
</html>
