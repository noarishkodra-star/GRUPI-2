
-- =========================================================
-- SQL DUMP I BIBLIOTEKES
-- Krijimi i tabelave dhe shtimi i perdoruesve.
-- =========================================================

-- Konfigurimi fillestar i SQL-se
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";

-- Fillimi i transaksionit
START TRANSACTION;

-- Vendosja e zones kohore UTC
SET time_zone = "+00:00";

-- Ruajtja e konfigurimit aktual te karaktereve
 /*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
 /*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
 /*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;

-- Aktivizimi i kodimit UTF-8
 /*!40101 SET NAMES utf8mb4 */;


-- =========================================================
-- KRIJIMI I TABELËS books
-- =========================================================

CREATE TABLE `books` (
  `id` int(11) NOT NULL,                  -- ID unike e librit.
  `titulli` varchar(150) NOT NULL,        -- Titulli i librit.
  `autori` varchar(100) NOT NULL,         -- Autori i librit.
  `kategoria` varchar(100) DEFAULT NULL,  -- Kategoria e librit.
  `sasia` int(11) NOT NULL DEFAULT 1      -- Numri i kopjeve.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =========================================================
-- KRIJIMI I TABELËS borrowings
-- =========================================================

CREATE TABLE `borrowings` (
  `id` int(11) NOT NULL,                         -- ID unike e huazimit.
  `user_id` int(11) NOT NULL,                    -- ID e perdoruesit.
  `book_id` int(11) NOT NULL,                    -- ID e librit.
  `data_huazimit` date NOT NULL,                 -- Data e huazimit.
  `data_kthimit` date DEFAULT NULL,              -- Data e kthimit.
  `statusi` enum('huazuar','kthyer') NOT NULL
      DEFAULT 'huazuar'                          -- Statusi i huazimit.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =========================================================
-- KRIJIMI I TABELËS users
-- =========================================================

CREATE TABLE `users` (
  `id` int(11) NOT NULL,                         -- ID unike e perdoruesit.
  `emri` varchar(100) NOT NULL,                  -- Emri i perdoruesit.
  `username` varchar(50) NOT NULL,               -- Emri per kyçje.
  `email` varchar(100) NOT NULL,                 -- Email i perdoruesit.
  `password` varchar(255) NOT NULL,              -- Fjalekalimi i ruajtur si hash.
  `roli` enum('nxenes','punetor','administrator')
      NOT NULL DEFAULT 'nxenes'                  -- Roli i perdoruesit.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- =========================================================
-- SHTIMI I PËRDORUESVE FILLESTARË
-- =========================================================

-- Regjistrimi i kater perdoruesve ne databaze
INSERT INTO `users` (`id`, `emri`, `username`, `email`, `password`, `roli`) VALUES
(1, 'Erdrin Ajvazi', 'Dini', 'erdrinajvazi@gmail.com', '$2y$10$PsaJZHGDvcIAlhE3N8ADlefrBCaiBLERNgRxOC.VpJ/uSmfhghXSO', 'administrator'),
(2, 'fiolon', 'fiolon', 'fiolon026@gmail.com', '$2y$10$6k/X1LCxbFLnR/aMPC5nSu.6X.wFvgpKkdJLePvo1Phtv0LZr6QUW', 'administrator'),
(3, 'eris', 'eris', 'eris@gmail.com', '$2y$10$kj7x/mAfzATexeOQYlsxieKSzQ3Civfk/QuMNd86FDEXaokXZXXQC', 'nxenes'),
(4, 'perparim haliti', 'perparim', 'perparimhalii106@gmail.com', '$2y$10$H9.nhaa2A88BZSsvDlbweesh6jpDPWdVjVzK061/jKEWtjs4kmjji', 'nxenes');


-- =========================================================
-- CAKTIMI I ÇELËSAVE PRIMARË DHE INDEKSEVE
-- =========================================================

-- Caktimi i ID-se si celes primar per librat
ALTER TABLE `books`
  ADD PRIMARY KEY (`id`);

-- Caktimi i ID-se si celes primar dhe indekseve per huazimet
ALTER TABLE `borrowings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `book_id` (`book_id`);

-- Caktimi i celesit primar dhe vlerave unike per perdoruesit
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);


-- =========================================================
-- AKTIVIZIMI I AUTO_INCREMENT
-- =========================================================

-- ID e librave rritet automatikisht
ALTER TABLE `books`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- ID e huazimeve rritet automatikisht
ALTER TABLE `borrowings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- ID e perdoruesve rritet automatikisht duke filluar nga 5
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;


-- =========================================================
-- LIDHJA E TABELAVE ME FOREIGN KEY
-- =========================================================

ALTER TABLE `borrowings`
  -- Lidhja e huazimit me perdoruesin
  ADD CONSTRAINT `borrowings_ibfk_1`
      FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),

  -- Lidhja e huazimit me librin
  ADD CONSTRAINT `borrowings_ibfk_2`
      FOREIGN KEY (`book_id`) REFERENCES `books` (`id`);


-- Konfirmimi i ndryshimeve ne databaze
COMMIT;


-- Rikthimi i konfigurimit te meparshem te karaktereve
 /*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
 /*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
 /*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;


