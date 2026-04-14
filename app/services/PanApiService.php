<?php
// app/services/PanApiService.php
// Instant PAN flow:
// 1) Get AuthCode
// 2) Build encrypted token/payload
// 3) Post to PAN portal Authorizer endpoint
// 4) Decrypt callback payload and persist ACK

require_once __DIR__ . '/../../config/database.php';

class PanApiService
{
    private bool $mockMode;
    private bool $verifySsl;
    private string $cipher = 'aes-256-cbc';

    private string $authCodeUrl;
    private string $portalUrl;
    private string $callbackUrl;

    private string $clientId;
    private string $clientPassword;
    private string $clientIdStep2;
    private string $encryptionKey;
    private string $requestAuthKey;
    private string $callbackDecryptKey;
    private string $agentId;
    private string $subAgentId;
    private string $scope;

    public function __construct()
    {
        loadEnv(__DIR__ . '/../../.env');

        $this->mockMode           = $this->toBool($_ENV['PAN_API_MOCK'] ?? 'true');
        $this->verifySsl          = $this->toBool($_ENV['PAN_API_VERIFY_SSL'] ?? 'false');
        $this->authCodeUrl        = trim($_ENV['PAN_API_AUTH_CODE_URL'] ?? 'https://emsapi.ieiletds.com/api/v1/Auth/GetAuthCode');
        $this->portalUrl          = trim($_ENV['PAN_API_PORTAL_URL'] ?? 'https://www.ieiletds.com/Auth/Authorizer.aspx');
        $this->callbackUrl        = trim($_ENV['PAN_API_CALLBACK_URL'] ?? '');
        $this->clientId           = trim($_ENV['PAN_API_CLIENT_ID'] ?? '');
        $this->clientPassword     = trim($_ENV['PAN_API_CLIENT_PASSWORD'] ?? '');
        $this->clientIdStep2      = trim($_ENV['PAN_API_CLIENT_ID_STEP2'] ?? $this->clientId);
        $this->encryptionKey      = trim($_ENV['PAN_API_ENCRYPTION_KEY'] ?? '');
        $this->requestAuthKey     = trim($_ENV['PAN_API_AUTHKEY'] ?? '');
        $this->callbackDecryptKey = trim($_ENV['PAN_API_CALLBACK_DECRYPT_KEY'] ?? $this->encryptionKey);
        $this->agentId            = trim($_ENV['PAN_API_AGENT_ID'] ?? '');
        $this->subAgentId         = trim($_ENV['PAN_API_SUBAGENT_ID'] ?? '');
        $this->scope              = trim($_ENV['PAN_API_SCOPE'] ?? '3');
    }

    /**
     * Build redirect payload for PAN portal.
     * Returns:
     * [
     *   success, portal_url, request_data, agent_tid, message
     * ]
     */
    public function submit(array $form, string $callbackUrl = ''): array
    {
        $agentTid = $this->buildAgentTid($form);
        $redirectUrl = $this->resolveCallbackUrl($callbackUrl);

        if ($this->mockMode) {
            return $this->mockSubmit($agentTid, $redirectUrl);
        }

        return $this->realSubmit($agentTid, $redirectUrl);
    }

    public function decryptCallbackPayload(string $payload, string $authKey = ''): string
    {
        $key = $this->normalizeKey($authKey !== '' ? $authKey : $this->callbackDecryptKey);
        if ($key === '') {
            return '';
        }
        $decoded = $this->base64UrlDecode($payload);
        if ($decoded === '') {
            return '';
        }
        $iv = str_repeat('0', openssl_cipher_iv_length($this->cipher));
        $plain = openssl_decrypt($decoded, $this->cipher, $key, 0, $iv);
        return $plain === false ? '' : $plain;
    }

    public function decryptPortalPayload(string $payload, string $key = ''): string
    {
        $decKey = $this->normalizeKey($key !== '' ? $key : $this->encryptionKey);
        if ($decKey === '') {
            return '';
        }
        $decoded = $this->base64UrlDecode($payload);
        if ($decoded === '') {
            return '';
        }
        $iv = str_repeat('0', openssl_cipher_iv_length($this->cipher));
        $plain = openssl_decrypt($decoded, $this->cipher, $decKey, 0, $iv);
        return $plain === false ? '' : $plain;
    }

    public function encryptCallbackPayload(array $payload, string $key = ''): string
    {
        $encKey = $this->normalizeKey($key !== '' ? $key : $this->callbackDecryptKey);
        if ($encKey === '') {
            return '';
        }
        $iv = str_repeat('0', openssl_cipher_iv_length($this->cipher));
        $raw = openssl_encrypt(json_encode($payload, JSON_UNESCAPED_SLASHES), $this->cipher, $encKey, 0, $iv);
        if ($raw === false) {
            return '';
        }
        return $this->base64UrlEncode($raw);
    }

    public function isSuccessStatus(string $tranStatus): bool
    {
        $s = strtoupper(trim($tranStatus));
        return in_array($s, ['SUCCESS', 'S', '1', 'Y', 'COMPLETED'], true);
    }

    private function mockSubmit(string $agentTid, string $redirectUrl): array
    {
        $payload = [
            'transaction' => [
                'tid'         => $agentTid,
                'agentid'     => $this->agentId !== '' ? $this->agentId : 'MOCK_AGENT',
                'subagentid'  => $this->subAgentId !== '' ? $this->subAgentId : 'MOCK_SUBAGENT',
                'scope'       => $this->scope !== '' ? $this->scope : '3',
                'redirecturl' => $redirectUrl,
            ],
        ];

        $encKey = $this->normalizeKey($this->encryptionKey !== '' ? $this->encryptionKey : 'MOCK_ENCRYPTION_KEY');
        $cbKey  = $this->callbackDecryptKey !== '' ? $this->callbackDecryptKey : $this->encryptionKey;
        $tokenPlain = base64_encode(($this->clientIdStep2 !== '' ? $this->clientIdStep2 : 'MOCK_CLIENT') . ':MOCK_AUTH_CODE');

        $token = $this->encryptRaw($tokenPlain, $encKey);
        $encPayload = $this->encryptRaw(json_encode($payload, JSON_UNESCAPED_SLASHES), $encKey);

        if ($token === '' || $encPayload === '') {
            return [
                'success'      => false,
                'portal_url'   => '',
                'request_data' => '',
                'agent_tid'    => $agentTid,
                'message'      => 'Mock encryption failed.',
            ];
        }

        $requestData = json_encode([
            'token'   => $token,
            'payload' => $encPayload,
            'authkey' => $this->requestAuthKey !== '' ? $this->requestAuthKey : $cbKey,
        ], JSON_UNESCAPED_SLASHES);

        $mockUrl = preg_replace('/pan_api_callback\.php$/i', 'pan_api_mock_gateway.php', $redirectUrl);
        if ($mockUrl === null || $mockUrl === '' || $mockUrl === $redirectUrl) {
            $mockUrl = 'pan_api_mock_gateway.php';
        }

        return [
            'success'      => true,
            'portal_url'   => $mockUrl,
            'request_data' => $requestData,
            'agent_tid'    => $agentTid,
            'message'      => '[MOCK] Redirect payload generated successfully.',
        ];
    }

    private function realSubmit(string $agentTid, string $redirectUrl): array
    {
        if (
            $this->clientId === '' ||
            $this->clientPassword === '' ||
            $this->clientIdStep2 === '' ||
            $this->encryptionKey === '' ||
            $this->requestAuthKey === '' ||
            $this->agentId === '' ||
            $this->subAgentId === '' ||
            $this->authCodeUrl === '' ||
            $this->portalUrl === '' ||
            $redirectUrl === ''
        ) {
            return [
                'success'      => false,
                'portal_url'   => '',
                'request_data' => '',
                'agent_tid'    => $agentTid,
                'message'      => 'PAN API config missing. Check PAN_API_* keys in .env.',
            ];
        }

        $authCodeResult = $this->fetchAuthCode();
        if (!$authCodeResult['success']) {
            return [
                'success'      => false,
                'portal_url'   => '',
                'request_data' => '',
                'agent_tid'    => $agentTid,
                'message'      => $authCodeResult['message'],
            ];
        }

        $encKey = $this->normalizeKey($this->encryptionKey);
        $tokenPlain = base64_encode($this->clientIdStep2 . ':' . $authCodeResult['auth_code']);
        $token = $this->encryptRaw($tokenPlain, $encKey);
        if ($token === '') {
            return [
                'success'      => false,
                'portal_url'   => '',
                'request_data' => '',
                'agent_tid'    => $agentTid,
                'message'      => 'Failed to encrypt PAN API token.',
            ];
        }

        $payload = [
            'transaction' => [
                'tid'         => $agentTid,
                'agentid'     => $this->agentId,
                'subagentid'  => $this->subAgentId,
                'scope'       => $this->scope,
                'redirecturl' => $redirectUrl,
            ],
        ];

        $encPayload = $this->encryptRaw(json_encode($payload, JSON_UNESCAPED_SLASHES), $encKey);
        if ($encPayload === '') {
            return [
                'success'      => false,
                'portal_url'   => '',
                'request_data' => '',
                'agent_tid'    => $agentTid,
                'message'      => 'Failed to encrypt PAN API payload.',
            ];
        }

        $requestData = json_encode([
            'token'   => $token,
            'payload' => $encPayload,
            'authkey' => $this->requestAuthKey,
        ], JSON_UNESCAPED_SLASHES);

        return [
            'success'      => true,
            'portal_url'   => $this->portalUrl,
            'request_data' => $requestData,
            'agent_tid'    => $agentTid,
            'message'      => 'Redirect payload generated successfully.',
        ];
    }

    private function fetchAuthCode(): array
    {
        $basic = base64_encode($this->clientId . ':' . $this->clientPassword);
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL            => $this->authCodeUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_MAXREDIRS      => 10,
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_CUSTOMREQUEST  => 'POST',
            CURLOPT_POSTFIELDS     => '',
            CURLOPT_HTTPHEADER     => [
                'Content-type: application/x-www-form-urlencoded',
                'Authorization: Basic ' . $basic,
            ],
            CURLOPT_SSL_VERIFYPEER => $this->verifySsl,
            CURLOPT_SSL_VERIFYHOST => $this->verifySsl ? 2 : 0,
        ]);

        $raw = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $err = curl_error($curl);
        curl_close($curl);

        if ($raw === false || $err !== '') {
            return ['success' => false, 'auth_code' => '', 'message' => 'Auth code cURL error: ' . $err];
        }
        if ($httpCode < 200 || $httpCode >= 300) {
            return ['success' => false, 'auth_code' => '', 'message' => 'Auth code HTTP error: ' . $httpCode];
        }

        $json = json_decode($raw, true);
        $authCode = trim((string)($json['AuthCode'] ?? ''));
        if ($authCode === '') {
            return ['success' => false, 'auth_code' => '', 'message' => 'Auth code missing in API response.'];
        }

        return ['success' => true, 'auth_code' => $authCode, 'message' => ''];
    }

    private function buildAgentTid(array $form): string
    {
        $seed = preg_replace('/[^A-Za-z0-9]/', '', (string)($form['ack_no'] ?? ''));
        if ($seed === '') {
            $seed = strtoupper(substr(bin2hex(random_bytes(6)), 0, 12));
        }
        return 'AG' . date('YmdHis') . substr($seed, -8);
    }

    private function resolveCallbackUrl(string $callbackUrl): string
    {
        $url = trim($callbackUrl);
        if ($url !== '') {
            return $url;
        }
        return $this->callbackUrl;
    }

    private function encryptRaw(string $plain, string $key): string
    {
        if ($plain === '' || $key === '') {
            return '';
        }
        $iv = str_repeat('0', openssl_cipher_iv_length($this->cipher));
        $enc = openssl_encrypt($plain, $this->cipher, $key, 0, $iv);
        if ($enc === false) {
            return '';
        }
        return $this->base64UrlEncode($enc);
    }

    private function normalizeKey(string $key): string
    {
        return trim($key);
    }

    private function base64UrlEncode(string $input): string
    {
        return strtr($input, '+/=', '-_$');
    }

    private function base64UrlDecode(string $input): string
    {
        if ($input === '') {
            return '';
        }
        $decoded = strtr(trim($input), ['-' => '+', '_' => '/', '$' => '=']);
        $decoded = preg_replace('/\s+/', '', $decoded);
        $padLen = strlen($decoded) % 4;
        if ($padLen > 0) {
            $decoded .= str_repeat('=', 4 - $padLen);
        }
        return $decoded;
    }

    private function toBool(string $v): bool
    {
        return in_array(strtolower(trim($v)), ['1', 'true', 'yes', 'on'], true);
    }
}
