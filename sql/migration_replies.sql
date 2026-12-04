USE app_comentarios;

CREATE TABLE IF NOT EXISTS replies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    comment_id INT NOT NULL,
    author VARCHAR(100) NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_replies_comment
        FOREIGN KEY (comment_id) REFERENCES comments(id),
    CONSTRAINT chk_replies_content_length
        CHECK (CHAR_LENGTH(content) BETWEEN 3 AND 500),
    CONSTRAINT chk_replies_content_not_blank
        CHECK (CHAR_LENGTH(TRIM(content)) > 0),
    INDEX idx_replies_comment (comment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
