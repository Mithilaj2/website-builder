-- Who can open a generated website on the builder server: the team only (QA password, the default)
-- or everyone with the link. Websites made public are listed in generated_websites/.htaccess.
CREATE TABLE IF NOT EXISTS wb_website_access (
  website_id INT UNSIGNED NOT NULL,
  is_public TINYINT(1) NOT NULL DEFAULT 0,
  allow_indexing TINYINT(1) NOT NULL DEFAULT 0,
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (website_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
