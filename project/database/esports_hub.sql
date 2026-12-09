-- ============================================================================
-- Esports Hub - Manajemen Turnamen Esports
-- Database Schema & Seed Data (TP10 DPBO - MVVM PHP Native)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `esports_hub_db`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `esports_hub_db`;

-- Hapus tabel lama dalam urutan yang aman terhadap foreign key
DROP TABLE IF EXISTS `pendaftaran`;
DROP TABLE IF EXISTS `turnamen`;
DROP TABLE IF EXISTS `tim`;
DROP TABLE IF EXISTS `game`;

-- ----------------------------------------------------------------------------
-- 1. Tabel game
-- ----------------------------------------------------------------------------
CREATE TABLE `game` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `nama_game` VARCHAR(100) NOT NULL,
    `genre` VARCHAR(60) NOT NULL,
    `platform` ENUM('PC', 'Mobile', 'Console', 'Cross-Platform') NOT NULL DEFAULT 'PC',
    `publisher` VARCHAR(100) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_game_nama` (`nama_game`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Tabel turnamen (FK -> game)
-- ----------------------------------------------------------------------------
CREATE TABLE `turnamen` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `nama_turnamen` VARCHAR(120) NOT NULL,
    `id_game` INT NOT NULL,
    `hadiah` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `tanggal` DATE NOT NULL,
    `status` ENUM('Pendaftaran', 'Berlangsung', 'Selesai') NOT NULL DEFAULT 'Pendaftaran',
    PRIMARY KEY (`id`),
    KEY `idx_turnamen_game` (`id_game`),
    CONSTRAINT `fk_turnamen_game`
        FOREIGN KEY (`id_game`) REFERENCES `game` (`id`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Tabel tim
-- ----------------------------------------------------------------------------
CREATE TABLE `tim` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `nama_tim` VARCHAR(100) NOT NULL,
    `tag_tim` VARCHAR(10) NOT NULL,
    `kapten` VARCHAR(100) NOT NULL,
    `asal_kota` VARCHAR(80) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_tim_nama` (`nama_tim`),
    UNIQUE KEY `uq_tim_tag` (`tag_tim`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Tabel pendaftaran (FK -> turnamen, FK -> tim)
-- ----------------------------------------------------------------------------
CREATE TABLE `pendaftaran` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `id_turnamen` INT NOT NULL,
    `id_tim` INT NOT NULL,
    `status_bayar` ENUM('Lunas', 'Menunggu', 'Dibatalkan') NOT NULL DEFAULT 'Menunggu',
    `tanggal_daftar` DATE NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_pendaftaran_turnamen_tim` (`id_turnamen`, `id_tim`),
    KEY `idx_pendaftaran_tim` (`id_tim`),
    CONSTRAINT `fk_pendaftaran_turnamen`
        FOREIGN KEY (`id_turnamen`) REFERENCES `turnamen` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT `fk_pendaftaran_tim`
        FOREIGN KEY (`id_tim`) REFERENCES `tim` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Seed Data Awal
-- ============================================================================

INSERT INTO `game` (`nama_game`, `genre`, `platform`, `publisher`) VALUES
('Valorant', 'Tactical FPS', 'PC', 'Riot Games'),
('Mobile Legends: Bang Bang', 'MOBA', 'Mobile', 'Moonton'),
('Dota 2', 'MOBA', 'PC', 'Valve'),
('PUBG Mobile', 'Battle Royale', 'Mobile', 'Krafton / Level Infinite'),
('Counter-Strike 2', 'Tactical FPS', 'PC', 'Valve');

INSERT INTO `turnamen` (`nama_turnamen`, `id_game`, `hadiah`, `tanggal`, `status`) VALUES
('Nusantara Valorant Masters 2026', 1, 250000000, '2027-01-18', 'Pendaftaran'),
('MPL Campus Invitational S4', 2, 150000000, '2026-12-22', 'Berlangsung'),
('Bandung Dota 2 Open Cup', 3, 100000000, '2027-02-05', 'Pendaftaran'),
('PUBGM Squad Showdown ID', 4, 175000000, '2026-11-28', 'Selesai'),
('Archipelago CS2 Clash', 5, 200000000, '2027-01-30', 'Pendaftaran');

INSERT INTO `tim` (`nama_tim`, `tag_tim`, `kapten`, `asal_kota`) VALUES
('Garuda Vanguards', 'GVG', 'Raka Pratama', 'Bandung'),
('Obsidian Wolves', 'OBW', 'Dimas Saputra', 'Jakarta'),
('Krakatau Phantoms', 'KRP', 'Fajar Nugroho', 'Surabaya'),
('Eclipse Syndicate', 'ECS', 'Bintang Mahendra', 'Yogyakarta'),
('Aether Raiders', 'ATR', 'Naufal Ramadhan', 'Medan'),
('Nova Guardians', 'NVG', 'Kevin Wijaya', 'Semarang');

INSERT INTO `pendaftaran` (`id_turnamen`, `id_tim`, `status_bayar`, `tanggal_daftar`) VALUES
(1, 1, 'Lunas', '2026-12-01'),
(1, 2, 'Lunas', '2026-12-02'),
(1, 4, 'Menunggu', '2026-12-05'),
(2, 1, 'Lunas', '2026-11-20'),
(2, 3, 'Lunas', '2026-11-21'),
(2, 5, 'Menunggu', '2026-11-25'),
(3, 2, 'Lunas', '2026-12-04'),
(4, 6, 'Lunas', '2026-11-10'),
(5, 3, 'Dibatalkan', '2026-12-06');
