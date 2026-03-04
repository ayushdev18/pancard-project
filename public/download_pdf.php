<?php
/**
 * public/download_pdf.php
 * Secure, session-protected PDF download endpoint.
 * Requires user to be logged in (user, operator, or admin).
 */
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

// Sanitize — basename() prevents path traversal
$file    = basename($_GET['file'] ?? '');
$inline  = (($_GET['action'] ?? '') === 'view');   // ?action=view → display inline
$pdfDir  = realpath(__DIR__ . '/../storage/pan_forms/');
$full    = $pdfDir . DIRECTORY_SEPARATOR . $file;

// Validate: must be a .pdf inside the correct directory
if (empty($file)
    || !preg_match('/^[A-Za-z0-9_\-]+\.pdf$/', $file)
    || !file_exists($full)
    || strpos(realpath($full), $pdfDir) !== 0) {

    http_response_code(404);
    echo '<h3 style="font-family:sans-serif;text-align:center;margin:60px;color:#888">'
        . 'PDF not found. <a href="javascript:history.back()">Go Back</a></h3>';
    exit;
}

$disposition = $inline ? 'inline' : 'attachment';
header('Content-Type: application/pdf');
header('Content-Disposition: ' . $disposition . '; filename="' . $file . '"');
header('Content-Length: ' . filesize($full));
header('Cache-Control: private, no-cache');
readfile($full);
exit;
