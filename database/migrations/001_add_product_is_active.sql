-- AI assistance: migration relocated unchanged; apply only when upgrading an older database.
ALTER TABLE ck_products
  ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1;
