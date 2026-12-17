USE evsu_spo_acr;

CREATE TABLE IF NOT EXISTS submission_audit (
    id INT AUTO_INCREMENT PRIMARY KEY,
    submission_id INT DEFAULT NULL,
    member_id INT NOT NULL,
    member_name VARCHAR(120) NOT NULL,
    quarter_id INT NOT NULL,
    quarter_name VARCHAR(50) NOT NULL,
    actor_user_id INT DEFAULT NULL,
    actor_name VARCHAR(120) NOT NULL,
    actor_role VARCHAR(20) NOT NULL,
    action ENUM('created', 'updated', 'deleted') NOT NULL,
    previous_values LONGTEXT DEFAULT NULL,
    new_values LONGTEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_submission_audit_member_quarter (member_id, quarter_id, created_at),
    INDEX idx_submission_audit_submission (submission_id)
) ENGINE=InnoDB;
