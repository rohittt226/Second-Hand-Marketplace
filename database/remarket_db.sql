-- =====================================================================
--  ReMarket - Second Hand Marketplace
--  Database: remarket_db
--  Import this file in phpMyAdmin (Import tab) or run it in the MySQL console.
--  WARNING: it drops and re-creates the tables, so re-importing resets all data.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS remarket_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE remarket_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS ads;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. users
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(100) NOT NULL,
  email       VARCHAR(150) NOT NULL,
  mobile      VARCHAR(15)  NOT NULL,
  password    VARCHAR(255) NOT NULL,           -- password_hash() output
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. categories
-- ---------------------------------------------------------------------
CREATE TABLE categories (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_name  VARCHAR(60)  NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_category_name (category_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. ads
--    NOTE: the product condition column is called item_condition because
--    CONDITION is a reserved word in MySQL.
-- ---------------------------------------------------------------------
CREATE TABLE ads (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id         INT UNSIGNED NOT NULL,
  category_id     INT UNSIGNED NOT NULL,
  title           VARCHAR(120) NOT NULL,
  description     TEXT         NOT NULL,
  price           DECIMAL(10,2) NOT NULL,
  item_condition  ENUM('New','Like New','Good','Fair') NOT NULL DEFAULT 'Good',
  location        VARCHAR(100) NOT NULL,
  contact         VARCHAR(15)  NOT NULL,
  image           VARCHAR(255) DEFAULT NULL,
  status          ENUM('Available','Sold') NOT NULL DEFAULT 'Available',
  is_featured     TINYINT(1)   NOT NULL DEFAULT 0,
  views           INT UNSIGNED NOT NULL DEFAULT 0,
  created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ads_user (user_id),
  KEY idx_ads_category (category_id),
  KEY idx_ads_status_created (status, created_at),
  CONSTRAINT fk_ads_user     FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_ads_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. messages (buyer <-> seller)
-- ---------------------------------------------------------------------
CREATE TABLE messages (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  sender_id    INT UNSIGNED NOT NULL,
  receiver_id  INT UNSIGNED NOT NULL,
  ad_id        INT UNSIGNED NOT NULL,
  message      TEXT         NOT NULL,
  is_read      TINYINT(1)   NOT NULL DEFAULT 0,
  created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_msg_receiver (receiver_id, is_read),
  KEY idx_msg_sender (sender_id),
  KEY idx_msg_ad (ad_id),
  CONSTRAINT fk_msg_sender   FOREIGN KEY (sender_id)   REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_msg_receiver FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_msg_ad       FOREIGN KEY (ad_id)       REFERENCES ads(id)   ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. contact_messages (Contact Us form)
-- ---------------------------------------------------------------------
CREATE TABLE contact_messages (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(100) NOT NULL,
  email       VARCHAR(150) NOT NULL,
  subject     VARCHAR(150) NOT NULL,
  message     TEXT         NOT NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  SAMPLE DATA
-- =====================================================================

INSERT INTO categories (id, category_name) VALUES
  (1, 'Electronics'),
  (2, 'Mobiles'),
  (3, 'Vehicles'),
  (4, 'Furniture'),
  (5, 'Books'),
  (6, 'Fashion'),
  (7, 'Sports'),
  (8, 'Home Appliances'),
  (9, 'Other');

-- Demo users. Password for ALL demo accounts:  Demo@123
INSERT INTO users (id, name, email, mobile, password, created_at) VALUES
  (1, 'Aarav Sharma', 'aarav@example.com', '9876543210', '$2y$10$gZHU5gKnpDlM1ZiMBRQ3TODw3U14dfnszRZAc.tqd34hNKEj20Tq.', NOW() - INTERVAL 60 DAY),
  (2, 'Priya Verma',  'priya@example.com', '9823456781', '$2y$10$gZHU5gKnpDlM1ZiMBRQ3TODw3U14dfnszRZAc.tqd34hNKEj20Tq.', NOW() - INTERVAL 45 DAY),
  (3, 'Rohan Mehta',  'rohan@example.com', '9712345678', '$2y$10$gZHU5gKnpDlM1ZiMBRQ3TODw3U14dfnszRZAc.tqd34hNKEj20Tq.', NOW() - INTERVAL 30 DAY),
  (4, 'Sneha Patel',  'sneha@example.com', '9898765432', '$2y$10$gZHU5gKnpDlM1ZiMBRQ3TODw3U14dfnszRZAc.tqd34hNKEj20Tq.', NOW() - INTERVAL 15 DAY);

INSERT INTO ads (id, user_id, category_id, title, description, price, item_condition, location, contact, image, status, is_featured, views, created_at) VALUES
  (1, 1, 2, 'iPhone 13 128GB Midnight - Excellent Condition',
   'Selling my iPhone 13 (128GB, Midnight). Battery health 91%, no scratches, always used with a case and tempered glass. Comes with the original box, cable and a 20W adapter. Face ID and all cameras work perfectly. Bill available.',
   38500.00, 'Like New', 'Indore, Madhya Pradesh', '9876543210', 'commons:IPhone_13.jpg', 'Available', 1, 128, NOW() - INTERVAL 2 DAY),
  (2, 2, 1, 'Dell Inspiron 15 Laptop - i5 11th Gen, 16GB RAM, 512GB SSD',
   'Dell Inspiron 15 with Intel Core i5 11th generation, 16GB RAM and 512GB NVMe SSD. Perfect for students and office work. Battery backup around 4 hours. Windows 11 licensed. Charger included. Minor wear on the lid.',
   32000.00, 'Good', 'Bhopal, Madhya Pradesh', '9823456781', 'commons:Dell_Inspiron_7472.jpg', 'Available', 1, 96, NOW() - INTERVAL 3 DAY),
  (3, 3, 3, 'Honda Activa 6G 2021 - 18,000 km, Single Owner',
   'Honda Activa 6G, 2021 model, single owner, 18,000 km driven. Regular service done at authorized center. All papers clear, insurance valid till next year. New rear tyre fitted recently. Smooth ride and great mileage.',
   54000.00, 'Good', 'Indore, Madhya Pradesh', '9712345678', 'commons:Honda_Activa_6G.jpg', 'Available', 1, 210, NOW() - INTERVAL 4 DAY),
  (4, 4, 4, '3-Seater Fabric Sofa Set - Grey, Very Comfortable',
   'Premium grey fabric 3-seater sofa in great condition. Thick cushions, solid wooden frame, no tears or stains. Moving to another city so need to sell quickly. Buyer must arrange pickup.',
   14500.00, 'Good', 'Pune, Maharashtra', '9898765432', 'commons:Couch-furniture-living-room-sofa_(24300293356).jpg', 'Available', 1, 74, NOW() - INTERVAL 5 DAY),
  (5, 1, 5, 'Class 12 NCERT + Reference Books Combo (Physics, Chemistry, Maths)',
   'Complete set of Class 12 NCERT books along with HC Verma, Cengage and RD Sharma. Clean pages with very little highlighting. Ideal for JEE and board preparation. Sold only as a combo.',
   2200.00, 'Good', 'Indore, Madhya Pradesh', '9876543210', 'commons:Stack_of_school_books_on_top_of_a_table.jpg', 'Available', 0, 41, NOW() - INTERVAL 1 DAY),
  (6, 2, 6, 'Levi''s Denim Jacket - Size M, Hardly Worn',
   'Classic blue Levi''s denim jacket, size medium. Worn only a few times, no fading or damage. Original price was around Rs. 5,000. Washed and ready to use.',
   1800.00, 'Like New', 'Jaipur, Rajasthan', '9823456781', 'commons:Denim_jacket.jpg', 'Available', 0, 33, NOW() - INTERVAL 6 DAY),
  (7, 3, 7, 'Hybrid Cycle 21-Speed Gear - Alloy Frame',
   'Hybrid bicycle with 21-speed Shimano gears, alloy frame, front suspension and disc brakes. Used for about one year for fitness rides. Tyres in good condition. Recently serviced.',
   6500.00, 'Good', 'Mumbai, Maharashtra', '9712345678', 'commons:Hybrid-bicycle-1.jpg', 'Available', 0, 58, NOW() - INTERVAL 7 DAY),
  (8, 4, 8, 'LG 260L Double Door Refrigerator - 3 Star',
   'LG 260L frost-free double door refrigerator, 3 star rating. Cooling is excellent and runs silently. 4 years old, always maintained. Selling because we bought a bigger one. Delivery can be arranged locally at extra cost.',
   13500.00, 'Good', 'Delhi, NCR', '9898765432', 'commons:LG_refrigerator.jpg', 'Available', 1, 89, NOW() - INTERVAL 8 DAY),
  (9, 1, 1, 'Sony MDR-7506 Professional Studio Headphones',
   'Sony MDR-7506 studio monitor headphones in black. Crisp, detailed sound and a foldable design. Ear pads are in great shape. Includes the carry pouch and a 6.3mm adapter. Purchased last year with bill.',
   12500.00, 'Like New', 'Indore, Madhya Pradesh', '9876543210', 'commons:Sony_MDR-7506_headphones.jpg', 'Available', 0, 67, NOW() - INTERVAL 9 DAY),
  (10, 2, 2, 'Samsung Galaxy S21 FE 5G - 8GB/128GB',
   'Samsung Galaxy S21 FE 5G, graphite colour. Screen is flawless with a screen guard from day one. Battery lasts a full day. Box, charger and a silicone cover included.',
   21000.00, 'Good', 'Bhopal, Madhya Pradesh', '9823456781', 'commons:Galaxy_S21.jpg', 'Available', 0, 52, NOW() - INTERVAL 10 DAY),
  (11, 3, 4, 'Solid Wood Study Table with Drawers',
   'Sturdy sheesham wood study table with three drawers and a bookshelf on top. Dimensions 4ft x 2ft. A few minor scratches on the surface, nothing structural. Perfect for students.',
   4800.00, 'Fair', 'Indore, Madhya Pradesh', '9712345678', 'commons:Desk.jpg', 'Available', 0, 29, NOW() - INTERVAL 11 DAY),
  (12, 4, 7, 'Yonex Badminton Racket Pair with Kit Bag',
   'Pair of Yonex Astrox rackets with a 6-piece shuttle tube and kit bag. Strings recently replaced. Great for intermediate players. Selling as I have stopped playing.',
   2500.00, 'Good', 'Pune, Maharashtra', '9898765432', 'commons:Yonex_Nanoray_10.jpg', 'Available', 0, 24, NOW() - INTERVAL 12 DAY),
  (13, 1, 8, 'IFB 6.5 kg Front Load Washing Machine',
   'IFB front-load washing machine, 6.5 kg capacity, 2019 model. Works perfectly with all programs functional. Drum is clean and the door seal is fine. Pickup only.',
   9800.00, 'Fair', 'Indore, Madhya Pradesh', '9876543210', 'commons:Front_loader_Washing_machine.jpg', 'Available', 0, 37, NOW() - INTERVAL 13 DAY),
  (14, 2, 3, 'Royal Enfield Classic 350 - 2019, 32,000 km',
   'Royal Enfield Classic 350 in Stealth Black, 2019 model, 32,000 km. Second owner, well maintained, new battery and chain set. All documents ready for transfer. Test ride available on request.',
   115000.00, 'Good', 'Jaipur, Rajasthan', '9823456781', 'commons:Royal_Enfield_Classic_350_(2017_Model_Year).jpg', 'Available', 1, 305, NOW() - INTERVAL 14 DAY),
  (15, 3, 5, 'Harry Potter Complete Book Set (Paperback, 7 Books)',
   'Complete Harry Potter paperback collection, all 7 books in the UK edition. Spines intact, pages are clean and unmarked. A perfect gift or a great addition to your shelf.',
   2400.00, 'Like New', 'Mumbai, Maharashtra', '9712345678', 'commons:Harry_Potter_british_books.jpg', 'Available', 0, 45, NOW() - INTERVAL 16 DAY),
  (16, 4, 6, 'Woodland Leather Boots - Size 9, Tan',
   'Genuine leather Woodland boots in tan, UK size 9. Comfortable sole, worn for one season. Polished and ready to wear. No bills available.',
   2100.00, 'Good', 'Delhi, NCR', '9898765432', 'commons:Leather_boot.jpg', 'Available', 0, 19, NOW() - INTERVAL 18 DAY),
  (17, 1, 9, 'Acoustic Guitar with Bag, Tuner and Picks',
   'Beginner-friendly acoustic guitar with a padded gig bag, clip-on tuner and a set of picks. Strings are fairly new. Great tone for the price. Selling because I upgraded.',
   3200.00, 'Good', 'Indore, Madhya Pradesh', '9876543210', 'commons:Ovation_acoustic_guitar.jpg', 'Available', 0, 31, NOW() - INTERVAL 20 DAY),
  (18, 2, 2, 'Android Smartphone 8GB/128GB - Sold',
   'This listing is marked as sold and is here to demonstrate the Sold status on the My Ads page.',
   14000.00, 'Good', 'Bhopal, Madhya Pradesh', '9823456781', 'commons:Android_Smartphone.jpg', 'Sold', 0, 12, NOW() - INTERVAL 25 DAY);

INSERT INTO messages (sender_id, receiver_id, ad_id, message, is_read, created_at) VALUES
  (2, 1, 1, 'Hi Aarav, is the iPhone 13 still available? Would you accept Rs. 36,000?', 1, NOW() - INTERVAL 1 DAY - INTERVAL 3 HOUR),
  (1, 2, 1, 'Hello Priya! Yes, it is available. My best price is Rs. 37,500 and I can meet in Indore.', 1, NOW() - INTERVAL 1 DAY - INTERVAL 1 HOUR),
  (2, 1, 1, 'Sounds good. Can we meet this Saturday evening?', 0, NOW() - INTERVAL 5 HOUR),
  (3, 1, 9, 'Is the Sony headphone bill available? Also, any warranty left?', 0, NOW() - INTERVAL 2 HOUR),
  (1, 3, 3, 'Hi Rohan, what is the lowest you can do for the Activa?', 1, NOW() - INTERVAL 2 DAY),
  (3, 1, 3, 'Hi Aarav, the lowest is Rs. 52,000. Papers are all clear.', 0, NOW() - INTERVAL 1 DAY);
