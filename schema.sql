-- Web-Based Multi-Service Blue-Collar Request System
-- Database schema (MySQL 8 / MariaDB 10.6+), matches Figure 4.4 and Table 4.4
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS notifications, match_weights, subscriptions, subscription_plans, ratings, assignments,
  service_requests, provider_documents, provider_services, services, providers, clients, users, areas;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE areas (
  area_id     INT AUTO_INCREMENT PRIMARY KEY,
  area_name   VARCHAR(80) NOT NULL,
  town        VARCHAR(60) NOT NULL DEFAULT 'Nairobi',
  latitude    DECIMAL(9,6) NOT NULL,
  longitude   DECIMAL(9,6) NOT NULL,
  UNIQUE KEY uq_area (area_name, town)
) ENGINE=InnoDB;

CREATE TABLE users (
  user_id        INT AUTO_INCREMENT PRIMARY KEY,
  full_name      VARCHAR(100) NOT NULL,
  email          VARCHAR(100) NOT NULL UNIQUE,
  phone          VARCHAR(15)  NOT NULL,
  password_hash  VARCHAR(255) NOT NULL,
  role           ENUM('client','provider','admin') NOT NULL,
  area_id        INT NULL,
  account_status ENUM('active','deactivated') NOT NULL DEFAULT 'active',
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_area FOREIGN KEY (area_id) REFERENCES areas(area_id)
) ENGINE=InnoDB;

CREATE TABLE clients (
  client_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id   INT NOT NULL UNIQUE,
  CONSTRAINT fk_clients_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE providers (
  provider_id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id             INT NOT NULL UNIQUE,
  date_of_birth       DATE NULL,
  gender              ENUM('Male','Female') NULL,
  qualification_level ENUM('None','Certificate','Diploma','Degree') NOT NULL DEFAULT 'None',
  years_experience    TINYINT UNSIGNED NOT NULL DEFAULT 0,
  bio                 TEXT NULL,
  photo_path          VARCHAR(255) NULL,
  availability_status ENUM('Available','Unavailable') NOT NULL DEFAULT 'Available',
  verification_status ENUM('Pending','Verified','Rejected') NOT NULL DEFAULT 'Pending',
  avg_rating          DECIMAL(3,2) NOT NULL DEFAULT 0.00,
  rating_count        INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_providers_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  INDEX idx_prov_match (verification_status, availability_status)
) ENGINE=InnoDB;

CREATE TABLE services (
  service_id      INT AUTO_INCREMENT PRIMARY KEY,
  service_name    VARCHAR(60) NOT NULL UNIQUE,
  description     TEXT NULL,
  indicative_cost DECIMAL(10,2) NULL,
  is_active       BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB;

CREATE TABLE provider_services (
  provider_id INT NOT NULL,
  service_id  INT NOT NULL,
  PRIMARY KEY (provider_id, service_id),
  CONSTRAINT fk_ps_provider FOREIGN KEY (provider_id) REFERENCES providers(provider_id) ON DELETE CASCADE,
  CONSTRAINT fk_ps_service  FOREIGN KEY (service_id)  REFERENCES services(service_id),
  INDEX idx_ps_service (service_id)
) ENGINE=InnoDB;

CREATE TABLE provider_documents (
  document_id   INT AUTO_INCREMENT PRIMARY KEY,
  provider_id   INT NOT NULL,
  document_type ENUM('CV','Certificate') NOT NULL,
  file_path     VARCHAR(255) NOT NULL,
  uploaded_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_docs_provider FOREIGN KEY (provider_id) REFERENCES providers(provider_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE service_requests (
  request_id        INT AUTO_INCREMENT PRIMARY KEY,
  client_id         INT NOT NULL,
  service_id        INT NOT NULL,
  area_id           INT NOT NULL,
  description       TEXT NOT NULL,
  photo_path        VARCHAR(255) NULL,
  preferred_date    DATE NOT NULL,
  preferred_time    ENUM('Morning','Afternoon','Evening') NOT NULL,
  min_qualification ENUM('None','Certificate','Diploma','Degree') NULL,
  min_experience    TINYINT UNSIGNED NULL,
  preferred_gender  ENUM('Male','Female') NULL,
  min_age           TINYINT UNSIGNED NULL,
  max_age           TINYINT UNSIGNED NULL,
  min_rating        DECIMAL(2,1) NULL,
  request_status    ENUM('Open','Assigned','Completed','Cancelled') NOT NULL DEFAULT 'Open',
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_req_client  FOREIGN KEY (client_id)  REFERENCES clients(client_id),
  CONSTRAINT fk_req_service FOREIGN KEY (service_id) REFERENCES services(service_id),
  CONSTRAINT fk_req_area    FOREIGN KEY (area_id)    REFERENCES areas(area_id)
) ENGINE=InnoDB;

CREATE TABLE assignments (
  assignment_id     INT AUTO_INCREMENT PRIMARY KEY,
  request_id        INT NOT NULL,
  provider_id       INT NOT NULL,
  match_score       DECIMAL(5,2) NOT NULL,
  assignment_status ENUM('Pending','Accepted','Rejected','Completed') NOT NULL DEFAULT 'Pending',
  sent_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  responded_at      DATETIME NULL,
  completed_at      DATETIME NULL,
  CONSTRAINT fk_asg_request  FOREIGN KEY (request_id)  REFERENCES service_requests(request_id) ON DELETE CASCADE,
  CONSTRAINT fk_asg_provider FOREIGN KEY (provider_id) REFERENCES providers(provider_id),
  INDEX idx_asg_provider (provider_id, assignment_status)
) ENGINE=InnoDB;

CREATE TABLE ratings (
  rating_id     INT AUTO_INCREMENT PRIMARY KEY,
  assignment_id INT NOT NULL UNIQUE,
  score         TINYINT UNSIGNED NOT NULL,
  comment       TEXT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_rating_asg FOREIGN KEY (assignment_id) REFERENCES assignments(assignment_id) ON DELETE CASCADE,
  CONSTRAINT chk_score CHECK (score BETWEEN 1 AND 5)
) ENGINE=InnoDB;

CREATE TABLE subscription_plans (
  plan_id       INT AUTO_INCREMENT PRIMARY KEY,
  plan_name     VARCHAR(40) NOT NULL UNIQUE,
  monthly_fee   DECIMAL(8,2) NOT NULL DEFAULT 0,
  request_limit INT NULL COMMENT 'NULL = unlimited'
) ENGINE=InnoDB;

CREATE TABLE subscriptions (
  subscription_id     INT AUTO_INCREMENT PRIMARY KEY,
  client_id           INT NOT NULL,
  plan_id             INT NOT NULL,
  start_date          DATE NOT NULL,
  end_date            DATE NOT NULL,
  payment_reference   VARCHAR(20) NULL,
  subscription_status ENUM('Pending','Active','Expired') NOT NULL DEFAULT 'Pending',
  CONSTRAINT fk_sub_client FOREIGN KEY (client_id) REFERENCES clients(client_id) ON DELETE CASCADE,
  CONSTRAINT fk_sub_plan   FOREIGN KEY (plan_id)   REFERENCES subscription_plans(plan_id)
) ENGINE=InnoDB;

CREATE TABLE match_weights (
  factor     VARCHAR(20) PRIMARY KEY,
  weight     DECIMAL(5,2) NOT NULL COMMENT 'factor weights 0-1, max_distance row in km',
  updated_by INT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_mw_user FOREIGN KEY (updated_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE notifications (
  notification_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id         INT NOT NULL,
  message         VARCHAR(255) NOT NULL,
  link            VARCHAR(255) NULL,
  is_read         BOOLEAN NOT NULL DEFAULT FALSE,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  INDEX idx_notif_user (user_id, is_read)
) ENGINE=InnoDB;
