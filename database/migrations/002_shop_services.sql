-- AI assistance: migration relocated unchanged; apply only when upgrading an older database.
ALTER TABLE ck_shops
  ADD COLUMN vision TEXT,
  ADD COLUMN mission TEXT,
  ADD COLUMN logo VARCHAR(200),
  ADD COLUMN offering_type ENUM('products','services','both') NOT NULL DEFAULT 'products';

CREATE TABLE ck_services(
  id INT AUTO_INCREMENT PRIMARY KEY,
  shop_id INT NOT NULL,
  name VARCHAR(150) NOT NULL,
  description TEXT,
  price DECIMAL(10,2) NOT NULL,
  duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(shop_id) REFERENCES ck_shops(id)
);

CREATE TABLE ck_service_bookings(
  id INT AUTO_INCREMENT PRIMARY KEY,
  service_id INT NOT NULL,
  service_name VARCHAR(150) NOT NULL,
  shop_id INT NOT NULL,
  user_id INT NOT NULL,
  requested_at DATETIME NOT NULL,
  buyer_note TEXT,
  price DECIMAL(10,2) NOT NULL,
  status ENUM('pending','confirmed','declined','cancelled','completed') NOT NULL DEFAULT 'pending',
  payment_status ENUM('unpaid','payment_pending','paid') NOT NULL DEFAULT 'unpaid',
  payment_reference VARCHAR(60) UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(service_id) REFERENCES ck_services(id),
  FOREIGN KEY(shop_id) REFERENCES ck_shops(id),
  FOREIGN KEY(user_id) REFERENCES ck_users(id)
);

CREATE TABLE ck_service_earnings(
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  shop_id INT NOT NULL,
  gross DECIMAL(10,2) NOT NULL,
  commission DECIMAL(10,2) NOT NULL,
  net DECIMAL(10,2) NOT NULL,
  UNIQUE KEY one_booking_credit(booking_id),
  FOREIGN KEY(booking_id) REFERENCES ck_service_bookings(id)
);
