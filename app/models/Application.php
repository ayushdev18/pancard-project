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
            service_type, existing_pan, change_fields, previous_name,
            guardian_name, guardian_relation, guardian_pan, guardian_dob,
            duplicate_reason, lost_reason,
            full_name, dob, gender, aadhaar, nationality,
            father_name, mother_name, spouse_name, guardian_address,
            address_line1, address_line2, city, state, pincode, country,
            mobile, alt_mobile, email, whatsapp_no,
            photo, aadhaar_file, signature_file, pan_copy_file,
            supporting_doc, birth_certificate, guardian_aadhaar,
            id_proof, address_proof, proof_of_loss, marriage_certificate,
            ack_no, status, user_id
        ) VALUES (
            :service_type, :existing_pan, :change_fields, :previous_name,
            :guardian_name, :guardian_relation, :guardian_pan, :guardian_dob,
            :duplicate_reason, :lost_reason,
            :full_name, :dob, :gender, :aadhaar, :nationality,
            :father_name, :mother_name, :spouse_name, :guardian_address,
            :address_line1, :address_line2, :city, :state, :pincode, :country,
            :mobile, :alt_mobile, :email, :whatsapp_no,
            :photo, :aadhaar_file, :signature_file, :pan_copy_file,
            :supporting_doc, :birth_certificate, :guardian_aadhaar,
            :id_proof, :address_proof, :proof_of_loss, :marriage_certificate,
            :ack_no, 'Submitted', :user_id
        )";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':service_type'        => $data['service_type'],
            ':existing_pan'        => $data['existing_pan'] ?? null,
            ':change_fields'       => isset($data['change_fields']) ? json_encode($data['change_fields']) : null,
            ':previous_name'       => $data['previous_name'] ?? null,
            ':guardian_name'       => $data['guardian_name'] ?? null,
            ':guardian_relation'   => $data['guardian_relation'] ?? null,
            ':guardian_pan'        => $data['guardian_pan'] ?? null,
            ':guardian_dob'        => $data['guardian_dob'] ?? null,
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
            ':user_id'             => $data['user_id'] ?? null,
        ]);

        return (int)$this->db->lastInsertId();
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
     * Update application status.
     */
    public function updateStatus(int $id, string $status): bool {
        $stmt = $this->db->prepare(
            "UPDATE applications SET status = :status WHERE id = :id"
        );
        return $stmt->execute([':status' => $status, ':id' => $id]);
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
}
