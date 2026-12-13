-- AI assistance: migration relocated unchanged; apply only when upgrading an older database.
ALTER TABLE ck_shops
  ADD COLUMN service_address VARCHAR(255) AFTER logo;

ALTER TABLE ck_service_bookings
  ADD COLUMN location_type ENUM('hostel','provider') NOT NULL DEFAULT 'provider' AFTER user_id,
  ADD COLUMN location_details TEXT AFTER location_type,
  ADD COLUMN location_fee DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER location_details;
