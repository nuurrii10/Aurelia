DROP DATABASE IF EXISTS aurelia_webshop;
CREATE DATABASE aurelia_webshop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE aurelia_webshop;

-- =====================================================
-- AURELIA LUXURY FASHION WEBSHOP
-- SQL-Datei für phpMyAdmin Import oder SQL-Tab
-- Admin: username admin / password admin123
-- Kunde: username mia / password kunde123
-- =====================================================

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    salutation VARCHAR(20) NOT NULL,
    firstname VARCHAR(100) NOT NULL,
    lastname VARCHAR(100) NOT NULL,
    address VARCHAR(255) NOT NULL,
    zip VARCHAR(20) NOT NULL,
    city VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    username VARCHAR(80) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE remember_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE payment_methods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    payment_type VARCHAR(50) NOT NULL,
    card_holder VARCHAR(120) NOT NULL,
    card_last4 CHAR(4) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    rating DECIMAL(2,1) NOT NULL DEFAULT 0.0,
    price DECIMAL(10,2) NOT NULL,
    image_path VARCHAR(255) NOT NULL DEFAULT 'default-product.svg',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB;

CREATE TABLE vouchers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(5) NOT NULL UNIQUE,
    value DECIMAL(10,2) NOT NULL,
    remaining_value DECIMAL(10,2) NOT NULL,
    valid_until DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    total_amount DECIMAL(10,2) NOT NULL,
    voucher_id INT NULL,
    payment_method_id INT NULL,
    invoice_number VARCHAR(40) NULL UNIQUE,
    status ENUM('offen','bezahlt','versendet','storniert') NOT NULL DEFAULT 'offen',
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (voucher_id) REFERENCES vouchers(id),
    FOREIGN KEY (payment_method_id) REFERENCES payment_methods(id)
) ENGINE=InnoDB;

CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NULL,
    product_name VARCHAR(150) NOT NULL,
    product_price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    is_visible TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Benutzer
INSERT INTO users (salutation, firstname, lastname, address, zip, city, email, username, password_hash, role, is_active)
VALUES
('Herr', 'Aurelia', 'Admin', 'Kärntner Straße 1', '1010', 'Wien', 'admin@aurelia.local', 'admin', '$2y$12$RB80F0HIqYolJAGL5nGsrOIh.DuxzqhZMcwS3KOkNOg4qbdW8aShO', 'admin', 1),
('Frau', 'Mia', 'Sommer', 'Mariahilfer Straße 10', '1060', 'Wien', 'mia@example.com', 'mia', '$2y$12$JdHBviYvN40Ju1bpMb.MuOzqwCy4eIX6VWaaPZuWjWCrEs/pzM2gO', 'customer', 1);

-- Zahlungsmethoden
INSERT INTO payment_methods (user_id, payment_type, card_holder, card_last4)
VALUES
(2, 'Kreditkarte', 'Mia Sommer', '4242'),
(2, 'PayPal', 'Mia Sommer', '0000');

-- Fashion Kategorien
INSERT INTO categories (name) VALUES
('Damenmode'),
('Herrenmode'),
('Schuhe'),
('Taschen'),
('Accessoires');

-- Luxusmode Produkte
INSERT INTO products (category_id, name, description, rating, price, image_path) VALUES
(1, 'Aurelia Satin Evening Dress', 'Elegantes Abendkleid aus glänzendem Satin mit hochwertigem Schnitt. Ideal für Gala, Dinner und besondere Anlässe.', 4.8, 349.90, 'dress_satin.svg'),
(1, 'Aurelia Signature Wool Coat', 'Luxuriöser Wollmantel mit minimalistischer Silhouette, weichem Innenfutter und goldenen Aurelia Details.', 4.7, 499.90, 'wool_coat.svg'),
(1, 'Aurelia Silk Blouse', 'Feine Seidenbluse mit edlem Kragen und dezenten Knöpfen. Kombinierbar für Business und Abendmode.', 4.6, 189.90, 'silk_blouse.svg'),

(2, 'Aurelia Classic Men Blazer', 'Klassischer Herrenblazer für Business und elegante Abendveranstaltungen. Modern geschnitten und hochwertig verarbeitet.', 4.6, 399.90, 'men_blazer.svg'),
(2, 'Aurelia Premium Shirt', 'Premium-Hemd aus Baumwoll-Seiden-Mix mit cleanem Look und angenehmem Tragegefühl.', 4.5, 179.90, 'premium_shirt.svg'),
(2, 'Aurelia Tailored Trousers', 'Elegante Stoffhose mit präzisem Schnitt. Passend zu Blazer, Hemd oder minimalistischen Street-Looks.', 4.4, 219.90, 'tailored_trousers.svg'),

(3, 'Aurelia Crystal Heels', 'Elegante High Heels mit dezenten Kristall-Applikationen und feinem Lederfinish.', 4.9, 279.90, 'crystal_heels.svg'),
(3, 'Aurelia Luxe Sneaker', 'Luxuriöser Sneaker aus Leder mit goldenen Akzenten und Aurelia Logo.', 4.7, 249.90, 'luxe_sneaker.svg'),
(3, 'Aurelia Milano Loafer', 'Edler Loafer aus glattem Leder mit klassischer Form und hohem Tragekomfort.', 4.6, 299.90, 'milano_loafer.svg'),

(4, 'Aurelia Milano Handbag', 'Edle Handtasche aus strukturiertem Leder mit goldener Hardware und Signature-Verschluss.', 4.9, 699.90, 'milano_bag.svg'),
(4, 'Aurelia Mini Crossbody', 'Kompakte Crossbody-Bag für elegante Alltagslooks. Leicht, hochwertig und zeitlos.', 4.6, 449.90, 'crossbody_bag.svg'),
(4, 'Aurelia Monogram Tote', 'Geräumige Tote Bag mit Monogramm-Struktur und verstärkten Ledergriffen.', 4.8, 599.90, 'monogram_tote.svg'),

(5, 'Aurelia Gold Buckle Belt', 'Designer-Gürtel aus Leder mit goldener Aurelia Schnalle. Minimalistisch und luxuriös.', 4.4, 159.90, 'gold_belt.svg'),
(5, 'Aurelia Paris Sunglasses', 'Luxuriöse Sonnenbrille mit modernem Rahmen und UV-Schutz.', 4.5, 199.90, 'paris_sunglasses.svg'),
(5, 'Aurelia Silk Scarf', 'Feiner Seidenschal mit Aurelia Muster. Geeignet als Accessoire für Tasche, Hals oder Haar.', 4.7, 129.90, 'silk_scarf.svg');

-- Gutscheine
INSERT INTO vouchers (code, value, remaining_value, valid_until)
VALUES
('AUR10', 10.00, 10.00, '2027-12-31'),
('LUX50', 50.00, 50.00, '2027-12-31'),
('MODE5', 5.00, 5.00, '2027-08-31');
