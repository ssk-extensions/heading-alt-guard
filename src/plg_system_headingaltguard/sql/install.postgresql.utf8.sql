CREATE TABLE IF NOT EXISTS "#__headingaltguard_report" (
  "id" serial NOT NULL,
  "url_hash" character(40) NOT NULL,
  "url" character varying(400) DEFAULT '' NOT NULL,
  "h1_total" smallint DEFAULT 0 NOT NULL,
  "h1_demoted" smallint DEFAULT 0 NOT NULL,
  "alt_missing" smallint DEFAULT 0 NOT NULL,
  "alt_filled" smallint DEFAULT 0 NOT NULL,
  "last_seen" timestamp without time zone NOT NULL,
  PRIMARY KEY ("id"),
  CONSTRAINT "#__headingaltguard_report_idx_url_hash" UNIQUE ("url_hash")
);
