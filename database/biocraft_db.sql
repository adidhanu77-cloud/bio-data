-- BioCraft – Smart Bio-data Builder | Database schema
-- Import in phpMyAdmin (Import tab) or run: mysql -u root < biocraft_db.sql
CREATE DATABASE IF NOT EXISTS biocraft_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE biocraft_db;

CREATE TABLE IF NOT EXISTS users (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name      VARCHAR(100) NOT NULL,
  email          VARCHAR(150) NOT NULL,
  mobile         VARCHAR(15)  NOT NULL,
  password       VARCHAR(255) NOT NULL,
  profile_photo  VARCHAR(255) NULL,
  last_login     DATETIME NULL,
  previous_login DATETIME NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS biodata (
  id                     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id                INT UNSIGNED NOT NULL,
  title                  VARCHAR(120) NOT NULL DEFAULT 'My Bio-data',
  status                 ENUM('draft','saved') NOT NULL DEFAULT 'draft',
  photo                  VARCHAR(255) NULL,
  full_name              VARCHAR(100) NULL,
  dob                    DATE NULL,
  gender                 VARCHAR(20) NULL,
  contact                VARCHAR(15) NULL,
  email                  VARCHAR(150) NULL,
  address                TEXT NULL,
  nationality            VARCHAR(60) NULL,
  marital_status         VARCHAR(30) NULL,
  career_objective       TEXT NULL,
  languages              VARCHAR(255) NULL,
  strengths              VARCHAR(500) NULL,
  additional_information TEXT NULL,
  created_at             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_biodata_user (user_id),
  CONSTRAINT fk_biodata_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS education (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  biodata_id   INT UNSIGNED NOT NULL,
  degree       VARCHAR(120) NOT NULL,
  institution  VARCHAR(150) NULL,
  university   VARCHAR(150) NULL,
  passing_year SMALLINT UNSIGNED NULL,
  percentage   DECIMAL(5,2) NULL,
  PRIMARY KEY (id),
  KEY idx_edu_biodata (biodata_id),
  CONSTRAINT fk_edu_biodata FOREIGN KEY (biodata_id) REFERENCES biodata(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS skills (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  biodata_id  INT UNSIGNED NOT NULL,
  skill_name  VARCHAR(80) NOT NULL,
  skill_level ENUM('Beginner','Intermediate','Advanced') NOT NULL DEFAULT 'Intermediate',
  PRIMARY KEY (id),
  KEY idx_skill_biodata (biodata_id),
  CONSTRAINT fk_skill_biodata FOREIGN KEY (biodata_id) REFERENCES biodata(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS projects (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  biodata_id    INT UNSIGNED NOT NULL,
  project_title VARCHAR(150) NOT NULL,
  description   TEXT NULL,
  technologies  VARCHAR(255) NULL,
  project_link  VARCHAR(255) NULL,
  PRIMARY KEY (id),
  KEY idx_proj_biodata (biodata_id),
  CONSTRAINT fk_proj_biodata FOREIGN KEY (biodata_id) REFERENCES biodata(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS achievements (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  biodata_id  INT UNSIGNED NOT NULL,
  title       VARCHAR(150) NOT NULL,
  description TEXT NULL,
  year        SMALLINT UNSIGNED NULL,
  PRIMARY KEY (id),
  KEY idx_ach_biodata (biodata_id),
  CONSTRAINT fk_ach_biodata FOREIGN KEY (biodata_id) REFERENCES biodata(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS hobbies (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  biodata_id INT UNSIGNED NOT NULL,
  hobby_name VARCHAR(80) NOT NULL,
  PRIMARY KEY (id),
  KEY idx_hobby_biodata (biodata_id),
  CONSTRAINT fk_hobby_biodata FOREIGN KEY (biodata_id) REFERENCES biodata(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customization (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  biodata_id       INT UNSIGNED NOT NULL,
  template_name    VARCHAR(30) NOT NULL DEFAULT 'classic',
  font_family      VARCHAR(40) NOT NULL DEFAULT 'Arial',
  font_size        ENUM('small','medium','large') NOT NULL DEFAULT 'medium',
  font_color       CHAR(7) NOT NULL DEFAULT '#172033',
  background_color CHAR(7) NOT NULL DEFAULT '#FFFFFF',
  heading_style    ENUM('bold','underlined','colored') NOT NULL DEFAULT 'bold',
  text_alignment   ENUM('left','center','justify') NOT NULL DEFAULT 'left',
  PRIMARY KEY (id),
  UNIQUE KEY uq_custom_biodata (biodata_id),
  CONSTRAINT fk_custom_biodata FOREIGN KEY (biodata_id) REFERENCES biodata(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activity_log (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NOT NULL,
  action     VARCHAR(200) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_activity_user (user_id, created_at),
  CONSTRAINT fk_activity_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
