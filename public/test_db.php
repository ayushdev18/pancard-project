<?php
require_once __DIR__ . '/../app/models/Application.php';
$model = new Application();
$form = [
    'service_type' => 'Apply New PAN Card',
    'full_name' => 'Test User',
    'dob' => '1990-01-01',
    'mobile' => '9999999999',
    'email' => 'test@example.com',
    'ack_no' => 'TEST12345',
    'gender' => '',
    'aadhaar' => '',
    'address_line1' => '',
    'city' => '',
    'state' => '',
    'pincode' => '',
];
try {
    $id = $model->create($form);
    echo "Success! ID: $id\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
