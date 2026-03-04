<?php
// app/services/PanApiService.php
// PAN API abstraction — mock by default, real API when PAN_API_MOCK=false

require_once __DIR__ . '/../../config/database.php';

class PanApiService
{
    private bool  $mockMode;
    private string $apiUrl;
    private string $apiKey;

    public function __construct()
    {
        loadEnv(__DIR__ . '/../../.env');
        $this->mockMode = ($_ENV['PAN_API_MOCK'] ?? 'true') === 'true';
        $this->apiUrl   = $_ENV['PAN_API_URL']  ?? '';
        $this->apiKey   = $_ENV['PAN_API_KEY']  ?? '';
    }

    /**
     * Submit application to PAN API (NSDL/UTIITSL).
     * Returns array: ['success'=>bool, 'ack_no'=>string, 'portal_url'=>string, 'message'=>string]
     */
    public function submit(array $form): array
    {
        if ($this->mockMode) {
            return $this->mockSubmit($form);
        }

        return $this->realSubmit($form);
    }

    // ── Mock Response (sandbox / dev mode) ──────────────────────
    private function mockSubmit(array $form): array
    {
        // Simulate slight delay
        usleep(500000); // 0.5s

        $mockAck = 'NSDL' . date('Ymd') . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));

        return [
            'success'    => true,
            'ack_no'     => $mockAck,
            'portal_url' => 'https://www.onlineservices.nsdl.com/paam/endUserRegisterContact.html',
            'message'    => '[MOCK] Application submitted to PAN portal successfully.',
        ];
    }

    // ── Real API Call ────────────────────────────────────────────
    private function realSubmit(array $form): array
    {
        if (empty($this->apiUrl) || empty($this->apiKey)) {
            return [
                'success' => false,
                'ack_no'  => '',
                'portal_url' => '',
                'message' => 'PAN API not configured. Set PAN_API_URL and PAN_API_KEY in .env',
            ];
        }

        $payload = [
            'service_type' => $form['service_type'] ?? '',
            'full_name'    => $form['full_name']    ?? '',
            'dob'          => $form['dob']          ?? '',
            'gender'       => $form['gender']       ?? '',
            'aadhaar'      => $form['aadhaar']      ?? '',
            'father_name'  => $form['father_name']  ?? '',
            'mobile'       => $form['mobile']       ?? '',
            'email'        => $form['email']        ?? '',
            'address'      => trim(
                ($form['address_line1'] ?? '') . ' ' .
                ($form['address_line2'] ?? '') . ', ' .
                ($form['city'] ?? '') . ', ' .
                ($form['state'] ?? '') . ' - ' .
                ($form['pincode'] ?? '')
            ),
            'existing_pan' => $form['existing_pan'] ?? '',
        ];

        $ch = curl_init($this->apiUrl);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'X-API-Key: ' . $this->apiKey,
            ],
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($curlErr || $httpCode !== 200) {
            error_log("PAN API error: HTTP $httpCode, cURL: $curlErr");
            return [
                'success'    => false,
                'ack_no'     => '',
                'portal_url' => '',
                'message'    => "PAN API call failed (HTTP $httpCode). " . ($curlErr ?: ''),
            ];
        }

        $data = json_decode($response, true);

        if (empty($data['ack_no'])) {
            return [
                'success'    => false,
                'ack_no'     => '',
                'portal_url' => '',
                'message'    => 'PAN API returned invalid response: ' . $response,
            ];
        }

        return [
            'success'    => true,
            'ack_no'     => $data['ack_no'],
            'portal_url' => $data['portal_url'] ?? '',
            'message'    => $data['message'] ?? 'Application submitted.',
        ];
    }
}
