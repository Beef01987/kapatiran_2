USE kapatiran_hub;

ALTER TABLE posts ADD COLUMN is_deleted TINYINT(1) NOT NULL DEFAULT 0;

CREATE TABLE post_reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    reported_by INT NOT NULL,
    reason VARCHAR(255) NOT NULL,
    status ENUM('open', 'resolved') NOT NULL DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_post_report (post_id, reported_by),
    CONSTRAINT fk_pr_post FOREIGN KEY (post_id)
        REFERENCES posts(post_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_pr_user FOREIGN KEY (reported_by)
        REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;