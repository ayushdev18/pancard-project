<?php
/**
 * public/view_pan_form.php
 * Renders the NSDL Form 49A HTML template for a given application ID.
 * Access: /public/view_pan_form.php?id=123
 * Access: /public/view_pan_form.php?id=123&print=1  (auto-prints)
 *
 * - Admin/Operator can view any application PDF.
 * - Users can only view their own applications.
 */

session_start();
require_once __DIR__ . '/../config/database.php';

// ── Authentication ────────────────────────────────────────
$isAdmin    = ($_SESSION['role'] ?? ($_SESSION['user_role'] ?? '')) === 'admin';
$isOperator = ($_SESSION['role'] ?? ($_SESSION['user_role'] ?? '')) === 'operator';
$userId     = $_SESSION['user_id'] ?? null;

if (!$userId && !$isAdmin && !$isOperator) {
    header('Location: login.php');
    exit;
}

// ── Get application ID ────────────────────────────────────
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    die('<b>Error:</b> Application ID is required.');
}

// ── Fetch from DB ─────────────────────────────────────────
try {
    $pdo  = getDBConnection();
    $stmt = $pdo->prepare('SELECT * FROM applications WHERE id = ?');
    $stmt->execute([$id]);
    $app  = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die('<b>Database Error:</b> ' . htmlspecialchars($e->getMessage()));
}

if (!$app) {
    die('<b>Not found:</b> Application #' . $id . ' does not exist.');
}

// ── Access control: user can only see their own ────────────
if (!$isAdmin && !$isOperator) {
    if ((int)($app['user_id'] ?? -1) !== (int)$userId) {
        http_response_code(403);
        die('<b>Access Denied.</b> You can only view your own applications.');
    }
}

// ── Render the HTML template ──────────────────────────────
require_once __DIR__ . '/../templates/pan_forms/form49a_html.php';
