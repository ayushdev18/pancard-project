<?php
// public/step_handler.php
// AJAX endpoint: saves step data to session, handles final submission

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// ── CSRF Helpers ────────────────────────────────────────────────
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function verifyCsrf(): void {
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Invalid CSRF token.']);
        exit;
    }
}

function jsonError(string $msg, int $code = 400): void {
    http_response_code($code);
    echo json_encode(['status' => 'error', 'message' => $msg]);
    exit;
}

function jsonOk(array $extra = []): void {
    echo json_encode(array_merge(['status' => 'ok'], $extra));
    exit;
}

function buildPanApiCallbackUrl(): string {
    if (!empty($_ENV['PAN_API_CALLBACK_URL'])) {
        return trim($_ENV['PAN_API_CALLBACK_URL']);
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir    = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/public/step_handler.php'), '/\\');
    return $scheme . '://' . $host . $dir . '/pan_api_callback.php';
}

// ── Route ────────────────────────────────────────────────────────
$action = $_POST['action'] ?? '';

if ($action === 'get_token') {
    // Just return CSRF token (called on page load)
    echo json_encode(['status' => 'ok', 'csrf_token' => $_SESSION['csrf_token']]);
    exit;
}

if ($action === 'get_session') {
    // Return current session data for review page
    echo json_encode(['status' => 'ok', 'data' => $_SESSION['pan_form'] ?? []]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Method not allowed.', 405);
}

verifyCsrf();

switch ($action) {
    case 'save_step':
        saveStep();
        break;
    case 'submit':
        finalSubmit();
        break;
    default:
        jsonError('Unknown action.');
}

// ── Save Step to Session ─────────────────────────────────────────
function saveStep(): void {
    $step = (int)($_POST['step'] ?? 0);
    if ($step < 1 || $step > 7) {
        jsonError('Invalid step.');
    }

    $form = $_SESSION['pan_form'] ?? [];

    switch ($step) {
        case 1:
            $service = strip_tags(trim($_POST['service_type'] ?? ''));
            $allowed = [
                'Apply New PAN Card', 'PAN Card Correction',
                'Duplicate PAN Card', 'Lost / Damaged PAN',
                'Minor to Major PAN', 'PAN After Marriage', 'PAN 2.0 with QR',
                'Below 18 Years Old', 'Hindu Undivided Family', 'Partnership Firm',
                'Limited Liability Partnership Firm', 'Trust', 'Co-Operative Society', 'Association'
            ];
            if (!in_array($service, $allowed, true)) {
                jsonError('Please select a valid service type.');
            }
            $form['service_type'] = $service;
            break;

        case 2:
            // Dynamic fields based on service
            $service = $form['service_type'] ?? '';
            if ($service === 'Apply New PAN Card') {
                // Skip — no data needed
            } elseif ($service === 'Below 18 Years Old') {
                $gname = strip_tags(trim($_POST['guardian_name'] ?? ''));
                $grel  = strip_tags(trim($_POST['guardian_relation'] ?? ''));
                $gpan  = strtoupper(trim($_POST['guardian_pan'] ?? ''));
                if ($gname === '') jsonError('Guardian name is required.');
                if ($grel === '') jsonError('Guardian relation is required.');
                if (!preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/', $gpan)) {
                    jsonError('Enter a valid 10-character Guardian PAN number.');
                }
                $form['guardian_name'] = $gname;
                $form['guardian_relation'] = $grel;
                $form['guardian_pan'] = $gpan;
            } elseif (in_array($service, ['Hindu Undivided Family', 'Partnership Firm', 'Limited Liability Partnership Firm', 'Trust', 'Co-Operative Society', 'Association'], true)) {
                $orgName  = strip_tags(trim($_POST['org_name'] ?? ''));
                $orgRegNo = strip_tags(trim($_POST['org_reg_no'] ?? ''));
                $orgDate  = trim($_POST['org_incorp_date'] ?? '');
                $signName = strip_tags(trim($_POST['auth_signatory_name'] ?? ''));
                $signPan  = strtoupper(trim($_POST['auth_signatory_pan'] ?? ''));

                if ($orgName === '') jsonError('Organisation name is required.');
                if ($orgRegNo === '') jsonError('Registration number is required.');
                if ($orgDate === '') jsonError('Incorporation/formation date is required.');
                if ($signName === '') jsonError('Authorized signatory name is required.');
                if (!preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/', $signPan)) {
                    jsonError('Enter a valid 10-character PAN for authorized signatory.');
                }

                $form['organization_name'] = $orgName;
                $form['organization_reg_no'] = $orgRegNo;
                $form['organization_incorp_date'] = $orgDate;
                $form['authorized_signatory'] = $signName;
                $form['authorized_pan'] = $signPan;
            } elseif ($service === 'PAN Card Correction') {
                $pan = strtoupper(trim($_POST['existing_pan'] ?? ''));
                if (!preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/', $pan)) {
                    jsonError('Enter a valid 10-character PAN number.');
                }
                $form['existing_pan'] = $pan;
                $form['change_fields'] = $_POST['change_fields'] ?? [];
            } elseif ($service === 'Duplicate PAN Card') {
                $pan = strtoupper(trim($_POST['existing_pan'] ?? ''));
                if (!preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/', $pan)) {
                    jsonError('Enter a valid 10-character PAN number.');
                }
                $form['existing_pan'] = $pan;
                $allowedReasons = ['Lost', 'Damaged', 'Theft', 'Other'];
                $reason = strip_tags(trim($_POST['duplicate_reason'] ?? ''));
                if (!in_array($reason, $allowedReasons, true)) {
                    jsonError('Please select a valid reason for the duplicate PAN request.');
                }
                if ($reason === 'Other') {
                    $otherText = strip_tags(trim($_POST['duplicate_reason_other'] ?? ''));
                    if (empty($otherText)) jsonError('Please specify the reason for your duplicate request.');
                    $form['duplicate_reason'] = 'Other: ' . $otherText;
                } else {
                    $form['duplicate_reason'] = $reason;
                }
            } elseif ($service === 'Lost / Damaged PAN') {
                // PAN is optional for Lost/Damaged
                $pan = strtoupper(trim($_POST['existing_pan'] ?? ''));
                if (!empty($pan) && !preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/', $pan)) {
                    jsonError('If provided, PAN number must be a valid 10-character format (e.g. ABCDE1234F).');
                }
                $form['existing_pan'] = !empty($pan) ? $pan : null;
                $lostReason = strip_tags(trim($_POST['lost_reason'] ?? ''));
                if (!in_array($lostReason, ['Lost', 'Damaged'], true)) {
                    jsonError('Please select whether the PAN card was Lost or Damaged.');
                }
                $form['lost_reason'] = $lostReason;
            } elseif ($service === 'PAN 2.0 with QR') {
                $pan = strtoupper(trim($_POST['existing_pan'] ?? ''));
                if (!preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/', $pan)) {
                    jsonError('Enter a valid 10-character PAN number.');
                }
                $form['existing_pan'] = $pan;
            } elseif ($service === 'Minor to Major PAN') {
                $pan = strtoupper(trim($_POST['existing_pan'] ?? ''));
                if (!preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/', $pan)) {
                    jsonError('Enter a valid 10-character PAN number.');
                }
                $form['existing_pan'] = $pan;
                $gname = strip_tags(trim($_POST['guardian_name'] ?? ''));
                if (empty($gname)) jsonError('Guardian name is required.');
                $form['guardian_name'] = $gname;
                $form['guardian_relation'] = strip_tags(trim($_POST['guardian_relation'] ?? ''));
                $form['guardian_pan'] = strtoupper(trim($_POST['guardian_pan'] ?? ''));
                $form['guardian_dob'] = $_POST['guardian_dob'] ?? '';
            } elseif ($service === 'PAN After Marriage') {
                $pan = strtoupper(trim($_POST['existing_pan'] ?? ''));
                if (!preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/', $pan)) {
                    jsonError('Enter a valid 10-character PAN number.');
                }
                $form['existing_pan'] = $pan;
                $prev = strip_tags(trim($_POST['previous_name'] ?? ''));
                if (empty($prev)) jsonError('Previous name is required.');
                $form['previous_name'] = $prev;
            }
            break;

        case 3:
            $required = ['full_name', 'dob', 'gender'];
            foreach ($required as $f) {
                if (empty(trim($_POST[$f] ?? ''))) {
                    jsonError("Field '$f' is required.");
                }
            }
            $aadhaar = preg_replace('/\D/', '', $_POST['aadhaar'] ?? '');
            if (strlen($aadhaar) !== 12) jsonError('Aadhaar must be 12 digits.');
            $form['full_name'] = strip_tags(trim($_POST['full_name']));
            $form['dob'] = $_POST['dob'];
            $form['gender'] = $_POST['gender'];
            $form['aadhaar'] = $aadhaar;
            $form['nationality'] = strip_tags(trim($_POST['nationality'] ?? 'Indian'));
            break;

        case 4:
            $form['father_name']      = strip_tags(trim($_POST['father_name'] ?? ''));
            $form['mother_name']      = strip_tags(trim($_POST['mother_name'] ?? ''));
            $form['spouse_name']      = strip_tags(trim($_POST['spouse_name'] ?? ''));
            $form['guardian_address'] = strip_tags(trim($_POST['guardian_address'] ?? ''));
            break;

        case 5:
            $required = ['address_line1', 'city', 'state', 'pincode'];
            foreach ($required as $f) {
                if (empty(trim($_POST[$f] ?? ''))) {
                    jsonError("Field '$f' is required.");
                }
            }
            $pincode = preg_replace('/\D/', '', $_POST['pincode'] ?? '');
            if (strlen($pincode) !== 6) jsonError('PIN code must be 6 digits.');
            $form['address_line1'] = strip_tags(trim($_POST['address_line1']));
            $form['address_line2'] = strip_tags(trim($_POST['address_line2'] ?? ''));
            $form['city']          = strip_tags(trim($_POST['city']));
            $form['state']         = strip_tags(trim($_POST['state']));
            $form['pincode']       = $pincode;
            $form['country']       = strip_tags(trim($_POST['country'] ?? 'India'));
            break;

        case 6:
            $mobile = preg_replace('/\D/', '', $_POST['mobile'] ?? '');
            if (strlen($mobile) !== 10) jsonError('Mobile must be 10 digits.');
            $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
            if (!$email) jsonError('Please enter a valid email address.');
            $form['mobile']     = $mobile;
            $form['alt_mobile'] = preg_replace('/\D/', '', $_POST['alt_mobile'] ?? '');
            $form['email']      = $email;
            $form['whatsapp_no']= preg_replace('/\D/', '', $_POST['whatsapp_no'] ?? '');
            break;

        case 7:
            $form['id_proof_type']      = strip_tags(trim($_POST['id_proof_type'] ?? ''));
            $form['address_proof_type'] = strip_tags(trim($_POST['address_proof_type'] ?? ''));
            $form['dob_proof_type']     = strip_tags(trim($_POST['dob_proof_type'] ?? ''));
            handleDocumentUploads($form);
            break;
    }

    $_SESSION['pan_form'] = $form;
    jsonOk(['step' => $step]);
}

// ── Document Upload Handler ──────────────────────────────────────
function handleDocumentUploads(array &$form): void {
    $uploadDir = __DIR__ . '/../storage/uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $imageTypes = ['image/jpeg', 'image/png'];
    $docTypes   = ['image/jpeg', 'image/png', 'application/pdf'];
    $maxSize    = 2 * 1024 * 1024; // 2 MB

    $service = $form['service_type'] ?? '';
    
    $uploads = [];
    if ($service === 'Apply New PAN Card') {
        $uploads['photo']          = ['types' => $imageTypes, 'required' => true,  'prefix' => 'photo_'];
        $uploads['aadhaar_file']   = ['types' => $docTypes,   'required' => true,  'prefix' => 'aadh_'];
        $uploads['signature_file'] = ['types' => $imageTypes, 'required' => true,  'prefix' => 'sig_'];
    } elseif ($service === 'Below 18 Years Old') {
        $uploads['photo']             = ['types' => $imageTypes, 'required' => true,  'prefix' => 'photo_'];
        $uploads['signature_file']    = ['types' => $imageTypes, 'required' => true,  'prefix' => 'sig_'];
        $uploads['birth_certificate'] = ['types' => $docTypes,   'required' => true,  'prefix' => 'birth_'];
        $uploads['guardian_aadhaar']  = ['types' => $docTypes,   'required' => true,  'prefix' => 'gaadh_'];
    } elseif (in_array($service, ['Hindu Undivided Family', 'Partnership Firm', 'Limited Liability Partnership Firm', 'Trust', 'Co-Operative Society', 'Association'], true)) {
        $uploads['id_proof']       = ['types' => $docTypes,   'required' => true,  'prefix' => 'id_'];
        $uploads['address_proof']  = ['types' => $docTypes,   'required' => true,  'prefix' => 'addr_'];
        $uploads['supporting_doc'] = ['types' => $docTypes,   'required' => true,  'prefix' => 'supp_'];
    } elseif ($service === 'PAN Card Correction') {
        $uploads['pan_copy_file']  = ['types' => $docTypes,   'required' => true,  'prefix' => 'pan_'];
        $uploads['id_proof']       = ['types' => $docTypes,   'required' => true,  'prefix' => 'id_'];
        $uploads['supporting_doc'] = ['types' => $docTypes,   'required' => true,  'prefix' => 'supp_'];
        $uploads['photo']          = ['types' => $imageTypes, 'required' => false, 'prefix' => 'photo_'];
        $uploads['signature_file'] = ['types' => $imageTypes, 'required' => false, 'prefix' => 'sig_'];
    } elseif ($service === 'Minor to Major PAN') {
        $uploads['birth_certificate']= ['types' => $docTypes,   'required' => true,  'prefix' => 'birth_'];
        $uploads['guardian_aadhaar'] = ['types' => $docTypes,   'required' => true,  'prefix' => 'gaadh_'];
        $uploads['photo']          = ['types' => $imageTypes, 'required' => true,  'prefix' => 'photo_'];
        $uploads['signature_file'] = ['types' => $imageTypes, 'required' => true,  'prefix' => 'sig_'];
    } elseif ($service === 'Duplicate PAN Card') {
        $uploads['id_proof']       = ['types' => $docTypes,   'required' => true,  'prefix' => 'id_'];
        $uploads['address_proof']  = ['types' => $docTypes,   'required' => true,  'prefix' => 'addr_'];
        $uploads['pan_copy_file']  = ['types' => $docTypes,   'required' => false, 'prefix' => 'pan_'];
    } elseif ($service === 'Lost / Damaged PAN') {
        $uploads['id_proof']       = ['types' => $docTypes,   'required' => true,  'prefix' => 'id_'];
        $uploads['photo']          = ['types' => $imageTypes, 'required' => true,  'prefix' => 'photo_'];
        $uploads['aadhaar_file']   = ['types' => $docTypes,   'required' => true,  'prefix' => 'aadh_'];
        $uploads['proof_of_loss']  = ['types' => $docTypes,   'required' => false, 'prefix' => 'loss_'];
    } elseif ($service === 'PAN After Marriage') {
        $uploads['marriage_certificate']= ['types' => $docTypes,   'required' => true,  'prefix' => 'marr_'];
        $uploads['id_proof']       = ['types' => $docTypes,   'required' => true,  'prefix' => 'id_'];
        $uploads['pan_copy_file']  = ['types' => $docTypes,   'required' => false, 'prefix' => 'pan_'];
    } elseif ($service === 'PAN 2.0 with QR') {
        $uploads['photo']          = ['types' => $imageTypes, 'required' => true,  'prefix' => 'photo_'];
        $uploads['signature_file'] = ['types' => $imageTypes, 'required' => true,  'prefix' => 'sig_'];
        $uploads['id_proof']       = ['types' => $docTypes,   'required' => true,  'prefix' => 'id_'];
        $uploads['address_proof']  = ['types' => $docTypes,   'required' => true,  'prefix' => 'addr_'];
    } else {
        $uploads['photo']          = ['types' => $imageTypes, 'required' => true,  'prefix' => 'photo_'];
        $uploads['aadhaar_file']   = ['types' => $docTypes,   'required' => true,  'prefix' => 'aadh_'];
        $uploads['signature_file'] = ['types' => $imageTypes, 'required' => true,  'prefix' => 'sig_'];
    }

    foreach ($uploads as $field => $cfg) {
        if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
            if ($cfg['required'] && empty($form[$field])) {
                jsonError("Please upload: $field");
            }
            continue;
        }

        $file = $_FILES[$field];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            jsonError("Upload error for $field. Please try again.");
        }
        if ($file['size'] > $maxSize) {
            jsonError("File '$field' exceeds 2MB limit.");
        }

        // Validate MIME type via finfo (safer than trusting $_FILES['type'])
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);
        if (!in_array($mime, $cfg['types'], true)) {
            jsonError("Invalid file type for $field. Allowed: JPG, PNG" . (in_array('application/pdf', $cfg['types']) ? ', PDF' : '') . ".");
        }

        $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = $cfg['prefix'] . uniqid() . '.' . strtolower($ext);
        $destPath = $uploadDir . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            jsonError("Failed to save $field. Please try again.");
        }

        // Remove old file if re-uploading
        if (!empty($form[$field])) {
            $old = $uploadDir . $form[$field];
            if (file_exists($old)) @unlink($old);
        }

        $form[$field] = $filename;
    }
}

// ── Final Submission ─────────────────────────────────────────────
function finalSubmit(): void {
    require_once __DIR__ . '/../app/models/Application.php';
    require_once __DIR__ . '/../app/services/PdfService.php';
    require_once __DIR__ . '/../app/services/PanApiService.php';

    $form = $_SESSION['pan_form'] ?? [];

    // Merge pre_pan data (from New PAN / Correction landing pages)
    if (!empty($_SESSION['pre_pan'])) {
        $form = array_merge($_SESSION['pre_pan'], $form);
    }

    // Merge payment info from session
    if (!empty($_SESSION['payment_status'])) {
        $form['payment_status'] = $_SESSION['payment_status'];
        $form['payment_txn_id'] = $_SESSION['payment_txn_id'] ?? '';
    }

    // Validate all core required sections are filled
    $required = ['service_type', 'full_name', 'dob', 'gender', 'aadhaar',
                 'address_line1', 'city', 'state', 'pincode', 'mobile', 'email'];
    foreach ($required as $f) {
        if (empty($form[$f])) {
            jsonError("Missing required field: $f. Please complete all steps.");
        }
    }

    // Determine service track (Instant PAN API only for configured instant services)
    $apiTrackServices = ['Apply New PAN Card', 'PAN Card Correction'];
    $serviceType      = $form['service_type'] ?? '';
    $requestedTrack   = $form['service_track'] ?? ($_SESSION['pre_pan']['service_track'] ?? '');
    $isApiTrack       = ($requestedTrack === 'api_track') && in_array($serviceType, $apiTrackServices, true);
    $form['service_track'] = $isApiTrack ? 'api_track' : 'db_track';

    // Validate payment for API track
    if ($isApiTrack && ($form['payment_status'] ?? '') !== 'Success') {
        jsonError('Payment not completed. Please complete payment before submitting.');
    }

    // Generate unique acknowledgment number
    $ackNo = 'PAN' . date('Ymd') . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
    $form['ack_no']     = $ackNo;
    $form['user_id']    = $_SESSION['user_id'] ?? null;
    $form['created_at'] = date('Y-m-d H:i:s');

    try {
        $model    = new Application();
        $insertId = $model->create($form);

        // ── Document Storage & Database Insertion ─────────────
        $docMap = [
            'photo'                => ['cat' => 'Photo', 'type' => 'Photo'],
            'signature_file'       => ['cat' => 'Signature', 'type' => 'Signature'],
            'aadhaar_file'         => ['cat' => 'Identity Proof', 'type' => 'Aadhaar Card'],
            'pan_copy_file'        => ['cat' => 'Existing PAN Copy', 'type' => 'Old PAN Card'],
            'supporting_doc'       => ['cat' => 'Supporting Document', 'type' => 'Correction Proof'],
            'birth_certificate'    => ['cat' => 'DOB Proof', 'type' => $form['dob_proof_type'] ?? 'DOB Proof'],
            'guardian_aadhaar'     => ['cat' => 'Guardian Aadhaar', 'type' => 'Aadhaar Card'],
            'id_proof'             => ['cat' => 'Identity Proof', 'type' => $form['id_proof_type'] ?? 'ID Proof'],
            'address_proof'        => ['cat' => 'Address Proof', 'type' => $form['address_proof_type'] ?? 'Address Proof'],
            'proof_of_loss'        => ['cat' => 'Proof of Loss', 'type' => 'FIR / Affidavit'],
            'marriage_certificate' => ['cat' => 'Marriage Certificate', 'type' => 'Marriage Certificate'],
        ];

        $appUploadDir = __DIR__ . "/../storage/documents/{$insertId}/";
        $tempUploadDir = __DIR__ . '/../storage/uploads/';
        
        if (!is_dir($appUploadDir)) {
            mkdir($appUploadDir, 0755, true);
        }

        foreach ($docMap as $field => $meta) {
            if (!empty($form[$field]) && file_exists($tempUploadDir . $form[$field])) {
                $filename = $form[$field];
                $newPath = $appUploadDir . $filename;
                
                // Move file from temp to app directory
                if (rename($tempUploadDir . $filename, $newPath)) {
                    // Save to application_documents table
                    $dbPath = "storage/documents/{$insertId}/" . $filename;
                    $model->saveDocument($insertId, $meta['cat'], $meta['type'], $dbPath);
                }
            }
        }

        // ── PDF Generation (non-fatal) ─────────────────────────
        $pdfFilename = '';
        try {
            $pdfService  = new PdfService();
            $pdfFilename = $pdfService->generate($form);
            $model->savePdfPath($insertId, $pdfFilename);
        } catch (Throwable $pdfErr) {
            error_log('PdfService error: ' . $pdfErr->getMessage());
        }

        // ── API TRACK: Build encrypted redirect payload for PAN portal ─────────
        if ($isApiTrack) {
            $panApi    = new PanApiService();
            $apiResult = $panApi->submit($form, buildPanApiCallbackUrl());

            if ($apiResult['success']) {
                // Save outbound API transaction mapping (AgentTid) before redirect
                $model->updateApiResult($insertId, [
                    'api_status'     => 'Submitted',
                    'api_agent_tid'  => $apiResult['agent_tid'] ?? '',
                    'pan_portal_url' => $apiResult['portal_url'],
                    'status'         => 'Under Review',
                ]);

                // Clear sessions
                unset($_SESSION['pan_form'], $_SESSION['pre_pan'],
                      $_SESSION['payment_status'], $_SESSION['payment_txn_id']);

                jsonOk([
                    'track'          => 'api_track',
                    'ack_no'         => $ackNo,
                    'portal_url'     => $apiResult['portal_url'],
                    'portal_payload' => $apiResult['request_data'],
                    'agent_tid'      => $apiResult['agent_tid'] ?? '',
                    'message'        => 'Payment verified. Redirecting to PAN portal...',
                    'payment_txn'    => $form['payment_txn_id'] ?? '',
                ]);
            } else {
                // API payload generation failed — keep app saved for retry
                $model->updateApiResult($insertId, [
                    'api_status' => 'Failed',
                    'status'     => 'Under Review',
                ]);

                jsonError('Application saved, but instant portal redirect failed: ' . $apiResult['message'] .
                          ' Your ACK No: ' . $ackNo . '. Please contact support.', 500);
            }
        }

        // ── PDF URL (always point to view_pan_form.php) ─────────────
        $pdfUrl = 'view_pan_form.php?id=' . $insertId;

        // Clear sessions
        unset($_SESSION['pan_form'], $_SESSION['pre_pan'],
              $_SESSION['payment_status'], $_SESSION['payment_txn_id']);

        jsonOk([
            'track'    => 'db_track',
            'ack_no'   => $ackNo,
            'pdf_url'  => $pdfUrl,
            'message'  => 'Application submitted successfully! Admin/Operator will review your application.',
        ]);

    } catch (Exception $e) {
        jsonError('Database error: ' . $e->getMessage(), 500);
    }
}
