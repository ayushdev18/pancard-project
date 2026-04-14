<?php
/**
 * public/view_pdf.php
 * Secure session-protected PAN form viewer.
 * Login required — prevents direct URL access by non-authenticated users.
 */
session_start();

// ── Auth: must be logged-in user, operator, or admin ─────────────
$isUser     = isset($_SESSION['user_id']);
$isStaff    = isset($_SESSION['user_id']) && in_array($_SESSION['role'] ?? '', ['operator', 'admin']);

if (!$isUser) {
    header("Location: login.php?redirect=" . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

$file    = basename($_GET['file'] ?? '');  // basename prevents path traversal
$pdfDir  = __DIR__ . '/../storage/pdfs/';
$fullPath = $pdfDir . $file;

// ── Validate file ─────────────────────────────────────────────────
if (empty($file) || !preg_match('/^[A-Za-z0-9_\-]+\.html$/', $file) || !file_exists($fullPath)) {
    http_response_code(404);
    die('<h3 style="font-family:sans-serif;text-align:center;margin-top:60px;color:#888;">
        Form not found. <a href="javascript:history.back()">Go Back</a>
    </h3>');
}

// ── Read and serve the HTML form ──────────────────────────────────
$content = file_get_contents($fullPath);

// Inject a back button into the no-print toolbar that's already in the HTML
$backBtn = '<a href="javascript:history.back()" style="background:#6B7280;color:#fff;border:none;padding:10px 16px;border-radius:6px;font-size:13px;font-weight:bold;cursor:pointer;text-decoration:none;margin-right:8px;">← Back</a>';
$content = str_replace('<div class="no-print"', '<div class="no-print" style="display:flex;align-items:center;">' . $backBtn . '<div style="display:contents;"', $content);
$content = str_replace('</div></div>', '</div></div>', $content); // keep structure

echo $content;
