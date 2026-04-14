<?php
require_once __DIR__ . '/../config/database.php';
try {
    $db = getDBConnection();
    $stmt = $db->exec("DELETE FROM users WHERE email IN ('admin@pancardservices.local', 'operator@pancardservices.local')");
    echo "Deleted $stmt rows.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
