-- Toneri (potrošni materijal), veza sa štampačima i evidencija potrošnje.
SET NAMES utf8mb4;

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
