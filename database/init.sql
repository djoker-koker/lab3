CREATE DATABASE IF NOT EXISTS nexcent_travel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER DATABASE nexcent_travel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nexcent_travel;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS manufacturers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  description TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  alias VARCHAR(140) NOT NULL UNIQUE,
  description VARCHAR(500) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login DATETIME NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  manufacturer_id INT UNSIGNED NULL,
  category_id INT UNSIGNED NOT NULL,
  name VARCHAR(180) NOT NULL,
  alias VARCHAR(190) NOT NULL UNIQUE,
  short_description VARCHAR(500) NOT NULL,
  description TEXT NOT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  image VARCHAR(255) NULL,
  available TINYINT(1) NOT NULL DEFAULT 1,
  stock INT UNSIGNED NOT NULL DEFAULT 5,
  meta_keywords VARCHAR(500) NULL,
  meta_description VARCHAR(500) NULL,
  meta_title VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_products_manufacturer FOREIGN KEY (manufacturer_id) REFERENCES manufacturers(id) ON DELETE SET NULL,
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
  CONSTRAINT chk_products_price CHECK (price >= 0),
  INDEX idx_products_category (category_id),
  INDEX idx_products_available (available),
  INDEX idx_products_price (price)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_properties (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  property_name VARCHAR(120) NOT NULL,
  property_value VARCHAR(255) NOT NULL,
  property_price DECIMAL(10,2) NULL,
  CONSTRAINT fk_properties_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  UNIQUE KEY uq_product_property (product_id, property_name),
  INDEX idx_properties_product (product_id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_images (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  image VARCHAR(255) NOT NULL,
  title VARCHAR(180) NULL,
  CONSTRAINT fk_product_images_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  UNIQUE KEY uq_product_image (product_id, image),
  INDEX idx_product_images_product (product_id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS feedback (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  subject VARCHAR(80) NOT NULL,
  message TEXT NOT NULL,
  rating TINYINT UNSIGNED NULL,
  status ENUM('new','in_progress','resolved') NOT NULL DEFAULT 'new',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_feedback_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT chk_feedback_rating CHECK (rating IS NULL OR rating BETWEEN 1 AND 5),
  INDEX idx_feedback_user (user_id),
  INDEX idx_feedback_status (status)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_reviews (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_review_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_review_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT chk_review_rating CHECK (rating BETWEEN 1 AND 5),
  INDEX idx_review_product (product_id, created_at),
  INDEX idx_review_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS php_sessions (
  session_id VARCHAR(128) NOT NULL PRIMARY KEY,
  session_data MEDIUMBLOB NOT NULL,
  expires_at BIGINT UNSIGNED NOT NULL,
  last_activity TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_php_sessions_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_sessions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  session_token VARCHAR(128) NOT NULL UNIQUE,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(500) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME NOT NULL,
  CONSTRAINT fk_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_sessions_user (user_id),
  INDEX idx_sessions_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_actions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  action VARCHAR(160) NOT NULL,
  page VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_actions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_actions_user_created (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cart_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  quantity SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_cart_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  UNIQUE KEY uq_cart_user_product (user_id, product_id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  status ENUM('new','confirmed','completed','cancelled') NOT NULL DEFAULT 'new',
  total_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_orders_user_created (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NULL,
  product_name VARCHAR(180) NOT NULL,
  quantity SMALLINT UNSIGNED NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS newsletter_subscriptions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Normalize tables created by an earlier build before importing Cyrillic seed data.
ALTER TABLE manufacturers CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE categories CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE users CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE products CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE product_properties CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE product_images CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE feedback CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE php_sessions CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE user_sessions CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE user_actions CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE cart_items CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE orders CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE order_items CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE newsletter_subscriptions CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT INTO manufacturers (id, name, description)
VALUES (1, 'Nexcent Travel', 'Организатор туристических поездок и авторских маршрутов.')
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description);

INSERT INTO categories (id, name, alias, description) VALUES
(1, 'Экспедиции и горы', 'mountains', 'Активные маршруты, горные тропы и панорамные виды.'),
(2, 'Побережье и отдых', 'coast', 'Морские прогулки, пляжи и отдых у воды.'),
(3, 'Городские и короткие туры', 'city', 'Культурные маршруты и поездки на несколько дней.')
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description);

INSERT INTO products
(id, manufacturer_id, category_id, name, alias, short_description, description, price, image, available, meta_keywords, meta_description, meta_title)
VALUES
(1,1,1,'Горный маршрут «Высота»','mountain-height','5 дней в горах с инструктором, панорамными тропами и уютным размещением.','Пятидневное путешествие для тех, кто хочет увидеть горные долины, пройти по красивым тропам и провести время в небольшой группе. В стоимость входят сопровождение инструктора, проживание и завтраки.',45000,'assets/images/tour-mountain-1.jpg',1,'горный тур, трекинг, экспедиция','Пятидневный горный маршрут с инструктором.','Горный маршрут «Высота»'),
(2,1,1,'Горный маршрут «Панорама»','mountain-panorama','7 дней среди горных вершин и панорамных площадок.','Недельная программа с несколькими маршрутами разной сложности. Днём — прогулки и смотровые площадки, вечером — отдых в горном доме. Подходит путешественникам с базовой физической подготовкой.',58000,'assets/images/tour-mountain-2.jpg',1,'горы, панорама, трекинг','Недельный тур по горным маршрутам.','Горный маршрут «Панорама»'),
(3,1,1,'Экспедиция «Тропа облаков»','mountain-cloud-trail','6 дней активного трекинга, видовых площадок и природы.','Маршрут для любителей активного отдыха: переходы по природным тропам, остановки у видовых площадок и сопровождение опытного гида. Группа до 12 человек.',52000,'assets/images/tour-mountain-3.jpg',1,'экспедиция, горы, поход','Активная шестидневная экспедиция.','Экспедиция «Тропа облаков»'),
(4,1,2,'Морской берег «Лазурный»','coast-azure','6 дней у моря, прогулки на катере и размещение рядом с пляжем.','Отдых на побережье с проживанием в комфортном отеле, морской прогулкой и свободным временем. В программу включены трансфер и сопровождение координатора.',63000,'assets/images/tour-coast-1.jpg',1,'море, побережье, отдых','Шесть дней отдыха на побережье.','Морской берег «Лазурный»'),
(5,1,2,'Побережье «Тихая бухта»','coast-quiet-bay','5 дней спокойного отдыха и прогулок по набережным.','Неспешная поездка для перезагрузки: прогулки у воды, локальные кафе и свободный график. Отличный вариант для пары или небольшой компании.',49000,'assets/images/tour-coast-2.jpg',1,'побережье, бухта, отпуск','Спокойный пятидневный отдых у моря.','Побережье «Тихая бухта»'),
(6,1,2,'Морское путешествие «Горизонт»','coast-horizon','8 дней вдоль залива с расширенной экскурсионной программой.','Восьмидневный тур с несколькими остановками вдоль побережья, морскими экскурсиями и проживанием в отелях по маршруту. В стоимость включены основные переезды.',76000,'assets/images/tour-coast-3.jpg',1,'морское путешествие, залив, экскурсии','Восьмидневный маршрут вдоль побережья.','Морское путешествие «Горизонт»'),
(7,1,3,'Городской уикенд «Истории улиц»','city-street-stories','3 дня архитектуры, музеев и прогулок по историческому центру.','Короткое путешествие с пешеходной экскурсией, посещением музея и свободным временем. Подходит для первого знакомства с городом.',24000,'assets/images/tour-city-1.jpg',1,'городской тур, выходные, экскурсия','Трёхдневный городской уикенд.','Городской уикенд «Истории улиц»'),
(8,1,3,'Городской маршрут «Культурный код»','city-culture-code','4 дня исторического центра, локальных мест и гастрономии.','Четырёхдневная программа с гидом, посещением знаковых мест и рекомендациями локальных заведений. Небольшие группы и комфортный темп.',31000,'assets/images/tour-city-2.jpg',1,'город, культура, гастрономия','Четыре дня культурного путешествия.','Городской маршрут «Культурный код»'),
(9,1,3,'Поездка выходного дня «Рядом»','city-weekend-nearby','3 дня с трансфером и лёгкой экскурсионной программой.','Небольшое путешествие на выходные: удобный трансфер, прогулки и знакомство с местной историей. Можно отправиться одному или с друзьями.',26500,'assets/images/tour-city-3.jpg',1,'выходные, городской тур, короткая поездка','Трёхдневная поездка выходного дня.','Поездка выходного дня «Рядом»')
ON DUPLICATE KEY UPDATE
name=VALUES(name), category_id=VALUES(category_id), short_description=VALUES(short_description), description=VALUES(description), price=VALUES(price), image=VALUES(image), available=VALUES(available), meta_keywords=VALUES(meta_keywords), meta_description=VALUES(meta_description), meta_title=VALUES(meta_title);

UPDATE product_images pi JOIN products p ON p.id = pi.product_id SET pi.image = p.image, pi.title = p.name WHERE p.id BETWEEN 1 AND 9;
INSERT IGNORE INTO product_images (product_id, image, title)
SELECT p.id, p.image, p.name FROM products p WHERE p.id BETWEEN 1 AND 9;

-- Rebuild the demo properties so text imported with a wrong client charset is corrected.
DELETE FROM product_properties WHERE product_id BETWEEN 1 AND 9;
INSERT IGNORE INTO product_properties (product_id, property_name, property_value)
SELECT p.id, 'Организатор', 'Nexcent Travel' FROM products p WHERE p.id BETWEEN 1 AND 9;

INSERT IGNORE INTO product_properties (product_id, property_name, property_value)
SELECT p.id, 'Категория', c.name FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id BETWEEN 1 AND 9;

INSERT INTO users (name, email, password_hash, role)
VALUES ('Администратор', 'admin@nexcent.local', '$2y$12$nzif2EG7WlXzoWFblEA0eO.yZuXt1BJpVsuWpWAm.cBOQLrCRFdhS', 'admin')
ON DUPLICATE KEY UPDATE name='Администратор', role='admin';
