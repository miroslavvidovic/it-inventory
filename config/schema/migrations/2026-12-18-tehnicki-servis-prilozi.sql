-- Tehnički podaci, servis i prilozi.
-- Pokrenuti jednom na postojećoj bazi (posle 2026-12-18-naziv-sredstva.sql).
SET NAMES utf8mb4;

-- 1) Tehnički podaci o sredstvu
ALTER TABLE assets
    ADD COLUMN os VARCHAR(100) NULL AFTER serial_number,
    ADD COLUMN ip_address VARCHAR(45) NULL AFTER os,
    ADD COLUMN mac_address VARCHAR(17) NULL AFTER ip_address,
    ADD COLUMN cpu VARCHAR(150) NULL AFTER mac_address,
    ADD COLUMN ram VARCHAR(50) NULL AFTER cpu,
    ADD COLUMN storage VARCHAR(100) NULL AFTER ram,
    ADD KEY assets_os (os),
    ADD KEY assets_ip (ip_address),
    ADD KEY assets_mac (mac_address);

-- Operativni sistem iz uvoza (u napomeni "OS: ...") prebacuje se u novo polje
UPDATE assets
SET os = TRIM(SUBSTRING_INDEX(SUBSTRING(note, LOCATE('OS: ', note) + 4), ';', 1))
WHERE note LIKE 'OS: %' AND os IS NULL;

UPDATE assets
SET note = NULLIF(TRIM(BOTH ' ' FROM TRIM(LEADING ';' FROM TRIM(LEADING ' ' FROM REPLACE(note, CONCAT('OS: ', os), '')))), '')
WHERE os IS NOT NULL AND note LIKE CONCAT('OS: ', os, '%');

-- 2) Servis i kvarovi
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

-- 3) Prilozi (fajlovi su na disku, u bazi je samo opis)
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
