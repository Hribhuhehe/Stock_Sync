<?php
/**
 * Installs the small security/email schema on first use.
 * This keeps a local XAMPP installation working without a separate manual
 * import; production deployments may still run database/schema-security.sql.
 */
function ensure_security_schema() {
    global $conn;
    static $ready = false;
    if ($ready) return;

    $sql = [
        "CREATE TABLE IF NOT EXISTS password_reset_tokens (
            id BIGINT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL,
            token_hash CHAR(64) NOT NULL UNIQUE, expires_at DATETIME NOT NULL,
            attempts TINYINT UNSIGNED NOT NULL DEFAULT 0, used_at DATETIME DEFAULT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_reset_token_expiry (expires_at),
            CONSTRAINT fk_reset_token_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS contact_messages (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            user_id INT DEFAULT NULL,
            request_token CHAR(64) NOT NULL UNIQUE,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(254) NOT NULL,
            subject VARCHAR(150) NOT NULL,
            message TEXT NOT NULL,
            ip VARCHAR(45) NOT NULL DEFAULT '',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_contact_ip_created (ip, created_at),
            CONSTRAINT fk_contact_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS email_queue (
            id BIGINT AUTO_INCREMENT PRIMARY KEY, recipient_email VARCHAR(255) NOT NULL,
            subject VARCHAR(255) NOT NULL, html_body MEDIUMTEXT NOT NULL,
            status ENUM('pending','processing','sent','failed') NOT NULL DEFAULT 'pending',
            attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
            available_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            sent_at DATETIME DEFAULT NULL, last_error VARCHAR(1000) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_email_queue_work (status, available_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    ];
    foreach ($sql as $statement) $conn->query($statement);

    // Upgrade databases created before reset-code attempt limiting was added.
    $attemptsColumn = $conn->query("SHOW COLUMNS FROM password_reset_tokens LIKE 'attempts'");
    if ($attemptsColumn->num_rows === 0) {
        $conn->query('ALTER TABLE password_reset_tokens ADD COLUMN attempts TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER expires_at');
    }
    $ready = true;
}
