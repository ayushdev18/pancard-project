<?php
// public/pan_api_callback.php
// Receives encrypted PAN portal callback, decrypts payload, stores ACK.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../app/models/Application.php';
require_once __DIR__ . '/../app/services/PanApiService.php';

$appModel = new Application();
$panApi   = new PanApiService();

/**
 * Accept either:
 * 1) POST resdata = JSON string
 * 2) Raw JSON body (for server-to-server callbacks)
 */
$rawResdata = '';
if (isset($_POST['resdata']) && $_POST['resdata'] !== '') {
    $rawResdata = (string)$_POST['resdata'];
} else {
    $rawInput = file_get_contents('php://input');
    if ($rawInput !== false && trim($rawInput) !== '') {
        $rawResdata = trim($rawInput);
    }
}

$callback = [];
if ($rawResdata !== '') {
    $callback = json_decode($rawResdata, true);
    if (!is_array($callback)) {
        // In some integrations raw payload may already be a nested array string
        $callback = [];
    }
}

$agentTid = trim((string)($callback['AgentTid'] ?? $callback['agenttid'] ?? ''));
$encPayload = (string)($callback['payload'] ?? '');
$respAuthKey = trim((string)($callback['authkey'] ?? ''));

$decryptedJson = '';
$decrypted = [];
$tranStatus = '';
$nsdlAckNo  = '';
$message    = '';
$isSuccess  = false;
$saveOk     = false;
$app        = null;
$saveError  = '';

if ($encPayload !== '') {
    $decryptedJson = $panApi->decryptCallbackPayload($encPayload, $respAuthKey);
    $decrypted = json_decode($decryptedJson, true) ?: [];
    $tranStatus = trim((string)($decrypted['TranStatus'] ?? ''));
    $nsdlAckNo  = trim((string)($decrypted['NsdlAckNo'] ?? ''));
    $message    = trim((string)($decrypted['Message'] ?? ''));
    $isSuccess  = $panApi->isSuccessStatus($tranStatus);
}

if ($agentTid !== '') {
    $app = $appModel->findByApiAgentTid($agentTid);
}

if ($app) {
    $update = [
        'api_status'           => $isSuccess ? 'Submitted' : 'Failed',
        'status'               => $isSuccess ? 'Completed' : 'Under Review',
        'api_callback_payload' => json_encode([
            'callback'  => $callback,
            'decrypted' => $decrypted,
        ], JSON_UNESCAPED_SLASHES),
        'api_callback_at'      => date('Y-m-d H:i:s'),
        'api_message'          => $message !== '' ? $message : ($isSuccess ? 'Portal callback received.' : 'Portal callback received with failure status.'),
    ];

    // Save official NSDL ACK for instant services.
    if ($nsdlAckNo !== '') {
        $update['api_ack_no'] = $nsdlAckNo;
        $update['ack_no']     = $nsdlAckNo;
    }

    $saveOk = $appModel->updateApiResult((int)$app['id'], $update);
    if (!$saveOk) {
        $saveError = 'Could not update application in database.';
    }
} else {
    $saveError = ($agentTid === '') ? 'Missing AgentTid in callback.' : 'No application found for AgentTid: ' . htmlspecialchars($agentTid);
}

$displayAck = $nsdlAckNo !== '' ? $nsdlAckNo : (($app['ack_no'] ?? '') ?: 'Pending');
$statusText = $isSuccess ? 'Success' : 'Pending / Failed';
$statusColor = $isSuccess ? '#15803d' : '#b45309';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PAN Callback Status</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f8fc;
            color: #1f2937;
        }
        .wrap {
            max-width: 760px;
            margin: 40px auto;
            background: #fff;
            border: 1px solid #dbe5ef;
            border-radius: 14px;
            padding: 24px;
            box-shadow: 0 10px 28px rgba(15, 35, 61, 0.08);
        }
        h2 {
            margin: 0 0 12px;
            color: #0f2f4f;
        }
        .row {
            margin: 10px 0;
            font-size: 15px;
        }
        .label {
            color: #64748b;
            display: inline-block;
            min-width: 180px;
        }
        .value {
            font-weight: 700;
        }
        .status {
            color: <?= json_encode($statusColor) ?>;
        }
        .note {
            margin-top: 16px;
            padding: 12px 14px;
            border-radius: 10px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e3a8a;
            font-size: 14px;
        }
        .warn {
            margin-top: 12px;
            padding: 12px 14px;
            border-radius: 10px;
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
            font-size: 14px;
        }
        .actions {
            margin-top: 18px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn {
            text-decoration: none;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 700;
            display: inline-block;
        }
        .btn-primary { background: #1d4ed8; color: #fff; }
        .btn-secondary { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }
    </style>
</head>
<body>
    <div class="wrap">
        <h2>PAN Portal Callback Processed</h2>

        <div class="row"><span class="label">Transaction Status:</span> <span class="value status"><?= htmlspecialchars($statusText) ?></span></div>
        <div class="row"><span class="label">NSDL ACK No:</span> <span class="value"><?= htmlspecialchars($displayAck) ?></span></div>
        <div class="row"><span class="label">Agent Transaction ID:</span> <span class="value"><?= htmlspecialchars($agentTid !== '' ? $agentTid : 'N/A') ?></span></div>
        <div class="row"><span class="label">Portal Message:</span> <span class="value"><?= htmlspecialchars($message !== '' ? $message : 'No message received') ?></span></div>

        <?php if ($saveOk): ?>
            <div class="note">Callback response decrypted and application updated successfully.</div>
        <?php else: ?>
            <div class="warn"><?= htmlspecialchars($saveError !== '' ? $saveError : 'Callback received, but database update was not completed.') ?></div>
        <?php endif; ?>

        <div class="actions">
            <a class="btn btn-primary" href="track.php">Track Application</a>
            <a class="btn btn-secondary" href="index.php">Back to Home</a>
        </div>
    </div>
</body>
</html>
