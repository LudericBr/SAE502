mysqldump: [Warning] Using a password on the command line interface can be insecure.
-- MySQL dump 10.13  Distrib 8.0.46, for Linux (x86_64)
--
-- Host: localhost    Database: SecurLog
-- ------------------------------------------------------
-- Server version	8.0.46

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

--
-- Table structure for table `Accounts`
--

DROP TABLE IF EXISTS `Accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `Accounts` (
  `ID` int NOT NULL AUTO_INCREMENT,
  `UserName` varchar(50) NOT NULL,
  `Pwd` varchar(255) NOT NULL,
  `Roles` int DEFAULT NULL,
  `Try` int DEFAULT '0',
  `Blocked` int DEFAULT '0',
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `Accounts`
--

LOCK TABLES `Accounts` WRITE;
/*!40000 ALTER TABLE `Accounts` DISABLE KEYS */;
INSERT INTO `Accounts` VALUES (1,'rt','$2y$10$ThNIDYaElervrqaNaLX/H.rmImyeG6T3Eylf7AJNvNbqLWGkJ.9OO',3,0,0);
/*!40000 ALTER TABLE `Accounts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `Alerte`
--

DROP TABLE IF EXISTS `Alerte`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `Alerte` (
  `ID` int NOT NULL AUTO_INCREMENT,
  `Type_alerte` varchar(100) NOT NULL,
  `Statut_traitement` varchar(50) NOT NULL,
  `Message` text NOT NULL,
  `Date_heure` datetime NOT NULL,
  `Id_Serveur` int NOT NULL,
  PRIMARY KEY (`ID`),
  KEY `fk_alerte_serveur` (`Id_Serveur`),
  CONSTRAINT `fk_alerte_serveur` FOREIGN KEY (`Id_Serveur`) REFERENCES `Server` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `Alerte`
--

LOCK TABLES `Alerte` WRITE;
/*!40000 ALTER TABLE `Alerte` DISABLE KEYS */;
/*!40000 ALTER TABLE `Alerte` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `CriticalLogs`
--

DROP TABLE IF EXISTS `CriticalLogs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `CriticalLogs` (
  `ID` int NOT NULL AUTO_INCREMENT,
  `Id_Serveur` int NOT NULL,
  `Requete` text NOT NULL,
  `IP_Source` varchar(45) NOT NULL,
  `Date_Heure` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID`),
  KEY `Id_Serveur` (`Id_Serveur`),
  CONSTRAINT `CriticalLogs_ibfk_1` FOREIGN KEY (`Id_Serveur`) REFERENCES `Server` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `CriticalLogs`
--

LOCK TABLES `CriticalLogs` WRITE;
/*!40000 ALTER TABLE `CriticalLogs` DISABLE KEYS */;
INSERT INTO `CriticalLogs` VALUES (1,13,'2026-11-11T15:57:25+01:00 serv docker/sftp-main: [CRITICAL] Unauthorized root login attempt via SFTP subsystem blocked','192.168.56.2','2026-11-14 20:24:43'),(2,13,'2026-11-11T15:58:01+01:00 serv docker/sftp-main: [CRITICAL] SSH daemon cryptographic buffer overflow guard triggered','192.168.56.2','2026-11-14 20:24:43'),(3,13,'2026-11-11T15:58:08+01:00 serv docker/sftp-main: [CRITICAL] SSH daemon cryptographic buffer overflow guard triggered','192.168.56.2','2026-11-14 20:24:43'),(4,11,'2026-11-11T15:58:17+01:00 serv docker/mysql-main: [CRITICAL] Too many connections active (Max allowed: 150)','192.168.56.2','2026-11-14 20:24:44'),(5,11,'2026-11-12T18:16:56+01:00 serv docker/mysql-main: [CRITICAL] Too many connections active (Max allowed: 150)','192.168.56.2','2026-11-14 20:24:45'),(6,10,'2026-11-11T15:57:50+01:00 serv docker/apache-prod: [CRITICAL] Segmentation fault in module mod_fcgid.c','192.168.56.2','2026-11-14 20:24:47'),(7,10,'2026-11-12T18:17:07+01:00 serv docker/apache-prod: [CRITICAL] Segmentation fault in module mod_fcgid.c','192.168.56.2','2026-11-14 20:24:47'),(8,2,'2026-11-12T18:17:03+01:00 serv docker/apache-secondary: [CRITICAL] Secondary failover switch triggered due to primary heartbeat loss','192.168.56.2','2026-11-14 20:24:47'),(9,2,'2026-11-12T18:17:03+01:00 serv docker/apache-secondary: [CRITICAL] Secondary failover switch triggered due to primary heartbeat loss','192.168.56.2','2026-11-14 20:49:15'),(10,2,'2026-11-12T18:17:03+01:00 serv docker/apache-secondary: [CRITICAL] Secondary failover switch triggered due to primary heartbeat loss','192.168.56.2','2026-11-14 21:24:36'),(11,2,'2026-11-12T18:17:03+01:00 serv docker/apache-secondary: [CRITICAL] Secondary failover switch triggered due to primary heartbeat loss','192.168.56.2','2026-11-14 21:25:37'),(12,2,'2026-11-12T18:17:03+01:00 serv docker/apache-secondary: [CRITICAL] Secondary failover switch triggered due to primary heartbeat loss','192.168.56.2','2026-11-14 21:26:38'),(13,2,'2026-11-12T18:17:03+01:00 serv docker/apache-secondary: [CRITICAL] Secondary failover switch triggered due to primary heartbeat loss','192.168.56.2','2026-11-14 21:27:39');
/*!40000 ALTER TABLE `CriticalLogs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `DashboardStats`
--

DROP TABLE IF EXISTS `DashboardStats`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `DashboardStats` (
  `ID` int NOT NULL AUTO_INCREMENT,
  `Type_Stat` varchar(50) NOT NULL,
  `Cle` varchar(100) NOT NULL,
  `Valeur` int NOT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `DashboardStats`
--

LOCK TABLES `DashboardStats` WRITE;
/*!40000 ALTER TABLE `DashboardStats` DISABLE KEYS */;
INSERT INTO `DashboardStats` VALUES (1,'ATTAQUE','Attaques_Bloquees_24h',2000),(2,'ATTAQUE','IP_Bannies',30),(3,'STATUT_HTTP','Succes (200)',1450),(4,'STATUT_HTTP','Redirection (30x)',320),(5,'STATUT_HTTP','Erreur Client (40x)',180),(6,'STATUT_HTTP','Erreur Serveur (50x)',50),(7,'NAVIGATEUR','Chrome',50),(8,'NAVIGATEUR','Firefox',45),(9,'NAVIGATEUR','Opera GX',30),(10,'NAVIGATEUR','Safari',25);
/*!40000 ALTER TABLE `DashboardStats` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `FichierLog`
--

DROP TABLE IF EXISTS `FichierLog`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `FichierLog` (
  `ID` int NOT NULL AUTO_INCREMENT,
  `Nom_Fichier` varchar(100) NOT NULL,
  `Chemin` varchar(255) NOT NULL,
  `Id_Serveur` int NOT NULL,
  PRIMARY KEY (`ID`),
  KEY `fk_fichier_serveur` (`Id_Serveur`),
  CONSTRAINT `fk_fichier_serveur` FOREIGN KEY (`Id_Serveur`) REFERENCES `Server` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `FichierLog`
--

LOCK TABLES `FichierLog` WRITE;
/*!40000 ALTER TABLE `FichierLog` DISABLE KEYS */;
INSERT INTO `FichierLog` VALUES (2,'apache-secondary.log','/var/log/remote/docker/apache-secondary.log',2),(10,'apache-prod.log','/var/log/remote/docker/apache-prod.log',10),(11,'mysql-main.log','/var/log/remote/docker/mysql-main.log',11),(13,'sftp-main.log','/var/log/remote/docker/sftp-main.log',13);
/*!40000 ALTER TABLE `FichierLog` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `Server`
--

DROP TABLE IF EXISTS `Server`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `Server` (
  `ID` int NOT NULL AUTO_INCREMENT,
  `Nom` varchar(100) NOT NULL,
  `IP` varchar(45) NOT NULL,
  `Type_OS` varchar(50) NOT NULL,
  `Is_Compromised` tinyint(1) DEFAULT '0',
  `Is_Blocked` tinyint(1) DEFAULT '0',
  `Protocol` varchar(50) DEFAULT NULL,
  `Compteur_Critiques` int DEFAULT '0',
  `Seuil_Blocage` int DEFAULT '5',
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `Server`
--

LOCK TABLES `Server` WRITE;
/*!40000 ALTER TABLE `Server` DISABLE KEYS */;
INSERT INTO `Server` VALUES (2,'Apache-secondary','192.168.56.2','Linux',0,0,'Apache',9,5),(10,'Apache-prod','192.168.56.2','Linux',0,0,'Apache',8,5),(11,'mysql-main','192.168.56.2','Linux',0,0,'MySQL',6,5),(13,'sftp-server','192.168.56.2','Linux',0,0,'SFTP',12,5);
/*!40000 ALTER TABLE `Server` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-15 16:24:16
