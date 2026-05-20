SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS eventhub_pro
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE eventhub_pro;

DROP TABLE IF EXISTS email_logs;
DROP TABLE IF EXISTS registrations;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(150) NOT NULL,
  email VARCHAR(255) NOT NULL UNIQUE,
  password VARCHAR(255) NULL,
  role ENUM('participant','organizer','admin') NOT NULL DEFAULT 'participant',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(80) NOT NULL UNIQUE,
  color VARCHAR(7) NOT NULL DEFAULT '#2563eb'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  description TEXT NOT NULL,
  event_date DATETIME NOT NULL,
  location VARCHAR(255) NOT NULL,
  capacity INT UNSIGNED NOT NULL,
  price DECIMAL(10,2) NULL DEFAULT 0.00,
  category_id INT UNSIGNED NOT NULL,
  organizer_id INT UNSIGNED NOT NULL,
  capacity_alert_sent TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_events_category
    FOREIGN KEY (category_id) REFERENCES categories(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_events_organizer
    FOREIGN KEY (organizer_id) REFERENCES users(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_events_date_category (event_date, category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE registrations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  participant_name VARCHAR(150) NOT NULL,
  participant_email VARCHAR(255) NOT NULL,
  token VARCHAR(64) NOT NULL,
  registered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cancelled_at DATETIME NULL,
  status ENUM('active','cancelled') NOT NULL DEFAULT 'active',
  CONSTRAINT fk_registrations_event
    FOREIGN KEY (event_id) REFERENCES events(id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_registrations_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  UNIQUE KEY uq_registrations_token (token),
  UNIQUE KEY uq_active_registration (event_id, participant_email, status),
  INDEX idx_registrations_event_status (event_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE email_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id INT UNSIGNED NULL,
  registration_id INT UNSIGNED NULL,
  recipient_email VARCHAR(255) NOT NULL,
  subject VARCHAR(255) NOT NULL,
  status ENUM('sent','failed') NOT NULL,
  error_message TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_email_logs_event
    FOREIGN KEY (event_id) REFERENCES events(id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_email_logs_registration
    FOREIGN KEY (registration_id) REFERENCES registrations(id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO categories (id, name, slug, color) VALUES
  (1, 'Tech', 'tech', '#2563eb'),
  (2, 'Design', 'design', '#7c3aed'),
  (3, 'Business', 'business', '#ea580c'),
  (4, 'Science', 'science', '#16a34a');

INSERT INTO users (id, full_name, email, password, role) VALUES
  (1, 'Organisateur ENSA', 'orga@ensa.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'organizer'),
  (2, 'Admin EventHub', 'admin@eventhub.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
  (3, 'Yassine El Fassi', 'yassine@example.ma', NULL, 'participant'),
  (4, 'Salma Benali', 'salma@example.ma', NULL, 'participant'),
  (5, 'Mehdi Khalil', 'mehdi@example.ma', NULL, 'participant'),
  (6, 'Zineb Moussaoui', 'zineb@example.ma', NULL, 'participant'),
  (7, 'Noura Amrani', 'noura@example.ma', NULL, 'participant');

INSERT INTO events
  (id, title, description, event_date, location, capacity, price, category_id, organizer_id, capacity_alert_sent)
VALUES
  (1, 'DevFest Marrakech 2026',
   'Conference tech autour du cloud, du web moderne, de l IA et des pratiques de developpement.',
   '2026-09-20 09:00:00', 'ENSA Marrakech', 5, 0.00, 1, 1, 0),
  (2, 'UX Design Workshop',
   'Atelier pratique sur le prototypage, les tests utilisateurs et la conception de parcours.',
   '2026-07-28 14:00:00', 'Ecole Nationale des Arts, Marrakech', 30, 150.00, 2, 1, 0),
  (3, 'Startup Weekend Marrakech',
   '54 heures pour transformer une idee en projet viable avec mentors, jury et pitch final.',
   '2026-08-30 18:00:00', 'Universite Cadi Ayyad', 60, 200.00, 3, 1, 0),
  (4, 'IA et Medecine',
   'Rencontre scientifique sur les usages responsables de l intelligence artificielle en sante.',
   '2026-10-10 10:00:00', 'Hopital Ibn Tofail, Marrakech', 120, 0.00, 4, 1, 0);

INSERT INTO registrations
  (event_id, user_id, participant_name, participant_email, token, registered_at, status)
VALUES
  (1, 3, 'Yassine El Fassi', 'yassine@example.ma', '1111111111111111111111111111111111111111111111111111111111111111', NOW() - INTERVAL 3 DAY, 'active'),
  (1, 4, 'Salma Benali', 'salma@example.ma', '2222222222222222222222222222222222222222222222222222222222222222', NOW() - INTERVAL 2 DAY, 'active'),
  (1, 5, 'Mehdi Khalil', 'mehdi@example.ma', '3333333333333333333333333333333333333333333333333333333333333333', NOW() - INTERVAL 1 DAY, 'active'),
  (2, 6, 'Zineb Moussaoui', 'zineb@example.ma', '4444444444444444444444444444444444444444444444444444444444444444', NOW() - INTERVAL 5 DAY, 'active'),
  (3, 7, 'Noura Amrani', 'noura@example.ma', '5555555555555555555555555555555555555555555555555555555555555555', NOW() - INTERVAL 6 HOUR, 'active');

SET FOREIGN_KEY_CHECKS = 1;
