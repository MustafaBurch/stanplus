-- =====================================================================
-- StanPlus d.o.o. – database schema and sample data
-- MySQL 8 / MariaDB 10.4+, InnoDB, utf8mb4
--
-- Import (phpMyAdmin): create a database "stanplus" with collation
-- utf8mb4_unicode_ci, select it and import this file.
-- Import (terminal):   mysql -u root -e "CREATE DATABASE stanplus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
--                      mysql -u root stanplus < database/stanplus.sql
--
-- Test passwords: admins "Admin123!", users "User123!" (stored as bcrypt hashes).
-- =====================================================================

SET NAMES utf8mb4;

-- Drop child tables first, so foreign keys never block a re-import
DROP TABLE IF EXISTS favorites;
DROP TABLE IF EXISTS inquiries;
DROP TABLE IF EXISTS apartment_images;
DROP TABLE IF EXISTS apartments;
DROP TABLE IF EXISTS cities;
DROP TABLE IF EXISTS users;

-- ---------------------------------------------------------------------
-- users: customers and company staff
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  first_name    VARCHAR(50)  NOT NULL,
  last_name     VARCHAR(50)  NOT NULL,
  email         VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  phone         VARCHAR(30)  NULL,
  role          ENUM('admin', 'user') NOT NULL DEFAULT 'user',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- cities: where the company builds apartments
-- ---------------------------------------------------------------------
CREATE TABLE cities (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL UNIQUE,
  postal_code VARCHAR(10)  NULL,
  region      VARCHAR(100) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- apartments: the company's own apartments
--   city_id    RESTRICT: a city that still has apartments cannot be deleted
--   created_by SET NULL: deleting a staff account keeps its apartments
--   latitude/longitude are filled by Nominatim; NULL if geocoding failed
-- ---------------------------------------------------------------------
CREATE TABLE apartments (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(150)   NOT NULL,
  description TEXT           NULL,
  price       DECIMAL(12, 2) NOT NULL,
  area_m2     DECIMAL(7, 2)  NOT NULL,
  rooms       INT            NOT NULL,
  floor       INT            NULL,
  year_built  INT            NULL,
  address     VARCHAR(255)   NOT NULL,
  latitude    DECIMAL(10, 7) NULL,
  longitude   DECIMAL(10, 7) NULL,
  status      ENUM('available', 'reserved', 'sold') NOT NULL DEFAULT 'available',
  city_id     INT            NOT NULL,
  created_by  INT            NULL,
  created_at  DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_apartments_city FOREIGN KEY (city_id)
    REFERENCES cities (id) ON DELETE RESTRICT,
  CONSTRAINT fk_apartments_user FOREIGN KEY (created_by)
    REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- apartment_images: photos of an apartment; one of them is the main one
--   CASCADE: deleting an apartment deletes its images
-- ---------------------------------------------------------------------
CREATE TABLE apartment_images (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  apartment_id INT          NOT NULL,
  image_url    VARCHAR(255) NOT NULL,
  is_primary   BOOLEAN      NOT NULL DEFAULT FALSE,
  CONSTRAINT fk_images_apartment FOREIGN KEY (apartment_id)
    REFERENCES apartments (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- inquiries: questions users send to the company about an apartment
--   CASCADE: deleting a user or an apartment deletes its inquiries
-- ---------------------------------------------------------------------
CREATE TABLE inquiries (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  user_id      INT  NOT NULL,
  apartment_id INT  NOT NULL,
  message      TEXT NOT NULL,
  admin_reply  TEXT NULL,
  status       ENUM('new', 'answered', 'closed') NOT NULL DEFAULT 'new',
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_inquiries_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_inquiries_apartment FOREIGN KEY (apartment_id)
    REFERENCES apartments (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- favorites: many-to-many between users and apartments
--   UNIQUE: the same apartment cannot be saved twice by one user
-- ---------------------------------------------------------------------
CREATE TABLE favorites (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  user_id      INT NOT NULL,
  apartment_id INT NOT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_favorites_user_apartment UNIQUE (user_id, apartment_id),
  CONSTRAINT fk_favorites_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_favorites_apartment FOREIGN KEY (apartment_id)
    REFERENCES apartments (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Sample data (the same data the frontend shows)
-- =====================================================================

INSERT INTO users (id, first_name, last_name, email, password_hash, phone, role, created_at) VALUES
(1, 'Emir',  'Kovačević',  'emir.kovacevic@stanplus.ba',   '$2y$10$tsMQOLNca1J0Ho5HW8/1WORyOuwPzwjMdQXNn5pxvBCoWAQ51olw2', '+387 33 123 450', 'admin', '2026-01-01 09:00:00'),
(2, 'Selma', 'Omerović',   'selma.omerovic@stanplus.ba',   '$2y$10$w1Z6FzDPCYJZ3oWIMbZVjeYXHUm4zE0SN14c7aVHEJ/DMSSXVhNVa', '+387 33 123 451', 'admin', '2026-01-01 09:05:00'),
(3, 'Amra',  'Hodžić',     'amra.hodzic@example.com',      '$2y$10$Pc/ZEcYQqL6OzrSEbEHZx./GCmiImKKkZz5HZVHv.NW0NQtLCqu6i', '+387 61 234 567', 'user',  '2026-03-12 18:20:00'),
(4, 'Kenan', 'Begić',      'kenan.begic@example.com',      '$2y$10$ynRF30PMg6DRuhs9LerSQ.RGVEgplYAjl3EYrqhfS.QTtsl7aOuJq', '+387 62 345 678', 'user',  '2026-05-20 11:45:00'),
(5, 'Lejla', 'Mehmedović', 'lejla.mehmedovic@example.com', '$2y$10$NKq0swVfPlAVw6ozYpPNDuzTVLdzqmoEVeAGOo5dxD5Mx06GTeMUm', '+387 63 456 789', 'user',  '2026-07-02 16:10:00'),
(6, 'Dino',  'Marić',      'dino.maric@example.com',       '$2y$10$.m/d3vOXPgJtQG8cxHaw7OLn3dRUeleGjawBdyvp37RSubawJD8y.', '+387 65 567 890', 'user',  '2026-09-15 20:30:00');

INSERT INTO cities (id, name, postal_code, region) VALUES
(1, 'Sarajevo',   '71000', 'Sarajevo Canton'),
(2, 'Mostar',     '88000', 'Herzegovina-Neretva Canton'),
(3, 'Tuzla',      '75000', 'Tuzla Canton'),
(4, 'Banja Luka', '78000', 'Republika Srpska'),
(5, 'Zenica',     '72000', 'Zenica-Doboj Canton');

-- Coordinates are approximate (neighbourhood level). Apartment 7 has none,
-- to show how the app behaves when geocoding has failed.
INSERT INTO apartments (id, title, description, price, area_m2, rooms, floor, year_built, address, latitude, longitude, status, city_id, created_by, created_at) VALUES
(1, '2-room apartment, Grbavica',
    'Bright two-room apartment on the 3rd floor of our new residential building in Grbavica. Spacious living room with kitchen and dining area, one bedroom, bathroom and a south-facing balcony. Elevator, video intercom and underground garage.',
    189000.00, 62.00, 2, 3, 2021, 'Zagrebačka 12', 43.8532000, 18.3985000, 'available', 1, 1, '2026-02-10 10:00:00'),
(2, '3-room apartment, Marijin Dvor',
    'Modern three-room apartment close to the business centre of Sarajevo, with two bedrooms, a large living room and a balcony.',
    298000.00, 84.00, 3, 5, 2023, 'Kolodvorska 8', 43.8600000, 18.4010000, 'available', 1, 1, '2026-02-18 10:00:00'),
(3, 'Studio apartment, Centar',
    'Compact studio in the city centre, ideal for students or as an investment.',
    125000.00, 34.00, 1, 2, 2019, 'Titova 45', 43.8586000, 18.4214000, 'reserved', 1, 2, '2026-03-01 10:00:00'),
(4, '3-room apartment with river view',
    'Three-room apartment on the 4th floor with a view of the Neretva river. Parking space in the garage is included in the price.',
    215000.00, 71.00, 3, 4, 2022, 'Bulevar 20', 43.3438000, 17.8078000, 'available', 2, 2, '2026-03-15 10:00:00'),
(5, '2-room apartment, city centre',
    'Two-room apartment on the 1st floor, a short walk from the Pannonian lakes.',
    142000.00, 58.00, 2, 1, 2020, 'Maršala Tita 31', 44.5384000, 18.6734000, 'available', 3, 1, '2026-04-02 10:00:00'),
(6, '4-room family apartment',
    'Large family apartment with three bedrooms, two bathrooms and a big terrace. The building was completed in 2023.',
    279000.00, 105.00, 4, 6, 2023, 'Kralja Petra I 70', 44.7722000, 17.1910000, 'available', 4, 2, '2026-04-20 10:00:00'),
(7, '1-room apartment, Zenica',
    'One-room apartment on the 2nd floor, close to the city centre.',
    89000.00, 41.00, 1, 2, 2018, 'Masarykova 15', NULL, NULL, 'sold', 5, 1, '2026-05-05 10:00:00'),
(8, '3-room apartment, Ilidža',
    'New three-room apartment on the ground floor with a private garden, near the Ilidža spa.',
    239000.00, 78.00, 3, 1, 2024, 'Rustempašina 5', 43.8300000, 18.3100000, 'reserved', 1, 2, '2026-06-01 10:00:00');

INSERT INTO apartment_images (apartment_id, image_url, is_primary) VALUES
(1, 'assets/img/apartments/1-1.jpg', TRUE),  (1, 'assets/img/apartments/1-2.jpg', FALSE),
(2, 'assets/img/apartments/2-1.jpg', TRUE),  (2, 'assets/img/apartments/2-2.jpg', FALSE),
(3, 'assets/img/apartments/3-1.jpg', TRUE),  (3, 'assets/img/apartments/3-2.jpg', FALSE),
(4, 'assets/img/apartments/4-1.jpg', TRUE),  (4, 'assets/img/apartments/4-2.jpg', FALSE),
(5, 'assets/img/apartments/5-1.jpg', TRUE),  (5, 'assets/img/apartments/5-2.jpg', FALSE),
(6, 'assets/img/apartments/6-1.jpg', TRUE),  (6, 'assets/img/apartments/6-2.jpg', FALSE),
(7, 'assets/img/apartments/7-1.jpg', TRUE),  (7, 'assets/img/apartments/7-2.jpg', FALSE),
(8, 'assets/img/apartments/8-1.jpg', TRUE),  (8, 'assets/img/apartments/8-2.jpg', FALSE);

INSERT INTO inquiries (id, user_id, apartment_id, message, admin_reply, status, created_at) VALUES
(1, 5, 7, 'Is the apartment still available?',
    'Unfortunately, this apartment has been sold. New apartments in Zenica will be listed soon.', 'closed', '2026-09-01 14:00:00'),
(2, 3, 8, 'Can I pay in instalments?',
    'We offer payment in up to 3 instalments during construction. The apartment is now reserved.', 'closed', '2026-09-15 09:30:00'),
(3, 4, 6, 'When will the building be finished?',
    'The building was completed in 2023, so the apartment is ready to move in.', 'answered', '2026-09-28 12:15:00'),
(4, 3, 4, 'Does the price include a parking space?',
    'Yes, one parking space in the garage is included in the price.', 'answered', '2026-10-02 17:40:00'),
(5, 6, 2, 'Which direction does the balcony face?', NULL, 'new', '2026-10-08 19:05:00'),
(6, 3, 1, 'Is it possible to schedule a viewing this Saturday?', NULL, 'new', '2026-10-10 08:50:00');

INSERT INTO favorites (user_id, apartment_id, created_at) VALUES
(3, 1, '2026-10-01 10:00:00'),
(3, 4, '2026-10-01 10:05:00'),
(3, 8, '2026-10-03 21:00:00');
