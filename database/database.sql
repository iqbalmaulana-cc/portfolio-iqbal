-- Basis data portofolio untuk bagian galeri dan achievement


-- Tabel untuk menyimpan data galeri
CREATE TABLE IF NOT EXISTS gallery (
	id INT UNSIGNED NOT NULL AUTO_INCREMENT,
	file_path VARCHAR(150) NOT NULL,
	kategori ENUM('design','photography') NOT NULL,
	orientasi ENUM('portrait','landscape') NOT NULL,
	sumber_edit ENUM('original','ai') NOT NULL,
	PRIMARY KEY (id)
) ENGINE=InnoDB
  DEFAULT CHARACTER SET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- Tabel untuk menyimpan data achievement
CREATE TABLE IF NOT EXISTS achievement (
	id INT UNSIGNED NOT NULL AUTO_INCREMENT,
	file_path VARCHAR(150) NOT NULL,
	header VARCHAR(100) NOT NULL,
	paragraph VARCHAR(500) NOT NULL,
	PRIMARY KEY (id)
) ENGINE=InnoDB
  DEFAULT CHARACTER SET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
