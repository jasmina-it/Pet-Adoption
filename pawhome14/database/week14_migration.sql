-- 14-апта: рөлдер, аватар және пікірлер.
-- ЕСКЕРТУ: бұл файлды бір рет қана іске қосыңыз (ADD COLUMN қайталанбайды).
-- Таза орнату үшін schema.sql жеткілікті, оның ішінде бәрі бар.
USE pawhome;

ALTER TABLE users
    ADD COLUMN role ENUM('user','admin') NOT NULL DEFAULT 'user' AFTER password_hash,
    ADD COLUMN avatar VARCHAR(64) NULL AFTER role;

-- Ең алғаш тіркелген пайдаланушы admin болады.
UPDATE users SET role = 'admin' ORDER BY id ASC LIMIT 1;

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
