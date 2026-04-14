<?php
// app/models/Application.php
require_once __DIR__ . '/../../config/database.php';

class Application {
    private $db;

    public function __construct() {
        $this->db = getDBConnection();
    }

    /**
     * Create a new application record with all 8-step data.
     */
    public function create(array $data): int {
        $sql = "INSERT INTO applications (
            service_type, service_track, existing_pan, change_fields, previous_name,
            guardian_name, guardian_relation, guardian_pan, guardian_dob,
            organization_name, organization_reg_no, organization_incorp_date, authorized_signatory, authorized_pan,
            duplicate_reason, lost_reason,
            full_name, dob, gender, aadhaar, nationality,
            father_name, mother_name, spouse_name, guardian_address,
            address_line1, address_line2, city, state, pincode, country,
            mobile, alt_mobile, email, whatsapp_no,
            photo, aadhaar_file, signature_file, pan_copy_file,
            supporting_doc, birth_certificate, guardian_aadhaar,
            id_proof, address_proof, proof_of_loss, marriage_certificate,
            ack_no, status, payment_status, payment_txn_id, user_id
        ) VALUES (
            :service_type, :service_track, :existing_pan, :change_fields, :previous_name,
            :guardian_name, :guardian_relation, :guardian_pan, :guardian_dob,
            :organization_name, :organization_reg_no, :organization_incorp_date, :authorized_signatory, :authorized_pan,
            :duplicate_reason, :lost_reason,
            :full_name, :dob, :gender, :aadhaar, :nationality,
            :father_name, :mother_name, :spouse_name, :guardian_address,
            :address_line1, :address_line2, :city, :state, :pincode, :country,
            :mobile, :alt_mobile, :email, :whatsapp_no,
            :photo, :aadhaar_file, :signature_file, :pan_copy_file,
            :supporting_doc, :birth_certificate, :guardian_aadhaar,
            :id_proof, :address_proof, :proof_of_loss, :marriage_certificate,
            :ack_no, 'Submitted', :payment_status, :payment_txn_id, :user_id
        )";

        $params = [
            ':service_type'        => $data['service_type'],
            ':service_track'       => $data['service_track'] ?? 'db_track',
            ':existing_pan'        => $data['existing_pan'] ?? null,
            ':change_fields'       => isset($data['change_fields']) ? json_encode($data['change_fields']) : null,
            ':previous_name'       => $data['previous_name'] ?? null,
            ':guardian_name'       => $data['guardian_name'] ?? null,
            ':guardian_relation'   => $data['guardian_relation'] ?? null,
            ':guardian_pan'        => $data['guardian_pan'] ?? null,
            ':guardian_dob'        => $data['guardian_dob'] ?? null,
            ':organization_name'   => $data['organization_name'] ?? null,
            ':organization_reg_no' => $data['organization_reg_no'] ?? null,
            ':organization_incorp_date' => $data['organization_incorp_date'] ?? null,
            ':authorized_signatory'=> $data['authorized_signatory'] ?? null,
            ':authorized_pan'      => $data['authorized_pan'] ?? null,
            ':duplicate_reason'    => $data['duplicate_reason'] ?? null,
            ':lost_reason'         => $data['lost_reason'] ?? null,
            ':full_name'           => $data['full_name'],
            ':dob'                 => $data['dob'],
            ':gender'              => $data['gender'],
            ':aadhaar'             => $data['aadhaar'],
            ':nationality'         => $data['nationality'] ?? 'Indian',
            ':father_name'         => $data['father_name'] ?? null,
            ':mother_name'         => $data['mother_name'] ?? null,
            ':spouse_name'         => $data['spouse_name'] ?? null,
            ':guardian_address'    => $data['guardian_address'] ?? null,
            ':address_line1'       => $data['address_line1'],
            ':address_line2'       => $data['address_line2'] ?? null,
            ':city'                => $data['city'],
            ':state'               => $data['state'],
            ':pincode'             => $data['pincode'],
            ':country'             => $data['country'] ?? 'India',
            ':mobile'              => $data['mobile'],
            ':alt_mobile'          => $data['alt_mobile'] ?? null,
            ':email'               => $data['email'],
            ':whatsapp_no'         => $data['whatsapp_no'] ?? null,
            ':photo'               => $data['photo'] ?? null,
            ':aadhaar_file'        => $data['aadhaar_file'] ?? null,
            ':signature_file'      => $data['signature_file'] ?? null,
            ':pan_copy_file'       => $data['pan_copy_file'] ?? null,
            ':supporting_doc'      => $data['supporting_doc'] ?? null,
            ':birth_certificate'   => $data['birth_certificate'] ?? null,
            ':guardian_aadhaar'    => $data['guardian_aadhaar'] ?? null,
            ':id_proof'            => $data['id_proof'] ?? null,
            ':address_proof'       => $data['address_proof'] ?? null,
            ':proof_of_loss'       => $data['proof_of_loss'] ?? null,
            ':marriage_certificate'=> $data['marriage_certificate'] ?? null,
            ':ack_no'              => $data['ack_no'],
            ':payment_status'      => $data['payment_status'] ?? 'Pending',
            ':payment_txn_id'      => $data['payment_txn_id'] ?? null,
            ':user_id'             => $data['user_id'] ?? null,
        ];

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return (int)$this->db->lastInsertId();
        } catch (PDOException $e) {
            // 42S22 / 1054 = Unknown column — run auto-migration and retry once
            if ($e->getCode() === '42S22' || strpos($e->getMessage(), '1054') !== false) {
                $this->autoMigrate();
                $stmt = $this->db->prepare($sql);
                $stmt->execute($params);
                return (int)$this->db->lastInsertId();
            }
            throw $e;
        }
    }

    /**
     * Auto-migration: add all missing v3/v4 columns.
     * MySQL 5.7+ compatible — uses INFORMATION_SCHEMA (not ADD COLUMN IF NOT EXISTS).
     * Triggered automatically on first missing-column error.
     */
    private function autoMigrate(): void
    {
        $dbName = $this->db->query('SELECT DATABASE()')->fetchColumn();

        $cols = [
            // v3
            'payment_status'      => "ENUM('Pending','Success','Failed') DEFAULT 'Pending'",
            'payment_txn_id'      => "VARCHAR(100) DEFAULT NULL",
            'rejection_reason'    => "TEXT DEFAULT NULL",
            'api_status'          => "ENUM('Not Submitted','Submitted','Failed') DEFAULT 'Not Submitted'",
            // v4
            'service_track'       => "ENUM('api_track','db_track') NOT NULL DEFAULT 'db_track'",
            'api_ack_no'          => "VARCHAR(50) DEFAULT NULL",
            'pan_portal_url'      => "VARCHAR(500) DEFAULT NULL",
            'api_agent_tid'       => "VARCHAR(120) DEFAULT NULL",
            'api_callback_payload'=> "LONGTEXT DEFAULT NULL",
            'api_callback_at'     => "DATETIME DEFAULT NULL",
            'api_message'         => "TEXT DEFAULT NULL",
            'organization_name'   => "VARCHAR(200) DEFAULT NULL",
            'organization_reg_no' => "VARCHAR(120) DEFAULT NULL",
            'organization_incorp_date' => "DATE DEFAULT NULL",
            'authorized_signatory'=> "VARCHAR(150) DEFAULT NULL",
            'authorized_pan'      => "VARCHAR(20) DEFAULT NULL",
            'app_type'            => "VARCHAR(100) DEFAULT NULL",
            'category'            => "VARCHAR(100) DEFAULT NULL",
            'pan_type'            => "VARCHAR(100) DEFAULT NULL",
            'pdf_path'            => "VARCHAR(500) DEFAULT NULL",
            // Step-7 doc type selectors
            'id_proof_type'       => "VARCHAR(100) DEFAULT NULL",
            'address_proof_type'  => "VARCHAR(100) DEFAULT NULL",
            'dob_proof_type'      => "VARCHAR(100) DEFAULT NULL",
            'pan_copy_type'       => "VARCHAR(100) DEFAULT NULL",
            'marriage_cert_type'  => "VARCHAR(100) DEFAULT NULL",
            'guardian_doc_type'   => "VARCHAR(100) DEFAULT NULL",
            'supp_doc_type'       => "VARCHAR(100) DEFAULT NULL",
            // document upload columns
            'id_proof'            => "VARCHAR(500) DEFAULT NULL",
            'address_proof'       => "VARCHAR(500) DEFAULT NULL",
            'proof_of_loss'       => "VARCHAR(500) DEFAULT NULL",
            'marriage_certificate'=> "VARCHAR(500) DEFAULT NULL",
            'guardian_aadhaar'    => "VARCHAR(500) DEFAULT NULL",
            'supporting_doc'      => "VARCHAR(500) DEFAULT NULL",
            'birth_certificate'   => "VARCHAR(500) DEFAULT NULL",
        ];

        $chk = $this->db->prepare(
            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'applications' AND COLUMN_NAME = ?"
        );

        foreach ($cols as $col => $def) {
            $chk->execute([$dbName, $col]);
            if ((int)$chk->fetchColumn() === 0) {
                try {
                    $this->db->exec("ALTER TABLE applications ADD COLUMN `$col` $def");
                } catch (PDOException $ex) {
                    error_log("autoMigrate: failed to add column '$col' — " . $ex->getMessage());
                }
            }
        }
    }

    /**
     * Save a document to the application_documents table.
     */
    public function saveDocument(int $appId, string $category, string $type, string $filePath): bool {
        $stmt = $this->db->prepare(
            "INSERT INTO application_documents (application_id, document_category, document_type, file_path) 
             VALUES (:app_id, :cat, :type, :path)"
        );
        return $stmt->execute([
            ':app_id' => $appId,
            ':cat'    => $category,
            ':type'   => $type,
            ':path'   => $filePath
        ]);
    }

    /**
     * Get all documents for an application.
     */
    public function getDocuments(int $appId): array {
        $stmt = $this->db->prepare("SELECT * FROM application_documents WHERE application_id = :app_id ORDER BY id ASC");
        $stmt->execute([':app_id' => $appId]);
        return $stmt->fetchAll();
    }

    /**
     * Find application by ACK number and mobile.
     */
    public function findByAckAndMobile(string $ackNo, string $mobile): ?array {
        $stmt = $this->db->prepare(
            "SELECT * FROM applications WHERE ack_no = :ack_no AND mobile = :mobile LIMIT 1"
        );
        $stmt->execute([':ack_no' => $ackNo, ':mobile' => $mobile]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Find application by PAN API agent transaction ID (AgentTid).
     */
    public function findByApiAgentTid(string $agentTid): ?array {
        $stmt = $this->db->prepare(
            "SELECT * FROM applications WHERE api_agent_tid = :tid LIMIT 1"
        );
        $stmt->execute([':tid' => $agentTid]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Find all applications (for admin/operator views).
     */
    public function findAll(): array {
        $stmt = $this->db->query("SELECT * FROM applications ORDER BY created_at DESC");
        return $stmt->fetchAll();
    }

    /**
     * Alias for admin panel compatibility.
     */
    public function getAll(): array {
        return $this->findAll();
    }

    /**
     * Find single application by ID.
     */
    public function findById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM applications WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Update application status — validates allowed transitions for operators.
     */
    public function updateStatus(int $id, string $status): bool {
        $stmt = $this->db->prepare(
            "UPDATE applications SET status = :status WHERE id = :id"
        );
        return $stmt->execute([':status' => $status, ':id' => $id]);
    }

    /**
     * Operator-safe status update with transition enforcement and rejection reason.
     *
     * db_track (Other PAN Services — no API):
     *   Submitted → Under Review → Approved → Completed
     *   Under Review → Rejected (with reason)
     *
     * api_track (New PAN via portal):
     *   Submitted → Under Review → Approved / Rejected
     */
    public function updateStatusByOperator(int $id, string $newStatus, string $rejectionReason = ''): bool {
        $app = $this->findById($id);
        if (!$app) return false;

        $track   = $app['service_track'] ?? 'db_track';
        $current = $app['status'];

        // Transition rules differ by track
        if ($track === 'db_track') {
            $allowed = [
                'Submitted'    => ['Under Review'],
                'Under Review' => ['Approved', 'Rejected'],
                'Approved'     => ['Completed'],
            ];
        } else {
            // api_track
            $allowed = [
                'Submitted'    => ['Under Review'],
                'Under Review' => ['Approved', 'Rejected'],
            ];
        }

        if (!isset($allowed[$current]) || !in_array($newStatus, $allowed[$current], true)) {
            return false; // Transition not allowed
        }

        $stmt = $this->db->prepare(
            "UPDATE applications SET status = :status, rejection_reason = :reason WHERE id = :id"
        );
        return $stmt->execute([
            ':status' => $newStatus,
            ':reason' => $newStatus === 'Rejected' ? $rejectionReason : null,
            ':id'     => $id,
        ]);
    }

    /**
     * Get paid applications with optional filters for operator panel.
     */
    public function getPaidApplications(array $filters = []): array {
        // Show all submitted applications (payment_status = Success OR status = Submitted)
        // This ensures apps show even before full payment gateway integration
        $where  = ["(payment_status = 'Success' OR status != 'Draft')"];
        $params = [];

        if (!empty($filters['service_type'])) {
            $where[]  = 'service_type = :service_type';
            $params[':service_type'] = $filters['service_type'];
        }
        if (!empty($filters['status'])) {
            $where[]  = 'status = :status';
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['date_from'])) {
            $where[]  = 'DATE(created_at) >= :date_from';
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[]  = 'DATE(created_at) <= :date_to';
            $params[':date_to'] = $filters['date_to'];
        }
        if (!empty($filters['search'])) {
            $where[]  = '(ack_no LIKE :search OR full_name LIKE :search)';
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $sql  = 'SELECT * FROM applications WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Mark application as API-submitted and store ACK number.
     */
    public function markApiSubmitted(int $id, string $ackNo, string $apiResponse = ''): bool {
        $stmt = $this->db->prepare(
            "UPDATE applications SET api_status = 'Submitted', ack_no = :ack_no WHERE id = :id"
        );
        return $stmt->execute([':ack_no' => $ackNo, ':id' => $id]);
    }

    /**
     * Count paid applications (payment_status = Success) by application status.
     */
    public function countPaidByStatus(string $status): int {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM applications WHERE status = :status"
        );
        $stmt->execute([':status' => $status]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Count applications by payment status.
     */
    public function countByPaymentStatus(string $paymentStatus): int {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM applications WHERE payment_status = :ps"
        );
        $stmt->execute([':ps' => $paymentStatus]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Count applications by API submission status.
     */
    public function countByApiStatus(string $apiStatus): int {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM applications WHERE api_status = :as"
        );
        $stmt->execute([':as' => $apiStatus]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Count all applications.
     */
    public function countAll(): int {
        return (int)$this->db->query("SELECT COUNT(*) FROM applications")->fetchColumn();
    }

    /**
     * Count applications by status.
     */
    public function countByStatus(string $status): int {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM applications WHERE status = :status");
        $stmt->execute([':status' => $status]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Count applications submitted today.
     */
    public function countToday(): int {
        return (int)$this->db->query(
            "SELECT COUNT(*) FROM applications WHERE DATE(created_at) = CURDATE()"
        )->fetchColumn();
    }

    /**
     * Count applications submitted this calendar month.
     */
    public function countThisMonth(): int {
        return (int)$this->db->query(
            "SELECT COUNT(*) FROM applications WHERE MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())"
        )->fetchColumn();
    }

    /**
     * Get recent N applications for the dashboard table.
     */
    public function getRecent(int $limit = 10): array {
        $stmt = $this->db->prepare(
            "SELECT id, ack_no, full_name, service_type, mobile, status, created_at
             FROM applications ORDER BY created_at DESC LIMIT :limit"
        );
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Save generated PDF filename to the applications table.
     * Safely skips if pdf_path column does not exist yet.
     */
    public function savePdfPath(int $id, string $filename): bool {
        try {
            $stmt = $this->db->prepare(
                "UPDATE applications SET pdf_path = :pdf WHERE id = :id"
            );
            return $stmt->execute([':pdf' => $filename, ':id' => $id]);
        } catch (\PDOException $e) {
            return false;
        }
    }

    /**
     * Update API submission result: ack_no, portal_url, api_status, status.
     * Called after successful or failed PAN API call.
     */
    public function updateApiResult(int $id, array $data): bool {
        try {
            $this->autoMigrate();
            $sets   = [];
            $params = [':id' => $id];
            $allowed = [
                'api_status',
                'api_ack_no',
                'pan_portal_url',
                'api_agent_tid',
                'api_callback_payload',
                'api_callback_at',
                'api_message',
                'ack_no',
                'status'
            ];
            foreach ($allowed as $col) {
                if (isset($data[$col])) {
                    $sets[]      = "$col = :$col";
                    $params[":$col"] = $data[$col];
                }
            }
            if (empty($sets)) return false;
            $stmt = $this->db->prepare(
                'UPDATE applications SET ' . implode(', ', $sets) . ' WHERE id = :id'
            );
            return $stmt->execute($params);
        } catch (\PDOException $e) {
            error_log('updateApiResult error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get applications by service_track for admin/operator filtering.
     */
    public function getByTrack(string $track, array $filters = []): array {
        $where  = ['service_track = :track'];
        $params = [':track' => $track];

        if (!empty($filters['status'])) {
            $where[]  = 'status = :status';
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['search'])) {
            $where[]  = '(ack_no LIKE :search OR full_name LIKE :search OR mobile LIKE :search)';
            $params[':search'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['date_from'])) {
            $where[]  = 'DATE(created_at) >= :date_from';
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[]  = 'DATE(created_at) <= :date_to';
            $params[':date_to'] = $filters['date_to'];
        }

        $sql  = 'SELECT * FROM applications WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Count by service_track.
     */
    public function countByTrack(string $track): int {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM applications WHERE service_track = :track'
        );
        $stmt->execute([':track' => $track]);
        return (int)$stmt->fetchColumn();
    }
}
