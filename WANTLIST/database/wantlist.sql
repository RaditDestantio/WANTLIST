
CREATE DATABASE IF NOT EXISTS wantlist;

USE wantlist;

-- 1. Tabel Users
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user VARCHAR(50) NOT NULL UNIQUE,
    pass VARCHAR(255) NOT NULL,
    role ENUM('user', 'pengawas') NOT NULL,
    id_pengawas INT DEFAULT NULL,

    FOREIGN KEY (id_pengawas)
    REFERENCES users(id)
    ON DELETE SET NULL
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 2. Tabel Wishlist
CREATE TABLE wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    nama_barang VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    target_harga DECIMAL(12,2) NOT NULL,
    prioritas ENUM('rendah', 'sedang', 'tinggi')
        NOT NULL DEFAULT 'sedang',
    status ENUM(
        'wishlist',
        'menabung',
        'siap_dibeli',
        'dibeli'
    ) NOT NULL DEFAULT 'wishlist',
    tanggal_dibuat DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_user)
    REFERENCES users(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 3. Tabel Tabungan
CREATE TABLE tabungan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_wishlist INT NOT NULL,
    jumlah DECIMAL(12,2) NOT NULL,
    tanggal DATE NOT NULL,
    keterangan VARCHAR(255),

    FOREIGN KEY (id_wishlist)
    REFERENCES wishlist(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 4. Tabel Komentar
CREATE TABLE komentar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_wishlist INT NOT NULL,
    id_pengawas INT NOT NULL,
    isi_komentar TEXT NOT NULL,
    waktu DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_wishlist)
    REFERENCES wishlist(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,

    FOREIGN KEY (id_pengawas)
    REFERENCES users(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
