-- XAMPP MariaDB. Existing messages remain unchanged.
ALTER TABLE messages ADD COLUMN IF NOT EXISTS phone VARCHAR(20) NULL;
CREATE TABLE IF NOT EXISTS contact_rate_limits (
  ip_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  window_start DATETIME NOT NULL,
  attempts INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (ip_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
