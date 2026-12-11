-- =========================================================
-- SQL DUMP I BIBLIOTEKES
-- Ky skedar krijon strukturën e databazës dhe shton përdoruesit.
-- =========================================================

-- Vendos mënyrën e punës së SQL për ruajtjen e vlerave AUTO_INCREMENT.
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";

-- Fillon një transaksion: ndryshimet ekzekutohen si një grup.
START TRANSACTION;

-- Vendos zonën kohore të databazës në UTC.
SET time_zone = "+00:00";


-- Ruajnë përkohësisht konfigurimin aktual të karaktereve.
-- Këto vlera rikthehen në fund të skedarit.
 /*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
 /*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
 /*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;

-- Përdor UTF-8 me mbështetje për karaktere të veçanta, si ë dhe ç.
 /*!40101 SET NAMES utf8mb4 */;


-- ---------------------------------------------------------
-- ZGJEDHJA E DATABAZËS
-- ---------------------------------------------------------

-- Emri i databazës ku ruhen të dhënat e bibliotekës: bibloteka.
-- Ky dump supozon se databaza është krijuar paraprakisht.
-- ---------------------------------------------------------


-- =========================================================
-- TABELA: books
-- Ruhet informata për librat që gjenden në bibliotekë.
-- =========================================================

CREATE TABLE `books` (
  `id` int(11) NOT NULL,                  -- ID unike e çdo libri.
  `titulli` varchar(150) NOT NULL,        -- Titulli i librit (maksimum 150 karaktere).
  `autori` varchar(100) NOT NULL,         -- Emri i autorit.
  `kategoria` varchar(100) DEFAULT NULL,  -- Kategoria e librit; mund të jetë bosh.
  `sasia` int(11) NOT NULL DEFAULT 1      -- Numri i kopjeve; parazgjedhja është 1.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- InnoDB mundëson përdorimin e çelësave të huaj (FOREIGN KEY).
-- utf8mb4 ruan edhe karakteret shqipe dhe simbolet.


-- =========================================================
-- TABELA: borrowings
-- Ruhet informacioni për huazimet e librave.
-- =========================================================

CREATE TABLE `borrowings` (
  `id` int(11) NOT NULL,                         -- ID unike e huazimit.
  `user_id` int(11) NOT NULL,                    -- ID e përdoruesit që e huazon librin.
  `book_id` int(11) NOT NULL,                    -- ID e librit që është huazuar.
  `data_huazimit` date NOT NULL,                 -- Data kur është huazuar libri.
  `data_kthimit` date DEFAULT NULL,              -- Data e kthimit; NULL nëse ende nuk është kthyer.
  `statusi` enum('huazuar','kthyer') NOT NULL
      DEFAULT 'huazuar'                          -- Statusi i huazimit: huazuar ose kthyer.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- =========================================================
-- TABELA: users
-- Ruhet informacioni për përdoruesit e sistemit.
-- =========================================================

CREATE TABLE `users` (
  `id` int(11) NOT NULL,                         -- ID unike e përdoruesit.
  `emri` varchar(100) NOT NULL,                  -- Emri i plotë i përdoruesit.
  `username` varchar(50) NOT NULL,               -- Emri i përdoruesit për kyçje.
  `email` varchar(100) NOT NULL,                -- Adresa elektronike.
  `password` varchar(255) NOT NULL,              -- Fjalëkalimi i ruajtur si hash, jo tekst i zakonshëm.
  `roli` enum('nxenes','punetor','administrator')
      NOT NULL DEFAULT 'nxenes'                  -- Roli që përcakton lejet e përdoruesit.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- ---------------------------------------------------------
-- TË DHËNAT FILLESTARE PËR TABELËN users
-- ---------------------------------------------------------

-- Shton katër përdorues në tabelën users.
-- Vlerat e password janë hash-e të fjalëkalimeve.
INSERT INTO `users` (`id`, `emri`, `username`, `email`, `password`, `roli`) VALUES
(1, 'Erdrin Ajvazi', 'Dini', 'erdrinajvazi@gmail.com', '$2y$10$PsaJZHGDvcIAlhE3N8ADlefrBCaiBLERNgRxOC.VpJ/uSmfhghXSO', 'administrator'),
(2, 'fiolon', 'fiolon', 'fiolon026@gmail.com', '$2y$10$6k/X1LCxbFLnR/aMPC5nSu.6X.wFvgpKkdJLePvo1Phtv0LZr6QUW', 'administrator'),
(3, 'eris', 'eris', 'eris@gmail.com', '$2y$10$kj7x/mAfzATexeOQYlsxieKSzQ3Civfk/QuMNd86FDEXaokXZXXQC', 'nxenes'),
(4, 'perparim haliti', 'perparim', 'perparimhalii106@gmail.com', '$2y$10$H9.nhaa2A88BZSsvDlbweesh6jpDPWdVjVzK061/jKEWtjs4kmjji', 'nxenes');


-- =========================================================
-- INDEKSET DHE ÇELËSAT PRIMARË
-- =========================================================

-- Tabela books: id bëhet çelës primar.
-- Çelësi primar identifikon në mënyrë unike çdo libër.
ALTER TABLE `books`
  ADD PRIMARY KEY (`id`);

-- Tabela borrowings:
-- id është çelës primar, ndërsa user_id dhe book_id marrin indekse
-- për t'i shpejtuar kërkimet dhe lidhjet me tabelat përkatëse.
ALTER TABLE `borrowings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `book_id` (`book_id`);

-- Tabela users:
-- id është çelës primar.
-- username dhe email janë unikë, pra nuk mund të përsëriten.
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);


-- =========================================================
-- AUTO_INCREMENT
-- Bën që ID-ja të rritet automatikisht kur shtohet një rresht i ri.
-- =========================================================

-- ID e librit fillon automatikisht nga vlera e radhës.
ALTER TABLE `books`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- ID e huazimit rritet automatikisht.
ALTER TABLE `borrowings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- ID e përdoruesit rritet automatikisht; përdoruesi i ardhshëm merr ID 5.
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;


-- =========================================================
-- FOREIGN KEY (ÇELËSAT E HUAJ)
-- Këto lidhje sigurojnë që huazimi t'i referohet përdoruesit
-- dhe librit që ekzistojnë në databazë.
-- =========================================================

ALTER TABLE `borrowings`
  -- user_id lidhet me id në tabelën users.
  ADD CONSTRAINT `borrowings_ibfk_1`
      FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),

  -- book_id lidhet me id në tabelën books.
  ADD CONSTRAINT `borrowings_ibfk_2`
      FOREIGN KEY (`book_id`) REFERENCES `books` (`id`);


-- Përfundon transaksionin dhe i konfirmon ndryshimet.
COMMIT;


-- Rikthen konfigurimin e mëparshëm të karaktereve.
 /*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
 /*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
 /*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

