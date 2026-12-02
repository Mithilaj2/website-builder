-- Builder password reset links (Forgot password). Only a SHA-256 hash of each token is stored;
-- a link works once and for one hour.
CREATE TABLE IF NOT EXISTS wb_password_resets (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NULL,
  email VARCHAR(190) NOT NULL,
  token_hash CHAR(64) NULL,
  ip VARCHAR(45) NOT NULL DEFAULT '',
  expires_at DATETIME NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_password_resets_token (token_hash),
  KEY idx_password_resets_ip (ip, created_at),
  KEY idx_password_resets_email (email, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
