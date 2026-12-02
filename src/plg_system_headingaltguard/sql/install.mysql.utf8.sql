CREATE TABLE IF NOT EXISTS `#__headingaltguard_report` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `url_hash` char(40) NOT NULL,
  `url` varchar(400) NOT NULL DEFAULT '',
  `h1_total` smallint unsigned NOT NULL DEFAULT 0,
  `h1_demoted` smallint unsigned NOT NULL DEFAULT 0,
  `alt_missing` smallint unsigned NOT NULL DEFAULT 0,
  `alt_filled` smallint unsigned NOT NULL DEFAULT 0,
  `last_seen` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_url_hash` (`url_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
