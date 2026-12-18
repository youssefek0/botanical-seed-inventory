-- Botanical Seed Inventory — database schema and sample data
-- Import in phpMyAdmin (Import tab) or: mysql -u root < database/schema.sql

CREATE DATABASE IF NOT EXISTS seed_inventory CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE seed_inventory;

DROP TABLE IF EXISTS seeds;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,            -- password_hash() / bcrypt
    role          ENUM('manager', 'staff') NOT NULL DEFAULT 'staff',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE seeds (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    type       VARCHAR(100) NOT NULL,
    category   VARCHAR(100) NOT NULL,
    quantity   INT UNSIGNED NOT NULL DEFAULT 0,     -- seed packets, never negative
    date_added DATE NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_quantity CHECK (quantity >= 0),
    INDEX idx_name (name),
    INDEX idx_type (type),
    INDEX idx_category (category)
) ENGINE=InnoDB;

-- Demo manager account for local testing only.
-- Username: manager   Password: SeedBank#2026   (change it before any real deployment)
INSERT INTO users (username, password_hash, role) VALUES
('manager', '$2y$10$6Uy.sRJF5E0siUI2R/BkOuJ9WmA4zWz4jUvUnrBP4jl9.dLD92LXG', 'manager');

INSERT INTO seeds (name, type, category, quantity, date_added) VALUES
('Sweet Basil (Genovese)',      'Herb',      'Culinary',    24, '2026-11-02'),
('Thai Basil',                  'Herb',      'Culinary',     3, '2026-11-05'),
('German Chamomile',            'Herb',      'Medicinal',   18, '2026-10-21'),
('Purple Coneflower (Echinacea)','Flower',   'Medicinal',    4, '2026-10-14'),
('Cherry Tomato (Sungold)',     'Vegetable', 'Edible',      30, '2026-09-30'),
('Rainbow Chard',               'Vegetable', 'Edible',      12, '2026-09-18'),
('Common Milkweed',             'Wildflower','Native',       2, '2026-08-27'),
('Black-eyed Susan',            'Wildflower','Native',      15, '2026-08-11'),
('English Lavender (Hidcote)',  'Herb',      'Aromatic',     9, '2026-07-29'),
('Sunflower (Mammoth Grey)',    'Flower',    'Ornamental',  40, '2026-07-03'),
('Desert Rose (Adenium)',       'Succulent', 'Ornamental',   1, '2026-06-19'),
('Moringa',                     'Tree',      'Medicinal',    7, '2026-06-02');
