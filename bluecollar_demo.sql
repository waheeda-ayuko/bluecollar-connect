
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
DROP TABLE IF EXISTS `areas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `areas` (
  `area_id` int(11) NOT NULL AUTO_INCREMENT,
  `area_name` varchar(80) NOT NULL,
  `town` varchar(60) NOT NULL DEFAULT 'Nairobi',
  `latitude` decimal(9,6) NOT NULL,
  `longitude` decimal(9,6) NOT NULL,
  PRIMARY KEY (`area_id`),
  UNIQUE KEY `uq_area` (`area_name`,`town`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `areas` WRITE;
/*!40000 ALTER TABLE `areas` DISABLE KEYS */;
INSERT INTO `areas` VALUES
(1,'Kilimani','Nairobi',-1.292100,36.784000),
(2,'Kileleshwa','Nairobi',-1.280500,36.783000),
(3,'Lavington','Nairobi',-1.278000,36.768000),
(4,'Westlands','Nairobi',-1.267500,36.811000),
(5,'Hurlingham','Nairobi',-1.296500,36.797500),
(6,'Upper Hill','Nairobi',-1.298500,36.816500),
(7,'Parklands','Nairobi',-1.261000,36.818000),
(8,'South B','Nairobi',-1.310500,36.837000),
(9,'Langata','Nairobi',-1.359000,36.745000),
(10,'Karen','Nairobi',-1.319500,36.707500),
(11,'Kasarani','Nairobi',-1.221500,36.897500),
(12,'Embakasi','Nairobi',-1.322000,36.896000);
/*!40000 ALTER TABLE `areas` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `assignments` (
  `assignment_id` int(11) NOT NULL AUTO_INCREMENT,
  `request_id` int(11) NOT NULL,
  `provider_id` int(11) NOT NULL,
  `match_score` decimal(5,2) NOT NULL,
  `assignment_status` enum('Pending','Accepted','Rejected','Completed') NOT NULL DEFAULT 'Pending',
  `sent_at` datetime NOT NULL DEFAULT current_timestamp(),
  `responded_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`assignment_id`),
  KEY `fk_asg_request` (`request_id`),
  KEY `idx_asg_provider` (`provider_id`,`assignment_status`),
  CONSTRAINT `fk_asg_provider` FOREIGN KEY (`provider_id`) REFERENCES `providers` (`provider_id`),
  CONSTRAINT `fk_asg_request` FOREIGN KEY (`request_id`) REFERENCES `service_requests` (`request_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `assignments` WRITE;
/*!40000 ALTER TABLE `assignments` DISABLE KEYS */;
INSERT INTO `assignments` VALUES
(1,1,1,80.00,'Completed','2026-10-19 17:17:04','2026-10-19 17:17:04','2026-10-20 17:17:04'),
(2,2,1,80.00,'Completed','2026-10-20 17:17:04','2026-10-20 17:17:04','2026-10-21 17:17:04'),
(3,3,1,80.00,'Completed','2026-10-21 17:17:04','2026-10-21 17:17:04','2026-10-22 17:17:04'),
(4,4,1,80.00,'Completed','2026-10-22 17:17:04','2026-10-22 17:17:04','2026-10-23 17:17:04'),
(5,5,1,80.00,'Completed','2026-10-23 17:17:04','2026-10-23 17:17:04','2026-10-24 17:17:04'),
(6,6,2,80.00,'Completed','2026-10-24 17:17:04','2026-10-24 17:17:04','2026-10-25 17:17:04'),
(7,7,2,80.00,'Completed','2026-10-25 17:17:04','2026-10-25 17:17:04','2026-10-26 17:17:04'),
(8,8,2,80.00,'Completed','2026-10-26 17:17:04','2026-10-26 17:17:04','2026-10-27 17:17:04'),
(9,9,2,80.00,'Completed','2026-10-27 17:17:04','2026-10-27 17:17:04','2026-10-28 17:17:04'),
(10,10,2,80.00,'Completed','2026-10-28 17:17:04','2026-10-28 17:17:04','2026-10-29 17:17:04'),
(11,11,3,80.00,'Completed','2026-10-29 17:17:04','2026-10-29 17:17:04','2026-10-30 17:17:04'),
(12,12,3,80.00,'Completed','2026-10-30 17:17:04','2026-10-30 17:17:04','2026-10-31 17:17:04'),
(13,13,3,80.00,'Completed','2026-10-31 17:17:04','2026-10-31 17:17:04','2026-11-01 17:17:04'),
(14,14,3,80.00,'Completed','2026-11-01 17:17:04','2026-11-01 17:17:04','2026-11-02 17:17:04'),
(15,15,3,80.00,'Completed','2026-11-02 17:17:04','2026-11-02 17:17:04','2026-11-03 17:17:04'),
(16,16,3,80.00,'Completed','2026-11-03 17:17:04','2026-11-03 17:17:04','2026-11-04 17:17:04'),
(17,17,3,80.00,'Completed','2026-11-04 17:17:04','2026-11-04 17:17:04','2026-11-05 17:17:04'),
(18,18,3,80.00,'Completed','2026-11-05 17:17:04','2026-11-05 17:17:04','2026-11-06 17:17:04'),
(19,19,3,80.00,'Completed','2026-11-06 17:17:04','2026-11-06 17:17:04','2026-11-07 17:17:04'),
(20,20,3,80.00,'Completed','2026-11-07 17:17:04','2026-11-07 17:17:04','2026-11-08 17:17:04'),
(21,21,5,80.00,'Completed','2026-11-08 17:17:04','2026-11-08 17:17:04','2026-11-09 17:17:04'),
(22,22,5,80.00,'Completed','2026-11-09 17:17:04','2026-11-09 17:17:04','2026-11-10 17:17:04'),
(23,23,5,80.00,'Completed','2026-11-10 17:17:04','2026-11-10 17:17:04','2026-11-11 17:17:04'),
(24,24,6,80.00,'Completed','2026-11-11 17:17:04','2026-11-11 17:17:04','2026-11-12 17:17:04'),
(25,25,6,80.00,'Completed','2026-11-12 17:17:04','2026-11-12 17:17:04','2026-11-13 17:17:04'),
(26,26,6,80.00,'Completed','2026-11-13 17:17:04','2026-11-13 17:17:04','2026-11-14 17:17:04'),
(27,27,7,80.00,'Completed','2026-11-14 17:17:04','2026-11-14 17:17:04','2026-11-15 17:17:04'),
(28,28,7,80.00,'Completed','2026-11-15 17:17:04','2026-11-15 17:17:04','2026-11-16 17:17:04'),
(29,29,7,80.00,'Completed','2026-11-16 17:17:04','2026-11-16 17:17:04','2026-11-17 17:17:04'),
(30,30,7,80.00,'Completed','2026-10-19 17:17:04','2026-10-19 17:17:04','2026-10-20 17:17:04'),
(31,31,9,80.00,'Completed','2026-10-20 17:17:04','2026-10-20 17:17:04','2026-10-21 17:17:04'),
(32,32,9,80.00,'Completed','2026-10-21 17:17:04','2026-10-21 17:17:04','2026-10-22 17:17:04'),
(33,33,9,80.00,'Completed','2026-10-22 17:17:04','2026-10-22 17:17:04','2026-10-23 17:17:04'),
(34,34,9,80.00,'Completed','2026-10-23 17:17:04','2026-10-23 17:17:04','2026-10-24 17:17:04'),
(35,35,9,80.00,'Completed','2026-10-24 17:17:04','2026-10-24 17:17:04','2026-10-25 17:17:04'),
(36,36,10,80.00,'Completed','2026-10-25 17:17:04','2026-10-25 17:17:04','2026-10-26 17:17:04'),
(37,37,10,80.00,'Completed','2026-10-26 17:17:04','2026-10-26 17:17:04','2026-10-27 17:17:04'),
(38,38,10,80.00,'Completed','2026-10-27 17:17:04','2026-10-27 17:17:04','2026-10-28 17:17:04'),
(39,39,11,80.00,'Completed','2026-10-28 17:17:04','2026-10-28 17:17:04','2026-10-29 17:17:04'),
(40,40,11,80.00,'Completed','2026-10-29 17:17:04','2026-10-29 17:17:04','2026-10-30 17:17:04'),
(41,41,11,80.00,'Completed','2026-10-30 17:17:04','2026-10-30 17:17:04','2026-10-31 17:17:04'),
(42,42,11,80.00,'Completed','2026-10-31 17:17:04','2026-10-31 17:17:04','2026-11-01 17:17:04'),
(43,43,12,80.00,'Completed','2026-11-01 17:17:04','2026-11-01 17:17:04','2026-11-02 17:17:04'),
(44,44,12,80.00,'Completed','2026-11-02 17:17:04','2026-11-02 17:17:04','2026-11-03 17:17:04'),
(45,45,12,80.00,'Completed','2026-11-03 17:17:04','2026-11-03 17:17:04','2026-11-04 17:17:04'),
(46,46,13,80.00,'Completed','2026-11-04 17:17:04','2026-11-04 17:17:04','2026-11-05 17:17:04'),
(47,47,13,80.00,'Completed','2026-11-05 17:17:04','2026-11-05 17:17:04','2026-11-06 17:17:04'),
(48,48,13,80.00,'Completed','2026-11-06 17:17:04','2026-11-06 17:17:04','2026-11-07 17:17:04'),
(49,49,13,80.00,'Completed','2026-11-07 17:17:04','2026-11-07 17:17:04','2026-11-08 17:17:04'),
(50,50,14,80.00,'Completed','2026-11-08 17:17:04','2026-11-08 17:17:04','2026-11-09 17:17:04'),
(51,51,14,80.00,'Completed','2026-11-09 17:17:04','2026-11-09 17:17:04','2026-11-10 17:17:04'),
(52,52,14,80.00,'Completed','2026-11-10 17:17:04','2026-11-10 17:17:04','2026-11-11 17:17:04');
/*!40000 ALTER TABLE `assignments` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `clients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `clients` (
  `client_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  PRIMARY KEY (`client_id`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `fk_clients_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `clients` WRITE;
/*!40000 ALTER TABLE `clients` DISABLE KEYS */;
INSERT INTO `clients` VALUES
(1,2),
(2,3),
(3,4),
(4,5);
/*!40000 ALTER TABLE `clients` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `match_weights`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `match_weights` (
  `factor` varchar(20) NOT NULL,
  `weight` decimal(5,2) NOT NULL COMMENT 'factor weights 0-1, max_distance row in km',
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`factor`),
  KEY `fk_mw_user` (`updated_by`),
  CONSTRAINT `fk_mw_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `match_weights` WRITE;
/*!40000 ALTER TABLE `match_weights` DISABLE KEYS */;
INSERT INTO `match_weights` VALUES
('distance',0.30,NULL,'2026-11-29 17:17:04'),
('experience',0.20,NULL,'2026-11-29 17:17:04'),
('max_distance',10.00,NULL,'2026-11-29 17:17:04'),
('qualification',0.20,NULL,'2026-11-29 17:17:04'),
('rating',0.30,NULL,'2026-11-29 17:17:04');
/*!40000 ALTER TABLE `match_weights` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `message` varchar(255) NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`notification_id`),
  KEY `idx_notif_user` (`user_id`,`is_read`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `provider_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `provider_documents` (
  `document_id` int(11) NOT NULL AUTO_INCREMENT,
  `provider_id` int(11) NOT NULL,
  `document_type` enum('CV','Certificate') NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `uploaded_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`document_id`),
  KEY `fk_docs_provider` (`provider_id`),
  CONSTRAINT `fk_docs_provider` FOREIGN KEY (`provider_id`) REFERENCES `providers` (`provider_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `provider_documents` WRITE;
/*!40000 ALTER TABLE `provider_documents` DISABLE KEYS */;
INSERT INTO `provider_documents` VALUES
(1,1,'CV','sample-cv.pdf','2026-11-29 17:17:04'),
(2,1,'Certificate','sample-certificate.pdf','2026-11-29 17:17:04'),
(3,2,'CV','sample-cv.pdf','2026-11-29 17:17:04'),
(4,2,'Certificate','sample-certificate.pdf','2026-11-29 17:17:04'),
(5,3,'CV','sample-cv.pdf','2026-11-29 17:17:04'),
(6,3,'Certificate','sample-certificate.pdf','2026-11-29 17:17:04'),
(7,4,'CV','sample-cv.pdf','2026-11-29 17:17:04'),
(8,4,'Certificate','sample-certificate.pdf','2026-11-29 17:17:04'),
(9,5,'CV','sample-cv.pdf','2026-11-29 17:17:04'),
(10,5,'Certificate','sample-certificate.pdf','2026-11-29 17:17:04'),
(11,6,'CV','sample-cv.pdf','2026-11-29 17:17:04'),
(12,6,'Certificate','sample-certificate.pdf','2026-11-29 17:17:04'),
(13,7,'CV','sample-cv.pdf','2026-11-29 17:17:04'),
(14,7,'Certificate','sample-certificate.pdf','2026-11-29 17:17:04'),
(15,8,'CV','sample-cv.pdf','2026-11-29 17:17:04'),
(16,8,'Certificate','sample-certificate.pdf','2026-11-29 17:17:04'),
(17,9,'CV','sample-cv.pdf','2026-11-29 17:17:04'),
(18,9,'Certificate','sample-certificate.pdf','2026-11-29 17:17:04'),
(19,10,'CV','sample-cv.pdf','2026-11-29 17:17:04'),
(20,10,'Certificate','sample-certificate.pdf','2026-11-29 17:17:04'),
(21,11,'CV','sample-cv.pdf','2026-11-29 17:17:04'),
(22,11,'Certificate','sample-certificate.pdf','2026-11-29 17:17:04'),
(23,12,'CV','sample-cv.pdf','2026-11-29 17:17:04'),
(24,12,'Certificate','sample-certificate.pdf','2026-11-29 17:17:04'),
(25,13,'CV','sample-cv.pdf','2026-11-29 17:17:04'),
(26,13,'Certificate','sample-certificate.pdf','2026-11-29 17:17:04'),
(27,14,'CV','sample-cv.pdf','2026-11-29 17:17:04'),
(28,14,'Certificate','sample-certificate.pdf','2026-11-29 17:17:04');
/*!40000 ALTER TABLE `provider_documents` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `provider_services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `provider_services` (
  `provider_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  PRIMARY KEY (`provider_id`,`service_id`),
  KEY `idx_ps_service` (`service_id`),
  CONSTRAINT `fk_ps_provider` FOREIGN KEY (`provider_id`) REFERENCES `providers` (`provider_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ps_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`service_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `provider_services` WRITE;
/*!40000 ALTER TABLE `provider_services` DISABLE KEYS */;
INSERT INTO `provider_services` VALUES
(1,6),
(2,6),
(3,6),
(4,6),
(5,3),
(5,6),
(6,6),
(7,3),
(8,3),
(9,2),
(9,4),
(10,4),
(11,4),
(12,2),
(13,1),
(14,5);
/*!40000 ALTER TABLE `provider_services` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `providers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `providers` (
  `provider_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('Male','Female') DEFAULT NULL,
  `qualification_level` enum('None','Certificate','Diploma','Degree') NOT NULL DEFAULT 'None',
  `years_experience` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `bio` text DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `availability_status` enum('Available','Unavailable') NOT NULL DEFAULT 'Available',
  `verification_status` enum('Pending','Verified','Rejected') NOT NULL DEFAULT 'Pending',
  `avg_rating` decimal(3,2) NOT NULL DEFAULT 0.00,
  `rating_count` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`provider_id`),
  UNIQUE KEY `user_id` (`user_id`),
  KEY `idx_prov_match` (`verification_status`,`availability_status`),
  CONSTRAINT `fk_providers_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `providers` WRITE;
/*!40000 ALTER TABLE `providers` DISABLE KEYS */;
INSERT INTO `providers` VALUES
(1,6,'1990-03-14','Male','Diploma',6,'6 years of experience as a plumber. Reliable, punctual and careful with clients\' homes.',NULL,'Available','Verified',4.80,5),
(2,7,'1994-07-02','Male','Certificate',4,'4 years of experience as a plumber. Reliable, punctual and careful with clients\' homes.',NULL,'Available','Verified',4.20,5),
(3,8,'1996-11-21','Male','Certificate',3,'3 years of experience as a plumber. Reliable, punctual and careful with clients\' homes.',NULL,'Available','Verified',3.90,10),
(4,9,'1998-01-09','Male','Certificate',2,'2 years of experience as a plumber. Reliable, punctual and careful with clients\' homes.',NULL,'Available','Pending',0.00,0),
(5,10,'1985-05-30','Male','Degree',12,'12 years of experience as a plumber. Reliable, punctual and careful with clients\' homes.',NULL,'Unavailable','Verified',4.67,3),
(6,11,'1988-09-17','Male','Diploma',9,'9 years of experience as a plumber. Reliable, punctual and careful with clients\' homes.',NULL,'Available','Verified',5.00,3),
(7,12,'1991-04-25','Female','Degree',8,'8 years of experience as a electrician. Reliable, punctual and careful with clients\' homes.',NULL,'Available','Verified',4.75,4),
(8,13,'1999-12-03','Male','Certificate',1,'1 years of experience as a electrician. Reliable, punctual and careful with clients\' homes.',NULL,'Available','Verified',0.00,0),
(9,14,'1986-02-11','Female','None',7,'7 years of experience as a house help. Reliable, punctual and careful with clients\' homes.',NULL,'Available','Verified',4.60,5),
(10,15,'1997-06-19','Female','Certificate',3,'3 years of experience as a house help. Reliable, punctual and careful with clients\' homes.',NULL,'Available','Verified',4.33,3),
(11,16,'1972-08-08','Female','None',15,'15 years of experience as a house help. Reliable, punctual and careful with clients\' homes.',NULL,'Available','Verified',4.75,4),
(12,17,'1993-10-27','Female','Certificate',5,'5 years of experience as a cleaner. Reliable, punctual and careful with clients\' homes.',NULL,'Available','Verified',4.33,3),
(13,18,'1983-12-15','Male','Diploma',14,'14 years of experience as a carpenter. Reliable, punctual and careful with clients\' homes.',NULL,'Available','Verified',4.75,4),
(14,19,'1987-03-03','Male','Certificate',10,'10 years of experience as a mason. Reliable, punctual and careful with clients\' homes.',NULL,'Available','Verified',4.00,3);
/*!40000 ALTER TABLE `providers` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `ratings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ratings` (
  `rating_id` int(11) NOT NULL AUTO_INCREMENT,
  `assignment_id` int(11) NOT NULL,
  `score` tinyint(3) unsigned NOT NULL,
  `comment` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`rating_id`),
  UNIQUE KEY `assignment_id` (`assignment_id`),
  CONSTRAINT `fk_rating_asg` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`assignment_id`) ON DELETE CASCADE,
  CONSTRAINT `chk_score` CHECK (`score` between 1 and 5)
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `ratings` WRITE;
/*!40000 ALTER TABLE `ratings` DISABLE KEYS */;
INSERT INTO `ratings` VALUES
(1,1,5,'Excellent work, arrived on time.','2026-10-20 17:17:04'),
(2,2,5,'Excellent work, arrived on time.','2026-10-21 17:17:04'),
(3,3,5,'Excellent work, arrived on time.','2026-10-22 17:17:04'),
(4,4,5,'Excellent work, arrived on time.','2026-10-23 17:17:04'),
(5,5,4,'Good job, would hire again.','2026-10-24 17:17:04'),
(6,6,4,'Good job, would hire again.','2026-10-25 17:17:04'),
(7,7,4,'Good job, would hire again.','2026-10-26 17:17:04'),
(8,8,5,'Excellent work, arrived on time.','2026-10-27 17:17:04'),
(9,9,4,'Good job, would hire again.','2026-10-28 17:17:04'),
(10,10,4,'Good job, would hire again.','2026-10-29 17:17:04'),
(11,11,4,'Good job, would hire again.','2026-10-30 17:17:04'),
(12,12,4,'Good job, would hire again.','2026-10-31 17:17:04'),
(13,13,4,'Good job, would hire again.','2026-11-01 17:17:04'),
(14,14,4,'Good job, would hire again.','2026-11-02 17:17:04'),
(15,15,4,'Good job, would hire again.','2026-11-03 17:17:04'),
(16,16,4,'Good job, would hire again.','2026-11-04 17:17:04'),
(17,17,4,'Good job, would hire again.','2026-11-05 17:17:04'),
(18,18,4,'Good job, would hire again.','2026-11-06 17:17:04'),
(19,19,3,'Work done but arrived late.','2026-11-07 17:17:04'),
(20,20,4,'Good job, would hire again.','2026-11-08 17:17:04'),
(21,21,5,'Excellent work, arrived on time.','2026-11-09 17:17:04'),
(22,22,5,'Excellent work, arrived on time.','2026-11-10 17:17:04'),
(23,23,4,'Good job, would hire again.','2026-11-11 17:17:04'),
(24,24,5,'Excellent work, arrived on time.','2026-11-12 17:17:04'),
(25,25,5,'Excellent work, arrived on time.','2026-11-13 17:17:04'),
(26,26,5,'Excellent work, arrived on time.','2026-11-14 17:17:04'),
(27,27,5,'Excellent work, arrived on time.','2026-11-15 17:17:04'),
(28,28,5,'Excellent work, arrived on time.','2026-11-16 17:17:04'),
(29,29,4,'Good job, would hire again.','2026-11-17 17:17:04'),
(30,30,5,'Excellent work, arrived on time.','2026-10-20 17:17:04'),
(31,31,5,'Excellent work, arrived on time.','2026-10-21 17:17:04'),
(32,32,4,'Good job, would hire again.','2026-10-22 17:17:04'),
(33,33,5,'Excellent work, arrived on time.','2026-10-23 17:17:04'),
(34,34,5,'Excellent work, arrived on time.','2026-10-24 17:17:04'),
(35,35,4,'Good job, would hire again.','2026-10-25 17:17:04'),
(36,36,4,'Good job, would hire again.','2026-10-26 17:17:04'),
(37,37,4,'Good job, would hire again.','2026-10-27 17:17:04'),
(38,38,5,'Excellent work, arrived on time.','2026-10-28 17:17:04'),
(39,39,5,'Excellent work, arrived on time.','2026-10-29 17:17:04'),
(40,40,5,'Excellent work, arrived on time.','2026-10-30 17:17:04'),
(41,41,5,'Excellent work, arrived on time.','2026-10-31 17:17:04'),
(42,42,4,'Good job, would hire again.','2026-11-01 17:17:04'),
(43,43,4,'Good job, would hire again.','2026-11-02 17:17:04'),
(44,44,5,'Excellent work, arrived on time.','2026-11-03 17:17:04'),
(45,45,4,'Good job, would hire again.','2026-11-04 17:17:04'),
(46,46,5,'Excellent work, arrived on time.','2026-11-05 17:17:04'),
(47,47,4,'Good job, would hire again.','2026-11-06 17:17:04'),
(48,48,5,'Excellent work, arrived on time.','2026-11-07 17:17:04'),
(49,49,5,'Excellent work, arrived on time.','2026-11-08 17:17:04'),
(50,50,4,'Good job, would hire again.','2026-11-09 17:17:04'),
(51,51,4,'Good job, would hire again.','2026-11-10 17:17:04'),
(52,52,4,'Good job, would hire again.','2026-11-11 17:17:04');
/*!40000 ALTER TABLE `ratings` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `service_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `service_requests` (
  `request_id` int(11) NOT NULL AUTO_INCREMENT,
  `client_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `area_id` int(11) NOT NULL,
  `description` text NOT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `preferred_date` date NOT NULL,
  `preferred_time` enum('Morning','Afternoon','Evening') NOT NULL,
  `min_qualification` enum('None','Certificate','Diploma','Degree') DEFAULT NULL,
  `min_experience` tinyint(3) unsigned DEFAULT NULL,
  `preferred_gender` enum('Male','Female') DEFAULT NULL,
  `min_age` tinyint(3) unsigned DEFAULT NULL,
  `max_age` tinyint(3) unsigned DEFAULT NULL,
  `min_rating` decimal(2,1) DEFAULT NULL,
  `request_status` enum('Open','Assigned','Completed','Cancelled') NOT NULL DEFAULT 'Open',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`request_id`),
  KEY `fk_req_client` (`client_id`),
  KEY `fk_req_service` (`service_id`),
  KEY `fk_req_area` (`area_id`),
  CONSTRAINT `fk_req_area` FOREIGN KEY (`area_id`) REFERENCES `areas` (`area_id`),
  CONSTRAINT `fk_req_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`client_id`),
  CONSTRAINT `fk_req_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`service_id`)
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `service_requests` WRITE;
/*!40000 ALTER TABLE `service_requests` DISABLE KEYS */;
INSERT INTO `service_requests` VALUES
(1,3,6,2,'Past plumber job',NULL,'2026-10-20','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-19 17:17:04'),
(2,4,6,2,'Past plumber job',NULL,'2026-10-21','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-20 17:17:04'),
(3,3,6,2,'Past plumber job',NULL,'2026-10-22','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-21 17:17:04'),
(4,4,6,2,'Past plumber job',NULL,'2026-10-23','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-22 17:17:04'),
(5,3,6,2,'Past plumber job',NULL,'2026-10-24','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-23 17:17:04'),
(6,3,6,3,'Past plumber job',NULL,'2026-10-25','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-24 17:17:04'),
(7,4,6,3,'Past plumber job',NULL,'2026-10-26','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-25 17:17:04'),
(8,3,6,3,'Past plumber job',NULL,'2026-10-27','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-26 17:17:04'),
(9,4,6,3,'Past plumber job',NULL,'2026-10-28','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-27 17:17:04'),
(10,3,6,3,'Past plumber job',NULL,'2026-10-29','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-28 17:17:04'),
(11,3,6,4,'Past plumber job',NULL,'2026-10-30','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-29 17:17:04'),
(12,4,6,4,'Past plumber job',NULL,'2026-10-31','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-30 17:17:04'),
(13,3,6,4,'Past plumber job',NULL,'2026-11-01','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-31 17:17:04'),
(14,4,6,4,'Past plumber job',NULL,'2026-11-02','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-01 17:17:04'),
(15,3,6,4,'Past plumber job',NULL,'2026-11-03','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-02 17:17:04'),
(16,4,6,4,'Past plumber job',NULL,'2026-11-04','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-03 17:17:04'),
(17,3,6,4,'Past plumber job',NULL,'2026-11-05','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-04 17:17:04'),
(18,4,6,4,'Past plumber job',NULL,'2026-11-06','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-05 17:17:04'),
(19,3,6,4,'Past plumber job',NULL,'2026-11-07','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-06 17:17:04'),
(20,4,6,4,'Past plumber job',NULL,'2026-11-08','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-07 17:17:04'),
(21,3,6,1,'Past plumber job',NULL,'2026-11-09','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-08 17:17:04'),
(22,4,6,1,'Past plumber job',NULL,'2026-11-10','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-09 17:17:04'),
(23,3,6,1,'Past plumber job',NULL,'2026-11-11','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-10 17:17:04'),
(24,3,6,11,'Past plumber job',NULL,'2026-11-12','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-11 17:17:04'),
(25,4,6,11,'Past plumber job',NULL,'2026-11-13','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-12 17:17:04'),
(26,3,6,11,'Past plumber job',NULL,'2026-11-14','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-13 17:17:04'),
(27,3,3,6,'Past electrician job',NULL,'2026-11-15','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-14 17:17:04'),
(28,4,3,6,'Past electrician job',NULL,'2026-11-16','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-15 17:17:04'),
(29,3,3,6,'Past electrician job',NULL,'2026-11-17','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-16 17:17:04'),
(30,4,3,6,'Past electrician job',NULL,'2026-10-20','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-19 17:17:04'),
(31,3,4,1,'Past house help job',NULL,'2026-10-21','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-20 17:17:04'),
(32,4,4,1,'Past house help job',NULL,'2026-10-22','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-21 17:17:04'),
(33,3,4,1,'Past house help job',NULL,'2026-10-23','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-22 17:17:04'),
(34,4,4,1,'Past house help job',NULL,'2026-10-24','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-23 17:17:04'),
(35,3,4,1,'Past house help job',NULL,'2026-10-25','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-24 17:17:04'),
(36,3,4,5,'Past house help job',NULL,'2026-10-26','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-25 17:17:04'),
(37,4,4,5,'Past house help job',NULL,'2026-10-27','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-26 17:17:04'),
(38,3,4,5,'Past house help job',NULL,'2026-10-28','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-27 17:17:04'),
(39,3,4,3,'Past house help job',NULL,'2026-10-29','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-28 17:17:04'),
(40,4,4,3,'Past house help job',NULL,'2026-10-30','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-29 17:17:04'),
(41,3,4,3,'Past house help job',NULL,'2026-10-31','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-30 17:17:04'),
(42,4,4,3,'Past house help job',NULL,'2026-11-01','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-10-31 17:17:04'),
(43,3,2,7,'Past cleaner job',NULL,'2026-11-02','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-01 17:17:04'),
(44,4,2,7,'Past cleaner job',NULL,'2026-11-03','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-02 17:17:04'),
(45,3,2,7,'Past cleaner job',NULL,'2026-11-04','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-03 17:17:04'),
(46,3,1,9,'Past carpenter job',NULL,'2026-11-05','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-04 17:17:04'),
(47,4,1,9,'Past carpenter job',NULL,'2026-11-06','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-05 17:17:04'),
(48,3,1,9,'Past carpenter job',NULL,'2026-11-07','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-06 17:17:04'),
(49,4,1,9,'Past carpenter job',NULL,'2026-11-08','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-07 17:17:04'),
(50,3,5,12,'Past mason job',NULL,'2026-11-09','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-08 17:17:04'),
(51,4,5,12,'Past mason job',NULL,'2026-11-10','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-09 17:17:04'),
(52,3,5,12,'Past mason job',NULL,'2026-11-11','Morning',NULL,NULL,NULL,NULL,NULL,NULL,'Completed','2026-11-10 17:17:04');
/*!40000 ALTER TABLE `service_requests` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `services` (
  `service_id` int(11) NOT NULL AUTO_INCREMENT,
  `service_name` varchar(60) NOT NULL,
  `description` text DEFAULT NULL,
  `indicative_cost` decimal(10,2) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`service_id`),
  UNIQUE KEY `service_name` (`service_name`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `services` WRITE;
/*!40000 ALTER TABLE `services` DISABLE KEYS */;
INSERT INTO `services` VALUES
(1,'Carpenter','Furniture, doors, fittings and repairs',2500.00,1),
(2,'Cleaner','Home and office cleaning',1500.00,1),
(3,'Electrician','Wiring, sockets, lighting and appliance installation',2500.00,1),
(4,'House Help','Day or live-in domestic work',1000.00,1),
(5,'Mason','Building, plastering and tiling',3000.00,1),
(6,'Plumber','Pipes, taps, tanks and water heaters',2000.00,1);
/*!40000 ALTER TABLE `services` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `subscription_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `subscription_plans` (
  `plan_id` int(11) NOT NULL AUTO_INCREMENT,
  `plan_name` varchar(40) NOT NULL,
  `monthly_fee` decimal(8,2) NOT NULL DEFAULT 0.00,
  `request_limit` int(11) DEFAULT NULL COMMENT 'NULL = unlimited',
  PRIMARY KEY (`plan_id`),
  UNIQUE KEY `plan_name` (`plan_name`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `subscription_plans` WRITE;
/*!40000 ALTER TABLE `subscription_plans` DISABLE KEYS */;
INSERT INTO `subscription_plans` VALUES
(1,'Basic',0.00,3),
(2,'Premium',500.00,NULL);
/*!40000 ALTER TABLE `subscription_plans` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `subscriptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `subscriptions` (
  `subscription_id` int(11) NOT NULL AUTO_INCREMENT,
  `client_id` int(11) NOT NULL,
  `plan_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `payment_reference` varchar(20) DEFAULT NULL,
  `subscription_status` enum('Pending','Active','Expired') NOT NULL DEFAULT 'Pending',
  PRIMARY KEY (`subscription_id`),
  KEY `fk_sub_client` (`client_id`),
  KEY `fk_sub_plan` (`plan_id`),
  CONSTRAINT `fk_sub_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`client_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sub_plan` FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`plan_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `subscriptions` WRITE;
/*!40000 ALTER TABLE `subscriptions` DISABLE KEYS */;
INSERT INTO `subscriptions` VALUES
(1,1,1,'2026-11-29','2026-12-29',NULL,'Active'),
(2,2,2,'2026-11-29','2026-12-29','QHT4K8M2PL','Pending'),
(3,3,2,'2026-11-19','2026-12-19','QGB7Z2N9XA','Active'),
(4,4,2,'2026-11-24','2026-12-24','QJC3P6R1WE','Active');
/*!40000 ALTER TABLE `subscriptions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('client','provider','admin') NOT NULL,
  `area_id` int(11) DEFAULT NULL,
  `account_status` enum('active','deactivated') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`),
  KEY `fk_users_area` (`area_id`),
  CONSTRAINT `fk_users_area` FOREIGN KEY (`area_id`) REFERENCES `areas` (`area_id`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,'System Administrator','admin@bluecollar.test','0700000001','$2y$10$1LZSPgU1T7W27HlJA7.fxODtln13GoT/V4bT4LWLl3n2xmcBgc8..','admin',6,'active','2026-11-29 17:17:04'),
(2,'Jane Wambui','jane@example.com','0712345678','$2y$10$Wf8PAUA9XQg3MRgg0zmAB.vMuTXHKSixHlVcKwnuK3Pzd6Ex9iZEq','client',1,'active','2026-11-29 17:17:04'),
(3,'Ahmed Hassan','ahmed@example.com','0723456789','$2y$10$Wf8PAUA9XQg3MRgg0zmAB.vMuTXHKSixHlVcKwnuK3Pzd6Ex9iZEq','client',4,'active','2026-11-29 17:17:04'),
(4,'Ruth Njeri','ruth@example.com','0734567890','$2y$10$Wf8PAUA9XQg3MRgg0zmAB.vMuTXHKSixHlVcKwnuK3Pzd6Ex9iZEq','client',3,'active','2026-11-29 17:17:04'),
(5,'Paul Ochieng','paul@example.com','0745678901','$2y$10$Wf8PAUA9XQg3MRgg0zmAB.vMuTXHKSixHlVcKwnuK3Pzd6Ex9iZEq','client',5,'active','2026-11-29 17:17:04'),
(6,'Peter Otieno','peter@example.com','0764227872','$2y$10$Wf8PAUA9XQg3MRgg0zmAB.vMuTXHKSixHlVcKwnuK3Pzd6Ex9iZEq','provider',2,'active','2026-11-29 17:17:04'),
(7,'James Mwangi','james@example.com','0782752388','$2y$10$Wf8PAUA9XQg3MRgg0zmAB.vMuTXHKSixHlVcKwnuK3Pzd6Ex9iZEq','provider',3,'active','2026-11-29 17:17:04'),
(8,'Brian Kiptoo','brian@example.com','0727731617','$2y$10$Wf8PAUA9XQg3MRgg0zmAB.vMuTXHKSixHlVcKwnuK3Pzd6Ex9iZEq','provider',4,'active','2026-11-29 17:17:04'),
(9,'Kevin Ouma','kevin@example.com','0777714375','$2y$10$Wf8PAUA9XQg3MRgg0zmAB.vMuTXHKSixHlVcKwnuK3Pzd6Ex9iZEq','provider',5,'active','2026-11-29 17:17:04'),
(10,'Daniel Mutua','daniel@example.com','0728216875','$2y$10$Wf8PAUA9XQg3MRgg0zmAB.vMuTXHKSixHlVcKwnuK3Pzd6Ex9iZEq','provider',1,'active','2026-11-29 17:17:04'),
(11,'Samuel Njoroge','samuel@example.com','0748516680','$2y$10$Wf8PAUA9XQg3MRgg0zmAB.vMuTXHKSixHlVcKwnuK3Pzd6Ex9iZEq','provider',11,'active','2026-11-29 17:17:04'),
(12,'Grace Wanjiru','grace@example.com','0740290447','$2y$10$Wf8PAUA9XQg3MRgg0zmAB.vMuTXHKSixHlVcKwnuK3Pzd6Ex9iZEq','provider',6,'active','2026-11-29 17:17:04'),
(13,'Hassan Ali','hassan@example.com','0744524039','$2y$10$Wf8PAUA9XQg3MRgg0zmAB.vMuTXHKSixHlVcKwnuK3Pzd6Ex9iZEq','provider',8,'active','2026-11-29 17:17:04'),
(14,'Mary Akinyi','mary@example.com','0752818321','$2y$10$Wf8PAUA9XQg3MRgg0zmAB.vMuTXHKSixHlVcKwnuK3Pzd6Ex9iZEq','provider',1,'active','2026-11-29 17:17:04'),
(15,'Faith Chebet','faith@example.com','0754634933','$2y$10$Wf8PAUA9XQg3MRgg0zmAB.vMuTXHKSixHlVcKwnuK3Pzd6Ex9iZEq','provider',5,'active','2026-11-29 17:17:04'),
(16,'Esther Nduta','esther@example.com','0725932724','$2y$10$Wf8PAUA9XQg3MRgg0zmAB.vMuTXHKSixHlVcKwnuK3Pzd6Ex9iZEq','provider',3,'active','2026-11-29 17:17:04'),
(17,'Lucy Atieno','lucy@example.com','0798358902','$2y$10$Wf8PAUA9XQg3MRgg0zmAB.vMuTXHKSixHlVcKwnuK3Pzd6Ex9iZEq','provider',7,'active','2026-11-29 17:17:04'),
(18,'Joseph Kamau','joseph@example.com','0776719260','$2y$10$Wf8PAUA9XQg3MRgg0zmAB.vMuTXHKSixHlVcKwnuK3Pzd6Ex9iZEq','provider',9,'active','2026-11-29 17:17:04'),
(19,'John Mutiso','john@example.com','0741114276','$2y$10$Wf8PAUA9XQg3MRgg0zmAB.vMuTXHKSixHlVcKwnuK3Pzd6Ex9iZEq','provider',12,'active','2026-11-29 17:17:04');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

