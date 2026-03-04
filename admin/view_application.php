<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../public/login.php");
    exit;
}
require_once __DIR__ . '/../app/models/Application.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    echo "Invalid Application ID.";
    exit;
}

$appModel = new Application();
$app = $appModel->findById($id);

if (!$app) {
    echo "Application not found.";
    exit;
}

// Helper for rendering fields
function renderField($label, $value) {
    if (empty($value)) return '';
    return "<div class='mb-2'><strong>{$label}:</strong> " . htmlspecialchars($value) . "</div>";
}

function renderFile($label, $filename) {
    if (empty($filename)) return '';
    $path = "../storage/uploads/" . htmlspecialchars($filename);
    return "<div class='mb-2'><strong>{$label}:</strong> <a href='{$path}' target='_blank' class='btn btn-sm btn-outline-primary ms-2'><i class='fa-solid fa-file me-1'></i>View</a></div>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Application | Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .section-card { margin-bottom: 20px; border: none; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075); border-radius: 0.5rem; }
        .section-header { background-color: #e9ecef; padding: 10px 15px; border-bottom: 1px solid #dee2e6; font-weight: bold; border-radius: 0.5rem 0.5rem 0 0; }
        .section-body { padding: 15px; background: white; border-radius: 0 0 0.5rem 0.5rem; }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark bg-primary shadow-sm mb-4">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="applications.php"><i class="fa-solid fa-arrow-left me-2"></i> Back to Applications</a>
        </div>
    </nav>

    <div class="container">
        <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-2">
            <h3 class="mb-0">Application Details: <?= htmlspecialchars($app['ack_no']) ?></h3>
            <?php if (!empty($app['pdf_path'])): ?>
            <div class="d-flex gap-2">
                <a href="../public/download_pdf.php?file=<?= urlencode($app['pdf_path']) ?>&action=view" target="_blank"
                   class="btn btn-outline-primary btn-sm">
                    <i class="fa-solid fa-file-lines me-1"></i> View Form
                </a>
                <a href="../public/download_pdf.php?file=<?= urlencode($app['pdf_path']) ?>" target="_blank"
                   class="btn btn-success btn-sm">
                    <i class="fa-solid fa-download me-1"></i> Download PDF
                </a>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="row">
            <div class="col-md-6">
                <div class="section-card">
                    <div class="section-header"><i class="fa-solid fa-circle-info me-2 text-primary"></i>Service Details</div>
                    <div class="section-body">
                        <?= renderField('Service Type', $app['service_type']) ?>
                        <?= renderField('Status', $app['status']) ?>
                        <?= renderField('Existing PAN', $app['existing_pan']) ?>
                        <?php if ($app['change_fields']): ?>
                            <div class='mb-2'><strong>Changes Requested:</strong> <?= implode(', ', json_decode($app['change_fields'], true)) ?></div>
                        <?php endif; ?>
                        <?= renderField('Previous Name', $app['previous_name']) ?>
                        <?= renderField('Guardian Name', $app['guardian_name']) ?>
                        <?= renderField('Guardian Relation', $app['guardian_relation']) ?>
                        <?= renderField('Guardian PAN', $app['guardian_pan']) ?>
                        <?= renderField('Guardian DOB', $app['guardian_dob']) ?>
                    </div>
                </div>

                <div class="section-card">
                    <div class="section-header"><i class="fa-solid fa-user me-2 text-primary"></i>Personal Details</div>
                    <div class="section-body">
                        <?= renderField('Full Name', $app['full_name']) ?>
                        <?= renderField('Date of Birth', $app['dob']) ?>
                        <?= renderField('Gender', $app['gender']) ?>
                        <?= renderField('Aadhaar', $app['aadhaar']) ?>
                        <?= renderField('Nationality', $app['nationality']) ?>
                    </div>
                </div>
                
                <div class="section-card">
                    <div class="section-header"><i class="fa-solid fa-users me-2 text-primary"></i>Parent Details</div>
                    <div class="section-body">
                        <?= renderField('Father Name', $app['father_name']) ?>
                        <?= renderField('Mother Name', $app['mother_name']) ?>
                        <?= renderField('Spouse Name', $app['spouse_name']) ?>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="section-card">
                    <div class="section-header"><i class="fa-solid fa-map-marker-alt me-2 text-primary"></i>Address & Contact</div>
                    <div class="section-body">
                        <?= renderField('Address 1', $app['address_line1']) ?>
                        <?= renderField('Address 2', $app['address_line2']) ?>
                        <?= renderField('City', $app['city']) ?>
                        <?= renderField('State', $app['state']) ?>
                        <?= renderField('Pincode', $app['pincode']) ?>
                        <?= renderField('Country', $app['country']) ?>
                        <hr>
                        <?= renderField('Mobile', $app['mobile']) ?>
                        <?= renderField('Alt Mobile', $app['alt_mobile']) ?>
                        <?= renderField('Email', $app['email']) ?>
                        <?= renderField('WhatsApp', $app['whatsapp_no']) ?>
                    </div>
                </div>

                <div class="section-card">
                    <div class="section-header"><i class="fa-solid fa-file-upload me-2 text-primary"></i>Uploaded Documents</div>
                    <div class="section-body">
                        <?= renderFile('Applicant Photo', $app['photo']) ?>
                        <?= renderFile('Aadhaar Copy', $app['aadhaar_file']) ?>
                        <?= renderFile('Signature', $app['signature_file']) ?>
                        <?= renderFile('Existing PAN Copy', $app['pan_copy_file']) ?>
                        <?= renderFile('Supporting Document', $app['supporting_doc']) ?>
                        <?= renderFile('Birth Certificate', $app['birth_certificate']) ?>
                        <?= renderFile('Guardian Aadhaar', $app['guardian_aadhaar']) ?>
                        <!-- New Specific Fields -->
                        <?= renderFile('ID Proof', $app['id_proof']) ?>
                        <?= renderFile('Address Proof', $app['address_proof']) ?>
                        <?= renderFile('Proof of Loss (FIR)', $app['proof_of_loss']) ?>
                        <?= renderFile('Marriage Certificate', $app['marriage_certificate']) ?>
                    </div>
                </div>

                <!-- PAN Application Form PDF -->
                <div class="section-card">
                    <div class="section-header"><i class="fa-solid fa-file-pdf me-2 text-danger"></i>Generated PAN Form</div>
                    <div class="section-body">
                    <?php if (!empty($app['pdf_path'])): ?>
                        <p class="text-muted small mb-2">Application form auto-generated on submission.</p>
                        <div class="d-flex gap-2 flex-wrap">
                            <a href="../public/download_pdf.php?file=<?= urlencode($app['pdf_path']) ?>&action=view" target="_blank"
                               class="btn btn-outline-primary btn-sm">
                                <i class="fa-solid fa-eye me-1"></i> View PDF
                            </a>
                            <a href="../public/download_pdf.php?file=<?= urlencode($app['pdf_path']) ?>" target="_blank"
                               class="btn btn-success btn-sm">
                                <i class="fa-solid fa-download me-1"></i> Download PDF
                            </a>
                        </div>
                    <?php else: ?>
                        <p class="text-muted small"><i class="fa-solid fa-circle-info me-1"></i>No form generated yet. Form is auto-generated on new submissions.</p>
                    <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>
    </div>
</body>
</html>
