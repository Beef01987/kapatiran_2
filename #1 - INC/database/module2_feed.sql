USE kapatiran_hub;

CREATE TABLE posts (
    post_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    lokal_id INT NOT NULL,
    post_type ENUM('thought', 'media', 'announcement') NOT NULL DEFAULT 'thought',
    content TEXT NOT NULL,
    media_path VARCHAR(255) NULL,
    media_type ENUM('none', 'image', 'video') NOT NULL DEFAULT 'none',
    is_pinned TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_post_user FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_post_lokal FOREIGN KEY (lokal_id)
        REFERENCES lokals(lokal_id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE post_comments (
    comment_id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    user_id INT NOT NULL,
    comment_text VARCHAR(500) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_comment_post FOREIGN KEY (post_id)
        REFERENCES posts(post_id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_comment_user FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Promote your first registered test user to verified moderator so you can test posting & pinning immediately:
UPDATE users SET role = 'moderator', account_status = 'verified' WHERE user_id = 1;