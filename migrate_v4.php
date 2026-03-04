<?php
// migrate_v4.php — Run once to apply v4 DB migration
// Access: http://localhost/pancard-project/migrate_v4.php

require_once __DIR__ . '/config/database.php';

$pdo = getDBConnection();
$results = [];

$migrations = [
    "ALTER TABLE applications ADD COLUMN IF NOT EXISTS service_track ENUM('api_track','db_track') NOT NULL DEFAULT 'db_track' AFTER service_type",
    "ALTER TABLE applications ADD COLUMN IF NOT EXISTS app_type VARCHAR(100) DEFAULT NULL",
    "ALTER TABLE applications ADD COLUMN IF NOT EXISTS category VARCHAR(100) DEFAULT NULL",
    "ALTER TABLE applications ADD COLUMN IF NOT EXISTS pan_type VARCHAR(100) DEFAULT NULL",
    "ALTER TABLE applications ADD COLUMN IF NOT EXISTS payment_status ENUM('Pending','Success','Failed') DEFAULT 'Pending'",
    "ALTER TABLE applications ADD COLUMN IF NOT EXISTS payment_txn_id VARCHAR(100) DEFAULT NULL",
    "ALTER TABLE applications ADD COLUMN IF NOT EXISTS rejection_reason TEXT DEFAULT NULL",
    "ALTER TABLE applications ADD COLUMN IF NOT EXISTS api_status ENUM('Not Submitted','Submitted','Failed') DEFAULT 'Not Submitted'",
    "ALTER TABLE applications ADD COLUMN IF NOT EXISTS api_ack_no VARCHAR(50) DEFAULT NULL",
    "ALTER TABLE applications ADD COLUMN IF NOT EXISTS pan_portal_url VARCHAR(500) DEFAULT NULL",
    "ALTER TABLE applications ADD COLUMN IF NOT EXISTS pdf_path VARCHAR(500) DEFAULT NULL",
];

foreach ($migrations as $sql) {
    try {
        $pdo->exec($sql);
        $results[] = ['sql' => substr($sql, 0, 80) . '...', 'status' => 'OK ✅'];
    } catch (PDOException $e) {
        // Column may already exist — not fatal
        $results[] = ['sql' => substr($sql, 0, 80) . '...', 'status' => 'Skipped / Already exists'];
    }
}
?>
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>V4 Migration</title>
<style>body{font-family:monospace;padding:30px;background:#0f172a;color:#e2e8f0;}
h1{color:#60a5fa;}table{width:100%;border-collapse:collapse;}
td,th{padding:10px 14px;border:1px solid #334155;text-align:left;}
th{background:#1e293b;}.ok{color:#4ade80;}.skip{color:#fbbf24;}</style>
</head><body>
<h1>🗄️ PAN Card DB — V4 Migration</h1>
<table>
<tr><th>SQL</th><th>Status</th></tr>
<?php foreach ($results as $r): ?>
<tr>
    <td><?= htmlspecialchars($r['sql']) ?></td>
    <td class="<?= str_contains($r['status'], 'OK') ? 'ok' : 'skip' ?>"><?= $r['status'] ?></td>
</tr>
<?php endforeach; ?>
</table>
<p style="color:#4ade80;margin-top:20px;font-size:1.1rem;">✅ Migration complete! Delete this file after running.</p>
</body></html>
