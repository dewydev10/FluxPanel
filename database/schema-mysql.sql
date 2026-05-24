-- FluxPanel Database Schema (MySQL / MariaDB)

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS users (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    username VARCHAR(64) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) DEFAULT 'user',
    email_verified TINYINT(1) DEFAULT 0,
    verify_token VARCHAR(64),
    reset_token VARCHAR(64),
    reset_expires DATETIME,
    suspended TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS settings (
    key_name VARCHAR(64) PRIMARY KEY,
    value TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS nodes (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(64) NOT NULL UNIQUE,
    fqdn VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    daemon_port INT DEFAULT 8080,
    daemon_token VARCHAR(128) NOT NULL,
    memory_mb INT DEFAULT 8192,
    disk_mb INT DEFAULT 102400,
    is_default TINYINT(1) DEFAULT 0,
    status VARCHAR(20) DEFAULT 'online',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS blueprints (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    uuid VARCHAR(36) NOT NULL UNIQUE,
    name VARCHAR(128) NOT NULL,
    description TEXT,
    author VARCHAR(128),
    docker_image VARCHAR(255) DEFAULT 'none',
    startup_command TEXT NOT NULL,
    config_files TEXT,
    variables TEXT,
    install_script TEXT,
    is_builtin TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS servers (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    uuid VARCHAR(36) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    node_id INT NOT NULL,
    blueprint_id INT NOT NULL,
    name VARCHAR(128) NOT NULL,
    description TEXT,
    memory_mb INT DEFAULT 1024,
    disk_mb INT DEFAULT 5120,
    cpu_limit INT DEFAULT 100,
    port INT,
    status VARCHAR(20) DEFAULT 'offline',
    suspended TINYINT(1) DEFAULT 0,
    suspend_reason TEXT,
    variables TEXT,
    install_path VARCHAR(512),
    pid INT,
    started_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (node_id) REFERENCES nodes(id),
    FOREIGN KEY (blueprint_id) REFERENCES blueprints(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS server_logs (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    server_id INT NOT NULL,
    line TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (server_id) REFERENCES servers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS server_stats (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    server_id INT NOT NULL,
    cpu_percent DOUBLE,
    memory_mb DOUBLE,
    disk_mb DOUBLE,
    net_in_kb DOUBLE,
    net_out_kb DOUBLE,
    recorded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (server_id) REFERENCES servers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS allocations (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    node_id INT NOT NULL,
    ip VARCHAR(45) NOT NULL,
    port INT NOT NULL,
    server_id INT,
    UNIQUE KEY uniq_node_ip_port (node_id, ip, port),
    FOREIGN KEY (node_id) REFERENCES nodes(id),
    FOREIGN KEY (server_id) REFERENCES servers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS activity_log (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    server_id INT,
    action VARCHAR(128) NOT NULL,
    details TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS maintenance (
    id INT PRIMARY KEY CHECK (id = 1),
    enabled TINYINT(1) DEFAULT 0,
    message TEXT,
    allowed_ips TEXT,
    updated_at DATETIME
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO maintenance (id, enabled, message) VALUES (1, 0, 'A panel karbantartás alatt áll.');

SET FOREIGN_KEY_CHECKS = 1;
