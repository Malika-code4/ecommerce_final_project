-- AI assistance: migration relocated unchanged; apply only when upgrading an older database.
ALTER TABLE ck_users
  ADD COLUMN email_verified TINYINT(1) NOT NULL DEFAULT 1 AFTER password,
  ADD COLUMN email_verification_code_hash VARCHAR(255) NULL AFTER email_verified,
  ADD COLUMN email_verification_expires_at DATETIME NULL AFTER email_verification_code_hash,
  ADD COLUMN email_verification_sent_at DATETIME NULL AFTER email_verification_expires_at,
  ADD COLUMN email_verification_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER email_verification_sent_at,
  ADD COLUMN failed_login_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER email_verification_attempts,
  ADD COLUMN login_locked_until DATETIME NULL AFTER failed_login_attempts;
