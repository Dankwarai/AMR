-- Personal access tokens for the token-authenticated REST API (ApiV1Controller / middleware\ApiAuth)
CREATE TABLE IF NOT EXISTS api_tokens (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NOT NULL,
    name          VARCHAR(100) DEFAULT NULL,
    token_hash    VARCHAR(64) NOT NULL,
    last_used_at  DATETIME DEFAULT NULL,
    expires_at    DATETIME DEFAULT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY idx_token_hash (token_hash),
    INDEX idx_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
