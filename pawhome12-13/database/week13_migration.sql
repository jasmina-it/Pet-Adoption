
USE pawhome;
ALTER TABLE animals
    ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ADD INDEX idx_animals_type (type),
    ADD INDEX idx_animals_created (created_at);
