-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Data dhe ora e krijimit të databazës
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

-- Vendos mënyrën e punës së SQL-it
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";

-- Fillon një transaksion
START TRANSACTION;

-- Vendos zonën kohore në UTC
SET time_zone = "+00:00";


-- Ruajtja e konfigurimeve aktuale të karaktereve
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;

-- Përdor kodimin utf8mb4 për mbështetjen e shkronjave dhe karaktereve të ndryshme
/*!40101 SET NAMES utf8mb4 */;


-- Krijimi dhe përdorimi i databazës bibloteka
-- Database: `bibloteka`


-- =====================================================
-- TABELA BOOKS
-- Ruhet informacioni për librat e bibliotekës
-- =====================================================

CREATE TABLE `books` (
  -- ID unike për secilin libër
  `id` int(11) NOT NULL,

  -- Titulli i librit
  `titulli` varchar(150) NOT NULL,

  -- Emri i autorit të librit
  `autori` varchar(100) NOT NULL,

  -- Kategoria ku bën pjesë libri
  `kategoria` varchar(100) DEFAULT NULL,

  -- Sasia e librave që gjenden në bibliotekë
  -- Nëse nuk caktohet, vlera fillestare është 1
  `sasia` int(11) NOT NULL DEFAULT 1

-- Motori InnoDB mundëson përdorimin e transaksioneve dhe lidhjeve mes tabelave
-- utf8mb4 mundëson ruajtjen e karaktereve të ndryshme
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- =====================================================
-- TË DHËNAT E TABELËS BOOKS
-- Shtohen librat fillestarë në bibliotekë
-- =====================================================

INSERT INTO `books` (`id`, `titulli`, `autori`, `kategoria`, `sasia`) VALUES
(1, 'Harry Potter dhe Guri Filozofal', 'J.K. Rowling', 'Fantazi', 5),
(2, 'Princi i Vogël', 'Antoine de Saint-Exupery', 'Aventurë', 4),
(3, 'Alkimisti', 'Paulo Coelho', 'Roman', 6),
(4, '1984', 'George Orwell', 'Distopi', 3),
(5, 'Oliver Twist', 'Charles Dickens', 'Klasik', 4),
(6, 'Don Kishoti', 'Miguel de Cervantes', 'Klasik', 2),
(7, 'I Huaji', 'Albert Camus', 'Filozofi', 3),
(8, 'Kronikë në gur', 'Ismail Kadare', 'Letërsi shqipe', 5),
(9, 'Gjenerali i ushtrisë së vdekur', 'Ismail Kadare', 'Roman', 4),
(10, 'Lahuta e Malcis', 'Gjergj Fishta', 'Letërsi shqipe', 3),
(11, 'Metamorfoza', 'Franz Kafka', 'Klasik', 4),
(12, 'Romeo dhe Zhuljeta', 'William Shakespeare', 'Tragjedi', 3);


-- =====================================================
-- TABELA BORROWINGS
-- Ruhet informacioni për huazimet e librave
-- =====================================================

CREATE TABLE `borrowings` (
  -- ID unike për secilin huazim
  `id` int(11) NOT NULL,

  -- ID e përdoruesit që e ka huazuar librin
  `user_id` int(11) NOT NULL,

  -- ID e librit që është huazuar
  `book_id` int(11) NOT NULL,

  -- Data kur është huazuar libri
  `data_huazimit` date NOT NULL,

  -- Data kur është kthyer libri
  -- Mund të jetë NULL nëse libri ende nuk është kthyer
  `data_kthimit` date DEFAULT NULL,

  -- Statusi i huazimit:
  -- 'huazuar' = libri është ende te përdoruesi
  -- 'kthyer' = libri është kthyer në bibliotekë
  `statusi` enum('huazuar','kthyer') NOT NULL DEFAULT 'huazuar'

-- Përdoret motori InnoDB dhe kodimi utf8mb4
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- =====================================================
-- TABELA USERS
-- Ruhet informacioni për përdoruesit e sistemit
-- =====================================================

CREATE TABLE `users` (
  -- ID unike për secilin përdorues
  `id` int(11) NOT NULL,

  -- Emri i plotë i përdoruesit
  `emri` varchar(100) NOT NULL,

  -- Emri i përdoruesit për kyçje në sistem
  `username` varchar(50) NOT NULL,

  -- Email adresa e përdoruesit
  `email` varchar(100) NOT NULL,

  -- Fjalëkalimi i ruajtur në formë hash
  `password` varchar(255) NOT NULL,

  -- Roli i përdoruesit në sistem:
  -- 'nxenes' = nxënës
  -- 'punetor' = punëtor
  -- 'administrator' = administrator
  -- Roli fillestar është nxënës
  `roli` enum('nxenes','punetor','administrator') NOT NULL DEFAULT 'nxenes'

-- Përdoret motori InnoDB dhe kodimi utf8mb4
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- =====================================================
-- TË DHËNAT E TABELËS USERS
-- Shtohen përdoruesit fillestarë të sistemit
-- =====================================================

INSERT INTO `users` (`id`, `emri`, `username`, `email`, `password`, `roli`) VALUES
(1, 'Erdrin Ajvazi', 'Dini', 'erdrinajvazi@gmail.com', '$2y$10$PsaJZHGDvcIAlhE3N8ADlefrBCaiBLERNgRxOC.VpJ/uSmfhghXSO', 'administrator'),
(2, 'fiolon', 'fiolon', 'fiolon026@gmail.com', '$2y$10$6k/X1LCxbFLnR/aMPC5nSu.6X.wFvgpKkdJLePvo1Phtv0LZr6QUW', 'administrator'),
(3, 'eris', 'eris', 'eris@gmail.com', '$2y$10$kj7x/mAfzATexeOQYlsxieKSzQ3Civfk/QuMNd86FDEXaokXZXXQC', 'nxenes'),
(4, 'perparim haliti', 'perparim', 'perparimhalii106@gmail.com', '$2y$10$H9.nhaa2A88BZSsvDlbweesh6jpDPWdVjVzK061/jKEWtjs4kmjji', 'nxenes'),
(5, 'rilind', 'rilindsahiti', 'lindisahiti98@gmail.com', '$2y$10$1GTZiujYXz4x4gxsqD9QYeDYg.ypYdICzxl5C/sXUWz40CLpGZgNa', 'nxenes'),
(6, 'afrim', 'afrim', 'filani@gmail.com', '$2y$10$DvMNYl7dKVL23wkRjUstXOPbBRaX5zNJQF0W2szop/FJDRgHk91Ny', 'nxenes');


-- =====================================================
-- INDEKSET E TABELAVE
-- Përdoren për identifikim dhe kërkim më të lehtë të të dhënave
-- =====================================================

-- Caktohet ID si çelës primar për tabelën books
ALTER TABLE `books`
  ADD PRIMARY KEY (`id`);

-- Caktohet ID si çelës primar për tabelën borrowings
-- Krijohen indekse për user_id dhe book_id
ALTER TABLE `borrowings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `book_id` (`book_id`);

-- Caktohet ID si çelës primar për tabelën users
-- Username dhe email duhet të jenë unikë
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);


-- =====================================================
-- AUTO_INCREMENT
-- ID rritet automatikisht kur shtohet një rekord i ri
-- =====================================================

-- ID e librit fillon nga numri 13
ALTER TABLE `books`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

-- ID e huazimit rritet automatikisht
ALTER TABLE `borrowings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- ID e përdoruesit fillon nga numri 7
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;


-- =====================================================
-- LIDHJET MES TABELAVE (FOREIGN KEYS)
-- Sigurojnë lidhjen mes huazimeve, përdoruesve dhe librave
-- =====================================================

-- user_id lidhet me id në tabelën users
-- book_id lidhet me id në tabelën books
ALTER TABLE `borrowings`
  ADD CONSTRAINT `borrowings_ibfk_1`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),

  ADD CONSTRAINT `borrowings_ibfk_2`
    FOREIGN KEY (`book_id`) REFERENCES `books` (`id`);


-- Përfundon transaksioni dhe ruhen ndryshimet
COMMIT;


-- Rikthehen konfigurimet fillestare të karaktereve
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
