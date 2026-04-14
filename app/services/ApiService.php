<?php
// app/services/ApiService.php

class ApiService {
    // Dummy API Service to generate Acknowledgment Number
    public function generateAckNumber() {
        // Example format: PAN-20231025-123456
        $datePart = date('Ymd');
        $randomPart = mt_rand(100000, 999999);
        return "PAN-" . $datePart . "-" . $randomPart;
    }

    // Dummy method to simulate API submission
    public function submitApplicationToGov($data) {
        // Simulate API delay
        // sleep(1);
        
        // In a real scenario, this would send data to a gov portal
        // Return success response
        return [
            'status' => 'success',
            'message' => 'Application received by external API',
            'api_ref' => bin2hex(random_bytes(8))
        ];
    }
}
