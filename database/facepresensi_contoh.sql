-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: facepresensi
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `dosen`
--

DROP TABLE IF EXISTS `dosen`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dosen` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `nidn` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `prodi_id` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  UNIQUE KEY `nidn` (`nidn`),
  KEY `prodi_id` (`prodi_id`),
  CONSTRAINT `dosen_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `dosen_ibfk_2` FOREIGN KEY (`prodi_id`) REFERENCES `prodi` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dosen`
--

LOCK TABLES `dosen` WRITE;
/*!40000 ALTER TABLE `dosen` DISABLE KEYS */;
INSERT INTO `dosen` VALUES (1,2,'0011223301','Dosen Satu',1),(2,3,'0011223302','Kaprodi Satu',1),(3,7,'0011223303','Dosen Dua',2);
/*!40000 ALTER TABLE `dosen` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jadwal`
--

DROP TABLE IF EXISTS `jadwal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jadwal` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `mk_id` int(10) unsigned NOT NULL,
  `kelas_id` int(10) unsigned NOT NULL,
  `dosen_id` int(10) unsigned NOT NULL,
  `hari` enum('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu') NOT NULL,
  `jam_mulai` time NOT NULL,
  `jam_selesai` time NOT NULL,
  `ruang` varchar(30) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `mk_id` (`mk_id`),
  KEY `kelas_id` (`kelas_id`),
  KEY `dosen_id` (`dosen_id`),
  CONSTRAINT `jadwal_ibfk_1` FOREIGN KEY (`mk_id`) REFERENCES `mata_kuliah` (`id`),
  CONSTRAINT `jadwal_ibfk_2` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`),
  CONSTRAINT `jadwal_ibfk_3` FOREIGN KEY (`dosen_id`) REFERENCES `dosen` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jadwal`
--

LOCK TABLES `jadwal` WRITE;
/*!40000 ALTER TABLE `jadwal` DISABLE KEYS */;
INSERT INTO `jadwal` VALUES (1,1,1,1,'Senin','08:00:00','10:30:00','Lab Komputer 1'),(2,1,2,1,'Selasa','08:00:00','10:30:00','Lab Komputer 1'),(3,2,3,3,'Rabu','13:00:00','15:30:00','Lab Komputer 2'),(4,2,4,3,'Kamis','13:00:00','15:30:00','Lab Komputer 2');
/*!40000 ALTER TABLE `jadwal` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kelas`
--

DROP TABLE IF EXISTS `kelas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kelas` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `prodi_id` int(10) unsigned NOT NULL,
  `nama` varchar(50) NOT NULL,
  `angkatan` year(4) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `prodi_id` (`prodi_id`),
  CONSTRAINT `kelas_ibfk_1` FOREIGN KEY (`prodi_id`) REFERENCES `prodi` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kelas`
--

LOCK TABLES `kelas` WRITE;
/*!40000 ALTER TABLE `kelas` DISABLE KEYS */;
INSERT INTO `kelas` VALUES (1,1,'TK-3A',2024),(2,1,'TK-3B',2024),(3,2,'TI-3A',2024),(4,2,'TI-3B',2024);
/*!40000 ALTER TABLE `kelas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `log_koreksi`
--

DROP TABLE IF EXISTS `log_koreksi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `log_koreksi` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `presensi_id` int(10) unsigned NOT NULL,
  `status_lama` varchar(10) DEFAULT NULL,
  `status_baru` enum('Hadir','Terlambat','Izin','Sakit','Alpa') NOT NULL,
  `alasan` varchar(255) NOT NULL,
  `oleh` int(10) unsigned DEFAULT NULL,
  `waktu` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_presensi` (`presensi_id`),
  KEY `oleh` (`oleh`),
  CONSTRAINT `log_koreksi_ibfk_1` FOREIGN KEY (`presensi_id`) REFERENCES `presensi` (`id`) ON DELETE CASCADE,
  CONSTRAINT `log_koreksi_ibfk_2` FOREIGN KEY (`oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `log_percobaan`
--

DROP TABLE IF EXISTS `log_percobaan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `log_percobaan` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `mahasiswa_id` int(10) unsigned NOT NULL,
  `sesi_id` int(10) unsigned NOT NULL,
  `hasil` enum('cocok','tidak_cocok','kode_salah','sesi_tutup','rate_limit') NOT NULL,
  `jarak_wajah` decimal(6,4) DEFAULT NULL,
  `ip` varchar(45) NOT NULL,
  `waktu` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rate` (`mahasiswa_id`,`waktu`),
  KEY `sesi_id` (`sesi_id`),
  CONSTRAINT `log_percobaan_ibfk_1` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa` (`id`) ON DELETE CASCADE,
  CONSTRAINT `log_percobaan_ibfk_2` FOREIGN KEY (`sesi_id`) REFERENCES `sesi_presensi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=288 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `log_percobaan`
--

LOCK TABLES `log_percobaan` WRITE;
/*!40000 ALTER TABLE `log_percobaan` DISABLE KEYS */;
INSERT INTO `log_percobaan` VALUES (1,1,1,'cocok',0.2635,'::1','2026-12-06 04:40:07'),(2,1,2,'cocok',0.2245,'192.168.1.27','2026-10-23 08:06:36'),(3,2,2,'cocok',0.2718,'192.168.1.94','2026-10-23 08:20:07'),(4,3,2,'cocok',0.4389,'192.168.1.69','2026-10-23 08:12:23'),(5,4,2,'cocok',0.3195,'192.168.1.28','2026-10-23 08:04:40'),(6,8,2,'cocok',0.2960,'192.168.1.57','2026-10-23 08:10:04'),(7,12,2,'cocok',0.4204,'192.168.1.34','2026-10-23 08:09:07'),(8,16,2,'cocok',0.4323,'192.168.1.18','2026-10-23 08:09:10'),(9,20,2,'cocok',0.4050,'192.168.1.21','2026-10-23 08:05:00'),(10,24,2,'cocok',0.3727,'192.168.1.78','2026-10-23 08:21:14'),(11,28,2,'cocok',0.2447,'192.168.1.99','2026-10-23 08:05:06'),(12,32,2,'cocok',0.3651,'192.168.1.59','2026-10-23 08:03:03'),(13,36,2,'cocok',0.3244,'192.168.1.19','2026-10-23 08:10:39'),(14,40,2,'cocok',0.4175,'192.168.1.31','2026-10-23 08:34:56'),(15,1,3,'cocok',0.3170,'192.168.1.52','2026-10-30 08:04:35'),(16,2,3,'cocok',0.2730,'192.168.1.66','2026-10-30 08:05:23'),(17,3,3,'cocok',0.2051,'192.168.1.97','2026-10-30 08:12:05'),(18,8,3,'cocok',0.3830,'192.168.1.13','2026-10-30 08:11:44'),(19,12,3,'cocok',0.3209,'192.168.1.49','2026-10-30 08:00:45'),(20,20,3,'cocok',0.3332,'192.168.1.78','2026-10-30 08:05:55'),(22,24,3,'cocok',0.2056,'192.168.1.28','2026-10-30 08:05:54'),(23,28,3,'cocok',0.3889,'192.168.1.70','2026-10-30 08:10:27'),(24,36,3,'cocok',0.2044,'192.168.1.31','2026-10-30 08:12:35'),(25,40,3,'cocok',0.2581,'192.168.1.92','2026-10-30 08:11:06'),(26,2,4,'cocok',0.2482,'192.168.1.46','2026-11-06 08:28:32'),(27,3,4,'cocok',0.2305,'192.168.1.19','2026-11-06 08:10:47'),(28,4,4,'cocok',0.4186,'192.168.1.86','2026-11-06 08:11:35'),(29,12,4,'cocok',0.2701,'192.168.1.39','2026-11-06 08:00:21'),(30,16,4,'cocok',0.3456,'192.168.1.47','2026-11-06 08:04:27'),(31,20,4,'cocok',0.3518,'192.168.1.77','2026-11-06 08:11:00'),(32,24,4,'cocok',0.4392,'192.168.1.57','2026-11-06 08:00:25'),(33,28,4,'cocok',0.3179,'192.168.1.76','2026-11-06 08:08:03'),(34,32,4,'cocok',0.2373,'192.168.1.67','2026-11-06 08:03:39'),(35,36,4,'cocok',0.2716,'192.168.1.45','2026-11-06 08:06:08'),(36,40,4,'cocok',0.2041,'192.168.1.45','2026-11-06 08:05:08'),(37,2,5,'cocok',0.2909,'192.168.1.40','2026-11-13 08:05:25'),(38,3,5,'cocok',0.3029,'192.168.1.43','2026-11-13 08:06:32'),(39,4,5,'cocok',0.2438,'192.168.1.53','2026-11-13 08:08:51'),(40,12,5,'cocok',0.3770,'192.168.1.71','2026-11-13 08:03:08'),(41,16,5,'cocok',0.2493,'192.168.1.62','2026-11-13 08:01:30'),(42,24,5,'cocok',0.2728,'192.168.1.42','2026-11-13 08:03:06'),(43,28,5,'cocok',0.3857,'192.168.1.88','2026-11-13 08:02:13'),(44,36,5,'cocok',0.4056,'192.168.1.33','2026-11-13 08:01:23'),(45,40,5,'cocok',0.4049,'192.168.1.95','2026-11-13 08:05:38'),(46,1,6,'cocok',0.3842,'192.168.1.39','2026-11-20 08:04:59'),(47,2,6,'cocok',0.3027,'192.168.1.30','2026-11-20 08:07:50'),(48,3,6,'cocok',0.3212,'192.168.1.25','2026-11-20 08:09:21'),(49,4,6,'cocok',0.3527,'192.168.1.79','2026-11-20 08:08:12'),(50,8,6,'cocok',0.2632,'192.168.1.97','2026-11-20 08:02:15'),(51,16,6,'cocok',0.2135,'192.168.1.46','2026-11-20 08:07:50'),(52,24,6,'cocok',0.4024,'192.168.1.80','2026-11-20 08:26:04'),(53,28,6,'cocok',0.2479,'192.168.1.33','2026-11-20 08:04:31'),(54,36,6,'cocok',0.3249,'192.168.1.47','2026-11-20 08:12:38'),(56,40,6,'cocok',0.3755,'192.168.1.53','2026-11-20 08:00:38'),(58,2,7,'cocok',0.3610,'192.168.1.92','2026-11-27 08:02:45'),(59,3,7,'cocok',0.2227,'192.168.1.86','2026-11-27 08:01:58'),(60,4,7,'cocok',0.3697,'192.168.1.69','2026-11-27 08:06:47'),(61,8,7,'cocok',0.4346,'192.168.1.17','2026-11-27 08:01:00'),(62,12,7,'cocok',0.4289,'192.168.1.39','2026-11-27 08:07:44'),(63,16,7,'cocok',0.3905,'192.168.1.42','2026-11-27 08:02:03'),(64,20,7,'cocok',0.3182,'192.168.1.70','2026-11-27 08:06:09'),(65,24,7,'cocok',0.3518,'192.168.1.26','2026-11-27 08:12:23'),(66,28,7,'cocok',0.2478,'192.168.1.35','2026-11-27 08:07:01'),(67,36,7,'cocok',0.3117,'192.168.1.67','2026-11-27 08:06:19'),(68,40,7,'cocok',0.4279,'192.168.1.94','2026-11-27 08:06:07'),(69,1,8,'cocok',0.3658,'192.168.1.40','2026-12-04 08:03:21'),(70,2,8,'cocok',0.3289,'192.168.1.39','2026-12-04 08:05:31'),(71,3,8,'cocok',0.2335,'192.168.1.33','2026-12-04 08:06:54'),(72,4,8,'cocok',0.3972,'192.168.1.11','2026-12-04 08:04:10'),(73,8,8,'cocok',0.4336,'192.168.1.54','2026-12-04 08:05:23'),(75,12,8,'cocok',0.3522,'192.168.1.11','2026-12-04 08:00:38'),(76,16,8,'cocok',0.3523,'192.168.1.65','2026-12-04 08:22:34'),(77,20,8,'cocok',0.3773,'192.168.1.49','2026-12-04 08:03:09'),(79,24,8,'cocok',0.4035,'192.168.1.74','2026-12-04 08:07:55'),(80,28,8,'cocok',0.3063,'192.168.1.36','2026-12-04 08:02:06'),(81,32,8,'cocok',0.2133,'192.168.1.47','2026-12-04 08:08:20'),(82,36,8,'cocok',0.2423,'192.168.1.34','2026-12-04 08:11:03'),(83,40,8,'cocok',0.2642,'192.168.1.72','2026-12-04 08:11:29'),(85,5,9,'cocok',0.3179,'192.168.1.38','2026-10-16 08:10:53'),(87,9,9,'cocok',0.2668,'192.168.1.35','2026-10-16 08:25:53'),(88,13,9,'cocok',0.4371,'192.168.1.87','2026-10-16 08:06:49'),(89,17,9,'cocok',0.3423,'192.168.1.54','2026-10-16 08:01:45'),(90,21,9,'cocok',0.4358,'192.168.1.85','2026-10-16 08:30:32'),(91,25,9,'cocok',0.2157,'192.168.1.71','2026-10-16 08:04:53'),(92,29,9,'cocok',0.2035,'192.168.1.79','2026-10-16 08:07:01'),(93,33,9,'cocok',0.4215,'192.168.1.58','2026-10-16 08:07:28'),(94,5,10,'cocok',0.2577,'192.168.1.72','2026-10-23 08:12:10'),(95,9,10,'cocok',0.2052,'192.168.1.37','2026-10-23 08:05:23'),(96,13,10,'cocok',0.2690,'192.168.1.57','2026-10-23 08:00:32'),(97,17,10,'cocok',0.3627,'192.168.1.16','2026-10-23 08:04:07'),(98,21,10,'cocok',0.3939,'192.168.1.63','2026-10-23 08:02:55'),(99,29,10,'cocok',0.3647,'192.168.1.34','2026-10-23 08:09:05'),(100,33,10,'cocok',0.4006,'192.168.1.22','2026-10-23 08:03:03'),(101,37,10,'cocok',0.4019,'192.168.1.59','2026-10-23 08:10:50'),(102,5,11,'cocok',0.3217,'192.168.1.21','2026-10-30 08:09:46'),(103,9,11,'cocok',0.4440,'192.168.1.95','2026-10-30 08:02:10'),(104,13,11,'cocok',0.3947,'192.168.1.85','2026-10-30 08:04:47'),(105,17,11,'cocok',0.2323,'192.168.1.95','2026-10-30 08:02:59'),(106,21,11,'cocok',0.2598,'192.168.1.13','2026-10-30 08:01:22'),(107,25,11,'cocok',0.2197,'192.168.1.86','2026-10-30 08:07:40'),(108,29,11,'cocok',0.2406,'192.168.1.76','2026-10-30 08:02:06'),(109,33,11,'cocok',0.2662,'192.168.1.91','2026-10-30 08:12:27'),(110,37,11,'cocok',0.2538,'192.168.1.69','2026-10-30 08:03:00'),(111,5,12,'cocok',0.2082,'192.168.1.87','2026-11-06 08:08:13'),(112,9,12,'cocok',0.3280,'192.168.1.94','2026-11-06 08:04:29'),(113,13,12,'cocok',0.3800,'192.168.1.13','2026-11-06 08:03:23'),(114,17,12,'cocok',0.2375,'192.168.1.54','2026-11-06 08:06:28'),(115,21,12,'cocok',0.2574,'192.168.1.41','2026-11-06 08:01:12'),(116,25,12,'cocok',0.3368,'192.168.1.89','2026-11-06 08:01:34'),(117,29,12,'cocok',0.3464,'192.168.1.22','2026-11-06 08:09:34'),(118,33,12,'cocok',0.2337,'192.168.1.37','2026-11-06 08:07:29'),(120,37,12,'cocok',0.4452,'192.168.1.34','2026-11-06 08:02:38'),(121,5,13,'cocok',0.4451,'192.168.1.93','2026-11-13 08:00:42'),(122,9,13,'cocok',0.2960,'192.168.1.53','2026-11-13 08:11:08'),(123,13,13,'cocok',0.4219,'192.168.1.46','2026-11-13 08:06:21'),(124,21,13,'cocok',0.2527,'192.168.1.67','2026-11-13 08:00:00'),(125,25,13,'cocok',0.2973,'192.168.1.37','2026-11-13 08:06:46'),(126,29,13,'cocok',0.4190,'192.168.1.42','2026-11-13 08:11:25'),(127,33,13,'cocok',0.3692,'192.168.1.45','2026-11-13 08:08:34'),(128,37,13,'cocok',0.3606,'192.168.1.92','2026-11-13 08:11:23'),(129,5,14,'cocok',0.3982,'192.168.1.69','2026-11-20 08:06:50'),(130,9,14,'cocok',0.3165,'192.168.1.30','2026-11-20 08:00:50'),(131,13,14,'cocok',0.3672,'192.168.1.17','2026-11-20 08:07:59'),(132,17,14,'cocok',0.4323,'192.168.1.28','2026-11-20 08:05:21'),(133,21,14,'cocok',0.4297,'192.168.1.75','2026-11-20 08:11:21'),(134,25,14,'cocok',0.2884,'192.168.1.14','2026-11-20 08:06:44'),(135,29,14,'cocok',0.2730,'192.168.1.77','2026-11-20 08:08:52'),(136,33,14,'cocok',0.2457,'192.168.1.16','2026-11-20 08:01:48'),(137,37,14,'cocok',0.3884,'192.168.1.93','2026-11-20 08:03:57'),(138,5,15,'cocok',0.2426,'192.168.1.11','2026-11-27 08:39:02'),(139,9,15,'cocok',0.4064,'192.168.1.84','2026-11-27 08:08:01'),(140,13,15,'cocok',0.2158,'192.168.1.86','2026-11-27 08:01:39'),(141,17,15,'cocok',0.4364,'192.168.1.92','2026-11-27 08:02:01'),(142,21,15,'cocok',0.2595,'192.168.1.78','2026-11-27 08:07:23'),(143,25,15,'cocok',0.3292,'192.168.1.78','2026-11-27 08:05:58'),(144,29,15,'cocok',0.3558,'192.168.1.50','2026-11-27 08:08:42'),(145,33,15,'cocok',0.4116,'192.168.1.94','2026-11-27 08:03:52'),(146,37,15,'cocok',0.3926,'192.168.1.16','2026-11-27 08:00:28'),(147,5,16,'cocok',0.4303,'192.168.1.13','2026-12-04 08:10:57'),(148,9,16,'cocok',0.3259,'192.168.1.76','2026-12-04 08:09:19'),(149,13,16,'cocok',0.3653,'192.168.1.95','2026-12-04 08:07:16'),(150,21,16,'cocok',0.3990,'192.168.1.50','2026-12-04 08:06:34'),(151,25,16,'cocok',0.3801,'192.168.1.15','2026-12-04 08:02:20'),(152,29,16,'cocok',0.3391,'192.168.1.89','2026-12-04 08:01:08'),(154,33,16,'cocok',0.2923,'192.168.1.94','2026-12-04 08:08:09'),(155,37,16,'cocok',0.2894,'192.168.1.92','2026-12-04 08:17:00'),(156,10,17,'cocok',0.2055,'192.168.1.10','2026-10-16 13:04:10'),(157,14,17,'cocok',0.3595,'192.168.1.67','2026-10-16 13:05:02'),(158,18,17,'cocok',0.2509,'192.168.1.68','2026-10-16 13:02:08'),(159,22,17,'cocok',0.3744,'192.168.1.32','2026-10-16 13:06:35'),(160,26,17,'cocok',0.4271,'192.168.1.34','2026-10-16 13:18:43'),(162,30,17,'cocok',0.2962,'192.168.1.21','2026-10-16 13:04:27'),(163,34,17,'cocok',0.4332,'192.168.1.34','2026-10-16 13:01:51'),(164,10,18,'cocok',0.3749,'192.168.1.35','2026-10-23 13:06:17'),(165,14,18,'cocok',0.2145,'192.168.1.41','2026-10-23 13:37:01'),(166,18,18,'cocok',0.2315,'192.168.1.75','2026-10-23 13:12:41'),(167,26,18,'cocok',0.3950,'192.168.1.59','2026-10-23 13:00:19'),(168,30,18,'cocok',0.3469,'192.168.1.90','2026-10-23 13:02:37'),(169,34,18,'cocok',0.2115,'192.168.1.80','2026-10-23 13:04:50'),(170,38,18,'cocok',0.3820,'192.168.1.50','2026-10-23 13:10:21'),(171,6,19,'cocok',0.4197,'192.168.1.35','2026-10-30 13:05:45'),(172,10,19,'cocok',0.2881,'192.168.1.49','2026-10-30 13:21:33'),(173,14,19,'cocok',0.3417,'192.168.1.86','2026-10-30 13:12:39'),(174,22,19,'cocok',0.2140,'192.168.1.62','2026-10-30 13:04:52'),(175,30,19,'cocok',0.3036,'192.168.1.36','2026-10-30 13:10:01'),(176,34,19,'cocok',0.2713,'192.168.1.94','2026-10-30 13:01:08'),(177,6,20,'cocok',0.3186,'192.168.1.10','2026-11-06 13:11:54'),(178,10,20,'cocok',0.2458,'192.168.1.43','2026-11-06 13:07:44'),(179,14,20,'cocok',0.3129,'192.168.1.45','2026-11-06 13:28:02'),(180,18,20,'cocok',0.2184,'192.168.1.48','2026-11-06 13:07:46'),(181,26,20,'cocok',0.4325,'192.168.1.14','2026-11-06 13:06:32'),(182,30,20,'cocok',0.4291,'192.168.1.90','2026-11-06 13:12:07'),(183,34,20,'cocok',0.2858,'192.168.1.41','2026-11-06 13:09:05'),(184,38,20,'cocok',0.4361,'192.168.1.17','2026-11-06 13:07:48'),(185,10,21,'cocok',0.3522,'192.168.1.81','2026-11-13 13:03:10'),(186,14,21,'cocok',0.4471,'192.168.1.68','2026-11-13 13:09:53'),(187,18,21,'cocok',0.2748,'192.168.1.71','2026-11-13 13:11:03'),(188,26,21,'cocok',0.2586,'192.168.1.83','2026-11-13 13:11:27'),(189,34,21,'cocok',0.4016,'192.168.1.71','2026-11-13 13:05:41'),(190,6,22,'cocok',0.3386,'192.168.1.44','2026-11-20 13:04:43'),(191,10,22,'cocok',0.3132,'192.168.1.23','2026-11-20 13:02:07'),(192,14,22,'cocok',0.3174,'192.168.1.53','2026-11-20 13:08:50'),(194,18,22,'cocok',0.2252,'192.168.1.49','2026-11-20 13:00:44'),(195,22,22,'cocok',0.3217,'192.168.1.21','2026-11-20 13:03:31'),(196,26,22,'cocok',0.2711,'192.168.1.39','2026-11-20 13:03:43'),(197,30,22,'cocok',0.3619,'192.168.1.44','2026-11-20 13:03:25'),(198,10,23,'cocok',0.3938,'192.168.1.45','2026-11-27 13:06:55'),(199,14,23,'cocok',0.4141,'192.168.1.41','2026-11-27 13:12:22'),(200,18,23,'cocok',0.4405,'192.168.1.56','2026-11-27 13:29:54'),(201,22,23,'cocok',0.4498,'192.168.1.11','2026-11-27 13:07:13'),(202,26,23,'cocok',0.3118,'192.168.1.44','2026-11-27 13:02:10'),(203,30,23,'cocok',0.3492,'192.168.1.80','2026-11-27 13:08:23'),(204,34,23,'cocok',0.4265,'192.168.1.96','2026-11-27 13:18:14'),(205,38,23,'cocok',0.2181,'192.168.1.87','2026-11-27 13:09:31'),(206,6,24,'cocok',0.2458,'192.168.1.90','2026-12-04 13:05:52'),(207,10,24,'cocok',0.4341,'192.168.1.98','2026-12-04 13:11:05'),(208,14,24,'cocok',0.2594,'192.168.1.50','2026-12-04 13:12:57'),(209,18,24,'cocok',0.4169,'192.168.1.59','2026-12-04 13:08:47'),(210,22,24,'cocok',0.2775,'192.168.1.61','2026-12-04 13:05:18'),(211,26,24,'cocok',0.2991,'192.168.1.80','2026-12-04 13:10:07'),(212,30,24,'cocok',0.3553,'192.168.1.21','2026-12-04 13:03:56'),(213,34,24,'cocok',0.3523,'192.168.1.32','2026-12-04 13:02:29'),(215,38,24,'cocok',0.4045,'192.168.1.68','2026-12-04 13:00:32'),(216,7,25,'cocok',0.3215,'192.168.1.56','2026-10-16 13:10:12'),(217,11,25,'cocok',0.2293,'192.168.1.30','2026-10-16 13:00:46'),(218,15,25,'cocok',0.2639,'192.168.1.34','2026-10-16 13:08:26'),(219,23,25,'cocok',0.2101,'192.168.1.88','2026-10-16 13:18:50'),(220,27,25,'cocok',0.2956,'192.168.1.48','2026-10-16 13:09:21'),(221,35,25,'cocok',0.3729,'192.168.1.99','2026-10-16 13:12:29'),(222,39,25,'cocok',0.2906,'192.168.1.55','2026-10-16 13:17:56'),(223,7,26,'cocok',0.3306,'192.168.1.74','2026-10-23 13:08:03'),(224,11,26,'cocok',0.2318,'192.168.1.70','2026-10-23 13:01:38'),(225,15,26,'cocok',0.4361,'192.168.1.90','2026-10-23 13:04:10'),(226,19,26,'cocok',0.2420,'192.168.1.10','2026-10-23 13:06:12'),(227,23,26,'cocok',0.3061,'192.168.1.31','2026-10-23 13:02:30'),(228,27,26,'cocok',0.3342,'192.168.1.48','2026-10-23 13:10:17'),(229,31,26,'cocok',0.3423,'192.168.1.70','2026-10-23 13:09:54'),(230,35,26,'cocok',0.3707,'192.168.1.96','2026-10-23 13:03:27'),(231,39,26,'cocok',0.2063,'192.168.1.61','2026-10-23 13:01:28'),(232,11,27,'cocok',0.3267,'192.168.1.76','2026-10-30 13:03:09'),(233,15,27,'cocok',0.3344,'192.168.1.95','2026-10-30 13:11:00'),(234,19,27,'cocok',0.2592,'192.168.1.77','2026-10-30 13:04:11'),(235,23,27,'cocok',0.2170,'192.168.1.98','2026-10-30 13:00:41'),(236,27,27,'cocok',0.3628,'192.168.1.20','2026-10-30 13:02:06'),(237,31,27,'cocok',0.4455,'192.168.1.59','2026-10-30 13:20:25'),(238,35,27,'cocok',0.3379,'192.168.1.27','2026-10-30 13:10:56'),(239,39,27,'cocok',0.3155,'192.168.1.93','2026-10-30 13:05:39'),(240,7,28,'cocok',0.3757,'192.168.1.62','2026-11-06 13:09:19'),(241,11,28,'cocok',0.2525,'192.168.1.96','2026-11-06 13:04:22'),(242,15,28,'cocok',0.3463,'192.168.1.37','2026-11-06 13:05:39'),(244,19,28,'cocok',0.2424,'192.168.1.76','2026-11-06 13:05:39'),(245,23,28,'cocok',0.3615,'192.168.1.40','2026-11-06 13:10:40'),(246,27,28,'cocok',0.3216,'192.168.1.61','2026-11-06 13:06:53'),(247,31,28,'cocok',0.2638,'192.168.1.90','2026-11-06 13:12:44'),(248,35,28,'cocok',0.2894,'192.168.1.21','2026-11-06 13:05:34'),(249,39,28,'cocok',0.3057,'192.168.1.29','2026-11-06 13:02:59'),(250,7,29,'cocok',0.2810,'192.168.1.10','2026-11-13 13:10:15'),(251,11,29,'cocok',0.4031,'192.168.1.97','2026-11-13 13:03:12'),(252,15,29,'cocok',0.2596,'192.168.1.69','2026-11-13 13:10:13'),(253,19,29,'cocok',0.3738,'192.168.1.78','2026-11-13 13:09:33'),(254,27,29,'cocok',0.3173,'192.168.1.88','2026-11-13 13:35:09'),(255,31,29,'cocok',0.2774,'192.168.1.79','2026-11-13 13:00:46'),(256,35,29,'cocok',0.4234,'192.168.1.82','2026-11-13 13:06:46'),(257,39,29,'cocok',0.2389,'192.168.1.28','2026-11-13 13:08:27'),(258,11,30,'cocok',0.3662,'192.168.1.12','2026-11-20 13:11:16'),(259,15,30,'cocok',0.4311,'192.168.1.75','2026-11-20 13:24:46'),(260,19,30,'cocok',0.3759,'192.168.1.87','2026-11-20 13:02:31'),(261,23,30,'cocok',0.3099,'192.168.1.18','2026-11-20 13:08:04'),(262,27,30,'cocok',0.2998,'192.168.1.28','2026-11-20 13:05:12'),(263,31,30,'cocok',0.3833,'192.168.1.46','2026-11-20 13:01:37'),(264,39,30,'cocok',0.4206,'192.168.1.29','2026-11-20 13:02:19'),(265,11,31,'cocok',0.3109,'192.168.1.55','2026-11-27 13:03:05'),(266,15,31,'cocok',0.2891,'192.168.1.14','2026-11-27 13:08:07'),(267,19,31,'cocok',0.2756,'192.168.1.57','2026-11-27 13:02:42'),(268,23,31,'cocok',0.2028,'192.168.1.22','2026-11-27 13:31:23'),(269,27,31,'cocok',0.2999,'192.168.1.44','2026-11-27 13:03:06'),(270,31,31,'cocok',0.2278,'192.168.1.78','2026-11-27 13:01:39'),(271,35,31,'cocok',0.3708,'192.168.1.40','2026-11-27 13:25:31'),(272,39,31,'cocok',0.3638,'192.168.1.89','2026-11-27 13:04:10'),(273,7,32,'cocok',0.2739,'192.168.1.11','2026-12-04 13:12:36'),(274,11,32,'cocok',0.3359,'192.168.1.67','2026-12-04 13:08:09'),(275,15,32,'cocok',0.3879,'192.168.1.51','2026-12-04 13:10:06'),(276,19,32,'cocok',0.4178,'192.168.1.43','2026-12-04 13:11:36'),(277,23,32,'cocok',0.3893,'192.168.1.98','2026-12-04 13:05:42'),(278,27,32,'cocok',0.3014,'192.168.1.92','2026-12-04 13:02:25'),(279,31,32,'cocok',0.2629,'192.168.1.49','2026-12-04 13:02:19'),(280,35,32,'cocok',0.2859,'192.168.1.98','2026-12-04 13:03:17'),(281,39,32,'cocok',0.3399,'192.168.1.58','2026-12-04 13:10:21'),(287,1,34,'tidak_cocok',NULL,'::1','2026-12-11 17:22:35');
/*!40000 ALTER TABLE `log_percobaan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mahasiswa`
--

DROP TABLE IF EXISTS `mahasiswa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mahasiswa` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `nim` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `kelas_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  UNIQUE KEY `nim` (`nim`),
  KEY `kelas_id` (`kelas_id`),
  CONSTRAINT `mahasiswa_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `mahasiswa_ibfk_2` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mahasiswa`
--

LOCK TABLES `mahasiswa` WRITE;
/*!40000 ALTER TABLE `mahasiswa` DISABLE KEYS */;
INSERT INTO `mahasiswa` VALUES (1,4,'2024001','Mahasiswa Satu',1),(2,5,'2024101','Budi Santoso',1),(3,6,'2024102','Siti Aminah',1),(4,8,'2024200','Andi Saputra',1),(5,9,'2024201','Budi Saputra',2),(6,10,'2024202','Citra Wijaya',3),(7,11,'2024203','Dewi Wijaya',4),(8,12,'2024204','Eko Lestari',1),(9,13,'2024205','Fajar Lestari',2),(10,14,'2024206','Gita Pratama',3),(11,15,'2024207','Hendra Pratama',4),(12,16,'2024208','Indah Hidayat',1),(13,17,'2024209','Joko Hidayat',2),(14,18,'2024210','Kartika Nugroho',3),(15,19,'2024211','Lukman Nugroho',4),(16,20,'2024212','Maya Rahmawati',1),(17,21,'2024213','Nanda Rahmawati',2),(18,22,'2024214','Oki Setiawan',3),(19,23,'2024215','Putri Setiawan',4),(20,24,'2024216','Qori Kusuma',1),(21,25,'2024217','Rizky Kusuma',2),(22,26,'2024218','Sari Ramadhan',3),(23,27,'2024219','Tono Ramadhan',4),(24,28,'2024220','Umar Permata',1),(25,29,'2024221','Vina Permata',2),(26,30,'2024222','Wahyu Santoso',3),(27,31,'2024223','Yuni Santoso',4),(28,32,'2024224','Zaki Utami',1),(29,33,'2024225','Alya Utami',2),(30,34,'2024226','Bagas Firmansyah',3),(31,35,'2024227','Dian Firmansyah',4),(32,36,'2024228','Erika Anggraini',1),(33,37,'2024229','Farhan Anggraini',2),(34,38,'2024230','Andi Susanto',3),(35,39,'2024231','Budi Susanto',4),(36,40,'2024232','Citra Saputra',1),(37,41,'2024233','Dewi Saputra',2),(38,42,'2024234','Eko Wijaya',3),(39,43,'2024235','Fajar Wijaya',4),(40,44,'2024236','Gita Lestari',1);
/*!40000 ALTER TABLE `mahasiswa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mata_kuliah`
--

DROP TABLE IF EXISTS `mata_kuliah`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mata_kuliah` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `sks` tinyint(3) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode` (`kode`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mata_kuliah`
--

LOCK TABLES `mata_kuliah` WRITE;
/*!40000 ALTER TABLE `mata_kuliah` DISABLE KEYS */;
INSERT INTO `mata_kuliah` VALUES (1,'TK301','Pemrograman Web',3),(2,'TI201','Basis Data',3);
/*!40000 ALTER TABLE `mata_kuliah` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pengajuan_izin`
--

DROP TABLE IF EXISTS `pengajuan_izin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pengajuan_izin` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `mahasiswa_id` int(10) unsigned NOT NULL,
  `sesi_id` int(10) unsigned NOT NULL,
  `jenis` enum('Izin','Sakit') NOT NULL,
  `bukti_file` varchar(255) NOT NULL,
  `status` enum('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `mahasiswa_id` (`mahasiswa_id`),
  KEY `sesi_id` (`sesi_id`),
  CONSTRAINT `pengajuan_izin_ibfk_1` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pengajuan_izin_ibfk_2` FOREIGN KEY (`sesi_id`) REFERENCES `sesi_presensi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pengajuan_izin`
--

LOCK TABLES `pengajuan_izin` WRITE;
/*!40000 ALTER TABLE `pengajuan_izin` DISABLE KEYS */;
/*!40000 ALTER TABLE `pengajuan_izin` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `presensi`
--

DROP TABLE IF EXISTS `presensi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `presensi` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `sesi_id` int(10) unsigned NOT NULL,
  `mahasiswa_id` int(10) unsigned NOT NULL,
  `status` enum('Hadir','Terlambat','Izin','Sakit','Alpa') NOT NULL,
  `waktu` datetime NOT NULL,
  `jarak_wajah` decimal(6,4) DEFAULT NULL,
  `metode` enum('wajah','manual') NOT NULL DEFAULT 'wajah',
  `alasan_koreksi` varchar(255) DEFAULT NULL,
  `dikoreksi_oleh` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sesi_mhs` (`sesi_id`,`mahasiswa_id`),
  KEY `mahasiswa_id` (`mahasiswa_id`),
  KEY `dikoreksi_oleh` (`dikoreksi_oleh`),
  CONSTRAINT `presensi_ibfk_1` FOREIGN KEY (`sesi_id`) REFERENCES `sesi_presensi` (`id`) ON DELETE CASCADE,
  CONSTRAINT `presensi_ibfk_2` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa` (`id`) ON DELETE CASCADE,
  CONSTRAINT `presensi_ibfk_3` FOREIGN KEY (`dikoreksi_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=381 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `presensi`
--

LOCK TABLES `presensi` WRITE;
/*!40000 ALTER TABLE `presensi` DISABLE KEYS */;
INSERT INTO `presensi` VALUES (1,1,1,'Hadir','2026-12-06 04:40:07',0.2635,'wajah',NULL,NULL),(2,2,1,'Hadir','2026-10-23 08:06:36',0.2245,'wajah',NULL,NULL),(3,2,2,'Terlambat','2026-10-23 08:20:07',0.2718,'wajah',NULL,NULL),(4,2,3,'Hadir','2026-10-23 08:12:23',0.4389,'wajah',NULL,NULL),(5,2,4,'Hadir','2026-10-23 08:04:40',0.3195,'wajah',NULL,NULL),(6,2,8,'Hadir','2026-10-23 08:10:04',0.2960,'wajah',NULL,NULL),(7,2,12,'Hadir','2026-10-23 08:09:07',0.4204,'wajah',NULL,NULL),(8,2,16,'Hadir','2026-10-23 08:09:10',0.4323,'wajah',NULL,NULL),(9,2,20,'Hadir','2026-10-23 08:05:00',0.4050,'wajah',NULL,NULL),(10,2,24,'Terlambat','2026-10-23 08:21:14',0.3727,'wajah',NULL,NULL),(11,2,28,'Hadir','2026-10-23 08:05:06',0.2447,'wajah',NULL,NULL),(12,2,32,'Hadir','2026-10-23 08:03:03',0.3651,'wajah',NULL,NULL),(13,2,36,'Hadir','2026-10-23 08:10:39',0.3244,'wajah',NULL,NULL),(14,2,40,'Terlambat','2026-10-23 08:34:56',0.4175,'wajah',NULL,NULL),(15,3,1,'Hadir','2026-10-30 08:04:35',0.3170,'wajah',NULL,NULL),(16,3,2,'Hadir','2026-10-30 08:05:23',0.2730,'wajah',NULL,NULL),(17,3,3,'Hadir','2026-10-30 08:12:05',0.2051,'wajah',NULL,NULL),(18,3,4,'Izin','2026-10-30 09:30:00',NULL,'manual','Data contoh: izin disetujui dosen',NULL),(19,3,8,'Hadir','2026-10-30 08:11:44',0.3830,'wajah',NULL,NULL),(20,3,12,'Hadir','2026-10-30 08:00:45',0.3209,'wajah',NULL,NULL),(21,3,16,'Sakit','2026-10-30 09:30:00',NULL,'manual','Data contoh: sakit disetujui dosen',NULL),(22,3,20,'Hadir','2026-10-30 08:05:55',0.3332,'wajah',NULL,NULL),(23,3,24,'Hadir','2026-10-30 08:05:54',0.2056,'wajah',NULL,NULL),(24,3,28,'Hadir','2026-10-30 08:10:27',0.3889,'wajah',NULL,NULL),(25,3,32,'Alpa','2026-10-30 09:30:00',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(26,3,36,'Hadir','2026-10-30 08:12:35',0.2044,'wajah',NULL,NULL),(27,3,40,'Hadir','2026-10-30 08:11:06',0.2581,'wajah',NULL,NULL),(28,4,1,'Izin','2026-11-06 09:30:00',NULL,'manual','Data contoh: izin disetujui dosen',NULL),(29,4,2,'Terlambat','2026-11-06 08:28:32',0.2482,'wajah',NULL,NULL),(30,4,3,'Hadir','2026-11-06 08:10:47',0.2305,'wajah',NULL,NULL),(31,4,4,'Hadir','2026-11-06 08:11:35',0.4186,'wajah',NULL,NULL),(32,4,8,'Sakit','2026-11-06 09:30:00',NULL,'manual','Data contoh: sakit disetujui dosen',NULL),(33,4,12,'Hadir','2026-11-06 08:00:21',0.2701,'wajah',NULL,NULL),(34,4,16,'Hadir','2026-11-06 08:04:27',0.3456,'wajah',NULL,NULL),(35,4,20,'Hadir','2026-11-06 08:11:00',0.3518,'wajah',NULL,NULL),(36,4,24,'Hadir','2026-11-06 08:00:25',0.4392,'wajah',NULL,NULL),(37,4,28,'Hadir','2026-11-06 08:08:03',0.3179,'wajah',NULL,NULL),(38,4,32,'Hadir','2026-11-06 08:03:39',0.2373,'wajah',NULL,NULL),(39,4,36,'Hadir','2026-11-06 08:06:08',0.2716,'wajah',NULL,NULL),(40,4,40,'Hadir','2026-11-06 08:05:08',0.2041,'wajah',NULL,NULL),(41,5,1,'Alpa','2026-11-13 09:30:00',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(42,5,2,'Hadir','2026-11-13 08:05:25',0.2909,'wajah',NULL,NULL),(43,5,3,'Hadir','2026-11-13 08:06:32',0.3029,'wajah',NULL,NULL),(44,5,4,'Hadir','2026-11-13 08:08:51',0.2438,'wajah',NULL,NULL),(45,5,8,'Izin','2026-11-13 09:30:00',NULL,'manual','Data contoh: izin disetujui dosen',NULL),(46,5,12,'Hadir','2026-11-13 08:03:08',0.3770,'wajah',NULL,NULL),(47,5,16,'Hadir','2026-11-13 08:01:30',0.2493,'wajah',NULL,NULL),(48,5,20,'Sakit','2026-11-13 09:30:00',NULL,'manual','Data contoh: sakit disetujui dosen',NULL),(49,5,24,'Hadir','2026-11-13 08:03:06',0.2728,'wajah',NULL,NULL),(50,5,28,'Hadir','2026-11-13 08:02:13',0.3857,'wajah',NULL,NULL),(51,5,32,'Izin','2026-11-13 09:30:00',NULL,'manual','Data contoh: izin disetujui dosen',NULL),(52,5,36,'Hadir','2026-11-13 08:01:23',0.4056,'wajah',NULL,NULL),(53,5,40,'Hadir','2026-11-13 08:05:38',0.4049,'wajah',NULL,NULL),(54,6,1,'Hadir','2026-11-20 08:04:59',0.3842,'wajah',NULL,NULL),(55,6,2,'Hadir','2026-11-20 08:07:50',0.3027,'wajah',NULL,NULL),(56,6,3,'Hadir','2026-11-20 08:09:21',0.3212,'wajah',NULL,NULL),(57,6,4,'Hadir','2026-11-20 08:08:12',0.3527,'wajah',NULL,NULL),(58,6,8,'Hadir','2026-11-20 08:02:15',0.2632,'wajah',NULL,NULL),(59,6,12,'Sakit','2026-11-20 09:30:00',NULL,'manual','Data contoh: sakit disetujui dosen',NULL),(60,6,16,'Hadir','2026-11-20 08:07:50',0.2135,'wajah',NULL,NULL),(61,6,20,'Alpa','2026-11-20 09:30:00',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(62,6,24,'Terlambat','2026-11-20 08:26:04',0.4024,'wajah',NULL,NULL),(63,6,28,'Hadir','2026-11-20 08:04:31',0.2479,'wajah',NULL,NULL),(64,6,32,'Sakit','2026-11-20 09:30:00',NULL,'manual','Data contoh: sakit disetujui dosen',NULL),(65,6,36,'Hadir','2026-11-20 08:12:38',0.3249,'wajah',NULL,NULL),(66,6,40,'Hadir','2026-11-20 08:00:38',0.3755,'wajah',NULL,NULL),(67,7,1,'Izin','2026-11-27 09:30:00',NULL,'manual','Data contoh: izin disetujui dosen',NULL),(68,7,2,'Hadir','2026-11-27 08:02:45',0.3610,'wajah',NULL,NULL),(69,7,3,'Hadir','2026-11-27 08:01:58',0.2227,'wajah',NULL,NULL),(70,7,4,'Hadir','2026-11-27 08:06:47',0.3697,'wajah',NULL,NULL),(71,7,8,'Hadir','2026-11-27 08:01:00',0.4346,'wajah',NULL,NULL),(72,7,12,'Hadir','2026-11-27 08:07:44',0.4289,'wajah',NULL,NULL),(73,7,16,'Hadir','2026-11-27 08:02:03',0.3905,'wajah',NULL,NULL),(74,7,20,'Hadir','2026-11-27 08:06:09',0.3182,'wajah',NULL,NULL),(75,7,24,'Hadir','2026-11-27 08:12:23',0.3518,'wajah',NULL,NULL),(76,7,28,'Hadir','2026-11-27 08:07:01',0.2478,'wajah',NULL,NULL),(77,7,32,'Izin','2026-11-27 09:30:00',NULL,'manual','Data contoh: izin disetujui dosen',NULL),(78,7,36,'Hadir','2026-11-27 08:06:19',0.3117,'wajah',NULL,NULL),(79,7,40,'Hadir','2026-11-27 08:06:07',0.4279,'wajah',NULL,NULL),(80,8,1,'Hadir','2026-12-04 08:03:21',0.3658,'wajah',NULL,NULL),(81,8,2,'Hadir','2026-12-04 08:05:31',0.3289,'wajah',NULL,NULL),(82,8,3,'Hadir','2026-12-04 08:06:54',0.2335,'wajah',NULL,NULL),(83,8,4,'Hadir','2026-12-04 08:04:10',0.3972,'wajah',NULL,NULL),(84,8,8,'Hadir','2026-12-04 08:05:23',0.4336,'wajah',NULL,NULL),(85,8,12,'Hadir','2026-12-04 08:00:38',0.3522,'wajah',NULL,NULL),(86,8,16,'Terlambat','2026-12-04 08:22:34',0.3523,'wajah',NULL,NULL),(87,8,20,'Hadir','2026-12-04 08:03:09',0.3773,'wajah',NULL,NULL),(88,8,24,'Hadir','2026-12-04 08:07:55',0.4035,'wajah',NULL,NULL),(89,8,28,'Hadir','2026-12-04 08:02:06',0.3063,'wajah',NULL,NULL),(90,8,32,'Hadir','2026-12-04 08:08:20',0.2133,'wajah',NULL,NULL),(91,8,36,'Hadir','2026-12-04 08:11:03',0.2423,'wajah',NULL,NULL),(92,8,40,'Hadir','2026-12-04 08:11:29',0.2642,'wajah',NULL,NULL),(93,9,5,'Hadir','2026-10-16 08:10:53',0.3179,'wajah',NULL,NULL),(94,9,9,'Terlambat','2026-10-16 08:25:53',0.2668,'wajah',NULL,NULL),(95,9,13,'Hadir','2026-10-16 08:06:49',0.4371,'wajah',NULL,NULL),(96,9,17,'Hadir','2026-10-16 08:01:45',0.3423,'wajah',NULL,NULL),(97,9,21,'Terlambat','2026-10-16 08:30:32',0.4358,'wajah',NULL,NULL),(98,9,25,'Hadir','2026-10-16 08:04:53',0.2157,'wajah',NULL,NULL),(99,9,29,'Hadir','2026-10-16 08:07:01',0.2035,'wajah',NULL,NULL),(100,9,33,'Hadir','2026-10-16 08:07:28',0.4215,'wajah',NULL,NULL),(101,9,37,'Izin','2026-10-16 09:30:00',NULL,'manual','Data contoh: izin disetujui dosen',NULL),(102,10,5,'Hadir','2026-10-23 08:12:10',0.2577,'wajah',NULL,NULL),(103,10,9,'Hadir','2026-10-23 08:05:23',0.2052,'wajah',NULL,NULL),(104,10,13,'Hadir','2026-10-23 08:00:32',0.2690,'wajah',NULL,NULL),(105,10,17,'Hadir','2026-10-23 08:04:07',0.3627,'wajah',NULL,NULL),(106,10,21,'Hadir','2026-10-23 08:02:55',0.3939,'wajah',NULL,NULL),(107,10,25,'Izin','2026-10-23 09:30:00',NULL,'manual','Data contoh: izin disetujui dosen',NULL),(108,10,29,'Hadir','2026-10-23 08:09:05',0.3647,'wajah',NULL,NULL),(109,10,33,'Hadir','2026-10-23 08:03:03',0.4006,'wajah',NULL,NULL),(110,10,37,'Hadir','2026-10-23 08:10:50',0.4019,'wajah',NULL,NULL),(111,11,5,'Hadir','2026-10-30 08:09:46',0.3217,'wajah',NULL,NULL),(112,11,9,'Hadir','2026-10-30 08:02:10',0.4440,'wajah',NULL,NULL),(113,11,13,'Hadir','2026-10-30 08:04:47',0.3947,'wajah',NULL,NULL),(114,11,17,'Hadir','2026-10-30 08:02:59',0.2323,'wajah',NULL,NULL),(115,11,21,'Hadir','2026-10-30 08:01:22',0.2598,'wajah',NULL,NULL),(116,11,25,'Hadir','2026-10-30 08:07:40',0.2197,'wajah',NULL,NULL),(117,11,29,'Hadir','2026-10-30 08:02:06',0.2406,'wajah',NULL,NULL),(118,11,33,'Hadir','2026-10-30 08:12:27',0.2662,'wajah',NULL,NULL),(119,11,37,'Hadir','2026-10-30 08:03:00',0.2538,'wajah',NULL,NULL),(120,12,5,'Hadir','2026-11-06 08:08:13',0.2082,'wajah',NULL,NULL),(121,12,9,'Hadir','2026-11-06 08:04:29',0.3280,'wajah',NULL,NULL),(122,12,13,'Hadir','2026-11-06 08:03:23',0.3800,'wajah',NULL,NULL),(123,12,17,'Hadir','2026-11-06 08:06:28',0.2375,'wajah',NULL,NULL),(124,12,21,'Hadir','2026-11-06 08:01:12',0.2574,'wajah',NULL,NULL),(125,12,25,'Hadir','2026-11-06 08:01:34',0.3368,'wajah',NULL,NULL),(126,12,29,'Hadir','2026-11-06 08:09:34',0.3464,'wajah',NULL,NULL),(127,12,33,'Hadir','2026-11-06 08:07:29',0.2337,'wajah',NULL,NULL),(128,12,37,'Hadir','2026-11-06 08:02:38',0.4452,'wajah',NULL,NULL),(129,13,5,'Hadir','2026-11-13 08:00:42',0.4451,'wajah',NULL,NULL),(130,13,9,'Hadir','2026-11-13 08:11:08',0.2960,'wajah',NULL,NULL),(131,13,13,'Hadir','2026-11-13 08:06:21',0.4219,'wajah',NULL,NULL),(132,13,17,'Alpa','2026-11-13 09:30:00',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(133,13,21,'Hadir','2026-11-13 08:00:00',0.2527,'wajah',NULL,NULL),(134,13,25,'Hadir','2026-11-13 08:06:46',0.2973,'wajah',NULL,NULL),(135,13,29,'Hadir','2026-11-13 08:11:25',0.4190,'wajah',NULL,NULL),(136,13,33,'Hadir','2026-11-13 08:08:34',0.3692,'wajah',NULL,NULL),(137,13,37,'Hadir','2026-11-13 08:11:23',0.3606,'wajah',NULL,NULL),(138,14,5,'Hadir','2026-11-20 08:06:50',0.3982,'wajah',NULL,NULL),(139,14,9,'Hadir','2026-11-20 08:00:50',0.3165,'wajah',NULL,NULL),(140,14,13,'Hadir','2026-11-20 08:07:59',0.3672,'wajah',NULL,NULL),(141,14,17,'Hadir','2026-11-20 08:05:21',0.4323,'wajah',NULL,NULL),(142,14,21,'Hadir','2026-11-20 08:11:21',0.4297,'wajah',NULL,NULL),(143,14,25,'Hadir','2026-11-20 08:06:44',0.2884,'wajah',NULL,NULL),(144,14,29,'Hadir','2026-11-20 08:08:52',0.2730,'wajah',NULL,NULL),(145,14,33,'Hadir','2026-11-20 08:01:48',0.2457,'wajah',NULL,NULL),(146,14,37,'Hadir','2026-11-20 08:03:57',0.3884,'wajah',NULL,NULL),(147,15,5,'Terlambat','2026-11-27 08:39:02',0.2426,'wajah',NULL,NULL),(148,15,9,'Hadir','2026-11-27 08:08:01',0.4064,'wajah',NULL,NULL),(149,15,13,'Hadir','2026-11-27 08:01:39',0.2158,'wajah',NULL,NULL),(150,15,17,'Hadir','2026-11-27 08:02:01',0.4364,'wajah',NULL,NULL),(151,15,21,'Hadir','2026-11-27 08:07:23',0.2595,'wajah',NULL,NULL),(152,15,25,'Hadir','2026-11-27 08:05:58',0.3292,'wajah',NULL,NULL),(153,15,29,'Hadir','2026-11-27 08:08:42',0.3558,'wajah',NULL,NULL),(154,15,33,'Hadir','2026-11-27 08:03:52',0.4116,'wajah',NULL,NULL),(155,15,37,'Hadir','2026-11-27 08:00:28',0.3926,'wajah',NULL,NULL),(156,16,5,'Hadir','2026-12-04 08:10:57',0.4303,'wajah',NULL,NULL),(157,16,9,'Hadir','2026-12-04 08:09:19',0.3259,'wajah',NULL,NULL),(158,16,13,'Hadir','2026-12-04 08:07:16',0.3653,'wajah',NULL,NULL),(159,16,17,'Izin','2026-12-04 09:30:00',NULL,'manual','Data contoh: izin disetujui dosen',NULL),(160,16,21,'Hadir','2026-12-04 08:06:34',0.3990,'wajah',NULL,NULL),(161,16,25,'Hadir','2026-12-04 08:02:20',0.3801,'wajah',NULL,NULL),(162,16,29,'Hadir','2026-12-04 08:01:08',0.3391,'wajah',NULL,NULL),(163,16,33,'Hadir','2026-12-04 08:08:09',0.2923,'wajah',NULL,NULL),(164,16,37,'Terlambat','2026-12-04 08:17:00',0.2894,'wajah',NULL,NULL),(165,17,6,'Izin','2026-10-16 14:30:00',NULL,'manual','Data contoh: izin disetujui dosen',NULL),(166,17,10,'Hadir','2026-10-16 13:04:10',0.2055,'wajah',NULL,NULL),(167,17,14,'Hadir','2026-10-16 13:05:02',0.3595,'wajah',NULL,NULL),(168,17,18,'Hadir','2026-10-16 13:02:08',0.2509,'wajah',NULL,NULL),(169,17,22,'Hadir','2026-10-16 13:06:35',0.3744,'wajah',NULL,NULL),(170,17,26,'Terlambat','2026-10-16 13:18:43',0.4271,'wajah',NULL,NULL),(171,17,30,'Hadir','2026-10-16 13:04:27',0.2962,'wajah',NULL,NULL),(172,17,34,'Hadir','2026-10-16 13:01:51',0.4332,'wajah',NULL,NULL),(173,17,38,'Sakit','2026-10-16 14:30:00',NULL,'manual','Data contoh: sakit disetujui dosen',NULL),(174,18,6,'Sakit','2026-10-23 14:30:00',NULL,'manual','Data contoh: sakit disetujui dosen',NULL),(175,18,10,'Hadir','2026-10-23 13:06:17',0.3749,'wajah',NULL,NULL),(176,18,14,'Terlambat','2026-10-23 13:37:01',0.2145,'wajah',NULL,NULL),(177,18,18,'Hadir','2026-10-23 13:12:41',0.2315,'wajah',NULL,NULL),(178,18,22,'Sakit','2026-10-23 14:30:00',NULL,'manual','Data contoh: sakit disetujui dosen',NULL),(179,18,26,'Hadir','2026-10-23 13:00:19',0.3950,'wajah',NULL,NULL),(180,18,30,'Hadir','2026-10-23 13:02:37',0.3469,'wajah',NULL,NULL),(181,18,34,'Hadir','2026-10-23 13:04:50',0.2115,'wajah',NULL,NULL),(182,18,38,'Hadir','2026-10-23 13:10:21',0.3820,'wajah',NULL,NULL),(183,19,6,'Hadir','2026-10-30 13:05:45',0.4197,'wajah',NULL,NULL),(184,19,10,'Terlambat','2026-10-30 13:21:33',0.2881,'wajah',NULL,NULL),(185,19,14,'Hadir','2026-10-30 13:12:39',0.3417,'wajah',NULL,NULL),(186,19,18,'Alpa','2026-10-30 14:30:00',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(187,19,22,'Hadir','2026-10-30 13:04:52',0.2140,'wajah',NULL,NULL),(188,19,26,'Izin','2026-10-30 14:30:00',NULL,'manual','Data contoh: izin disetujui dosen',NULL),(189,19,30,'Hadir','2026-10-30 13:10:01',0.3036,'wajah',NULL,NULL),(190,19,34,'Hadir','2026-10-30 13:01:08',0.2713,'wajah',NULL,NULL),(191,19,38,'Alpa','2026-10-30 14:30:00',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(192,20,6,'Hadir','2026-11-06 13:11:54',0.3186,'wajah',NULL,NULL),(193,20,10,'Hadir','2026-11-06 13:07:44',0.2458,'wajah',NULL,NULL),(194,20,14,'Terlambat','2026-11-06 13:28:02',0.3129,'wajah',NULL,NULL),(195,20,18,'Hadir','2026-11-06 13:07:46',0.2184,'wajah',NULL,NULL),(196,20,22,'Sakit','2026-11-06 14:30:00',NULL,'manual','Data contoh: sakit disetujui dosen',NULL),(197,20,26,'Hadir','2026-11-06 13:06:32',0.4325,'wajah',NULL,NULL),(198,20,30,'Hadir','2026-11-06 13:12:07',0.4291,'wajah',NULL,NULL),(199,20,34,'Hadir','2026-11-06 13:09:05',0.2858,'wajah',NULL,NULL),(200,20,38,'Hadir','2026-11-06 13:07:48',0.4361,'wajah',NULL,NULL),(201,21,6,'Alpa','2026-11-13 14:30:00',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(202,21,10,'Hadir','2026-11-13 13:03:10',0.3522,'wajah',NULL,NULL),(203,21,14,'Hadir','2026-11-13 13:09:53',0.4471,'wajah',NULL,NULL),(204,21,18,'Hadir','2026-11-13 13:11:03',0.2748,'wajah',NULL,NULL),(205,21,22,'Alpa','2026-11-13 14:30:00',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(206,21,26,'Hadir','2026-11-13 13:11:27',0.2586,'wajah',NULL,NULL),(207,21,30,'Izin','2026-11-13 14:30:00',NULL,'manual','Data contoh: izin disetujui dosen',NULL),(208,21,34,'Hadir','2026-11-13 13:05:41',0.4016,'wajah',NULL,NULL),(209,21,38,'Alpa','2026-11-13 14:30:00',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(210,22,6,'Hadir','2026-11-20 13:04:43',0.3386,'wajah',NULL,NULL),(211,22,10,'Hadir','2026-11-20 13:02:07',0.3132,'wajah',NULL,NULL),(212,22,14,'Hadir','2026-11-20 13:08:50',0.3174,'wajah',NULL,NULL),(213,22,18,'Hadir','2026-11-20 13:00:44',0.2252,'wajah',NULL,NULL),(214,22,22,'Hadir','2026-11-20 13:03:31',0.3217,'wajah',NULL,NULL),(215,22,26,'Hadir','2026-11-20 13:03:43',0.2711,'wajah',NULL,NULL),(216,22,30,'Hadir','2026-11-20 13:03:25',0.3619,'wajah',NULL,NULL),(217,22,34,'Sakit','2026-11-20 14:30:00',NULL,'manual','Data contoh: sakit disetujui dosen',NULL),(218,22,38,'Alpa','2026-11-20 14:30:00',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(219,23,6,'Alpa','2026-11-27 14:30:00',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(220,23,10,'Hadir','2026-11-27 13:06:55',0.3938,'wajah',NULL,NULL),(221,23,14,'Hadir','2026-11-27 13:12:22',0.4141,'wajah',NULL,NULL),(222,23,18,'Terlambat','2026-11-27 13:29:54',0.4405,'wajah',NULL,NULL),(223,23,22,'Hadir','2026-11-27 13:07:13',0.4498,'wajah',NULL,NULL),(224,23,26,'Hadir','2026-11-27 13:02:10',0.3118,'wajah',NULL,NULL),(225,23,30,'Hadir','2026-11-27 13:08:23',0.3492,'wajah',NULL,NULL),(226,23,34,'Terlambat','2026-11-27 13:18:14',0.4265,'wajah',NULL,NULL),(227,23,38,'Hadir','2026-11-27 13:09:31',0.2181,'wajah',NULL,NULL),(228,24,6,'Hadir','2026-12-04 13:05:52',0.2458,'wajah',NULL,NULL),(229,24,10,'Hadir','2026-12-04 13:11:05',0.4341,'wajah',NULL,NULL),(230,24,14,'Hadir','2026-12-04 13:12:57',0.2594,'wajah',NULL,NULL),(231,24,18,'Hadir','2026-12-04 13:08:47',0.4169,'wajah',NULL,NULL),(232,24,22,'Hadir','2026-12-04 13:05:18',0.2775,'wajah',NULL,NULL),(233,24,26,'Hadir','2026-12-04 13:10:07',0.2991,'wajah',NULL,NULL),(234,24,30,'Hadir','2026-12-04 13:03:56',0.3553,'wajah',NULL,NULL),(235,24,34,'Hadir','2026-12-04 13:02:29',0.3523,'wajah',NULL,NULL),(236,24,38,'Hadir','2026-12-04 13:00:32',0.4045,'wajah',NULL,NULL),(237,25,7,'Hadir','2026-10-16 13:10:12',0.3215,'wajah',NULL,NULL),(238,25,11,'Hadir','2026-10-16 13:00:46',0.2293,'wajah',NULL,NULL),(239,25,15,'Hadir','2026-10-16 13:08:26',0.2639,'wajah',NULL,NULL),(240,25,19,'Sakit','2026-10-16 14:30:00',NULL,'manual','Data contoh: sakit disetujui dosen',NULL),(241,25,23,'Terlambat','2026-10-16 13:18:50',0.2101,'wajah',NULL,NULL),(242,25,27,'Hadir','2026-10-16 13:09:21',0.2956,'wajah',NULL,NULL),(243,25,31,'Alpa','2026-10-16 14:30:00',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(244,25,35,'Hadir','2026-10-16 13:12:29',0.3729,'wajah',NULL,NULL),(245,25,39,'Terlambat','2026-10-16 13:17:56',0.2906,'wajah',NULL,NULL),(246,26,7,'Hadir','2026-10-23 13:08:03',0.3306,'wajah',NULL,NULL),(247,26,11,'Hadir','2026-10-23 13:01:38',0.2318,'wajah',NULL,NULL),(248,26,15,'Hadir','2026-10-23 13:04:10',0.4361,'wajah',NULL,NULL),(249,26,19,'Hadir','2026-10-23 13:06:12',0.2420,'wajah',NULL,NULL),(250,26,23,'Hadir','2026-10-23 13:02:30',0.3061,'wajah',NULL,NULL),(251,26,27,'Hadir','2026-10-23 13:10:17',0.3342,'wajah',NULL,NULL),(252,26,31,'Hadir','2026-10-23 13:09:54',0.3423,'wajah',NULL,NULL),(253,26,35,'Hadir','2026-10-23 13:03:27',0.3707,'wajah',NULL,NULL),(254,26,39,'Hadir','2026-10-23 13:01:28',0.2063,'wajah',NULL,NULL),(255,27,7,'Alpa','2026-10-30 14:30:00',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(256,27,11,'Hadir','2026-10-30 13:03:09',0.3267,'wajah',NULL,NULL),(257,27,15,'Hadir','2026-10-30 13:11:00',0.3344,'wajah',NULL,NULL),(258,27,19,'Hadir','2026-10-30 13:04:11',0.2592,'wajah',NULL,NULL),(259,27,23,'Hadir','2026-10-30 13:00:41',0.2170,'wajah',NULL,NULL),(260,27,27,'Hadir','2026-10-30 13:02:06',0.3628,'wajah',NULL,NULL),(261,27,31,'Terlambat','2026-10-30 13:20:25',0.4455,'wajah',NULL,NULL),(262,27,35,'Hadir','2026-10-30 13:10:56',0.3379,'wajah',NULL,NULL),(263,27,39,'Hadir','2026-10-30 13:05:39',0.3155,'wajah',NULL,NULL),(264,28,7,'Hadir','2026-11-06 13:09:19',0.3757,'wajah',NULL,NULL),(265,28,11,'Hadir','2026-11-06 13:04:22',0.2525,'wajah',NULL,NULL),(266,28,15,'Hadir','2026-11-06 13:05:39',0.3463,'wajah',NULL,NULL),(267,28,19,'Hadir','2026-11-06 13:05:39',0.2424,'wajah',NULL,NULL),(268,28,23,'Hadir','2026-11-06 13:10:40',0.3615,'wajah',NULL,NULL),(269,28,27,'Hadir','2026-11-06 13:06:53',0.3216,'wajah',NULL,NULL),(270,28,31,'Hadir','2026-11-06 13:12:44',0.2638,'wajah',NULL,NULL),(271,28,35,'Hadir','2026-11-06 13:05:34',0.2894,'wajah',NULL,NULL),(272,28,39,'Hadir','2026-11-06 13:02:59',0.3057,'wajah',NULL,NULL),(273,29,7,'Hadir','2026-11-13 13:10:15',0.2810,'wajah',NULL,NULL),(274,29,11,'Hadir','2026-11-13 13:03:12',0.4031,'wajah',NULL,NULL),(275,29,15,'Hadir','2026-11-13 13:10:13',0.2596,'wajah',NULL,NULL),(276,29,19,'Hadir','2026-11-13 13:09:33',0.3738,'wajah',NULL,NULL),(277,29,23,'Sakit','2026-11-13 14:30:00',NULL,'manual','Data contoh: sakit disetujui dosen',NULL),(278,29,27,'Terlambat','2026-11-13 13:35:09',0.3173,'wajah',NULL,NULL),(279,29,31,'Hadir','2026-11-13 13:00:46',0.2774,'wajah',NULL,NULL),(280,29,35,'Hadir','2026-11-13 13:06:46',0.4234,'wajah',NULL,NULL),(281,29,39,'Hadir','2026-11-13 13:08:27',0.2389,'wajah',NULL,NULL),(282,30,7,'Izin','2026-11-20 14:30:00',NULL,'manual','Data contoh: izin disetujui dosen',NULL),(283,30,11,'Hadir','2026-11-20 13:11:16',0.3662,'wajah',NULL,NULL),(284,30,15,'Terlambat','2026-11-20 13:24:46',0.4311,'wajah',NULL,NULL),(285,30,19,'Hadir','2026-11-20 13:02:31',0.3759,'wajah',NULL,NULL),(286,30,23,'Hadir','2026-11-20 13:08:04',0.3099,'wajah',NULL,NULL),(287,30,27,'Hadir','2026-11-20 13:05:12',0.2998,'wajah',NULL,NULL),(288,30,31,'Hadir','2026-11-20 13:01:37',0.3833,'wajah',NULL,NULL),(289,30,35,'Alpa','2026-11-20 14:30:00',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(290,30,39,'Hadir','2026-11-20 13:02:19',0.4206,'wajah',NULL,NULL),(291,31,7,'Alpa','2026-11-27 14:30:00',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(292,31,11,'Hadir','2026-11-27 13:03:05',0.3109,'wajah',NULL,NULL),(293,31,15,'Hadir','2026-11-27 13:08:07',0.2891,'wajah',NULL,NULL),(294,31,19,'Hadir','2026-11-27 13:02:42',0.2756,'wajah',NULL,NULL),(295,31,23,'Terlambat','2026-11-27 13:31:23',0.2028,'wajah',NULL,NULL),(296,31,27,'Hadir','2026-11-27 13:03:06',0.2999,'wajah',NULL,NULL),(297,31,31,'Hadir','2026-11-27 13:01:39',0.2278,'wajah',NULL,NULL),(298,31,35,'Terlambat','2026-11-27 13:25:31',0.3708,'wajah',NULL,NULL),(299,31,39,'Hadir','2026-11-27 13:04:10',0.3638,'wajah',NULL,NULL),(300,32,7,'Hadir','2026-12-04 13:12:36',0.2739,'wajah',NULL,NULL),(301,32,11,'Hadir','2026-12-04 13:08:09',0.3359,'wajah',NULL,NULL),(302,32,15,'Hadir','2026-12-04 13:10:06',0.3879,'wajah',NULL,NULL),(303,32,19,'Hadir','2026-12-04 13:11:36',0.4178,'wajah',NULL,NULL),(304,32,23,'Hadir','2026-12-04 13:05:42',0.3893,'wajah',NULL,NULL),(305,32,27,'Hadir','2026-12-04 13:02:25',0.3014,'wajah',NULL,NULL),(306,32,31,'Hadir','2026-12-04 13:02:19',0.2629,'wajah',NULL,NULL),(307,32,35,'Hadir','2026-12-04 13:03:17',0.2859,'wajah',NULL,NULL),(308,32,39,'Hadir','2026-12-04 13:10:21',0.3399,'wajah',NULL,NULL),(309,1,2,'Alpa','2026-12-06 06:08:44',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(310,1,3,'Alpa','2026-12-06 06:08:44',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(311,1,4,'Alpa','2026-12-06 06:08:44',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(312,1,8,'Alpa','2026-12-06 06:08:44',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(313,1,12,'Alpa','2026-12-06 06:08:44',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(314,1,16,'Alpa','2026-12-06 06:08:44',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(315,1,20,'Alpa','2026-12-06 06:08:44',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(316,1,24,'Alpa','2026-12-06 06:08:44',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(317,1,28,'Alpa','2026-12-06 06:08:44',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(318,1,32,'Alpa','2026-12-06 06:08:44',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(319,1,36,'Alpa','2026-12-06 06:08:44',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(320,1,40,'Alpa','2026-12-06 06:08:44',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(321,33,1,'Alpa','2026-12-11 17:20:53',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(322,33,2,'Alpa','2026-12-11 17:20:53',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(323,33,3,'Alpa','2026-12-11 17:20:53',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(324,33,4,'Alpa','2026-12-11 17:20:53',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(325,33,8,'Alpa','2026-12-11 17:20:53',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(326,33,12,'Alpa','2026-12-11 17:20:53',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(327,33,16,'Alpa','2026-12-11 17:20:53',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(328,33,20,'Alpa','2026-12-11 17:20:53',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(329,33,24,'Alpa','2026-12-11 17:20:53',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(330,33,28,'Alpa','2026-12-11 17:20:53',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(331,33,32,'Alpa','2026-12-11 17:20:53',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(332,33,36,'Alpa','2026-12-11 17:20:53',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(333,33,40,'Alpa','2026-12-11 17:20:53',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(336,34,1,'Alpa','2026-12-11 17:24:11',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(337,34,2,'Alpa','2026-12-11 17:24:11',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(338,34,3,'Alpa','2026-12-11 17:24:11',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(339,34,4,'Alpa','2026-12-11 17:24:11',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(340,34,8,'Alpa','2026-12-11 17:24:11',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(341,34,12,'Alpa','2026-12-11 17:24:11',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(342,34,16,'Alpa','2026-12-11 17:24:11',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(343,34,20,'Alpa','2026-12-11 17:24:11',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(344,34,24,'Alpa','2026-12-11 17:24:11',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(345,34,28,'Alpa','2026-12-11 17:24:11',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(346,34,32,'Alpa','2026-12-11 17:24:11',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(347,34,36,'Alpa','2026-12-11 17:24:11',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(348,34,40,'Alpa','2026-12-11 17:24:11',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(351,35,5,'Alpa','2026-12-11 17:24:32',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(352,35,9,'Alpa','2026-12-11 17:24:32',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(353,35,13,'Alpa','2026-12-11 17:24:32',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(354,35,17,'Alpa','2026-12-11 17:24:32',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(355,35,21,'Alpa','2026-12-11 17:24:32',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(356,35,25,'Alpa','2026-12-11 17:24:32',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(357,35,29,'Alpa','2026-12-11 17:24:32',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(358,35,33,'Alpa','2026-12-11 17:24:32',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(359,35,37,'Alpa','2026-12-11 17:24:32',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(366,36,5,'Alpa','2026-12-11 17:25:21',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(367,36,9,'Alpa','2026-12-11 17:25:21',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(368,36,13,'Alpa','2026-12-11 17:25:21',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(369,36,17,'Alpa','2026-12-11 17:25:21',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(370,36,21,'Alpa','2026-12-11 17:25:21',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(371,36,25,'Alpa','2026-12-11 17:25:21',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(372,36,29,'Alpa','2026-12-11 17:25:21',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(373,36,33,'Alpa','2026-12-11 17:25:21',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL),(374,36,37,'Alpa','2026-12-11 17:25:21',NULL,'manual','Otomatis: belum presensi saat sesi ditutup',NULL);
/*!40000 ALTER TABLE `presensi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `prodi`
--

DROP TABLE IF EXISTS `prodi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `prodi` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nama` (`nama`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `prodi`
--

LOCK TABLES `prodi` WRITE;
/*!40000 ALTER TABLE `prodi` DISABLE KEYS */;
INSERT INTO `prodi` VALUES (2,'D3 Teknik Informatika'),(1,'D3 Teknik Komputer');
/*!40000 ALTER TABLE `prodi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sesi_presensi`
--

DROP TABLE IF EXISTS `sesi_presensi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sesi_presensi` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `jadwal_id` int(10) unsigned NOT NULL,
  `pertemuan_ke` tinyint(3) unsigned NOT NULL,
  `dibuka` datetime NOT NULL,
  `ditutup` datetime DEFAULT NULL,
  `kode_rahasia` char(32) NOT NULL,
  `status` enum('terbuka','ditutup') NOT NULL DEFAULT 'terbuka',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_jadwal_pertemuan` (`jadwal_id`,`pertemuan_ke`),
  CONSTRAINT `sesi_presensi_ibfk_1` FOREIGN KEY (`jadwal_id`) REFERENCES `jadwal` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sesi_presensi`
--

LOCK TABLES `sesi_presensi` WRITE;
/*!40000 ALTER TABLE `sesi_presensi` DISABLE KEYS */;
INSERT INTO `sesi_presensi` VALUES (1,1,1,'2026-12-06 04:38:44','2026-12-06 06:08:44','844cd8865048fe15fb23f92c740341d2','ditutup'),(2,1,2,'2026-10-23 08:00:00','2026-10-23 09:30:00','c6d24607c9139f6cba722cfbb5ce8a95','ditutup'),(3,1,3,'2026-10-30 08:00:00','2026-10-30 09:30:00','931f787a6e454c069b1629ad3800f84a','ditutup'),(4,1,4,'2026-11-06 08:00:00','2026-11-06 09:30:00','87b5e2cd29b296f37a8b3552b868a33e','ditutup'),(5,1,5,'2026-11-13 08:00:00','2026-11-13 09:30:00','4a151eb9df9b3d82e119e7c383733a54','ditutup'),(6,1,6,'2026-11-20 08:00:00','2026-11-20 09:30:00','f29eeee261e7538f155f2f3401c031c6','ditutup'),(7,1,7,'2026-11-27 08:00:00','2026-11-27 09:30:00','6fbf9d666ee7660af6c1fdba6ad7a6f8','ditutup'),(8,1,8,'2026-12-04 08:00:00','2026-12-04 09:30:00','c11dc574316e474bc170c698ec0a88d4','ditutup'),(9,2,1,'2026-10-16 08:00:00','2026-10-16 09:30:00','5fc14431e1f00f05e1edaf645434ad0b','ditutup'),(10,2,2,'2026-10-23 08:00:00','2026-10-23 09:30:00','c582135b57f58eca67282f659ed4eeed','ditutup'),(11,2,3,'2026-10-30 08:00:00','2026-10-30 09:30:00','5f80f8c536289c1463ef59c6c3eaad1e','ditutup'),(12,2,4,'2026-11-06 08:00:00','2026-11-06 09:30:00','fea882b253aa90488b80e7d6ff783859','ditutup'),(13,2,5,'2026-11-13 08:00:00','2026-11-13 09:30:00','712600f20a151c4b6731b41ff6352b2a','ditutup'),(14,2,6,'2026-11-20 08:00:00','2026-11-20 09:30:00','1efd7e34535c57e96d7c8207da7192b9','ditutup'),(15,2,7,'2026-11-27 08:00:00','2026-11-27 09:30:00','2c348e33f90120b8469a62ed8153651a','ditutup'),(16,2,8,'2026-12-04 08:00:00','2026-12-04 09:30:00','8bf05d8b9c1d1d35ebdae6a06b0f640b','ditutup'),(17,3,1,'2026-10-16 13:00:00','2026-10-16 14:30:00','58184b6a212a9fceefcd148d44899e59','ditutup'),(18,3,2,'2026-10-23 13:00:00','2026-10-23 14:30:00','9a7484bc10fe5d42c7240daa944dddd2','ditutup'),(19,3,3,'2026-10-30 13:00:00','2026-10-30 14:30:00','561e85c3c964fbb0f82c61e67223235a','ditutup'),(20,3,4,'2026-11-06 13:00:00','2026-11-06 14:30:00','e901c621c5e8d86a31b5f77dded8d5f8','ditutup'),(21,3,5,'2026-11-13 13:00:00','2026-11-13 14:30:00','7e2a6b7d9d046c99a4777ff21e316499','ditutup'),(22,3,6,'2026-11-20 13:00:00','2026-11-20 14:30:00','3dc1e56bb64303c4ea029614f90b9ac7','ditutup'),(23,3,7,'2026-11-27 13:00:00','2026-11-27 14:30:00','c22f6a19973942f0821664c61450ef38','ditutup'),(24,3,8,'2026-12-04 13:00:00','2026-12-04 14:30:00','6b027467ddcf14daaa674a547f54972e','ditutup'),(25,4,1,'2026-10-16 13:00:00','2026-10-16 14:30:00','e4c374eb332bc33a7b11463a88728a18','ditutup'),(26,4,2,'2026-10-23 13:00:00','2026-10-23 14:30:00','c6476996d13d17d49baea39d115f855e','ditutup'),(27,4,3,'2026-10-30 13:00:00','2026-10-30 14:30:00','52a085392b2f0c4f4e2ae83f580c8f04','ditutup'),(28,4,4,'2026-11-06 13:00:00','2026-11-06 14:30:00','2b72a660dee6ce9d837fc3c76be00cae','ditutup'),(29,4,5,'2026-11-13 13:00:00','2026-11-13 14:30:00','3a00d79ab33cd8029b7722b2fd7b9c7a','ditutup'),(30,4,6,'2026-11-20 13:00:00','2026-11-20 14:30:00','e898943be668b2eb0e0ef7905f1dc74d','ditutup'),(31,4,7,'2026-11-27 13:00:00','2026-11-27 14:30:00','af911cdf1b3a181ad16fe0e31a164a00','ditutup'),(32,4,8,'2026-12-04 13:00:00','2026-12-04 14:30:00','e57044269ddb5aa9d37b0feb55977be5','ditutup'),(33,1,9,'2026-12-11 17:15:37','2026-12-11 17:20:53','4331e7c84153334c631e0a130215cc26','ditutup'),(34,1,10,'2026-12-11 17:21:42','2026-12-11 17:24:11','6a544c8901e41297fa9f98000bb7185d','ditutup'),(35,2,9,'2026-12-11 17:24:17','2026-12-11 17:24:32','ac5a5334cda0a9afddd84c796e8f8320','ditutup'),(36,2,10,'2026-12-11 17:24:38','2026-12-11 17:25:21','f5bcae8c11dcdc54208fb5e7e65bfa72','ditutup');
/*!40000 ALTER TABLE `sesi_presensi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','dosen','mahasiswa','kaprodi') NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=45 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'admin','$2y$10$D/4Xjt0CcK/cax4tQURtkenatkkt2O7uPp4U9u3B41aMyFsgQhSZm','admin',1,'2026-12-06 03:16:31'),(2,'dosen1','$2y$10$2bvG2qswLWuZBH6VqIM7KOqGO6d37Clv90w/KZFa/gABDU5Z5BZOO','dosen',1,'2026-12-06 03:16:31'),(3,'kaprodi1','$2y$10$863g6dm6rjsZS17MJqogAuq3gDvot0WRwEYqnMHcruT0sUOJSxM36','kaprodi',1,'2026-12-06 03:16:31'),(4,'2024001','$2y$10$MH13/DC4taWWrCy6V8mQMevEpPulvpG8rFurZI4erFGoKalPiDMfK','mahasiswa',1,'2026-12-06 03:16:31'),(5,'2024101','$2y$10$hzdXJaDrDJEGilpJUvuyoOkfqGbSZmskRq1iw4O9ENAiCNS8ki6VS','mahasiswa',1,'2026-12-06 05:12:30'),(6,'2024102','$2y$10$BBHuq.73k2TmZkDoYppMhemRMSqIXe7hgaZ8eW2ZbZZEJJCsSCVZK','mahasiswa',1,'2026-12-06 05:12:30'),(7,'dosen2','$2y$10$GXC35Q8H4zzzSsAb6A0Fhe0RuTlk98alg2oMqDreHSGHAtKq2qa.y','dosen',1,'2026-12-11 02:49:11'),(8,'2024200','$2y$10$ryjoSsMrca5GBOi3UCj/2OueCl51806FzIRhWHBI/b/UItMmZgAMK','mahasiswa',1,'2026-12-11 02:49:11'),(9,'2024201','$2y$10$M53Nj5ZITaPrRck.jS6wwOFpXCzuLb8S1Zgzt3fASFk5frABoCfgq','mahasiswa',1,'2026-12-11 02:49:11'),(10,'2024202','$2y$10$bW.87vcIiGkKk1a/tOn9OeDSLP7y.Wb/9yUJwHBh4HnpPrslPKYkS','mahasiswa',1,'2026-12-11 02:49:11'),(11,'2024203','$2y$10$GcMJvrUwcpt9WJy3eY.TnetRBX5EmQEqOCBWBz2/0.AW/xzTK0Q6K','mahasiswa',1,'2026-12-11 02:49:12'),(12,'2024204','$2y$10$/KR24p4QHAi1QdOYOOSP8uFD7/b2FyQpLIVtepwD6lwr.RPnXjUXa','mahasiswa',1,'2026-12-11 02:49:12'),(13,'2024205','$2y$10$YzUmTRCsWcnCgrazQ5TWvOOnvIhedP.9XCdbtwdB2pwk4x9OPpGB6','mahasiswa',1,'2026-12-11 02:49:12'),(14,'2024206','$2y$10$578XlCcQAvTL1hLnzGtUwO7YBp62SQOJgRAvhFUcixPfIa3aeqoFa','mahasiswa',1,'2026-12-11 02:49:12'),(15,'2024207','$2y$10$nhSvBsNUA.JGwy5pj45tw.MeNYF0ykRFiJrXXCa7oDDmuq70lX7Ie','mahasiswa',1,'2026-12-11 02:49:12'),(16,'2024208','$2y$10$Xs2dGAP9FKe.VUj3kI6YUOQv/MARB73ru8qXM2089yegI3Nuqonqu','mahasiswa',1,'2026-12-11 02:49:12'),(17,'2024209','$2y$10$ui4d5Te0gZOGWzzpfvfEu.SkwsRh65gLPy0lmY99EBDNPpup6VZqy','mahasiswa',1,'2026-12-11 02:49:12'),(18,'2024210','$2y$10$jhMGLmtnL7AXav0O5AlkzeSiq7AxJbmMmsJKbJEc7.DJZ1HQZZALG','mahasiswa',1,'2026-12-11 02:49:12'),(19,'2024211','$2y$10$PrrSlH8932Qt/oEmOWbGouELNWuIhof6SCnd68mYgtp8VXfFjhEuq','mahasiswa',1,'2026-12-11 02:49:12'),(20,'2024212','$2y$10$JAs22wVUJNXHBM38O00kuOGxa1OnhXH/LJDv44h9TZNWcbNxZNebm','mahasiswa',1,'2026-12-11 02:49:13'),(21,'2024213','$2y$10$P26kpnnPbgrEs5jU1q93Vu1T1vY3pPuAsudHPSv8Acph1n6il.k/e','mahasiswa',1,'2026-12-11 02:49:13'),(22,'2024214','$2y$10$i5VlI802jAfEgkGgqirEReqq8qpoFrcgXsE2p5GzD9JZ6hWC9ywvu','mahasiswa',1,'2026-12-11 02:49:13'),(23,'2024215','$2y$10$ogqKoOco5yKwr9t9a8DvX.2ksJ2wZoy7uZLaKSePV/6Kj/O3m9sI.','mahasiswa',1,'2026-12-11 02:49:13'),(24,'2024216','$2y$10$VY1vfNS1580BEhH/XFrGfu25ESFMxDC5stQGNwkUrvh.W1.kGZJqi','mahasiswa',1,'2026-12-11 02:49:13'),(25,'2024217','$2y$10$ZNXeN4s.TkNoHicynN7d3uoCMRmNh38AKRFCdKaX5BVrtWzV0unVW','mahasiswa',1,'2026-12-11 02:49:13'),(26,'2024218','$2y$10$JDBbSFhl1cyZk/SLphjmW.h6HPAZDZlP03YE4o8bMO9h3YRLGD6yG','mahasiswa',1,'2026-12-11 02:49:13'),(27,'2024219','$2y$10$02AuR522Kmgbp4X1ywHKTOxDXrDu/Yct02XW68YzFyKK6mPRha5Ni','mahasiswa',1,'2026-12-11 02:49:13'),(28,'2024220','$2y$10$Cnvc8HAiqsCUObKDhWhNBeRvj6JDejMB9Ulahxmt8tNblOZ22a8Q.','mahasiswa',1,'2026-12-11 02:49:13'),(29,'2024221','$2y$10$pGIvaIP2El9FQ4xIQFqBBuvJlNwx0WdoX3epA8dkIArTBYlQJwmi.','mahasiswa',1,'2026-12-11 02:49:13'),(30,'2024222','$2y$10$eTbJ4WqXn6H1Rp7g6okBNePuC0MKXQKsVBfr8pGKpe6peYygzBuje','mahasiswa',1,'2026-12-11 02:49:13'),(31,'2024223','$2y$10$uSQpwEji3.TvkPieFAQj5OLj83t8W3wEtevKNAgf6TSjqjuapH0iK','mahasiswa',1,'2026-12-11 02:49:13'),(32,'2024224','$2y$10$DcQHgpQhkgKUt6abI3skJ.aahxa2lK9y/wmssGy05qRnDCaCTTKdW','mahasiswa',1,'2026-12-11 02:49:14'),(33,'2024225','$2y$10$aoQpisd5zpPgJ.Jc6b2KPOMwItGpjjKk2olj5h5oYAAQT4zIQAAY2','mahasiswa',1,'2026-12-11 02:49:14'),(34,'2024226','$2y$10$b2/s8ygWtkmw5zV/3X6MseJcbhwujlx2Nxu.ET0u2M6iUbdZHhhY2','mahasiswa',1,'2026-12-11 02:49:14'),(35,'2024227','$2y$10$Y2ybN3gx1iRH/B1c8R3MXuQTjKPpfJDZFt8.3TWVRBrbgDzsLWOwG','mahasiswa',1,'2026-12-11 02:49:14'),(36,'2024228','$2y$10$Itqv36ry4Y81RXgNK539ee9rU9vDTPviZOZotxzTb89E8OGedwA.6','mahasiswa',1,'2026-12-11 02:49:14'),(37,'2024229','$2y$10$mAUWUnYJcCHeBdeXPN9k2OJ12UtSx9y1JGSB1/wX9Z.JVjWY8mw2.','mahasiswa',1,'2026-12-11 02:49:14'),(38,'2024230','$2y$10$kJ.OdK7x0DgOX5MHI0r/weq.yvkqJUde7VUWzMjnVPzJLliM.WdiG','mahasiswa',1,'2026-12-11 02:49:14'),(39,'2024231','$2y$10$iu1Ch2e4QvswAKG3Di2xCe8J9fDFuqI.gfyCpT0WiuV/WtSXRIOjC','mahasiswa',1,'2026-12-11 02:49:14'),(40,'2024232','$2y$10$PUTt2hLfu48KMAreHJ2aYOK/eUyM2u3BamtxfO2eak4YVC/xlNfOW','mahasiswa',1,'2026-12-11 02:49:14'),(41,'2024233','$2y$10$BtJzXdeC1XbugymKHOiIL.T6LerNzz9lOVg0lTlukwcwE1NX2JVny','mahasiswa',1,'2026-12-11 02:49:14'),(42,'2024234','$2y$10$PlZZ42iRUZup1GNlSchKPeCalkQEIF0Ysfziz86gcic0G3q8ev7ae','mahasiswa',1,'2026-12-11 02:49:14'),(43,'2024235','$2y$10$P/KJLKJIArZ/38dAVDVsReC8KPnCIw9.Bj7u1megL/itj7DrfJYcy','mahasiswa',1,'2026-12-11 02:49:14'),(44,'2024236','$2y$10$9oQUhKC8uUIqfLcl88/Mou2pGxwgsmgIDg0sCsGmgLf29Ny4IDNzO','mahasiswa',1,'2026-12-11 02:49:14');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `wajah_mahasiswa`
--

DROP TABLE IF EXISTS `wajah_mahasiswa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `wajah_mahasiswa` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `mahasiswa_id` int(10) unsigned NOT NULL,
  `descriptor` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`descriptor`)),
  `status` enum('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  `consent_at` datetime NOT NULL,
  `tgl_daftar` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `mahasiswa_id` (`mahasiswa_id`),
  CONSTRAINT `wajah_mahasiswa_ibfk_1` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wajah_mahasiswa`
--

LOCK TABLES `wajah_mahasiswa` WRITE;
/*!40000 ALTER TABLE `wajah_mahasiswa` DISABLE KEYS */;
INSERT INTO `wajah_mahasiswa` VALUES (2,1,'[[-0.175932,0.093402,0.013387,-0.014752,-0.025033,-0.11388,0.007447,-0.147358,0.119768,-0.028964,0.31096,-0.016995,-0.174111,-0.14655,0.010749,0.109674,-0.195291,-0.126579,-0.052289,-0.055611,0.000299,-0.05687,0.046417,0.042657,-0.064225,-0.274692,-0.048495,-0.161391,0.11001,-0.068201,0.008543,0.006164,-0.211577,-0.066623,0.00549,0.055376,0.030767,0.008139,0.227601,-0.002161,-0.182701,-0.048379,-0.047112,0.256831,0.18491,-0.006168,0.031035,-0.087753,0.105661,-0.180966,0.016929,0.103964,0.17973,0.00267,-0.015631,-0.133105,-0.02564,0.058441,-0.186583,0.048273,0.053144,-0.075831,-0.044402,-0.05366,0.292123,0.080163,-0.163072,-0.06618,0.174327,-0.085403,-0.035369,0.125249,-0.098059,-0.188293,-0.286444,0.069445,0.456237,0.076018,-0.204627,-0.00872,-0.157118,-0.023461,0.037713,0.114327,-0.090367,0.07221,-0.085172,-0.004107,0.172633,-0.030495,-0.087152,0.158316,-0.06076,0.100106,0.012328,0.044776,-0.01253,-0.040476,-0.077247,-0.055962,0.023467,-0.081436,0.026689,0.082238,-0.137204,0.096893,0.02627,0.010517,-0.02429,0.026855,0.011689,-0.044985,0.101205,-0.264951,0.260106,0.170941,0.025827,0.152937,0.031376,0.036746,-0.032382,-0.024762,-0.079702,-0.050612,0.041055,-0.001465,0.132754,-0.001066],[-0.116013,0.112058,-0.003228,-0.032058,-0.038155,-0.088421,-0.015438,-0.208687,0.152348,-0.06397,0.256765,-0.042838,-0.206224,-0.102681,-0.023363,0.126102,-0.183044,-0.176972,-0.076525,-0.019013,0.013706,-0.081017,0.050322,0.030349,-0.071932,-0.294892,-0.067512,-0.068473,0.074097,-0.039667,-0.019315,0.034749,-0.235604,-0.070769,0.037561,0.045348,0.024882,-0.005703,0.23961,-0.031822,-0.213445,-0.075157,0.031604,0.237424,0.188641,0.040853,-0.00728,-0.105773,0.084509,-0.156428,0.040027,0.122987,0.121193,0.033595,0.002791,-0.168236,-0.006736,0.115463,-0.140854,0.029452,0.056346,-0.117523,-0.050837,-0.077466,0.30664,0.11343,-0.122863,-0.111375,0.154064,-0.086799,-0.048819,0.052438,-0.115973,-0.157081,-0.302794,0.006113,0.420232,0.073758,-0.212041,0.015338,-0.044301,-0.011831,0.104482,0.125427,-0.110992,0.07656,-0.077394,-0.012308,0.197927,-0.013434,-0.084812,0.15451,-0.098704,0.06626,0.032864,0.020766,-0.043217,-0.003159,-0.144349,-0.065946,0.060521,-0.035379,0.036266,0.134068,-0.12299,0.043404,0.008901,0.035451,0.004993,0.014736,-0.002431,-0.091949,0.090432,-0.229339,0.259596,0.146403,0.004159,0.124199,0.051482,0.071086,0.00323,0.03639,-0.112046,-0.027773,0.087277,-0.010728,0.167051,-0.001002],[-0.132093,0.112294,0.004941,-0.02178,-0.032711,-0.082328,-0.014557,-0.211956,0.129239,-0.06305,0.274267,-0.063447,-0.203044,-0.114793,-0.024579,0.129723,-0.166145,-0.164644,-0.077834,-0.03302,0.0293,-0.074997,0.055781,0.021547,-0.075023,-0.321716,-0.069818,-0.065975,0.077546,-0.040577,-0.014256,0.032441,-0.240511,-0.063469,0.019369,0.046092,0.034734,0.008715,0.221289,-0.038861,-0.206401,-0.085948,0.017809,0.245815,0.184793,0.043558,-0.004908,-0.080169,0.060908,-0.160351,0.028646,0.117204,0.112118,0.022807,-0.012156,-0.156039,-0.018048,0.110184,-0.141084,0.020053,0.053119,-0.113937,-0.050092,-0.077206,0.304299,0.110197,-0.129051,-0.101401,0.153772,-0.08718,-0.018744,0.039836,-0.127699,-0.163207,-0.320168,0.013647,0.427716,0.062458,-0.212858,-0.00375,-0.057657,0.013304,0.115113,0.099725,-0.097194,0.069625,-0.093652,-0.009218,0.187306,-0.027207,-0.091354,0.153193,-0.102997,0.064054,0.030608,0.04115,-0.043283,-0.005103,-0.132999,-0.038971,0.037835,-0.043585,0.031136,0.137881,-0.114296,0.060286,0.01316,0.043757,-0.001009,0.021993,-0.013544,-0.107837,0.090854,-0.218784,0.236245,0.170743,-0.003982,0.138662,0.048736,0.077534,-0.009425,0.045962,-0.118934,-0.028116,0.072051,-0.017097,0.138083,0.001589],[-0.132424,0.113915,0.02383,-0.006735,-0.055335,-0.076183,-0.025417,-0.226018,0.129575,-0.084682,0.294904,-0.084952,-0.208227,-0.09772,-0.003087,0.143738,-0.174149,-0.172749,-0.090572,-0.051443,0.004728,-0.070454,0.050547,0.014783,-0.098307,-0.357314,-0.074593,-0.084568,0.092785,-0.03828,-0.030021,0.026573,-0.239846,-0.057384,0.01682,0.034101,0.035232,0.008936,0.210224,-0.035191,-0.194835,-0.083285,0.007737,0.233031,0.194054,0.041273,0.007762,-0.08048,0.031447,-0.170977,0.010073,0.109766,0.130737,0.017884,-0.009973,-0.157308,-0.048497,0.119876,-0.158079,0.034238,0.050315,-0.100949,-0.06122,-0.081491,0.338285,0.11842,-0.145579,-0.075291,0.144482,-0.089768,0.004284,0.02486,-0.125137,-0.182229,-0.307083,0.015038,0.44511,0.058125,-0.233061,-0.015892,-0.070064,0.001512,0.096012,0.085733,-0.09738,0.047121,-0.079101,0.002387,0.183022,-0.043247,-0.051028,0.17681,-0.121879,0.061416,0.015033,0.032409,-0.06069,-0.021847,-0.098213,-0.051306,0.017585,-0.045979,0.041082,0.119637,-0.121687,0.063586,0.003511,0.032919,0.01415,0.022776,-0.000876,-0.129622,0.119068,-0.2351,0.21073,0.189326,-0.028625,0.158276,0.02786,0.079571,-0.017645,0.062872,-0.121594,-0.010219,0.066311,-0.048838,0.115176,-0.00464],[-0.151661,0.127432,0.024061,0.027903,-0.026534,-0.074412,-0.023562,-0.212515,0.120259,-0.052774,0.291488,-0.055918,-0.19082,-0.137517,-0.000701,0.14688,-0.17631,-0.174301,-0.082474,-0.080373,-0.000751,-0.076736,0.029247,0.040535,-0.105741,-0.340569,-0.071476,-0.115603,0.10645,-0.043035,-0.01192,0.033885,-0.218647,-0.046952,0.003652,0.024677,0.059799,0.027641,0.230308,-0.02893,-0.176889,-0.102297,-0.016298,0.256563,0.194455,0.030129,0.023683,-0.052887,0.052984,-0.171444,0.006486,0.126245,0.142741,-0.001727,-0.002727,-0.155994,-0.079177,0.113772,-0.173713,0.042839,0.01615,-0.106922,-0.082197,-0.096515,0.318089,0.133846,-0.14029,-0.079556,0.198953,-0.091352,0.004149,0.037548,-0.116355,-0.181643,-0.320058,0.026684,0.448394,0.068269,-0.234846,-0.012725,-0.078388,-0.010149,0.087628,0.074378,-0.107777,0.044117,-0.073383,0.001827,0.170209,-0.011899,-0.055382,0.155049,-0.124348,0.064751,0.007743,0.02586,-0.042625,-0.017271,-0.096423,-0.041292,0.017403,-0.034783,0.059656,0.107393,-0.102631,0.062919,0.021239,0.042035,-0.010674,0.036372,-0.034989,-0.098754,0.149753,-0.224723,0.218979,0.170789,-0.043875,0.148049,0.034286,0.080385,-0.029906,0.01624,-0.133044,-0.012796,0.07668,-0.078312,0.106723,-0.002944]]','disetujui','2026-12-06 04:37:41','2026-12-06 04:37:41');
/*!40000 ALTER TABLE `wajah_mahasiswa` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-11 17:28:33
