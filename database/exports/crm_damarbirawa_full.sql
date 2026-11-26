-- MySQL dump 10.13  Distrib 9.6.0, for macos14.8 (x86_64)
--
-- Host: localhost    Database: crm_damarbirawa
-- ------------------------------------------------------
-- Server version	9.6.0

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
SET @MYSQLDUMP_TEMP_LOG_BIN = @@SESSION.SQL_LOG_BIN;
SET @@SESSION.SQL_LOG_BIN= 0;

--
-- GTID state at the beginning of the backup 
--

SET @@GLOBAL.GTID_PURGED=/*!80000 '+'*/ '6668049c-59b2-11f1-9471-f5fd17760cdb:1-137965';

--
-- Table structure for table `activity_logs`
--

DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `activity_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `action` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `module` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `activity_logs_user_id_foreign` (`user_id`),
  CONSTRAINT `activity_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `clients`
--

DROP TABLE IF EXISTS `clients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `clients` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact_person` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `city` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Indonesia',
  `tax_id` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `clients_created_by_foreign` (`created_by`),
  CONSTRAINT `clients_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clients`
--

LOCK TABLES `clients` WRITE;
/*!40000 ALTER TABLE `clients` DISABLE KEYS */;
INSERT INTO `clients` VALUES (1,'PT Maju Bersama','Andi Wijaya','andi@majubersama.co.id','021-555-0101',NULL,'Jakarta','Indonesia',NULL,'active',NULL,1,'2026-11-15 09:07:37','2026-11-15 09:07:37',NULL),(2,'CV Sinar Abadi','Siti Rahma','siti@sinarabadi.id','021-555-0102',NULL,'Bandung','Indonesia',NULL,'active',NULL,1,'2026-11-15 09:07:37','2026-11-15 09:07:37',NULL),(3,'PT Cipta Karya','Dedi Kurniawan','dedi@ciptakarya.com','021-555-0103',NULL,'Surabaya','Indonesia',NULL,'active',NULL,1,'2026-11-15 09:07:37','2026-11-15 09:07:37',NULL),(4,'PT Global Niaga','Maya Putri','maya@globalniaga.co','021-555-0104',NULL,'Jakarta','Indonesia',NULL,'active',NULL,1,'2026-11-15 09:07:37','2026-11-15 09:07:37',NULL),(5,'CV Berkah Jaya','Rizky Pratama','rizky@berkahjaya.id','021-555-0105',NULL,'Semarang','Indonesia',NULL,'active',NULL,1,'2026-11-15 09:07:37','2026-11-15 09:07:37',NULL),(6,'PT Nusantara Tech','Lina Halim','lina@nusantaratech.io','021-555-0106',NULL,'Tangerang','Indonesia',NULL,'active',NULL,1,'2026-11-15 09:07:37','2026-11-15 09:07:37',NULL),(7,'RSUD Ciracas','Pimpinan dan Pengelola',NULL,NULL,'Jl. Cibubur I RT.3/RW.1, Cibubur, Ciracas','Jakarta Timur','Indonesia',NULL,'active',NULL,1,'2026-11-15 09:07:38','2026-11-15 09:07:38',NULL);
/*!40000 ALTER TABLE `clients` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `expenses`
--

DROP TABLE IF EXISTS `expenses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `expenses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `category` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL,
  `expense_date` date NOT NULL,
  `client_id` bigint unsigned DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `expenses_client_id_foreign` (`client_id`),
  KEY `expenses_created_by_foreign` (`created_by`),
  CONSTRAINT `expenses_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL,
  CONSTRAINT `expenses_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `expenses`
--

LOCK TABLES `expenses` WRITE;
/*!40000 ALTER TABLE `expenses` DISABLE KEYS */;
INSERT INTO `expenses` VALUES (1,'Gaji & Benefit','Pengeluaran gaji & benefit periode November',65362000.00,'2026-10-01',NULL,1,'2026-11-15 09:07:38','2026-11-15 09:07:38',NULL),(2,'Pemasaran','Pengeluaran pemasaran periode November',12316000.00,'2026-07-13',NULL,1,'2026-11-15 09:07:38','2026-11-15 09:07:38',NULL),(3,'Operasional','Pengeluaran operasional periode November',8487000.00,'2026-04-21',NULL,1,'2026-11-15 09:07:38','2026-11-15 09:07:38',NULL),(4,'Perlengkapan','Pengeluaran perlengkapan periode November',4393000.00,'2026-02-26',NULL,1,'2026-11-15 09:07:38','2026-11-15 09:07:38',NULL),(5,'Transportasi','Pengeluaran transportasi periode November',3119000.00,'2026-03-02',NULL,1,'2026-11-15 09:07:38','2026-11-15 09:07:38',NULL),(6,'Sewa Kantor','Pengeluaran sewa kantor periode November',15287000.00,'2026-06-21',NULL,1,'2026-11-15 09:07:38','2026-11-15 09:07:38',NULL),(7,'Gaji & Benefit','Pengeluaran gaji & benefit periode November',64535000.00,'2026-06-07',NULL,1,'2026-11-15 09:07:38','2026-11-15 09:07:38',NULL),(8,'Pemasaran','Pengeluaran pemasaran periode November',12624000.00,'2026-11-15',NULL,1,'2026-11-15 09:07:38','2026-11-15 09:07:38',NULL),(9,'Operasional','Pengeluaran operasional periode November',8287000.00,'2026-09-05',NULL,1,'2026-11-15 09:07:38','2026-11-15 09:07:38',NULL),(10,'Perlengkapan','Pengeluaran perlengkapan periode November',4594000.00,'2026-06-02',NULL,1,'2026-11-15 09:07:38','2026-11-15 09:07:38',NULL);
/*!40000 ALTER TABLE `expenses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoice_items`
--

DROP TABLE IF EXISTS `invoice_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoice_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `invoice_id` bigint unsigned NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `qty` int unsigned NOT NULL DEFAULT '1',
  `price` decimal(15,2) NOT NULL DEFAULT '0.00',
  `amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `invoice_items_invoice_id_foreign` (`invoice_id`),
  CONSTRAINT `invoice_items_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_items`
--

LOCK TABLES `invoice_items` WRITE;
/*!40000 ALTER TABLE `invoice_items` DISABLE KEYS */;
INSERT INTO `invoice_items` VALUES (1,1,'Jasa Konsultasi Manajemen',2,25000000.00,50000000.00,'2026-11-15 09:07:37','2026-11-15 09:07:37'),(2,1,'Pelatihan Staf',3,7500000.00,22500000.00,'2026-11-15 09:07:37','2026-11-15 09:07:37'),(3,2,'Lisensi Software',10,2500000.00,25000000.00,'2026-11-15 09:07:37','2026-11-15 09:07:37'),(4,3,'Maintenance Bulanan',6,5000000.00,30000000.00,'2026-11-15 09:07:37','2026-11-15 09:07:37'),(5,3,'Lisensi Software',10,2500000.00,25000000.00,'2026-11-15 09:07:37','2026-11-15 09:07:37'),(6,4,'Maintenance Bulanan',6,5000000.00,30000000.00,'2026-11-15 09:07:37','2026-11-15 09:07:37'),(7,4,'Pelatihan Staf',3,7500000.00,22500000.00,'2026-11-15 09:07:37','2026-11-15 09:07:37'),(8,4,'Lisensi Software',10,2500000.00,25000000.00,'2026-11-15 09:07:37','2026-11-15 09:07:37'),(9,5,'Lisensi Software',10,2500000.00,25000000.00,'2026-11-15 09:07:37','2026-11-15 09:07:37'),(10,6,'Maintenance Bulanan',6,5000000.00,30000000.00,'2026-11-15 09:07:37','2026-11-15 09:07:37'),(11,6,'Pelatihan Staf',3,7500000.00,22500000.00,'2026-11-15 09:07:37','2026-11-15 09:07:37'),(12,7,'Jasa Konsultasi Manajemen',2,25000000.00,50000000.00,'2026-11-15 09:07:38','2026-11-15 09:07:38'),(13,7,'Maintenance Bulanan',6,5000000.00,30000000.00,'2026-11-15 09:07:38','2026-11-15 09:07:38'),(14,7,'Pelatihan Staf',3,7500000.00,22500000.00,'2026-11-15 09:07:38','2026-11-15 09:07:38'),(15,8,'Jasa Konsultasi Manajemen',2,25000000.00,50000000.00,'2026-11-15 09:07:38','2026-11-15 09:07:38'),(16,8,'Lisensi Software',10,2500000.00,25000000.00,'2026-11-15 09:07:38','2026-11-15 09:07:38'),(17,9,'Jasa Konsultasi Manajemen',2,25000000.00,50000000.00,'2026-11-15 09:07:38','2026-11-15 09:07:38'),(18,9,'Pengembangan Aplikasi CRM',1,150000000.00,150000000.00,'2026-11-15 09:07:38','2026-11-15 09:07:38'),(19,10,'Jasa Konsultasi Manajemen',2,25000000.00,50000000.00,'2026-11-15 09:07:38','2026-11-15 09:07:38'),(20,10,'Pelatihan Staf',3,7500000.00,22500000.00,'2026-11-15 09:07:38','2026-11-15 09:07:38'),(21,10,'Lisensi Software',10,2500000.00,25000000.00,'2026-11-15 09:07:38','2026-11-15 09:07:38');
/*!40000 ALTER TABLE `invoice_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoices`
--

DROP TABLE IF EXISTS `invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `number` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `doc_number` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `client_id` bigint unsigned NOT NULL,
  `invoice_date` date NOT NULL,
  `due_date` date NOT NULL,
  `subtotal` decimal(15,2) NOT NULL DEFAULT '0.00',
  `tax_percent` decimal(5,2) NOT NULL DEFAULT '0.00',
  `tax_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `discount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `total` decimal(15,2) NOT NULL DEFAULT '0.00',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `unit` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `terms` text COLLATE utf8mb4_unicode_ci,
  `payment_note` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoices_number_unique` (`number`),
  KEY `invoices_client_id_foreign` (`client_id`),
  KEY `invoices_created_by_foreign` (`created_by`),
  CONSTRAINT `invoices_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `invoices_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoices`
--

LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
INSERT INTO `invoices` VALUES (1,'INV-2026-0001','001/DBK/INV/XI/2026',1,'2026-11-11','2026-11-25',72500000.00,11.00,7975000.00,0.00,80475000.00,'paid','Lot',NULL,NULL,1,'2026-11-15 09:07:37','2026-11-15 09:07:37',NULL),(2,'INV-2026-0002','002/DBK/INV/X/2026',2,'2026-10-20','2026-11-03',25000000.00,11.00,2750000.00,0.00,27750000.00,'paid','Lot',NULL,NULL,1,'2026-11-15 09:07:37','2026-11-15 09:07:37',NULL),(3,'INV-2026-0003','003/DBK/INV/IX/2026',3,'2026-09-19','2026-10-03',55000000.00,11.00,6050000.00,0.00,61050000.00,'paid','Lot',NULL,NULL,1,'2026-11-15 09:07:37','2026-11-15 09:07:37',NULL),(4,'INV-2026-0004','004/DBK/INV/VIII/2026',4,'2026-08-22','2026-09-05',77500000.00,11.00,8525000.00,0.00,86025000.00,'partial','Lot',NULL,NULL,1,'2026-11-15 09:07:37','2026-11-15 09:07:37',NULL),(5,'INV-2026-0005','005/DBK/INV/VII/2026',5,'2026-07-20','2026-08-03',25000000.00,11.00,2750000.00,0.00,27750000.00,'sent','Lot',NULL,NULL,1,'2026-11-15 09:07:37','2026-11-15 09:07:37',NULL),(6,'INV-2026-0006','006/DBK/INV/VI/2026',6,'2026-06-19','2026-07-03',52500000.00,11.00,5775000.00,0.00,58275000.00,'draft','Lot',NULL,NULL,1,'2026-11-15 09:07:37','2026-11-15 09:07:37',NULL),(7,'INV-2026-0007','007/DBK/INV/V/2026',1,'2026-05-08','2026-05-22',102500000.00,11.00,11275000.00,0.00,113775000.00,'paid','Lot',NULL,NULL,1,'2026-11-15 09:07:37','2026-11-15 09:07:37',NULL),(8,'INV-2026-0008','008/DBK/INV/IV/2026',2,'2026-04-09','2026-04-23',75000000.00,11.00,8250000.00,0.00,83250000.00,'sent','Lot',NULL,NULL,1,'2026-11-15 09:07:38','2026-11-15 09:07:38',NULL),(9,'INV-2026-0009','009/DBK/INV/III/2026',3,'2026-03-06','2026-03-20',200000000.00,11.00,22000000.00,0.00,222000000.00,'paid','Lot',NULL,NULL,1,'2026-11-15 09:07:38','2026-11-15 09:07:38',NULL),(10,'INV-2026-0010','010/DBK/INV/II/2026',4,'2026-02-21','2026-03-07',97500000.00,11.00,10725000.00,0.00,108225000.00,'paid','Lot',NULL,NULL,1,'2026-11-15 09:07:38','2026-11-15 09:07:38',NULL);
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `leads`
--

DROP TABLE IF EXISTS `leads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `leads` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `company` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new',
  `estimated_value` decimal(15,2) NOT NULL DEFAULT '0.00',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `assigned_to` bigint unsigned DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `leads_assigned_to_foreign` (`assigned_to`),
  KEY `leads_created_by_foreign` (`created_by`),
  CONSTRAINT `leads_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `leads_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `leads`
--

LOCK TABLES `leads` WRITE;
/*!40000 ALTER TABLE `leads` DISABLE KEYS */;
INSERT INTO `leads` VALUES (1,'Agus Salim','Toko Agus Jaya','agus@tokojaya.id',NULL,'Website','new',15000000.00,NULL,2,1,'2026-11-15 09:07:37','2026-11-15 09:07:37',NULL),(2,'Dewi Lestari','PT Dewi Sejahtera','dewi@dewisejahtera.co',NULL,'Referral','contacted',45000000.00,NULL,2,1,'2026-11-15 09:07:37','2026-11-15 09:07:37',NULL),(3,'Hendra Gunawan','CV Hendra Mandiri','hendra@hendramandiri.id',NULL,'Iklan','qualified',120000000.00,NULL,2,1,'2026-11-15 09:07:37','2026-11-15 09:07:37',NULL),(4,'Ratna Sari','PT Ratna Perkasa','ratna@ratnaperkasa.com',NULL,'Pameran','proposal',250000000.00,NULL,2,1,'2026-11-15 09:07:37','2026-11-15 09:07:37',NULL),(5,'Tono Sutrisno','UD Tono Makmur','tono@tonomakmur.id',NULL,'Website','won',80000000.00,NULL,2,1,'2026-11-15 09:07:37','2026-11-15 09:07:37',NULL),(6,'Wulan Anggraini','PT Wulan Sukses','wulan@wulansukses.co',NULL,'Media Sosial','lost',30000000.00,NULL,2,1,'2026-11-15 09:07:37','2026-11-15 09:07:37',NULL),(7,'Fajar Nugroho','CV Fajar Baru','fajar@fajarbaru.id',NULL,'Referral','won',95000000.00,NULL,2,1,'2026-11-15 09:07:37','2026-11-15 09:07:37',NULL),(8,'Indah Permata','PT Indah Cemerlang','indah@indahcemerlang.com',NULL,'Website','contacted',60000000.00,NULL,2,1,'2026-11-15 09:07:37','2026-11-15 09:07:37',NULL);
/*!40000 ALTER TABLE `leads` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_11_15_000001_create_crm_tables',1),(5,'2026_11_15_000002_create_penawarans_tables',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `otp_codes`
--

DROP TABLE IF EXISTS `otp_codes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `otp_codes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `code` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `purpose` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'login',
  `attempts` tinyint unsigned NOT NULL DEFAULT '0',
  `expires_at` timestamp NOT NULL,
  `consumed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `otp_codes_user_id_foreign` (`user_id`),
  CONSTRAINT `otp_codes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `otp_codes`
--

LOCK TABLES `otp_codes` WRITE;
/*!40000 ALTER TABLE `otp_codes` DISABLE KEYS */;
/*!40000 ALTER TABLE `otp_codes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `penawaran_items`
--

DROP TABLE IF EXISTS `penawaran_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `penawaran_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `penawaran_id` bigint unsigned NOT NULL,
  `section` varchar(2) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'A',
  `group_label` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `volume` decimal(10,2) NOT NULL DEFAULT '1.00',
  `unit` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'org',
  `mm` decimal(10,2) NOT NULL DEFAULT '1.00',
  `price` decimal(15,2) NOT NULL DEFAULT '0.00',
  `amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `penawaran_items_penawaran_id_foreign` (`penawaran_id`),
  CONSTRAINT `penawaran_items_penawaran_id_foreign` FOREIGN KEY (`penawaran_id`) REFERENCES `penawarans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `penawaran_items`
--

LOCK TABLES `penawaran_items` WRITE;
/*!40000 ALTER TABLE `penawaran_items` DISABLE KEYS */;
INSERT INTO `penawaran_items` VALUES (1,1,'A','BEBAN BIAYA TENAGA AHLI','Tenaga ahli Kelaikan Fungsi Aspek Arsitektur (Ahli Utama)',1.00,'org',1.00,9500000.00,9500000.00,0,'2026-11-15 09:07:38','2026-11-15 09:07:38'),(2,1,'A','BEBAN BIAYA TENAGA AHLI','Tenaga ahli Kelaikan Fungsi Aspek Struktur (Ahli Utama)',1.00,'org',1.00,8500000.00,8500000.00,1,'2026-11-15 09:07:38','2026-11-15 09:07:38'),(3,1,'A','BEBAN BIAYA TENAGA AHLI','Tenaga ahli Kelaikan Fungsi Aspek Elektrikal (Ahli Utama)',1.00,'org',1.00,9500000.00,9500000.00,2,'2026-11-15 09:07:38','2026-11-15 09:07:38'),(4,1,'A','BEBAN BIAYA TENAGA AHLI','Tenaga ahli Kelaikan Fungsi Aspek Mekanikal (Ahli Utama)',1.00,'org',1.00,16000000.00,16000000.00,3,'2026-11-15 09:07:38','2026-11-15 09:07:38'),(5,1,'A','BEBAN BIAYA TENAGA PENUNJANG','Drafter',2.00,'org',2.00,4000000.00,16000000.00,4,'2026-11-15 09:07:38','2026-11-15 09:07:38'),(6,1,'A','BEBAN BIAYA TENAGA PENUNJANG','Asisten Ahli',4.00,'org',2.00,4500000.00,36000000.00,5,'2026-11-15 09:07:38','2026-11-15 09:07:38'),(7,1,'A','BEBAN BIAYA TENAGA PENUNJANG','Operator',2.00,'org',2.00,3500000.00,14000000.00,6,'2026-11-15 09:07:38','2026-11-15 09:07:38'),(8,1,'B','BEBAN BIAYA PERALATAN','Sewa Peralatan Survey (Thermograph infrared, earth tester, dll)',1.00,'set',1.00,3000000.00,3000000.00,7,'2026-11-15 09:07:38','2026-11-15 09:07:38'),(9,1,'B','BEBAN BIAYA OPERASIONAL KANTOR','Biaya Cetak Kajian Gambar & ATK',2.00,'set',1.00,2500000.00,5000000.00,8,'2026-11-15 09:07:38','2026-11-15 09:07:38'),(10,1,'B','BEBAN BIAYA OPERASIONAL KANTOR','Biaya Transportasi',1.00,'lot',1.00,2500000.00,2500000.00,9,'2026-11-15 09:07:38','2026-11-15 09:07:38');
/*!40000 ALTER TABLE `penawaran_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `penawarans`
--

DROP TABLE IF EXISTS `penawarans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `penawarans` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `number` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `doc_type_code` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SLF',
  `client_id` bigint unsigned NOT NULL,
  `date` date NOT NULL,
  `perihal` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `work_title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `intro` text COLLATE utf8mb4_unicode_ci,
  `process_steps` text COLLATE utf8mb4_unicode_ci,
  `include_ppn` tinyint(1) NOT NULL DEFAULT '0',
  `ppn_percent` decimal(5,2) NOT NULL DEFAULT '11.00',
  `termin1` tinyint unsigned NOT NULL DEFAULT '30',
  `termin2` tinyint unsigned NOT NULL DEFAULT '40',
  `termin3` tinyint unsigned NOT NULL DEFAULT '30',
  `total_a` decimal(15,2) NOT NULL DEFAULT '0.00',
  `total_b` decimal(15,2) NOT NULL DEFAULT '0.00',
  `total` decimal(15,2) NOT NULL DEFAULT '0.00',
  `ppn_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `grand_total` decimal(15,2) NOT NULL DEFAULT '0.00',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `penawarans_number_unique` (`number`),
  KEY `penawarans_client_id_foreign` (`client_id`),
  KEY `penawarans_created_by_foreign` (`created_by`),
  CONSTRAINT `penawarans_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `penawarans_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `penawarans`
--

LOCK TABLES `penawarans` WRITE;
/*!40000 ALTER TABLE `penawarans` DISABLE KEYS */;
INSERT INTO `penawarans` VALUES (1,'011/DBK/PNW/SLF/X/2026','SLF',7,'2026-10-15','Penawaran Jasa Pengurusan SLF','Biaya Pengurusan (SLF) RSUD Ciracas','Sehubungan dengan akan diprosesnya perizinan Sertifikat Laik Fungsi (SLF) pada RSUD Ciracas, kami bermaksud mengajukan penawaran jasa konsultan perizinan.','Pengumpulan data berkas pendukung pengajuan SLF;\nScan dan copy data berkas pendukung pengajuan SLF;\nMelaksanakan pemeriksaan data-data pendukung dan fisik bangunan;\nMemeriksa dan menghitung retribusi bangunan;\nPengadaan Lisensi Pengkaji Teknis;\nPengesahan Gambar As Built dan Laporan Kajian Teknis;\nPemeriksaan Bangunan Bidang Arsitektur, Pengujian bidang Struktur, Mekanikal, Elektrikal dan Plumbing;\nDengan waktu pengerjaan 5 bulan dimulai setelah SPK terbit.',1,11.00,30,40,30,109500000.00,10500000.00,120000000.00,13200000.00,133200000.00,NULL,'sent',1,'2026-11-15 09:07:38','2026-11-15 09:07:38',NULL);
/*!40000 ALTER TABLE `penawarans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES (1,'company_name','PT. DAMAR BIRAWA KARYA','2026-11-15 09:07:37','2026-11-15 09:07:37'),(2,'company_tagline','DESIGN AND PERMIT CONSULTING','2026-11-15 09:07:37','2026-11-15 09:07:37'),(3,'company_email','damarbirawakarya@gmail.com','2026-11-15 09:07:37','2026-11-15 09:07:37'),(4,'company_phone','0812-1928-7585','2026-11-15 09:07:37','2026-11-15 09:07:37'),(5,'company_address','JL. Kavling Keuangan Raya, RT.005/001, Kel. Kedaung, Kec. Pamulang, Tangerang Selatan','2026-11-15 09:07:37','2026-11-15 09:07:37'),(6,'company_city','Tangerang','2026-11-15 09:07:37','2026-11-15 09:07:37'),(7,'company_website','','2026-11-15 09:07:37','2026-11-15 09:07:37'),(8,'director_name','Hendro Permana','2026-11-15 09:07:37','2026-11-15 09:07:37'),(9,'bank_name','BCA','2026-11-15 09:07:37','2026-11-15 09:07:37'),(10,'bank_account','5040605454','2026-11-15 09:07:37','2026-11-15 09:07:37'),(11,'bank_holder','PT. DAMAR BIRAWA KARYA','2026-11-15 09:07:37','2026-11-15 09:07:37'),(12,'otp_enabled','0','2026-11-15 09:07:37','2026-11-15 09:07:37'),(13,'smtp_host','','2026-11-15 09:07:37','2026-11-15 09:07:37'),(14,'smtp_port','587','2026-11-15 09:07:37','2026-11-15 09:07:37'),(15,'smtp_username','','2026-11-15 09:07:37','2026-11-15 09:07:37'),(16,'smtp_encryption','tls','2026-11-15 09:07:37','2026-11-15 09:07:37'),(17,'smtp_from_address','noreply@damarbirawakarya.com','2026-11-15 09:07:37','2026-11-15 09:07:37');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'staff',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Administrator','admin@damarbirawa.com',NULL,'$2y$12$3W8Wt5e57gxVIzSNYOO/QO7BbDY3SNLNTLPe6JcFBCitUlaq86P8m',NULL,'admin',1,NULL,'2026-11-15 09:07:37','2026-11-15 09:07:37'),(2,'Budi Santoso','staff@damarbirawa.com',NULL,'$2y$12$Ria/ei5Bk55PkNrtFNPaKOZMnsthgcpxOlDpl9Vw9LQhtdr.XKaJa',NULL,'staff',1,NULL,'2026-11-15 09:07:37','2026-11-15 09:07:37');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
SET @@SESSION.SQL_LOG_BIN = @MYSQLDUMP_TEMP_LOG_BIN;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-15 23:07:38
