USE app_comentarios;

-- Conserva también las columnas de votos incorporadas por la versión actual de la app.
SET @likes_exists = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'comments'
      AND COLUMN_NAME = 'likes'
);
SET @add_likes = IF(
    @likes_exists = 0,
    'ALTER TABLE comments ADD COLUMN likes INT DEFAULT 0 AFTER content',
    'SELECT 1'
);
PREPARE statement FROM @add_likes;
EXECUTE statement;
DEALLOCATE PREPARE statement;

SET @dislikes_exists = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'comments'
      AND COLUMN_NAME = 'dislikes'
);
SET @add_dislikes = IF(
    @dislikes_exists = 0,
    'ALTER TABLE comments ADD COLUMN dislikes INT DEFAULT 0 AFTER likes',
    'SELECT 1'
);
PREPARE statement FROM @add_dislikes;
EXECUTE statement;
DEALLOCATE PREPARE statement;

SET @image_path_exists = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'comments'
      AND COLUMN_NAME = 'image_path'
);
SET @add_image_path = IF(
    @image_path_exists = 0,
    'ALTER TABLE comments ADD COLUMN image_path VARCHAR(255) NULL AFTER content',
    'SELECT 1'
);
PREPARE statement FROM @add_image_path;
EXECUTE statement;
DEALLOCATE PREPARE statement;

CREATE TABLE IF NOT EXISTS replies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    comment_id INT NOT NULL,
    author VARCHAR(100) NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_replies_comment
        FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE,
    CONSTRAINT chk_replies_content_length
        CHECK (CHAR_LENGTH(TRIM(content)) BETWEEN 3 AND 500),
    INDEX idx_replies_comment (comment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    comment_id INT NOT NULL,
    reason ENUM('contenido ofensivo', 'spam', 'acoso', 'contenido inapropiado') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reports_comment
        FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE,
    INDEX idx_reports_comment (comment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
