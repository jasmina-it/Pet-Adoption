-- Файлды қауіпсіз түрде қайта импорттауға болады: кестелер мен деректер өшпейді,
-- бастапқы 12 жануар тек animals кестесі бос болғанда ғана қосылады.
CREATE DATABASE IF NOT EXISTS pawhome CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pawhome;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user','admin') NOT NULL DEFAULT 'user',
    avatar VARCHAR(64) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS animals (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    type ENUM('dog','cat') NOT NULL,
    age VARCHAR(30) NOT NULL,
    description VARCHAR(255) NOT NULL,
    image_url VARCHAR(500) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_animals_type (type),
    INDEX idx_animals_created (created_at)
) ENGINE=InnoDB;

-- Асырап алу өтінімдері: байланыс формасы осында сақтайды.
-- animal_id / user_id өшірілсе, өтінім сақталады (SET NULL), ал animal_name көшірмесі қалады.
CREATE TABLE IF NOT EXISTS adoption_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    animal_id INT UNSIGNED NULL,
    animal_name VARCHAR(100) NULL,
    user_id INT UNSIGNED NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new','processing','done') NOT NULL DEFAULT 'new',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_requests_status (status),
    INDEX idx_requests_animal (animal_id),
    INDEX idx_requests_user (user_id),
    CONSTRAINT fk_requests_animal FOREIGN KEY (animal_id) REFERENCES animals(id) ON DELETE SET NULL,
    CONSTRAINT fk_requests_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 14-апта: жануарларға пікірлер. Жануар немесе пайдаланушы өшсе, пікірлері де өшеді.
CREATE TABLE IF NOT EXISTS comments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    animal_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    body VARCHAR(500) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_comments_animal (animal_id, created_at),
    CONSTRAINT fk_comments_animal FOREIGN KEY (animal_id) REFERENCES animals(id) ON DELETE CASCADE,
    CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Бастапқы деректер (тек animals бос болғанда). created_at мәндері соңғы апталарға таратылған.
INSERT INTO animals (name, type, age, description, image_url, created_at)
SELECT * FROM (
    SELECT 'Max' AS name, 'dog' AS type, '2 жас' AS age, 'Мейірімді және ойнақы' AS description, 'https://images.unsplash.com/photo-1552053831-71594a27632d?w=600' AS image_url, DATE_SUB(NOW(), INTERVAL 60 DAY) AS created_at
    UNION ALL SELECT 'Luna',   'cat', '1 жас', 'Нәзік және байсалды',    'https://images.unsplash.com/photo-1573865526739-10659fec78a5?w=600', DATE_SUB(NOW(), INTERVAL 55 DAY)
    UNION ALL SELECT 'Rex',    'dog', '3 жас', 'Ақылды және белсенді',   'https://images.unsplash.com/photo-1543466835-00a7907e9de1?w=600', DATE_SUB(NOW(), INTERVAL 50 DAY)
    UNION ALL SELECT 'Mia',    'cat', '8 ай',  'Қызығушыл және жылы',    'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?w=600', DATE_SUB(NOW(), INTERVAL 45 DAY)
    UNION ALL SELECT 'Bella',  'dog', '4 жас', 'Тыныш және адал',        'https://images.unsplash.com/photo-1552053831-71594a27632d?w=600', DATE_SUB(NOW(), INTERVAL 40 DAY)
    UNION ALL SELECT 'Simba',  'cat', '2 жас', 'Батыл және еркелегіш',   'https://images.unsplash.com/photo-1573865526739-10659fec78a5?w=600', DATE_SUB(NOW(), INTERVAL 30 DAY)
    UNION ALL SELECT 'Buddy',  'dog', '6 ай',  'Кішкентай және ойнақы',  'https://images.unsplash.com/photo-1543466835-00a7907e9de1?w=600', DATE_SUB(NOW(), INTERVAL 21 DAY)
    UNION ALL SELECT 'Kitty',  'cat', '3 жас', 'Үйді жақсы көреді',      'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?w=600', DATE_SUB(NOW(), INTERVAL 14 DAY)
    UNION ALL SELECT 'Charlie','dog', '5 жас', 'Балалармен тату',        'https://images.unsplash.com/photo-1552053831-71594a27632d?w=600', DATE_SUB(NOW(), INTERVAL 10 DAY)
    UNION ALL SELECT 'Oscar',  'cat', '1 жас', 'Ойыншықты жақсы көреді', 'https://images.unsplash.com/photo-1573865526739-10659fec78a5?w=600', DATE_SUB(NOW(), INTERVAL 6 DAY)
    UNION ALL SELECT 'Daisy',  'dog', '2 жас', 'Достық және сабырлы',    'https://images.unsplash.com/photo-1543466835-00a7907e9de1?w=600', DATE_SUB(NOW(), INTERVAL 3 DAY)
    UNION ALL SELECT 'Cleo',   'cat', '4 ай',  'Жас және қызықты',       'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?w=600', DATE_SUB(NOW(), INTERVAL 1 DAY)
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM animals);
