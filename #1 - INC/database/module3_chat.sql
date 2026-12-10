USE kapatiran_hub;

CREATE TABLE chat_rooms (
    room_id INT AUTO_INCREMENT PRIMARY KEY,
    room_name VARCHAR(120) NOT NULL,
    room_type ENUM('lokal', 'district', 'cfo') NOT NULL,
    lokal_id INT NULL,
    district_id INT NULL,
    cfo_group ENUM('Binhi', 'Kadiwa', 'Buklod') NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_room_lokal FOREIGN KEY (lokal_id)
        REFERENCES lokals(lokal_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_room_district FOREIGN KEY (district_id)
        REFERENCES districts(district_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE chat_messages (
    message_id INT AUTO_INCREMENT PRIMARY KEY,
    room_id INT NOT NULL,
    user_id INT NOT NULL,
    message_text VARCHAR(1000) NOT NULL,
    is_deleted TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_msg_room FOREIGN KEY (room_id)
        REFERENCES chat_rooms(room_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_msg_user FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE chat_reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    message_id INT NOT NULL,
    reported_by INT NOT NULL,
    reason VARCHAR(255) NOT NULL,
    status ENUM('open', 'resolved') NOT NULL DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_msg_report (message_id, reported_by),
    CONSTRAINT fk_report_msg FOREIGN KEY (message_id)
        REFERENCES chat_messages(message_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_report_user FOREIGN KEY (reported_by)
        REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

INSERT INTO chat_rooms (room_name, room_type, lokal_id)
SELECT CONCAT(lokal_name, ' — Fellowship'), 'lokal', lokal_id FROM lokals;

INSERT INTO chat_rooms (room_name, room_type, district_id)
SELECT CONCAT('District of ', district_name), 'district', district_id FROM districts;

INSERT INTO chat_rooms (room_name, room_type, cfo_group) VALUES
('Binhi Youth Fellowship', 'cfo', 'Binhi'),
('Kadiwa Young Adults Fellowship', 'cfo', 'Kadiwa'),
('Buklod Married Couples Fellowship', 'cfo', 'Buklod');