USE kapatiran_hub;

ALTER TABLE lokals ADD COLUMN landmarks VARCHAR(255) NULL AFTER address;

CREATE TABLE worship_schedules (
    schedule_id INT AUTO_INCREMENT PRIMARY KEY,
    lokal_id INT NOT NULL,
    day_of_week ENUM('Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday') NOT NULL,
    service_time TIME NOT NULL,
    service_type ENUM('Tagalog', 'English', 'CWS (PNK)') NOT NULL DEFAULT 'Tagalog',
    notes VARCHAR(150) NULL,
    CONSTRAINT fk_sched_lokal FOREIGN KEY (lokal_id)
        REFERENCES lokals(lokal_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

UPDATE lokals SET landmarks = 'Near Gapan City Plaza and WalterMart Gapan' WHERE lokal_id = 1;
UPDATE lokals SET landmarks = 'Along Poblacion Main Road, near Municipal Hall' WHERE lokal_id = 2;
UPDATE lokals SET landmarks = 'Along Maharlika Highway, near NEUST Sumacab' WHERE lokal_id = 3;
UPDATE lokals SET landmarks = 'Central Avenue corner Commonwealth Ave., Diliman' WHERE lokal_id = 4;

INSERT INTO worship_schedules (lokal_id, day_of_week, service_time, service_type, notes) VALUES
(1, 'Thursday', '05:45:00', 'Tagalog', 'Morning Worship Service'),
(1, 'Thursday', '18:00:00', 'Tagalog', 'Evening Worship Service'),
(1, 'Sunday', '06:00:00', 'Tagalog', 'First Morning Service'),
(1, 'Sunday', '09:00:00', 'English', 'English Worship Service'),
(1, 'Sunday', '10:30:00', 'CWS (PNK)', 'Children Worship Service'),
(2, 'Thursday', '18:00:00', 'Tagalog', 'Evening Worship Service'),
(2, 'Sunday', '06:30:00', 'Tagalog', 'Morning Worship Service'),
(3, 'Thursday', '05:30:00', 'Tagalog', 'Morning Worship Service'),
(3, 'Thursday', '18:30:00', 'English', 'Evening English Service'),
(3, 'Sunday', '06:00:00', 'Tagalog', 'Morning Worship Service'),
(4, 'Thursday', '05:45:00', 'Tagalog', 'Main Sanctuary'),
(4, 'Sunday', '06:00:00', 'Tagalog', 'Main Sanctuary'),
(4, 'Sunday', '10:00:00', 'English', 'English Worship Service');