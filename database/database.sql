-- Basis data portofolio untuk bagian galeri
CREATE DATABASE IF NOT EXISTS db_maulana
	CHARACTER SET utf8mb4
	COLLATE utf8mb4_unicode_ci;

USE db_maulana;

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
