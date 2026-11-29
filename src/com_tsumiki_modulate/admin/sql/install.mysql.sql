CREATE TABLE IF NOT EXISTS #__tsumiki_modulate_layouts
(
    id INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    group_key VARCHAR(100) NOT NULL,
    ordering  VARCHAR(2048) NULL,
    disabled VARCHAR(2048) NULL,
    visibled VARCHAR(2048) NULL,
    UNIQUE (user_id,group_key)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;