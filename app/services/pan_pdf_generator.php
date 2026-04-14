<?php
/**
 * app/services/pan_pdf_generator.php
 * Wrapper: fetch application from DB → generate Form-49A style PDF → return filename
 * Usage: require_once this file, then call generatePanPdf($appId)
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/PdfService.php';

function generatePanPdf(int $appId): string
{
    $pdo  = getDBConnection();
    $stmt = $pdo->prepare('SELECT * FROM applications WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $appId]);
    $app  = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$app) throw new RuntimeException("Application #$appId not found.");

    $pdfService = new PdfService();
    $filename   = $pdfService->generate($app);

    // Save path to DB
    try {
        $upd = $pdo->prepare('UPDATE applications SET pdf_path = :pdf WHERE id = :id');
        $upd->execute([':pdf' => $filename, ':id' => $appId]);
    } catch (PDOException $e) {
        error_log('pan_pdf_generator: db update failed: ' . $e->getMessage());
    }

    return $filename;
}

// ── If called directly via HTTP (admin/operator only) ──────────
if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    header('Content-Type: application/json');

    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin','operator'])) {
        http_response_code(403);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }

    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid application ID']);
        exit;
    }

    try {
        $filename = generatePanPdf($id);
        echo json_encode(['success' => true, 'filename' => $filename,
                          'url' => '../public/download_pdf.php?file=' . urlencode($filename) . '&action=view']);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}
