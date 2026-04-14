<?php
require_once __DIR__ . '/../app/models/Application.php';

$ack_no = $_GET['ack'] ?? '';
if (!$ack_no) {
    die("Invalid Acknowledgment Number.");
}

$appModel = new Application();
$app = $appModel->findByAck($ack_no);

if (!$app) {
    die("Application not found.");
}

$dateSubmitted = date('d-M-Y H:i A', strtotime($app['created_at']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>PAN Acknowledgment Receipt - <?= htmlspecialchars($ack_no) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body {
            background-color: #f0f2f5;
            padding: 40px 0;
            font-family: Arial, sans-serif;
            font-size: 14px;
        }
        .receipt-card {
            background: #fff;
            max-width: 800px;
            margin: 0 auto;
            border-top: 5px solid #0d6efd;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .receipt-header {
            text-align: center;
            padding: 20px;
            border-bottom: 2px dashed #ccc;
        }
        .receipt-header h3 {
            margin: 0;
            color: #0d6efd;
            font-weight: bold;
            font-size: 24px;
        }
        .receipt-body {
            padding: 30px;
        }
        .receipt-section {
            margin-bottom: 25px;
        }
        .receipt-section-title {
            background-color: #e9ecef;
            padding: 8px 15px;
            font-weight: bold;
            color: #495057;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            border-left: 4px solid #0d6efd;
        }
        .receipt-row {
            display: flex;
            margin-bottom: 10px;
            border-bottom: 1px solid #eee;
            padding-bottom: 8px;
        }
        .receipt-label {
            width: 40%;
            font-weight: 600;
            color: #555;
        }
        .receipt-value {
            width: 60%;
            color: #222;
        }
        .receipt-footer {
            text-align: center;
            padding: 20px;
            background: #f8f9fa;
            border-top: 1px solid #dee2e6;
            font-size: 12px;
            color: #6c757d;
        }
        .print-btn-container {
            max-width: 800px;
            margin: 0 auto 20px auto;
            text-align: right;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .receipt-card { box-shadow: none; border: 1px solid #ccc; max-width: 100%; margin: 0; }
            .print-btn-container { display: none; }
        }
    </style>
</head>
<body>

    <div class="print-btn-container">
        <button onclick="window.print()" class="btn btn-primary shadow-sm"><i class="fa-solid fa-print me-2"></i>Print Receipt</button>
        <a href="index.php" class="btn btn-outline-secondary ms-2 shadow-sm"><i class="fa-solid fa-arrow-left me-2"></i>Home</a>
    </div>

    <div class="receipt-card">
        <div class="receipt-header">
            <h3>Department of Income Tax</h3>
            <div class="fw-bold mt-2" style="font-size: 18px;">Acknowledgment Receipt</div>
            <p class="text-muted mb-0 mt-1">PAN Card Application</p>
        </div>
        
        <div class="receipt-body">
            
            <div class="text-center mb-4">
                <div class="fs-5 text-muted mb-1">Acknowledgment Number</div>
                <div class="fs-3 fw-bold text-success border border-success p-2 d-inline-block rounded bg-success bg-opacity-10" style="letter-spacing: 2px;">
                    <?= htmlspecialchars($app['ack_no']) ?>
                </div>
                <div class="text-muted mt-2">Submitted on: <?= $dateSubmitted ?></div>
                <div class="badge bg-primary mt-2 p-2 px-3 fs-6">Status: <?= htmlspecialchars($app['status']) ?></div>
            </div>

            <div class="receipt-section">
                <div class="receipt-section-title"><i class="fa-solid fa-file-lines me-2"></i>Service Details</div>
                <div class="receipt-row">
                    <div class="receipt-label">Application Type</div>
                    <div class="receipt-value fw-bold text-primary"><?= htmlspecialchars($app['service_type']) ?></div>
                </div>
                <?php if($app['existing_pan']): ?>
                <div class="receipt-row">
                    <div class="receipt-label">Existing PAN</div>
                    <div class="receipt-value"><?= htmlspecialchars($app['existing_pan']) ?></div>
                </div>
                <?php endif; ?>
            </div>

            <div class="receipt-section">
                <div class="receipt-section-title"><i class="fa-solid fa-user me-2"></i>Applicant Information</div>
                <div class="receipt-row">
                    <div class="receipt-label">Full Name</div>
                    <div class="receipt-value fw-bold"><?= htmlspecialchars($app['full_name']) ?></div>
                </div>
                <div class="receipt-row">
                    <div class="receipt-label">Date of Birth</div>
                    <div class="receipt-value"><?= htmlspecialchars(date('d-m-Y', strtotime($app['dob']))) ?></div>
                </div>
                <div class="receipt-row">
                    <div class="receipt-label">Aadhaar Number</div>
                    <div class="receipt-value">XXXX XXXX <?= substr(htmlspecialchars($app['aadhaar']), -4) ?></div>
                </div>
            </div>

            <div class="receipt-section">
                <div class="receipt-section-title"><i class="fa-solid fa-address-card me-2"></i>Contact Details</div>
                <div class="receipt-row">
                    <div class="receipt-label">Mobile Number</div>
                    <div class="receipt-value">+91 <?= htmlspecialchars($app['mobile']) ?></div>
                </div>
                <div class="receipt-row">
                    <div class="receipt-label">Email ID</div>
                    <div class="receipt-value"><?= htmlspecialchars($app['email']) ?></div>
                </div>
                <div class="receipt-row">
                    <div class="receipt-label">Communication Address</div>
                    <div class="receipt-value">
                        <?= htmlspecialchars($app['address_line1']) ?>,<br>
                        <?= htmlspecialchars($app['city']) ?>, <?= htmlspecialchars($app['state']) ?> - <?= htmlspecialchars($app['pincode']) ?>
                    </div>
                </div>
            </div>
            
            <div class="alert alert-warning mb-0 border-warning border-start border-4 border-end-0 border-top-0 border-bottom-0 rounded-0" style="background:#fff3cd;">
                <i class="fa-solid fa-circle-info me-2 text-warning"></i>
                <strong>Note:</strong> Please keep this acknowledgment number safe. You can use it to track your application status.
            </div>

        </div>
        
        <div class="receipt-footer">
            This is a computer-generated document and does not require a physical signature.<br>
            &copy; <?= date('Y') ?> PAN Services Portal. All rights reserved.
        </div>
    </div>

</body>
</html>
