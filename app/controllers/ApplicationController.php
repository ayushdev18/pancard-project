<?php
// app/controllers/ApplicationController.php
require_once __DIR__ . '/../models/Application.php';
require_once __DIR__ . '/../services/ApiService.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$action = $_GET['action'] ?? '';

$controller = new ApplicationController();

switch ($action) {
    case 'submit':
        $controller->submit();
        break;
    case 'track':
        $controller->track();
        break;
    default:
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
        exit;
}

class ApplicationController {
    private $applicationModel;
    private $apiService;

    public function __construct() {
        $this->applicationModel = new Application();
        $this->apiService = new ApiService();
    }

    public function submit() {
        header('Content-Type: application/json');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
            return;
        }

        // Validate required fields
        $required_fields = ['service_type', 'full_name', 'dob', 'gender', 'aadhaar', 'mobile', 'email', 'address'];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                echo json_encode(['status' => 'error', 'message' => "Field $field is required"]);
                return;
            }
        }

        // Handle File Uploads
        $uploadDir = __DIR__ . '/../../storage/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        if (!isset($_FILES['photo']) || !isset($_FILES['aadhaar_file'])) {
             echo json_encode(['status' => 'error', 'message' => 'Please upload both photo and Aadhaar copy.']);
             return;
        }

        $photoPath = $this->uploadFile($_FILES['photo'], $uploadDir, 'photo_', ['image/jpeg', 'image/png']);
        $aadhaarPath = $this->uploadFile($_FILES['aadhaar_file'], $uploadDir, 'aadhaar_', ['image/jpeg', 'image/png', 'application/pdf']);

        if (!$photoPath || !$aadhaarPath) {
            echo json_encode(['status' => 'error', 'message' => 'File upload failed or invalid file format. Allow JPG, PNG, PDF.']);
            return;
        }

        // Generate Acknowledgment Number
        $ackNo = $this->apiService->generateAckNumber();

        // Prepare data for DB
        $data = [
            'service_type' => $_POST['service_type'],
            'full_name' => trim($_POST['full_name']),
            'dob' => $_POST['dob'],
            'gender' => $_POST['gender'],
            'aadhaar' => $_POST['aadhaar'],
            'mobile' => $_POST['mobile'],
            'email' => $_POST['email'],
            'address' => $_POST['address'],
            'photo' => basename($photoPath),
            'aadhaar_file' => basename($aadhaarPath),
            'ack_no' => $ackNo,
            'user_id' => isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null
        ];

        // Save to DB
        try {
            $this->applicationModel->create($data);
            
            // Call Dummy external API
            $this->apiService->submitApplicationToGov($data);

            echo json_encode([
                'status' => 'success',
                'message' => 'Application submitted successfully.',
                'ack_no' => $ackNo
            ]);
        } catch (\Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
        }
    }

    public function track() {
        header('Content-Type: application/json');
        
        $ack_no = trim($_GET['ack_no'] ?? '');
        $mobile = trim($_GET['mobile'] ?? '');

        if (empty($ack_no) || empty($mobile)) {
            echo json_encode(['status' => 'error', 'message' => 'Acknowledgment number and mobile number are required.']);
            return;
        }

        $app = $this->applicationModel->findByAckAndMobile($ack_no, $mobile);

        if ($app) {
            echo json_encode([
                'status' => 'success',
                'data' => [
                    'ack_no' => $app['ack_no'],
                    'full_name' => $app['full_name'],
                    'service_type' => $app['service_type'],
                    'app_status' => $app['status'], 
                    'created_at' => date('d M Y', strtotime($app['created_at']))
                ]
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'No application found with the provided details.']);
        }
    }

    private function uploadFile($file, $uploadDir, $prefix, $allowedTypes) {
        if (!isset($file['error']) || is_array($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }

        if (!in_array($file['type'], $allowedTypes)) {
            return false;
        }

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid($prefix) . '.' . $ext;
        $destPath = $uploadDir . $filename;

        if (move_uploaded_file($file['tmp_name'], $destPath)) {
            return $destPath;
        }

        return false;
    }
}
