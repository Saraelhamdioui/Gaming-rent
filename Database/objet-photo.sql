CREATE TABLE IF NOT EXISTS objet_photo (
  id INT AUTO_INCREMENT PRIMARY KEY,
  objet_id INT NOT NULL,
  chemin VARCHAR(255) NOT NULL,
  FOREIGN KEY (objet_id) REFERENCES objet(id) ON DELETE CASCADE,
  INDEX idx_objet_photo_objet (objet_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
