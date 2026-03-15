<?php
// public/pan_api_mock_gateway.php
// Mock PAN portal endpoint for local testing when PAN_API_MOCK=true.
// Receives POST "data", decrypts request payload, then posts callback to redirect URL.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../app/services/PanApiService.php';

$panApi = new PanApiService();

$rawData = (string)($_POST['data'] ?? '');
$request = json_decode($rawData, true);

$agentTid = '';
$redirectUrl = 'pan_api_callback.php';
$callbackAuthKey = '';
$callbackPayload = '';
$error = '';

if (!is_array($request)) {
    $error = 'Invalid mock request payload.';
} else {
    $encPayload = (string)($request['payload'] ?? '');
    $callbackAuthKey = trim((string)($request['authkey'] ?? ''));
    $decryptKey = trim((string)($_ENV['PAN_API_ENCRYPTION_KEY'] ?? ''));
    if ($decryptKey === '') {
        $decryptKey = 'MOCK_ENCRYPTION_KEY';
    }

    $portalJson = '';
    if ($encPayload !== '') {
        $portalJson = $panApi->decryptPortalPayload($encPayload, $decryptKey);
    }

    $portal = json_decode($portalJson, true);
    if (!is_array($portal)) {
        $error = 'Could not decrypt portal payload in mock flow.';
    } else {
        $agentTid = trim((string)($portal['transaction']['tid'] ?? ''));
        $redirectUrl = trim((string)($portal['transaction']['redirecturl'] ?? $redirectUrl));
    }
}

if ($agentTid === '') {
    $agentTid = 'AGMOCK' . date('YmdHis');
}

if ($redirectUrl === '') {
    $redirectUrl = 'pan_api_callback.php';
}

if ($callbackAuthKey === '') {
    $callbackAuthKey = trim((string)($_ENV['PAN_API_CALLBACK_DECRYPT_KEY'] ?? $_ENV['PAN_API_ENCRYPTION_KEY'] ?? 'MOCK_ENCRYPTION_KEY'));
}

$mockAckNo = 'NSDL' . date('Ymd') . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
$responsePayload = [
    'TranStatus' => 'SUCCESS',
    'NsdlAckNo'  => $mockAckNo,
    'Message'    => 'Mock PAN portal processed successfully.',
];
$callbackPayload = $panApi->encryptCallbackPayload($responsePayload, $callbackAuthKey);

if ($callbackPayload === '') {
    $error = 'Failed to encrypt mock callback payload.';
}

$resData = json_encode([
    'AgentTid' => $agentTid,
    'payload'  => $callbackPayload,
    'authkey'  => $callbackAuthKey,
], JSON_UNESCAPED_SLASHES);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mock PAN Gateway</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f8fafc; color: #0f172a; padding: 28px; }
        .card {
            max-width: 720px;
            margin: 24px auto;
            background: #fff;
            border: 1px solid #dbe3ef;
            border-radius: 12px;
            padding: 18px;
        }
        .muted { color: #64748b; font-size: 14px; }
        .error { color: #b91c1c; font-weight: 700; }
    </style>
</head>
<body>
    <div class="card">
        <h3>Mock PAN Gateway</h3>
        <?php if ($error !== ''): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
            <p class="muted">Please check PAN_API_MOCK settings and payload encryption keys.</p>
        <?php else: ?>
            <p class="muted">Redirecting to callback endpoint...</p>
            <form id="mockCallbackForm" method="POST" action="<?= htmlspecialchars($redirectUrl) ?>">
                <input type="hidden" name="resdata" value="<?= htmlspecialchars($resData, ENT_QUOTES) ?>">
            </form>
            <script>
                document.getElementById('mockCallbackForm').submit();
            </script>
        <?php endif; ?>
    </div>
</body>
</html>
