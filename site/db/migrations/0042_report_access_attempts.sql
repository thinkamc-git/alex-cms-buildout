-- Failed password attempts on /reports/<client>/. Deliberately separate from
-- login_attempts: sharing it would let a client's typos spend the CMS login
-- budget, and a client's success mark their IP as "trusted" for the CMS.
-- Rows are pruned by lib/reports.php; no cron required.
CREATE TABLE IF NOT EXISTS report_access_attempts (
  id           BIGINT AUTO_INCREMENT PRIMARY KEY,
  client       VARCHAR(100) NOT NULL,
  ip_address   VARCHAR(45) NOT NULL,
  attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_client_ip_time (client, ip_address, attempted_at),
  KEY idx_time (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
