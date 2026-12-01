-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: proyect_next_level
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
-- Current Database: `proyect_next_level`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `proyect_next_level` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `proyect_next_level`;

--
-- Table structure for table `actividades`
--

DROP TABLE IF EXISTS `actividades`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `actividades` (
  `id_actividad` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `actividad` varchar(255) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `porcentaje` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_actividad`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `actividades`
--

LOCK TABLES `actividades` WRITE;
/*!40000 ALTER TABLE `actividades` DISABLE KEYS */;
INSERT INTO `actividades` VALUES (1,'REVICION DE CUADERNOS','.',10,'2026-06-01 20:40:58','2026-06-01 20:40:58'),(2,'Semana 1','.',20,'2026-06-01 21:13:16','2026-06-01 21:13:16'),(3,'Semana 1','.',10,'2026-06-02 06:35:02','2026-06-02 06:35:02'),(4,'Promedio','.',100,'2026-06-02 08:28:32','2026-06-02 08:28:32'),(5,'Semana 2','.',1,'2026-06-02 16:48:34','2026-06-02 16:48:34');
/*!40000 ALTER TABLE `actividades` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `alumnos`
--

DROP TABLE IF EXISTS `alumnos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `alumnos` (
  `id_alumno` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_apoderado` bigint(20) unsigned DEFAULT NULL,
  `id_salon` bigint(20) unsigned NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `apellido` varchar(255) NOT NULL,
  `dni` varchar(255) NOT NULL,
  `fecha_nacimiento` date NOT NULL,
  `usuario` varchar(255) NOT NULL,
  `contrasena` varchar(255) NOT NULL,
  `qr` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_alumno`),
  UNIQUE KEY `alumnos_dni_unique` (`dni`),
  UNIQUE KEY `alumnos_usuario_unique` (`usuario`),
  KEY `alumnos_id_apoderado_foreign` (`id_apoderado`),
  KEY `alumnos_id_salon_foreign` (`id_salon`),
  CONSTRAINT `alumnos_id_apoderado_foreign` FOREIGN KEY (`id_apoderado`) REFERENCES `apoderados` (`id_apoderado`) ON DELETE SET NULL,
  CONSTRAINT `alumnos_id_salon_foreign` FOREIGN KEY (`id_salon`) REFERENCES `salones` (`id_salon`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `alumnos`
--

LOCK TABLES `alumnos` WRITE;
/*!40000 ALTER TABLE `alumnos` DISABLE KEYS */;
INSERT INTO `alumnos` VALUES (1,NULL,1,'Juan','Garcia','00000000','2026-06-01','00000000@nextlevel.Academy.pe','$2y$12$FXweqlPH42mhfya06ZQWKejyOYbG5BASD4A1sOS6fvkpZQG4hQA.m','qr/alumnos/ALU-1.svg','2026-06-02 01:49:11','2026-06-02 01:49:13'),(2,NULL,1,'Miguelito','Tuesta Vargas','10000001','2026-06-03','10000001@nextlevel.Academy.pe','$2y$12$JTr.BiL6u15Znn6oUinlKuTsBpqdGSJSNykvmoHgMXNyWEYps1eFC','qr/alumnos/ALU-2.svg','2026-06-02 20:28:15','2026-06-02 20:28:18'),(3,NULL,3,'Miguelito','Tuesta Vargas','1000004','2026-06-02','1000004@nextlevel.Academy.pe','$2y$12$Y5kwhtDVymNmbHRUabrABeri9IHACeETzdwacVr71bBKYM15kAWI.','qr/alumnos/ALU-3.svg','2026-06-02 20:35:41','2026-06-02 20:35:41'),(4,NULL,3,'Manuel','Tuesta Vargas','00000011','2026-06-02','00000011@nextlevel.Academy.pe','$2y$12$V8ljXDM6J9xY39P6uUxxm.OpcEwXTc4W30rosaPYCf5W.R0GLThlS','qr/alumnos/ALU-4.svg','2026-06-03 06:29:23','2026-06-03 06:29:25'),(5,NULL,1,'Manuel','Olaya','00000111','2026-06-02','00000111@nextlevel.Academy.pe','$2y$12$2HoURmV5TsXGtWM9i3ak/OGXSRzhIFQCBFUUvU7VUk5yZOzcP/wOy','qr/alumnos/ALU-5.svg','2026-06-03 06:30:20','2026-06-03 06:30:20'),(6,NULL,1,'gian','segarra','11000001','2026-06-02','11000001@nextlevel.Academy.pe','$2y$12$sJYSJ9nvhtH26qDWFsD5M.MBHzyFhInM1QyvqtysF0.yU9XxD2or2','qr/alumnos/ALU-6.svg','2026-06-03 06:35:05','2026-06-03 06:35:05'),(7,NULL,2,'gean','quintanilla','10000002','2026-06-02','10000002@nextlevel.Academy.pe','$2y$12$176ijZTaT5pMzlefRWodLeNXbGf16yuV.arxtlhVYYKYrvRYuCQpq','qr/alumnos/ALU-7.svg','2026-06-03 06:38:33','2026-06-03 06:38:34'),(8,NULL,3,'Matias','bibrio','10000021','2026-06-02','10000021@nextlevel.Academy.pe','$2y$12$qKOOWw/q7z7Iu.23OUYDbOjPaCGasGCwIgQWwJufFgl1IY0fiuAO.','qr/alumnos/ALU-8.svg','2026-06-03 06:40:02','2026-06-03 06:40:02'),(9,1,9,'Ana','Maldonado Perez','60885352','2006-10-20','60885352@nextlevel.Academy.pe','$2y$12$zRd0V1XlcA3OK01LMYaohut5rYToBXOL6TUG9Dn9mOIO/Z3hbZuVG','qr/alumnos/ALU-9.svg','2026-06-03 07:34:47','2026-06-03 07:34:47');
/*!40000 ALTER TABLE `alumnos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `anuncios`
--

DROP TABLE IF EXISTS `anuncios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `anuncios` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `titulo` varchar(255) NOT NULL,
  `descripcion` text NOT NULL,
  `contenido` longtext DEFAULT NULL,
  `imagen` varchar(255) DEFAULT NULL,
  `fecha_publicacion` datetime NOT NULL,
  `estado` enum('activo','inactivo','programado') NOT NULL DEFAULT 'activo',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `id_usuario` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `anuncios_id_usuario_foreign` (`id_usuario`),
  CONSTRAINT `anuncios_id_usuario_foreign` FOREIGN KEY (`id_usuario`) REFERENCES `users` (`id_usuario`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `anuncios`
--

LOCK TABLES `anuncios` WRITE;
/*!40000 ALTER TABLE `anuncios` DISABLE KEYS */;
INSERT INTO `anuncios` VALUES (1,'Examenes','.',NULL,'anuncios/2npJVZq3R2q6oBbVjvTRruHyHOn0f4SNJ0zIxL0Q.png','2026-06-01 00:00:00','activo','2026-06-01 21:10:45','2026-06-01 21:10:45',1);
/*!40000 ALTER TABLE `anuncios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `apoderados`
--

DROP TABLE IF EXISTS `apoderados`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `apoderados` (
  `id_apoderado` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(255) NOT NULL,
  `apellido` varchar(255) NOT NULL,
  `dni` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_apoderado`),
  UNIQUE KEY `apoderados_dni_unique` (`dni`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `apoderados`
--

LOCK TABLES `apoderados` WRITE;
/*!40000 ALTER TABLE `apoderados` DISABLE KEYS */;
INSERT INTO `apoderados` VALUES (1,'Norca','Perez','42615610','2026-06-03 07:34:46','2026-06-03 07:34:46');
/*!40000 ALTER TABLE `apoderados` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `asistencias`
--

DROP TABLE IF EXISTS `asistencias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `asistencias` (
  `id_asistencia` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_alumno` bigint(20) unsigned NOT NULL,
  `id_curso_salon` bigint(20) unsigned DEFAULT NULL,
  `fecha` date NOT NULL,
  `estado` enum('presente','tarde','falta','justificado') NOT NULL DEFAULT 'presente',
  `observacion` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_asistencia`),
  UNIQUE KEY `asistencias_alumno_curso_fecha_unique` (`id_alumno`,`id_curso_salon`,`fecha`),
  KEY `asistencias_id_curso_salon_foreign` (`id_curso_salon`),
  KEY `asistencias_fecha_estado_index` (`fecha`,`estado`),
  CONSTRAINT `asistencias_id_alumno_foreign` FOREIGN KEY (`id_alumno`) REFERENCES `alumnos` (`id_alumno`) ON DELETE CASCADE,
  CONSTRAINT `asistencias_id_curso_salon_foreign` FOREIGN KEY (`id_curso_salon`) REFERENCES `curso_salon` (`id_curso_salon`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `asistencias`
--

LOCK TABLES `asistencias` WRITE;
/*!40000 ALTER TABLE `asistencias` DISABLE KEYS */;
/*!40000 ALTER TABLE `asistencias` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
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
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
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
-- Table structure for table `curso_actividades`
--

DROP TABLE IF EXISTS `curso_actividades`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `curso_actividades` (
  `id_curso_actividad` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_curso` bigint(20) unsigned NOT NULL,
  `id_actividad` bigint(20) unsigned NOT NULL,
  `fecha_entrega` date NOT NULL,
  `hora_entrega` time DEFAULT NULL,
  `porcentaje` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_curso_actividad`),
  UNIQUE KEY `curso_actividades_curso_actividad_unique` (`id_curso`,`id_actividad`),
  KEY `curso_actividades_id_actividad_foreign` (`id_actividad`),
  CONSTRAINT `curso_actividades_id_actividad_foreign` FOREIGN KEY (`id_actividad`) REFERENCES `actividades` (`id_actividad`),
  CONSTRAINT `curso_actividades_id_curso_foreign` FOREIGN KEY (`id_curso`) REFERENCES `cursos` (`id_curso`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `curso_actividades`
--

LOCK TABLES `curso_actividades` WRITE;
/*!40000 ALTER TABLE `curso_actividades` DISABLE KEYS */;
INSERT INTO `curso_actividades` VALUES (1,1,1,'2026-06-01','12:02:00',80,'2026-06-01 20:40:58','2026-06-01 21:02:05'),(2,1,2,'2026-06-01',NULL,20,'2026-06-01 21:13:16','2026-06-01 21:13:16'),(3,3,3,'2026-06-01',NULL,49,'2026-06-02 06:35:02','2026-06-02 06:35:02'),(4,3,4,'2026-06-01',NULL,49,'2026-06-02 08:28:32','2026-06-02 08:28:32'),(5,3,5,'2026-06-02',NULL,1,'2026-06-02 16:48:34','2026-06-02 16:48:34'),(6,2,1,'2026-06-04','07:59:00',10,'2026-06-03 11:54:48','2026-06-03 11:54:48');
/*!40000 ALTER TABLE `curso_actividades` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `curso_salon`
--

DROP TABLE IF EXISTS `curso_salon`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `curso_salon` (
  `id_curso_salon` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_curso` bigint(20) unsigned NOT NULL,
  `id_salon` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_curso_salon`),
  UNIQUE KEY `curso_salon_id_curso_id_salon_unique` (`id_curso`,`id_salon`),
  KEY `curso_salon_id_salon_foreign` (`id_salon`),
  CONSTRAINT `curso_salon_id_curso_foreign` FOREIGN KEY (`id_curso`) REFERENCES `cursos` (`id_curso`) ON DELETE CASCADE,
  CONSTRAINT `curso_salon_id_salon_foreign` FOREIGN KEY (`id_salon`) REFERENCES `salones` (`id_salon`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `curso_salon`
--

LOCK TABLES `curso_salon` WRITE;
/*!40000 ALTER TABLE `curso_salon` DISABLE KEYS */;
INSERT INTO `curso_salon` VALUES (1,1,1,'2026-06-01 21:01:53','2026-06-01 21:01:53'),(2,2,2,'2026-06-01 21:18:08','2026-06-01 21:18:08'),(3,3,2,'2026-06-01 22:49:05','2026-06-01 22:49:05'),(4,3,1,'2026-06-02 08:29:23','2026-06-02 08:29:23'),(5,1,2,'2026-06-03 10:36:18','2026-06-03 10:36:18'),(6,1,9,'2026-06-03 10:37:23','2026-06-03 10:37:23'),(7,2,9,'2026-06-03 10:57:48','2026-06-03 10:57:48');
/*!40000 ALTER TABLE `curso_salon` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cursos`
--

DROP TABLE IF EXISTS `cursos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cursos` (
  `id_curso` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `materia` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_curso`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cursos`
--

LOCK TABLES `cursos` WRITE;
/*!40000 ALTER TABLE `cursos` DISABLE KEYS */;
INSERT INTO `cursos` VALUES (1,'Comunicacion',NULL,NULL),(2,'Matematicas',NULL,NULL),(3,'ETA',NULL,NULL);
/*!40000 ALTER TABLE `cursos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `docente_salon`
--

DROP TABLE IF EXISTS `docente_salon`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `docente_salon` (
  `id_docente_salon` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_usuario` bigint(20) unsigned NOT NULL,
  `id_salon` bigint(20) unsigned NOT NULL,
  `id_curso` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_docente_salon`),
  UNIQUE KEY `docente_salon_usuario_salon_curso_unique` (`id_usuario`,`id_salon`,`id_curso`),
  KEY `docente_salon_id_salon_foreign` (`id_salon`),
  KEY `docente_salon_id_curso_foreign` (`id_curso`),
  CONSTRAINT `docente_salon_id_curso_foreign` FOREIGN KEY (`id_curso`) REFERENCES `cursos` (`id_curso`) ON DELETE SET NULL,
  CONSTRAINT `docente_salon_id_salon_foreign` FOREIGN KEY (`id_salon`) REFERENCES `salones` (`id_salon`),
  CONSTRAINT `docente_salon_id_usuario_foreign` FOREIGN KEY (`id_usuario`) REFERENCES `users` (`id_usuario`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `docente_salon`
--

LOCK TABLES `docente_salon` WRITE;
/*!40000 ALTER TABLE `docente_salon` DISABLE KEYS */;
INSERT INTO `docente_salon` VALUES (1,2,1,1,'2026-06-01 21:01:53','2026-06-01 21:01:53'),(2,3,2,2,'2026-06-01 21:18:08','2026-06-01 21:18:08'),(5,4,2,3,'2026-06-01 22:49:05','2026-06-01 22:49:05'),(6,4,1,3,'2026-06-02 08:29:23','2026-06-02 08:29:23'),(7,2,2,1,'2026-06-03 10:36:18','2026-06-03 10:36:18'),(8,2,9,1,'2026-06-03 10:37:23','2026-06-03 10:37:23'),(9,3,9,2,'2026-06-03 10:57:48','2026-06-03 10:57:48');
/*!40000 ALTER TABLE `docente_salon` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `facultades`
--

DROP TABLE IF EXISTS `facultades`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `facultades` (
  `id_facultad` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `facultad` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_facultad`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `facultades`
--

LOCK TABLES `facultades` WRITE;
/*!40000 ALTER TABLE `facultades` DISABLE KEYS */;
INSERT INTO `facultades` VALUES (1,'Medicina','2026-06-01 20:40:40','2026-06-01 20:40:40'),(2,'Ingeniería','2026-06-02 20:39:40','2026-06-02 20:39:40'),(3,'n','2026-06-02 20:54:34','2026-06-02 20:54:34'),(4,'s','2026-06-02 21:01:48','2026-06-02 21:01:48'),(5,'q','2026-06-02 21:16:55','2026-06-02 21:16:55'),(6,'f','2026-06-02 21:25:28','2026-06-02 21:25:28'),(7,'w','2026-06-02 21:26:55','2026-06-02 21:26:55'),(8,'a','2026-06-02 21:45:46','2026-06-02 21:45:46'),(9,'d','2026-06-02 21:51:25','2026-06-02 21:51:25'),(10,'j','2026-06-03 02:19:05','2026-06-03 02:19:05'),(11,'ñl','2026-06-03 02:20:54','2026-06-03 02:20:54'),(12,'ve','2026-06-03 03:12:46','2026-06-03 03:12:46');
/*!40000 ALTER TABLE `facultades` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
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
-- Table structure for table `grados`
--

DROP TABLE IF EXISTS `grados`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `grados` (
  `id_grado` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_nivel` bigint(20) unsigned NOT NULL,
  `grado` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_grado`),
  KEY `grados_id_nivel_foreign` (`id_nivel`),
  CONSTRAINT `grados_id_nivel_foreign` FOREIGN KEY (`id_nivel`) REFERENCES `niveles` (`id_nivel`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `grados`
--

LOCK TABLES `grados` WRITE;
/*!40000 ALTER TABLE `grados` DISABLE KEYS */;
INSERT INTO `grados` VALUES (1,1,'1','2026-06-01 20:35:41','2026-06-01 20:35:41'),(2,2,'1','2026-06-01 21:14:34','2026-06-01 21:14:34'),(3,1,'2','2026-06-03 02:17:30','2026-06-03 02:17:30');
/*!40000 ALTER TABLE `grados` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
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
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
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
-- Table structure for table `messages`
--

DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_emisor` bigint(20) unsigned NOT NULL,
  `emisor_tipo` varchar(20) NOT NULL DEFAULT 'user',
  `id_emisor_usuario` bigint(20) unsigned DEFAULT NULL,
  `id_emisor_alumno` bigint(20) unsigned DEFAULT NULL,
  `id_receptor` bigint(20) unsigned DEFAULT NULL,
  `receptor_tipo` varchar(20) DEFAULT NULL,
  `id_receptor_usuario` bigint(20) unsigned DEFAULT NULL,
  `id_receptor_alumno` bigint(20) unsigned DEFAULT NULL,
  `id_curso` bigint(20) unsigned NOT NULL,
  `id_curso_salon` bigint(20) unsigned DEFAULT NULL,
  `contenido` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `messages_id_curso_salon_foreign` (`id_curso_salon`),
  KEY `messages_id_emisor_index` (`id_emisor`),
  KEY `messages_id_receptor_index` (`id_receptor`),
  KEY `messages_id_curso_index` (`id_curso`),
  KEY `messages_id_emisor_usuario_foreign` (`id_emisor_usuario`),
  KEY `messages_id_emisor_alumno_foreign` (`id_emisor_alumno`),
  KEY `messages_id_receptor_usuario_foreign` (`id_receptor_usuario`),
  KEY `messages_id_receptor_alumno_foreign` (`id_receptor_alumno`),
  CONSTRAINT `messages_id_curso_foreign` FOREIGN KEY (`id_curso`) REFERENCES `cursos` (`id_curso`) ON DELETE CASCADE,
  CONSTRAINT `messages_id_curso_salon_foreign` FOREIGN KEY (`id_curso_salon`) REFERENCES `curso_salon` (`id_curso_salon`) ON DELETE CASCADE,
  CONSTRAINT `messages_id_emisor_alumno_foreign` FOREIGN KEY (`id_emisor_alumno`) REFERENCES `alumnos` (`id_alumno`) ON DELETE SET NULL,
  CONSTRAINT `messages_id_emisor_usuario_foreign` FOREIGN KEY (`id_emisor_usuario`) REFERENCES `users` (`id_usuario`) ON DELETE SET NULL,
  CONSTRAINT `messages_id_receptor_alumno_foreign` FOREIGN KEY (`id_receptor_alumno`) REFERENCES `alumnos` (`id_alumno`) ON DELETE SET NULL,
  CONSTRAINT `messages_id_receptor_usuario_foreign` FOREIGN KEY (`id_receptor_usuario`) REFERENCES `users` (`id_usuario`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `messages`
--

LOCK TABLES `messages` WRITE;
/*!40000 ALTER TABLE `messages` DISABLE KEYS */;
INSERT INTO `messages` VALUES (1,1,'user',1,NULL,2,'user',2,NULL,1,1,'hola','2026-06-02 04:46:42','2026-06-02 04:46:42'),(2,1,'user',1,NULL,1,'alumno',NULL,1,1,1,'ja','2026-06-02 04:56:41','2026-06-02 04:56:41'),(3,2,'user',2,NULL,1,'user',1,NULL,1,1,'hello','2026-06-03 01:36:39','2026-06-03 01:36:39'),(4,4,'user',4,NULL,1,'alumno',NULL,1,3,4,'hola','2026-06-03 04:22:55','2026-06-03 04:22:55'),(5,1,'alumno',NULL,1,1,'user',1,NULL,1,1,'hola','2026-06-03 06:22:29','2026-06-03 06:22:29'),(6,1,'user',1,NULL,1,'alumno',NULL,1,1,1,'que haces','2026-06-03 06:23:36','2026-06-03 06:23:36'),(7,1,'alumno',NULL,1,1,'user',1,NULL,1,1,'nada y tu','2026-06-03 06:24:43','2026-06-03 06:24:43'),(8,1,'user',1,NULL,1,'alumno',NULL,1,1,1,'igual aburrido 😒','2026-06-03 06:25:07','2026-06-03 06:25:07'),(9,3,'user',3,NULL,1,'alumno',NULL,1,1,1,'hola','2026-09-03 17:48:22','2026-09-03 17:48:22');
/*!40000 ALTER TABLE `messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000001_create_cache_table',1),(2,'0001_01_01_000002_create_jobs_table',1),(3,'2026_02_04_151543_create_niveles_table',1),(4,'2026_02_04_151544_create_apoderados_table',1),(5,'2026_02_04_151544_create_grados_table',1),(6,'2026_02_04_151545_create_facultades_table',1),(7,'2026_02_04_151545_create_secciones_table',1),(8,'2026_02_04_151547_create_actividades_table',1),(9,'2026_02_04_151547_create_cursos_table',1),(10,'2026_02_06_014424_create_salones_table',1),(11,'2026_02_06_151546_create_alumnos_table',1),(12,'2026_02_06_151547_create_users_table',1),(13,'2026_02_06_151548_create_curso_actividades_table',1),(14,'2026_02_07_042129_create_docente_salon_table',1),(15,'2026_02_16_00000_create_notas_table',1),(16,'2026_03_01_000000_create_anuncios_table',1),(17,'2026_03_01_010000_add_user_to_anuncios_table',1),(18,'2026_03_18_142026_create_curso_salon_table',1),(19,'2026_03_18_999999_create_messages_table',1),(20,'2026_03_24_120000_normalize_school_schema',1),(21,'2026_04_11_000001_add_unique_index_to_curso_actividades_table',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `niveles`
--

DROP TABLE IF EXISTS `niveles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `niveles` (
  `id_nivel` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nivel` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_nivel`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `niveles`
--

LOCK TABLES `niveles` WRITE;
/*!40000 ALTER TABLE `niveles` DISABLE KEYS */;
INSERT INTO `niveles` VALUES (1,'Primaria','2026-06-01 20:35:33','2026-06-01 20:35:33'),(2,'Secundaria','2026-06-01 21:14:27','2026-06-01 21:14:27'),(3,'Academia','2026-06-02 18:26:20','2026-06-02 18:26:20');
/*!40000 ALTER TABLE `niveles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notas`
--

DROP TABLE IF EXISTS `notas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notas` (
  `id_nota` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_alumno` bigint(20) unsigned NOT NULL,
  `id_curso_actividad` bigint(20) unsigned NOT NULL,
  `nota` decimal(5,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_nota`),
  UNIQUE KEY `notas_id_alumno_id_curso_actividad_unique` (`id_alumno`,`id_curso_actividad`),
  KEY `notas_id_curso_actividad_foreign` (`id_curso_actividad`),
  CONSTRAINT `notas_id_alumno_foreign` FOREIGN KEY (`id_alumno`) REFERENCES `alumnos` (`id_alumno`) ON DELETE CASCADE,
  CONSTRAINT `notas_id_curso_actividad_foreign` FOREIGN KEY (`id_curso_actividad`) REFERENCES `curso_actividades` (`id_curso_actividad`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notas`
--

LOCK TABLES `notas` WRITE;
/*!40000 ALTER TABLE `notas` DISABLE KEYS */;
INSERT INTO `notas` VALUES (1,1,3,15.00,'2026-06-02 18:02:19','2026-06-02 18:02:19'),(6,1,5,10.00,'2026-06-02 18:02:20','2026-06-02 18:02:20');
/*!40000 ALTER TABLE `notas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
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
-- Table structure for table `salones`
--

DROP TABLE IF EXISTS `salones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `salones` (
  `id_salon` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_nivel` bigint(20) unsigned NOT NULL,
  `id_grado` bigint(20) unsigned DEFAULT NULL,
  `id_seccion` bigint(20) unsigned DEFAULT NULL,
  `id_facultad` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_salon`),
  KEY `salones_id_nivel_foreign` (`id_nivel`),
  KEY `salones_id_grado_foreign` (`id_grado`),
  KEY `salones_id_seccion_foreign` (`id_seccion`),
  KEY `salones_id_facultad_foreign` (`id_facultad`),
  CONSTRAINT `salones_id_facultad_foreign` FOREIGN KEY (`id_facultad`) REFERENCES `facultades` (`id_facultad`),
  CONSTRAINT `salones_id_grado_foreign` FOREIGN KEY (`id_grado`) REFERENCES `grados` (`id_grado`),
  CONSTRAINT `salones_id_nivel_foreign` FOREIGN KEY (`id_nivel`) REFERENCES `niveles` (`id_nivel`),
  CONSTRAINT `salones_id_seccion_foreign` FOREIGN KEY (`id_seccion`) REFERENCES `secciones` (`id_seccion`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `salones`
--

LOCK TABLES `salones` WRITE;
/*!40000 ALTER TABLE `salones` DISABLE KEYS */;
INSERT INTO `salones` VALUES (1,1,1,1,NULL,'2026-06-01 20:38:41','2026-06-01 20:38:41'),(2,2,2,1,NULL,'2026-06-01 21:14:34','2026-06-01 21:14:34'),(3,3,NULL,NULL,1,NULL,NULL),(4,3,NULL,NULL,8,'2026-06-02 21:45:46','2026-06-02 21:45:46'),(5,3,NULL,NULL,9,'2026-06-02 21:51:25','2026-06-02 21:51:25'),(6,1,3,1,NULL,'2026-06-03 02:17:30','2026-06-03 02:17:30'),(7,3,NULL,NULL,10,'2026-06-03 02:19:05','2026-06-03 02:19:05'),(8,3,NULL,NULL,12,'2026-06-03 03:12:46','2026-06-03 03:12:46'),(9,3,NULL,NULL,2,NULL,NULL);
/*!40000 ALTER TABLE `salones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `secciones`
--

DROP TABLE IF EXISTS `secciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `secciones` (
  `id_seccion` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `seccion` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_seccion`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `secciones`
--

LOCK TABLES `secciones` WRITE;
/*!40000 ALTER TABLE `secciones` DISABLE KEYS */;
INSERT INTO `secciones` VALUES (1,'A','2026-06-01 20:38:41','2026-06-01 20:38:41');
/*!40000 ALTER TABLE `secciones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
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
INSERT INTO `sessions` VALUES ('BvcCn4siAhahPnVS5mTUpMFh1bAfcJ8MqtyCLyHE',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 OPR/136.0.0.0','YTozOntzOjY6Il90b2tlbiI7czo0MDoiTFJSTWF3RnFOYW03ZXpYQW5KcWhPY0tWOGxxUXBOU0Z1N0NxRUhuSyI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDE6Imh0dHA6Ly9sb2NhbGhvc3Q6ODAwMC9hdXRoL2xvZ2luLWFjYWRlbWlhIjtzOjU6InJvdXRlIjtzOjE0OiJsb2dpbi5hY2FkZW1pYSI7fX0=',1791989818),('J8o5OhynwuSIkGyWIIcXEkDO0l6M5AvsQi0zrzFV',3,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0','YTo0OntzOjY6Il90b2tlbiI7czo0MDoiUVpNcTJmRlZpdEdTcUh0ZzIzM3U2dk5MWFZuNDA0eHJlbDY2U0hTRyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzc6Imh0dHA6Ly9sb2NhbGhvc3Q6ODAwMC9hdXRoL2xvZ2luLXVzZXIiO3M6NToicm91dGUiO3M6MTA6ImxvZ2luLnVzZXIiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aTozO30=',1791984625),('JXPC8fr90rDtrGOAlLOY5pj5DRISzqXwCPMih7Bw',3,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0','YTo0OntzOjY6Il90b2tlbiI7czo0MDoieUdlOGRzbzFjWEVTMVlmQUljZGFhR25lbjR3WmlZeE9nQ3Z3blQwNSI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDg6Imh0dHA6Ly9sb2NhbGhvc3Q6ODAwMC9hZG1pbi9wYWdpbmEtaW5zdGl0dWNpb25hbCI7czo1OiJyb3V0ZSI7czoyNjoiYWRtaW4ucGFnaW5hX2luc3RpdHVjaW9uYWwiO31zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aTozO30=',1791984693);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id_usuario` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_curso` bigint(20) unsigned DEFAULT NULL,
  `nombre` varchar(255) NOT NULL,
  `apellido` varchar(255) NOT NULL,
  `dni` varchar(255) NOT NULL,
  `fecha_nacimiento` date NOT NULL,
  `usuario` varchar(255) NOT NULL,
  `contrasena` varchar(255) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `rol` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `users_dni_unique` (`dni`),
  UNIQUE KEY `users_usuario_unique` (`usuario`),
  KEY `users_id_curso_foreign` (`id_curso`),
  CONSTRAINT `users_id_curso_foreign` FOREIGN KEY (`id_curso`) REFERENCES `cursos` (`id_curso`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,NULL,'Javier','Promachi','12345678','2026-06-01','manuelx345antonio@gmail.com','$2y$12$R9aL/jeC3E1/pPLOsUEHne/EtkIibdQd.wOgOFql1xrFrdS7M0JBi',NULL,'administrador',NULL,NULL),(2,1,'Juan','Tuesta Vargas','71057439','2026-06-01','71057439@nextlevel.Academy.pe','$2y$12$Zdj8caVEG64SkuvuecgHmOF15enxAgkf10.aeNDZ5idpB/nqpEywm',NULL,'docente','2026-06-01 20:41:23','2026-06-01 20:41:23'),(3,2,'Jhair Alejandro','Maldonado Perez','60885351','2006-10-20','60885351@nextlevelAcademy.pe','$2y$12$8V6Yb1wM6PKrfDRI9NJlGe.IHrNbcvr5POizylmiavcZckZE1AuC6',NULL,'administrador','2026-06-01 21:15:28','2026-06-01 21:15:48'),(4,3,'Miguelito','Macahuachi','86720037','2026-06-01','86720037@nextlevel.Academy.pe','$2y$12$8okdJkltzwukW3CE7nlR2OVVci57Bx/wYieFDD7px86Uolhb1/iu6',NULL,'auxiliar','2026-06-01 21:19:47','2026-06-01 21:19:47');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'proyect_next_level'
--

--
-- Dumping routines for database 'proyect_next_level'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-17 10:35:28
