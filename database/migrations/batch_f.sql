USE agrolink;

-- Profile images are private and served only to the signed-in owner.
CREATE TABLE IF NOT EXISTS user_avatars (
    user_id INT UNSIGNED PRIMARY KEY,
    mime_type ENUM('image/jpeg','image/png','image/webp') NOT NULL,
    image_data MEDIUMBLOB NOT NULL,
    revision CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;
