-- FluxPanel Database Schema

CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email VARCHAR(255) NOT NULL UNIQUE,
    username VARCHAR(64) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) DEFAULT 'user',
    email_verified INTEGER DEFAULT 0,
    verify_token VARCHAR(64),
    reset_token VARCHAR(64),
    reset_expires DATETIME,
    suspended INTEGER DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS settings (
    key_name VARCHAR(64) PRIMARY KEY,
    value TEXT
);

CREATE TABLE IF NOT EXISTS nodes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(64) NOT NULL UNIQUE,
    fqdn VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    daemon_port INTEGER DEFAULT 8080,
    daemon_token VARCHAR(128) NOT NULL,
    memory_mb INTEGER DEFAULT 8192,
    disk_mb INTEGER DEFAULT 102400,
    is_default INTEGER DEFAULT 0,
    status VARCHAR(20) DEFAULT 'online',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS blueprints (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    uuid VARCHAR(36) NOT NULL UNIQUE,
    name VARCHAR(128) NOT NULL,
    description TEXT,
    author VARCHAR(128),
    docker_image VARCHAR(255) DEFAULT 'none',
    startup_command TEXT NOT NULL,
    config_files TEXT,
    variables TEXT,
    install_script TEXT,
    is_builtin INTEGER DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS servers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    uuid VARCHAR(36) NOT NULL UNIQUE,
    user_id INTEGER NOT NULL,
    node_id INTEGER NOT NULL,
    blueprint_id INTEGER NOT NULL,
    name VARCHAR(128) NOT NULL,
    description TEXT,
    memory_mb INTEGER DEFAULT 1024,
    disk_mb INTEGER DEFAULT 5120,
    cpu_limit INTEGER DEFAULT 100,
    port INTEGER,
    status VARCHAR(20) DEFAULT 'offline',
    suspended INTEGER DEFAULT 0,
    suspend_reason TEXT,
    variables TEXT,
    install_path VARCHAR(512),
    pid INTEGER,
    started_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (node_id) REFERENCES nodes(id),
    FOREIGN KEY (blueprint_id) REFERENCES blueprints(id)
);

CREATE TABLE IF NOT EXISTS server_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    server_id INTEGER NOT NULL,
    line TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (server_id) REFERENCES servers(id)
);

CREATE TABLE IF NOT EXISTS server_stats (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    server_id INTEGER NOT NULL,
    cpu_percent REAL,
    memory_mb REAL,
    disk_mb REAL,
    net_in_kb REAL,
    net_out_kb REAL,
    recorded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (server_id) REFERENCES servers(id)
);

CREATE TABLE IF NOT EXISTS allocations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    node_id INTEGER NOT NULL,
    ip VARCHAR(45) NOT NULL,
    port INTEGER NOT NULL,
    server_id INTEGER,
    UNIQUE(node_id, ip, port),
    FOREIGN KEY (node_id) REFERENCES nodes(id),
    FOREIGN KEY (server_id) REFERENCES servers(id)
);

CREATE TABLE IF NOT EXISTS activity_log (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    server_id INTEGER,
    action VARCHAR(128) NOT NULL,
    details TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS maintenance (
    id INTEGER PRIMARY KEY CHECK (id = 1),
    enabled INTEGER DEFAULT 0,
    message TEXT,
    allowed_ips TEXT,
    updated_at DATETIME
);

INSERT OR IGNORE INTO maintenance (id, enabled, message) VALUES (1, 0, 'A panel karbantartás alatt áll.');
