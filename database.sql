-- ============================================================
-- PAN Card Services Database Schema (v2 - 8-Step System)
-- ============================================================
CREATE DATABASE IF NOT EXISTS pancards_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pancards_db;

-- Users table (admin / operator)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'operator') NOT NULL DEFAULT 'operator',
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Drop and recreate applications table with full schema
DROP TABLE IF EXISTS applications;

CREATE TABLE applications (
    id INT AUTO_INCREMENT PRIMARY KEY,

    -- Step 1: Service
    service_type VARCHAR(100) NOT NULL,

    -- Step 2: Changes (dynamic per service)
    existing_pan VARCHAR(10) DEFAULT NULL,
    change_fields JSON DEFAULT NULL,          -- array of checkboxes e.g. ["Name","DOB","Address"]
    previous_name VARCHAR(255) DEFAULT NULL,  -- After Marriage
    guardian_name VARCHAR(255) DEFAULT NULL,  -- Minor to Major
    guardian_relation VARCHAR(100) DEFAULT NULL,
    guardian_pan VARCHAR(10) DEFAULT NULL,    -- Minor to Major
    guardian_dob DATE DEFAULT NULL,           -- Minor to Major (Date of turning 18)
    duplicate_reason VARCHAR(150) DEFAULT NULL, -- Duplicate PAN reason (Lost/Damaged/Theft/Other)
    lost_reason ENUM('Lost','Damaged') DEFAULT NULL, -- Lost/Damaged PAN reason

    -- Step 3: Personal Details
    full_name VARCHAR(255) NOT NULL,
    dob DATE NOT NULL,
    gender ENUM('Male','Female','Other') NOT NULL,
    aadhaar VARCHAR(12) NOT NULL,
    nationality VARCHAR(100) DEFAULT 'Indian',

    -- Step 4: Parents Details
    father_name VARCHAR(255) DEFAULT NULL,
    mother_name VARCHAR(255) DEFAULT NULL,
    spouse_name VARCHAR(255) DEFAULT NULL,
    guardian_address VARCHAR(500) DEFAULT NULL,

    -- Step 5: Address Details
    address_line1 VARCHAR(255) NOT NULL,
    address_line2 VARCHAR(255) DEFAULT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    pincode VARCHAR(10) NOT NULL,
    country VARCHAR(100) DEFAULT 'India',

    -- Step 6: Contact Details
    mobile VARCHAR(15) NOT NULL,
    alt_mobile VARCHAR(15) DEFAULT NULL,
    email VARCHAR(255) NOT NULL,
    whatsapp_no VARCHAR(15) DEFAULT NULL,

    -- Step 7: Documents
    photo VARCHAR(500) DEFAULT NULL,
    aadhaar_file VARCHAR(500) DEFAULT NULL,
    signature_file VARCHAR(500) DEFAULT NULL,
    pan_copy_file VARCHAR(500) DEFAULT NULL,
    supporting_doc VARCHAR(500) DEFAULT NULL,
    birth_certificate VARCHAR(500) DEFAULT NULL,
    guardian_aadhaar VARCHAR(500) DEFAULT NULL,
    id_proof VARCHAR(500) DEFAULT NULL,           -- Duplicate / Lost / After Marriage
    address_proof VARCHAR(500) DEFAULT NULL,      -- Duplicate
    proof_of_loss VARCHAR(500) DEFAULT NULL,      -- Lost PAN
    marriage_certificate VARCHAR(500) DEFAULT NULL, -- After Marriage

    -- Metadata
    ack_no VARCHAR(50) NOT NULL UNIQUE,
    status ENUM('Submitted','In Progress','Approved','Rejected') DEFAULT 'Submitted',
    user_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default admin user (password: password123)
INSERT IGNORE INTO users (name, email, password, role)
VALUES ('Admin User', 'admin@pancardservices.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insert default operator (password: password123)
INSERT IGNORE INTO users (name, email, password, role)
VALUES ('Operator User', 'operator@pancardservices.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'operator');
