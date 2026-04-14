<?php
// public/payment.php — Payment summary + method selection page
if (session_status() === PHP_SESSION_NONE) session_start();

// Guard: must have pre-form data in session
$preForm = $_SESSION['pre_pan'] ?? [];
if (empty($preForm['service_type'])) {
    header('Location: index.php#services');
    exit;
}

$csrfToken   = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrfToken;

$serviceType = $preForm['service_type'];
$applicantName = $preForm['full_name'] ?? ($preForm['applicant_name'] ?? 'Applicant');
$fee = 107;

require_once __DIR__ . '/../config/database.php';
loadEnv(__DIR__ . '/../.env');
$fee = (int)($_ENV['PAYMENT_FEE'] ?? 107);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment | PAN Card Services</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f0f4fa; color: #1e293b; }

        /* Header */
        .top-bar { background: #0a1830; padding: 7px 0; font-size: .78rem; color: rgba(255,255,255,.55); }
        .top-bar strong { color: rgba(255,255,255,.85); }
        .main-nav { background: #fff; padding: 10px 0; box-shadow: 0 1px 0 #e2e8f0; }
        .nav-logo-icon { width:38px;height:38px;background:linear-gradient(135deg,#f97316,#f59e0b);border-radius:9px;display:flex;align-items:center;justify-content:center; }
        .nav-logo-icon i { color:#fff;font-size:1rem; }
        .nav-logo-text strong { font-size:.92rem;color:#0b1f40;font-weight:700;display:block;line-height:1.2; }
        .nav-logo-text span { font-size:.58rem;letter-spacing:.09em;color:#94a3b8; }

        /* Progress Steps */
        .pay-progress { background:#fff;padding:14px 0;border-bottom:1px solid #e2e8f0;font-size:.78rem; }
        .step-pill { display:inline-flex;align-items:center;gap:6px;padding:5px 14px;border-radius:20px; }
        .step-pill.done { background:#dcfce7;color:#16a34a;font-weight:600; }
        .step-pill.active { background:#1a56db;color:#fff;font-weight:700; }
        .step-pill.pending { background:#f1f5f9;color:#94a3b8; }
        .step-sep { color:#cbd5e1;margin:0 4px; }

        /* Main layout */
        .pay-wrapper { padding: 30px 0 60px; }

        /* Order Card */
        .order-card { background:#fff;border-radius:14px;border:1px solid #dde5f0;padding:24px;box-shadow:0 2px 14px rgba(0,0,0,.06); }
        .order-title { font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#94a3b8;margin-bottom:14px; }
        .order-row { display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid #f1f5f9; }
        .order-row:last-child { border-bottom:none; }
        .order-label { font-size:.82rem;color:#64748b; }
        .order-value { font-size:.85rem;font-weight:600;color:#0f172a; }
        .total-row { background:#f0f9ff;border-radius:10px;padding:14px 16px;margin-top:14px;display:flex;justify-content:space-between;align-items:center; }
        .total-label { font-size:.88rem;font-weight:700;color:#0369a1; }
        .total-amount { font-size:1.3rem;font-weight:800;color:#1a56db; }

        /* Payment Methods */
        .pay-card { background:#fff;border-radius:14px;border:1px solid #dde5f0;padding:24px;box-shadow:0 2px 14px rgba(0,0,0,.06); }
        .pay-card-title { font-size:1rem;font-weight:800;color:#0b1f40;margin-bottom:18px; }
        .method-opt { display:flex;align-items:center;gap:14px;padding:14px 16px;border:2px solid #e2e8f0;border-radius:10px;cursor:pointer;margin-bottom:10px;transition:border-color .2s,background .2s; }
        .method-opt:hover { border-color:#93c5fd;background:#f8faff; }
        .method-opt.selected { border-color:#1a56db;background:#eff6ff; }
        .method-opt input[type="radio"] { accent-color:#1a56db;width:18px;height:18px;flex-shrink:0; }
        .method-icon { width:40px;height:28px;object-fit:contain; }
        .method-label { font-size:.85rem;font-weight:600;color:#0f172a; }
        .method-sub { font-size:.72rem;color:#64748b; }

        /* UPI field */
        .upi-field { margin-top:12px;display:none; }
        .upi-field.show { display:block; }
        .upi-input { width:100%;padding:10px 13px;border:1.5px solid #cbd5e1;border-radius:8px;font-size:.85rem;font-family:'Inter',sans-serif;outline:none;transition:border-color .2s; }
        .upi-input:focus { border-color:#1a56db;box-shadow:0 0 0 3px rgba(26,86,219,.1); }

        /* Pay button */
        .btn-pay { width:100%;background:#1a56db;color:#fff;border:none;padding:14px;border-radius:10px;font-size:1rem;font-weight:800;cursor:pointer;transition:background .2s,transform .15s;margin-top:18px;display:flex;align-items:center;justify-content:center;gap:10px; }
        .btn-pay:hover { background:#1e40af;transform:translateY(-1px); }
        .btn-pay:disabled { background:#94a3b8;cursor:not-allowed;transform:none; }

        /* Security note */
        .secure-note { font-size:.72rem;color:#94a3b8;text-align:center;margin-top:10px;display:flex;align-items:center;justify-content:center;gap:6px; }

        /* Info boxes */
        .info-alert { background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:12px 14px;font-size:.78rem;color:#92400e;display:flex;gap:8px;margin-bottom:16px; }
    </style>
</head>
<body>

<!-- Header -->
<div class="top-bar">
    <div class="container d-flex justify-content-between">
        <span><i class="fa-solid fa-phone me-2" style="color:#f97316;font-size:.7rem;"></i>Helpline: <strong>7400408812</strong></span>
    </div>
</div>
<nav class="main-nav">
    <div class="container d-flex align-items-center gap-3">
        <a href="index.php" class="d-flex align-items-center gap-2 text-decoration-none">
            <div class="nav-logo-icon"><i class="fa-solid fa-id-card"></i></div>
            <div class="nav-logo-text">
                <strong>PAN Card Services</strong>
                <span>QUICK &bull; SECURE &bull; RELIABLE</span>
            </div>
        </a>
    </div>
</nav>

<!-- Progress -->
<div class="pay-progress">
    <div class="container d-flex align-items-center flex-wrap gap-1">
        <span class="step-pill done"><i class="fa-solid fa-check"></i> Form Filled</span>
        <span class="step-sep">›</span>
        <span class="step-pill active"><i class="fa-solid fa-credit-card"></i> Payment</span>
        <span class="step-sep">›</span>
        <span class="step-pill pending"><i class="fa-solid fa-paper-plane"></i> Submit to PAN Portal</span>
    </div>
</div>

<!-- Main -->
<div class="pay-wrapper">
    <div class="container">
        <div class="row g-4">

            <!-- LEFT: Payment Form -->
            <div class="col-lg-7">
                <div class="pay-card">
                    <div class="pay-card-title"><i class="fa-solid fa-credit-card me-2" style="color:#1a56db;"></i>Select Payment Method</div>

                    <div class="info-alert">
                        <i class="fa-solid fa-circle-info flex-shrink-0"></i>
                        <span>Amount of <strong>₹<?= $fee ?></strong> will be charged for <strong><?= htmlspecialchars($serviceType) ?></strong>. This includes government charges, processing fees, and GST.</span>
                    </div>

                    <form id="payForm" action="payment_handler.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="amount" value="<?= $fee ?>">

                        <!-- UPI -->
                        <label class="method-opt selected" id="opt_upi">
                            <input type="radio" name="pay_method" value="upi" checked onchange="selectMethod(this)">
                            <div>
                                <div class="method-label">📱 UPI / QR Code</div>
                                <div class="method-sub">Google Pay, PhonePe, Paytm, BHIM</div>
                            </div>
                        </label>
                        <div class="upi-field show" id="upiField">
                            <input type="text" class="upi-input" name="upi_id" placeholder="Enter UPI ID (e.g. name@upi)">
                        </div>

                        <!-- Debit/Credit Card -->
                        <label class="method-opt" id="opt_card">
                            <input type="radio" name="pay_method" value="card" onchange="selectMethod(this)">
                            <div>
                                <div class="method-label">💳 Debit / Credit Card</div>
                                <div class="method-sub">Visa, Mastercard, RuPay</div>
                            </div>
                        </label>

                        <!-- Net Banking -->
                        <label class="method-opt" id="opt_netbanking">
                            <input type="radio" name="pay_method" value="netbanking" onchange="selectMethod(this)">
                            <div>
                                <div class="method-label">🏦 Net Banking</div>
                                <div class="method-sub">All major Indian banks supported</div>
                            </div>
                        </label>

                        <!-- Pay Button -->
                        <button type="submit" class="btn-pay" id="payBtn">
                            <i class="fa-solid fa-lock"></i>
                            Pay Securely ₹<?= $fee ?>.00
                        </button>

                        <div class="secure-note">
                            <i class="fa-solid fa-shield-halved"></i>
                            256-bit SSL Encrypted &bull; PCI DSS Compliant &bull; 100% Secure
                        </div>
                    </form>
                </div>
            </div>

            <!-- RIGHT: Order Summary -->
            <div class="col-lg-5">
                <div class="order-card">
                    <div class="order-title">Order Summary</div>

                    <div class="order-row">
                        <span class="order-label">Service</span>
                        <span class="order-value"><?= htmlspecialchars($serviceType) ?></span>
                    </div>
                    <div class="order-row">
                        <span class="order-label">Applicant</span>
                        <span class="order-value"><?= htmlspecialchars($applicantName) ?></span>
                    </div>
                    <div class="order-row">
                        <span class="order-label">Application Fee</span>
                        <span class="order-value">₹93.00</span>
                    </div>
                    <div class="order-row">
                        <span class="order-label">Processing Fee</span>
                        <span class="order-value">₹9.00</span>
                    </div>
                    <div class="order-row">
                        <span class="order-label">GST (18%)</span>
                        <span class="order-value">₹5.00</span>
                    </div>

                    <div class="total-row">
                        <span class="total-label">Total Payable</span>
                        <span class="total-amount">₹<?= $fee ?>.00</span>
                    </div>
                </div>

                <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:12px;padding:16px;margin-top:16px;">
                    <div style="font-size:.78rem;font-weight:700;color:#15803d;margin-bottom:8px;"><i class="fa-solid fa-circle-check me-1"></i>What happens next?</div>
                    <ol style="padding-left:18px;margin:0;font-size:.76rem;color:#166534;line-height:1.8;">
                        <li>Payment confirmation</li>
                        <li>Application submitted to PAN Portal</li>
                        <li>Acknowledgement number generated</li>
                        <li>You'll be redirected to PAN Portal</li>
                        <li>e-PAN sent to your email within 3–5 days</li>
                    </ol>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function selectMethod(radio) {
    ['opt_upi','opt_card','opt_netbanking'].forEach(id => {
        document.getElementById(id)?.classList.remove('selected');
    });
    radio.closest('.method-opt').classList.add('selected');

    const upiField = document.getElementById('upiField');
    upiField.classList.toggle('show', radio.value === 'upi');
}

document.getElementById('payForm').addEventListener('submit', function(e) {
    const btn = document.getElementById('payBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing Payment...';
});
</script>
</body>
</html>
