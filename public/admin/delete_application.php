<?php
/**
 * admin/delete_application.php
 * Only admins can delete applications.
 */
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Access denied. Admin only.");
}

require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    
    if ($id > 0) {
        try {
            $pdo = getDBConnection();
            
            // First get the application to see if we need to delete files
            $stmt = $pdo->prepare("SELECT * FROM applications WHERE id = ?");
            $stmt->execute([$id]);
            $app = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($app) {
                // Delete associated uploaded files (photo, sig, docs, etc)
                $uploadsDir = __DIR__ . '/../storage/uploads/';
                $filesToDelete = [
                    $app['photo'], $app['signature_file'], $app['aadhaar_file'],
                    $app['pan_copy_file'], $app['supporting_doc'], $app['birth_certificate'],
                    $app['guardian_aadhaar'], $app['id_proof'], $app['address_proof'],
                    $app['proof_of_loss'], $app['marriage_certificate']
                ];
                
                foreach ($filesToDelete as $file) {
                    if (!empty($file) && file_exists($uploadsDir . $file)) {
                        @unlink($uploadsDir . $file);
                    }
                }
                
                // Delete associated PDF if it exists
                if (!empty($app['pdf_path'])) {
                    $pdfFile = __DIR__ . '/../' . ltrim($app['pdf_path'], '/');
                    if (file_exists($pdfFile)) {
                        @unlink($pdfFile);
                    }
                }
                
                // Delete the DB record
                $delStmt = $pdo->prepare("DELETE FROM applications WHERE id = ?");
                $delStmt->execute([$id]);
                
                $_SESSION['flash_success'] = "Application #$id has been permanently deleted.";
            } else {
                $_SESSION['flash_error'] = "Application not found.";
            }
        } catch (PDOException $e) {
            $_SESSION['flash_error'] = "Error deleting application: " . $e->getMessage();
        }
    }
}

header("Location: applications.php");
exit;
