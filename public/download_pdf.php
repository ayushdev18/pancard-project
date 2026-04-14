<?php
/**
 * public/download_pdf.php
 * Secure PDF download/view endpoint.
 * - Pan form PDFs (pan_forms/): admin or operator only
 * - Receipt PDFs (uploads/): any logged-in user
 */
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

$file   = basename($_GET['file'] ?? '');
$inline = (($_GET['action'] ?? '') === 'view');

if (empty($file) || !preg_match('/^[A-Za-z0-9_\-]+\.pdf$/', $file)) {
    http_response_code(400);
    echo '<h3 style="font-family:sans-serif;text-align:center;margin:60px;color:#888">Invalid file request.</h3>';
    exit;
}

// Determine which storage directory
$panFormsDir = realpath(__DIR__ . '/../storage/pan_forms/');
$uploadsDir  = realpath(__DIR__ . '/../storage/uploads/');

$fullPanForm = $panFormsDir . DIRECTORY_SEPARATOR . $file;
$fullUpload  = $uploadsDir  . DIRECTORY_SEPARATOR . $file;

if ($panFormsDir && file_exists($fullPanForm) && strpos(realpath($fullPanForm), $panFormsDir) === 0) {
    // PAN form PDF — admin/operator only
    $role = $_SESSION['role'] ?? '';
    if (!in_array($role, ['admin','operator'])) {
        http_response_code(403);
        echo '<h3 style="font-family:sans-serif;text-align:center;margin:60px;color:red">Access denied. Admin/Operator only.</h3>';
        exit;
    }
    $full = $fullPanForm;
} elseif ($uploadsDir && file_exists($fullUpload) && strpos(realpath($fullUpload), $uploadsDir) === 0) {
    $full = $fullUpload;
} else {
    http_response_code(404);
    echo '<h3 style="font-family:sans-serif;text-align:center;margin:60px;color:#888">PDF not found. <a href="javascript:history.back()">Go Back</a></h3>';
    exit;
}

$disposition = $inline ? 'inline' : 'attachment';
header('Content-Type: application/pdf');
header('Content-Disposition: ' . $disposition . '; filename="' . $file . '"');
header('Content-Length: ' . filesize($full));
header('Cache-Control: private, no-cache');
readfile($full);
exit;

