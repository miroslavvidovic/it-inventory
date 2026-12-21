-- IT inventory - šema baze (MySQL 5.7+ / MariaDB 10.3+)
-- Pokretanje: mysql -h <host> -u it_inventory -p it_inventory < config/schema/schema.sql

SET NAMES utf8mb4;

CREATE TABLE users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role VARCHAR(10) NOT NULL DEFAULT 'viewer',
    active TINYINT(1) NOT NULL DEFAULT 1,
    created DATETIME NOT NULL,
    modified DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    created DATETIME NOT NULL,
    modified DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE locations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    note VARCHAR(255) NULL,
    created DATETIME NOT NULL,
    modified DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY locations_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sectors (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    created DATETIME NOT NULL,
    modified DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY sectors_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE employees (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    position VARCHAR(100) NULL,
    sector_id INT UNSIGNED NULL,
    email VARCHAR(100) NULL,
    phone VARCHAR(50) NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created DATETIME NOT NULL,
    modified DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY employees_sector (sector_id),
    CONSTRAINT employees_sector_fk FOREIGN KEY (sector_id) REFERENCES sectors (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE assets (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    inventory_number VARCHAR(50) NOT NULL,
    title VARCHAR(150) NULL,
    category_id INT UNSIGNED NULL,
    manufacturer VARCHAR(100) NULL,
    model VARCHAR(100) NULL,
    serial_number VARCHAR(100) NULL,
    os VARCHAR(100) NULL,
    ip_address VARCHAR(45) NULL,
    mac_address VARCHAR(17) NULL,
    cpu VARCHAR(150) NULL,
    ram VARCHAR(50) NULL,
    storage VARCHAR(100) NULL,
    purchase_date DATE NULL,
    purchase_price DECIMAL(12,2) NULL,
    warranty_until DATE NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'na_skladistu',
    location_id INT UNSIGNED NULL,
    employee_id INT UNSIGNED NULL,
    note TEXT NULL,
    created DATETIME NOT NULL,
    modified DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY assets_inventory_number (inventory_number),
    KEY assets_title (title),
    KEY assets_serial (serial_number),
    KEY assets_os (os),
    KEY assets_ip (ip_address),
    KEY assets_mac (mac_address),
    KEY assets_status (status),
    KEY assets_category (category_id),
    KEY assets_location (location_id),
    KEY assets_employee (employee_id),
    CONSTRAINT assets_category_fk FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE SET NULL,
    CONSTRAINT assets_location_fk FOREIGN KEY (location_id) REFERENCES locations (id) ON DELETE SET NULL,
    CONSTRAINT assets_employee_fk FOREIGN KEY (employee_id) REFERENCES employees (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Historija: ostaje i kada se sredstvo obriše (asset_id postaje NULL, asset_label čuva naziv)
CREATE TABLE asset_logs (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    asset_id INT UNSIGNED NULL,
    asset_label VARCHAR(255) NOT NULL,
    user_id INT UNSIGNED NULL,
    user_name VARCHAR(100) NOT NULL,
    action VARCHAR(20) NOT NULL,
    changes TEXT NULL,
    created DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY asset_logs_asset (asset_id),
    KEY asset_logs_created (created),
    CONSTRAINT asset_logs_asset_fk FOREIGN KEY (asset_id) REFERENCES assets (id) ON DELETE SET NULL,
    CONSTRAINT asset_logs_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reversi: podaci o zaposlenom i sredstvima se kopiraju, pa PDF ostaje isti i nakon izmjena/brisanja
CREATE TABLE reverses (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    number VARCHAR(20) NOT NULL,
    type VARCHAR(20) NOT NULL,
    issue_date DATE NOT NULL,
    employee_id INT UNSIGNED NULL,
    employee_name VARCHAR(100) NOT NULL,
    employee_position VARCHAR(100) NULL,
    sector_name VARCHAR(100) NULL,
    user_id INT UNSIGNED NULL,
    issued_by VARCHAR(100) NOT NULL,
    note TEXT NULL,
    created DATETIME NOT NULL,
    modified DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY reverses_number (number),
    KEY reverses_employee (employee_id),
    CONSTRAINT reverses_employee_fk FOREIGN KEY (employee_id) REFERENCES employees (id) ON DELETE SET NULL,
    CONSTRAINT reverses_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reverse_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    reverse_id INT UNSIGNED NOT NULL,
    asset_id INT UNSIGNED NULL,
    inventory_number VARCHAR(50) NOT NULL,
    description VARCHAR(255) NOT NULL,
    serial_number VARCHAR(100) NULL,
    PRIMARY KEY (id),
    KEY reverse_items_reverse (reverse_id),
    KEY reverse_items_asset (asset_id),
    CONSTRAINT reverse_items_reverse_fk FOREIGN KEY (reverse_id) REFERENCES reverses (id) ON DELETE CASCADE,
    CONSTRAINT reverse_items_asset_fk FOREIGN KEY (asset_id) REFERENCES assets (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Servis i kvarovi
CREATE TABLE asset_services (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    asset_id INT UNSIGNED NOT NULL,
    sent_date DATE NOT NULL,
    returned_date DATE NULL,
    problem VARCHAR(255) NOT NULL,
    work_done TEXT NULL,
    vendor VARCHAR(150) NULL,
    cost DECIMAL(12,2) NULL,
    user_id INT UNSIGNED NULL,
    user_name VARCHAR(100) NOT NULL,
    created DATETIME NOT NULL,
    modified DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY asset_services_asset (asset_id),
    KEY asset_services_sent (sent_date),
    CONSTRAINT asset_services_asset_fk FOREIGN KEY (asset_id) REFERENCES assets (id) ON DELETE CASCADE,
    CONSTRAINT asset_services_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Prilozi (fajlovi su na disku, u bazi je samo opis)
CREATE TABLE asset_files (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    asset_id INT UNSIGNED NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(100) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    size INT UNSIGNED NOT NULL,
    description VARCHAR(255) NULL,
    user_id INT UNSIGNED NULL,
    user_name VARCHAR(100) NOT NULL,
    created DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY asset_files_stored (stored_name),
    KEY asset_files_asset (asset_id),
    CONSTRAINT asset_files_asset_fk FOREIGN KEY (asset_id) REFERENCES assets (id) ON DELETE CASCADE,
    CONSTRAINT asset_files_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tagovi
CREATE TABLE tags (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    color VARCHAR(10) NOT NULL DEFAULT 'gray',
    created DATETIME NOT NULL,
    modified DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY tags_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE assets_tags (
    asset_id INT UNSIGNED NOT NULL,
    tag_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (asset_id, tag_id),
    KEY assets_tags_tag (tag_id),
    CONSTRAINT assets_tags_asset_fk FOREIGN KEY (asset_id) REFERENCES assets (id) ON DELETE CASCADE,
    CONSTRAINT assets_tags_tag_fk FOREIGN KEY (tag_id) REFERENCES tags (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Toneri i potrošnja
CREATE TABLE toners (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    part_number VARCHAR(50) NULL,
    color VARCHAR(10) NOT NULL DEFAULT 'black',
    kind VARCHAR(10) NOT NULL DEFAULT 'toner',
    stock INT NOT NULL DEFAULT 0,
    min_stock INT NOT NULL DEFAULT 0,
    page_yield INT UNSIGNED NULL,
    unit_price DECIMAL(12,2) NULL,
    note VARCHAR(255) NULL,
    created DATETIME NOT NULL,
    modified DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY toners_name (name),
    KEY toners_part (part_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Koji toner ide u koji štampač
CREATE TABLE assets_toners (
    asset_id INT UNSIGNED NOT NULL,
    toner_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (asset_id, toner_id),
    KEY assets_toners_toner (toner_id),
    CONSTRAINT assets_toners_asset_fk FOREIGN KEY (asset_id) REFERENCES assets (id) ON DELETE CASCADE,
    CONSTRAINT assets_toners_toner_fk FOREIGN KEY (toner_id) REFERENCES toners (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Prijem, izdavanje i korekcije stanja. Podaci o štampaču, sektoru i lokaciji se kopiraju,
-- pa izveštaj o potrošnji ostaje tačan i kada se štampač kasnije premesti ili obriše.
CREATE TABLE toner_movements (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    toner_id INT UNSIGNED NOT NULL,
    type VARCHAR(12) NOT NULL,
    quantity INT NOT NULL,
    movement_date DATE NOT NULL,
    asset_id INT UNSIGNED NULL,
    asset_label VARCHAR(255) NULL,
    sector_name VARCHAR(100) NULL,
    location_name VARCHAR(100) NULL,
    employee_name VARCHAR(100) NULL,
    unit_price DECIMAL(12,2) NULL,
    supplier VARCHAR(150) NULL,
    note VARCHAR(255) NULL,
    stock_after INT NOT NULL,
    user_id INT UNSIGNED NULL,
    user_name VARCHAR(100) NOT NULL,
    created DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY toner_movements_toner (toner_id),
    KEY toner_movements_asset (asset_id),
    KEY toner_movements_date (movement_date),
    KEY toner_movements_type (type),
    CONSTRAINT toner_movements_toner_fk FOREIGN KEY (toner_id) REFERENCES toners (id) ON DELETE CASCADE,
    CONSTRAINT toner_movements_asset_fk FOREIGN KEY (asset_id) REFERENCES assets (id) ON DELETE SET NULL,
    CONSTRAINT toner_movements_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Početni podaci (mogu se mijenjati u aplikaciji)
INSERT INTO categories (name, created, modified) VALUES
('Laptop', NOW(), NOW()), ('Desktop računar', NOW(), NOW()), ('Monitor', NOW(), NOW()),
('Štampač', NOW(), NOW()), ('Mobilni telefon', NOW(), NOW()), ('Mrežna oprema', NOW(), NOW()),
('Server', NOW(), NOW()), ('Ostalo', NOW(), NOW());
