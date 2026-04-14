<?php
require_once __DIR__ . '/../config/database.php';

try {
    $db = getDBConnection();
    
    // 1. Delete the old test user
    $stmtDel = $db->exec("DELETE FROM users WHERE email = 'admin@instantepan.com'");
    echo "Deleted $stmtDel old test users.<br>";

    // 2. Insert the new main admin from .env constants
    $name = ADMIN_NAME;
    $email = ADMIN_EMAIL;
    $rawPassword = ADMIN_PASSWORD;
    $role = "admin";
    
    if (empty($email) || empty($rawPassword)) {
        die("ADMIN_EMAIL or ADMIN_PASSWORD not set in .env");
    }
    
    // Check if the user already exists to avoid duplicates
    $checkStmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $checkStmt->execute([$email]);
    if ($checkStmt->fetch()) {
        echo "Admin user $email already exists.<br>";
    } else {
        $hashed = password_hash($rawPassword, PASSWORD_DEFAULT);
        $stmtIns = $db->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        if ($stmtIns->execute([$name, $email, $hashed, $role])) {
            echo "Successfully created Admin account for $email.<br>";
        } else {
            echo "Failed to create Admin account.<br>";
        }
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
