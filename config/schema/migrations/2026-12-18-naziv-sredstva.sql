-- Dodaje polje "Naziv" (ručni naziv sredstva, npr. "Laptop direktora finansija").
-- Pokrenuti jednom na postojećoj bazi.
ALTER TABLE assets ADD COLUMN title VARCHAR(150) NULL AFTER inventory_number;
ALTER TABLE assets ADD KEY assets_title (title);
