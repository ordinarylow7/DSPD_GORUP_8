DROP DATABASE IF EXISTS las_db;
CREATE DATABASE las_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE las_db;

CREATE TABLE staff (
    staff_id INT AUTO_INCREMENT PRIMARY KEY,
    staff_no VARCHAR(20) NOT NULL UNIQUE,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    phone VARCHAR(30),
    department VARCHAR(80) NOT NULL,
    position VARCHAR(80) NOT NULL,
    role ENUM('admin', 'hr', 'staff') NOT NULL DEFAULT 'staff',
    password_hash CHAR(64) NOT NULL,
    superior_id INT NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_staff_superior
        FOREIGN KEY (superior_id) REFERENCES staff(staff_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
);

CREATE TABLE leave_types (
    leave_type_id INT AUTO_INCREMENT PRIMARY KEY,
    leave_name VARCHAR(80) NOT NULL UNIQUE,
    default_days INT NOT NULL DEFAULT 0,
    description VARCHAR(255)
);

CREATE TABLE leave_applications (
    leave_id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id INT NOT NULL,
    leave_type_id INT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    total_days INT NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
    approval_remarks TEXT NULL,
    approved_by INT NULL,
    approved_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_leave_staff
        FOREIGN KEY (staff_id) REFERENCES staff(staff_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_leave_type
        FOREIGN KEY (leave_type_id) REFERENCES leave_types(leave_type_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_leave_approver
        FOREIGN KEY (approved_by) REFERENCES staff(staff_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
);

CREATE TABLE email_notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    leave_id INT NOT NULL,
    recipient_email VARCHAR(120) NOT NULL,
    subject VARCHAR(180) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('Queued', 'Sent', 'Failed') NOT NULL DEFAULT 'Queued',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_email_leave
        FOREIGN KEY (leave_id) REFERENCES leave_applications(leave_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
);

CREATE INDEX idx_leave_status ON leave_applications(status);
CREATE INDEX idx_leave_dates ON leave_applications(start_date, end_date);
CREATE INDEX idx_staff_superior ON staff(superior_id);

INSERT INTO staff
(staff_id, staff_no, full_name, email, phone, department, position, role, password_hash, superior_id, status)
VALUES
(1, 'A001', 'System Admin', 'admin@las.local', '010-1000001', 'Computer Science', 'System Administrator', 'admin', SHA2('password123', 256), NULL, 'active'),
(2, 'H001', 'Hana HR', 'hr@las.local', '010-1000002', 'Human Resource', 'HR Executive', 'hr', SHA2('password123', 256), 1, 'active'),
(3, 'M001', 'Morgan Manager', 'manager@las.local', '010-1000003', 'Operations', 'Department Manager', 'staff', SHA2('password123', 256), 1, 'active'),
(4, 'S001', 'Sara Staff', 'staff@las.local', '010-1000004', 'Operations', 'Administrative Assistant', 'staff', SHA2('password123', 256), 3, 'active'),
(5, 'S002', 'Daniel Staff', 'daniel@las.local', '010-1000005', 'Operations', 'Support Officer', 'staff', SHA2('password123', 256), 3, 'active');

INSERT INTO leave_types (leave_type_id, leave_name, default_days, description)
VALUES
(1, 'Annual Leave', 14, 'Planned personal leave entitlement.'),
(2, 'Medical Leave', 14, 'Leave supported by medical certificate.'),
(3, 'Emergency Leave', 3, 'Urgent leave for unexpected personal matters.'),
(4, 'Unpaid Leave', 0, 'Leave without salary when entitlement is not available.');

INSERT INTO leave_applications
(leave_id, staff_id, leave_type_id, start_date, end_date, total_days, reason, status, approval_remarks, approved_by, approved_at)
VALUES
(1, 4, 1, '2026-06-15', '2026-06-17', 3, 'Family trip planned earlier.', 'Pending', NULL, NULL, NULL),
(2, 5, 2, '2026-05-21', '2026-05-22', 2, 'Medical appointment and recovery.', 'Approved', 'Approved. Please submit medical certificate to HR.', 3, '2026-05-20 09:15:00'),
(3, 4, 3, '2026-05-12', '2026-05-12', 1, 'Urgent family matter.', 'Rejected', 'Rejected due to incomplete explanation. Please discuss with superior.', 3, '2026-05-11 14:30:00');

INSERT INTO email_notifications
(leave_id, recipient_email, subject, message, status)
VALUES
(2, 'daniel@las.local', 'Leave application Approved', 'Dear Daniel Staff, your Medical Leave application from 2026-05-21 to 2026-05-22 has been Approved. Remarks: Approved. Please submit medical certificate to HR.', 'Sent'),
(3, 'staff@las.local', 'Leave application Rejected', 'Dear Sara Staff, your Emergency Leave application from 2026-05-12 to 2026-05-12 has been Rejected. Remarks: Rejected due to incomplete explanation. Please discuss with superior.', 'Sent');
