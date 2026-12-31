-- HireSwipe database (MySQL / MariaDB). The app creates these tables by itself on first use;
-- import this file in phpMyAdmin only if you prefer to create them manually.
CREATE TABLE IF NOT EXISTS hs_accounts (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role          VARCHAR(10)  NOT NULL,            -- employee | employer
  name          VARCHAR(120) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  mobile        VARCHAR(15)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  profile       LONGTEXT NULL,                    -- registration + edited profile details (JSON)
  state         LONGTEXT NULL,                    -- swipes, applied jobs, interviews, notification settings (JSON)
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hs_posted_jobs (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_id INT UNSIGNED NOT NULL,               -- the employer who posted it
  data       LONGTEXT NOT NULL,                   -- title, company, salary, location, lat/lng... (JSON)
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (account_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
