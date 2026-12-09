-- Template share links: a link the team sends to a client so they can browse templates (all, or one
-- category), open live demos and pick the designs they like, without a builder login.
CREATE TABLE IF NOT EXISTS wb_template_shares (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  token CHAR(32) NOT NULL,
  title VARCHAR(150) NOT NULL,
  category_id INT UNSIGNED NULL,
  client_id INT UNSIGNED NULL,
  allow_picks TINYINT(1) NOT NULL DEFAULT 1,
  expires_at DATETIME NULL,
  revoked_at DATETIME NULL,
  views INT UNSIGNED NOT NULL DEFAULT 0,
  last_viewed_at DATETIME NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_template_shares_token (token),
  KEY idx_template_shares_client (client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wb_template_share_picks (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  share_id INT UNSIGNED NOT NULL,
  template_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  phone VARCHAR(30) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL DEFAULT '',
  note VARCHAR(1000) NOT NULL DEFAULT '',
  ip VARCHAR(45) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_share_picks_share (share_id, created_at),
  KEY idx_share_picks_ip (ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
