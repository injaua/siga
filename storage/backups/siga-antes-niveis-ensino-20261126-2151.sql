-- MySQL dump 10.13  Distrib 8.4.13, for Linux (x86_64)
--
-- Host: 127.0.0.1    Database: siga
-- ------------------------------------------------------
-- Server version	8.4.13-0ubuntu0.26.04.2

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
-- Table structure for table `actividade_participantes`
--

DROP TABLE IF EXISTS `actividade_participantes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `actividade_participantes` (
  `actividade_id` bigint unsigned NOT NULL,
  `aluno_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`actividade_id`,`aluno_id`),
  KEY `actividade_participantes_aluno_id_foreign` (`aluno_id`),
  CONSTRAINT `actividade_participantes_actividade_id_foreign` FOREIGN KEY (`actividade_id`) REFERENCES `actividades` (`id`) ON DELETE CASCADE,
  CONSTRAINT `actividade_participantes_aluno_id_foreign` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `actividade_participantes`
--

LOCK TABLES `actividade_participantes` WRITE;
/*!40000 ALTER TABLE `actividade_participantes` DISABLE KEYS */;
/*!40000 ALTER TABLE `actividade_participantes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `actividades`
--

DROP TABLE IF EXISTS `actividades`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `actividades` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cultural',
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `responsavel_id` bigint unsigned DEFAULT NULL,
  `inicio` datetime NOT NULL,
  `fim` datetime DEFAULT NULL,
  `local` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `orcamento` decimal(14,2) DEFAULT NULL,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'planeada',
  `relatorio` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `actividades_escola_id_foreign` (`escola_id`),
  KEY `actividades_responsavel_id_foreign` (`responsavel_id`),
  CONSTRAINT `actividades_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `actividades_responsavel_id_foreign` FOREIGN KEY (`responsavel_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `actividades`
--

LOCK TABLES `actividades` WRITE;
/*!40000 ALTER TABLE `actividades` DISABLE KEYS */;
INSERT INTO `actividades` VALUES (1,1,'Torneio inter-turmas de futebol','desportiva',NULL,109,'2026-12-08 14:00:00',NULL,'Campo da escola',5000.00,'aprovada',NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48');
/*!40000 ALTER TABLE `actividades` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `albuns`
--

DROP TABLE IF EXISTS `albuns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `albuns` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `data` date DEFAULT NULL,
  `publico` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'todos',
  `publicado` tinyint(1) NOT NULL DEFAULT '0',
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `albuns_escola_id_foreign` (`escola_id`),
  KEY `albuns_user_id_foreign` (`user_id`),
  CONSTRAINT `albuns_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `albuns_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `albuns`
--

LOCK TABLES `albuns` WRITE;
/*!40000 ALTER TABLE `albuns` DISABLE KEYS */;
/*!40000 ALTER TABLE `albuns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `alojamentos_internato`
--

DROP TABLE IF EXISTS `alojamentos_internato`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `alojamentos_internato` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `quarto_id` bigint unsigned NOT NULL,
  `aluno_id` bigint unsigned NOT NULL,
  `cama` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data_entrada` date NOT NULL,
  `data_saida` date DEFAULT NULL,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'activo',
  `observacoes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `alojamentos_internato_escola_id_foreign` (`escola_id`),
  KEY `alojamentos_internato_quarto_id_foreign` (`quarto_id`),
  KEY `alojamentos_internato_aluno_id_foreign` (`aluno_id`),
  CONSTRAINT `alojamentos_internato_aluno_id_foreign` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `alojamentos_internato_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `alojamentos_internato_quarto_id_foreign` FOREIGN KEY (`quarto_id`) REFERENCES `quartos_internato` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `alojamentos_internato`
--

LOCK TABLES `alojamentos_internato` WRITE;
/*!40000 ALTER TABLE `alojamentos_internato` DISABLE KEYS */;
/*!40000 ALTER TABLE `alojamentos_internato` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `aluno_encarregado`
--

DROP TABLE IF EXISTS `aluno_encarregado`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `aluno_encarregado` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `aluno_id` bigint unsigned NOT NULL,
  `encarregado_id` bigint unsigned NOT NULL,
  `parentesco` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `aluno_encarregado_aluno_id_encarregado_id_unique` (`aluno_id`,`encarregado_id`),
  KEY `aluno_encarregado_encarregado_id_foreign` (`encarregado_id`),
  CONSTRAINT `aluno_encarregado_aluno_id_foreign` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `aluno_encarregado_encarregado_id_foreign` FOREIGN KEY (`encarregado_id`) REFERENCES `encarregados` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `aluno_encarregado`
--

LOCK TABLES `aluno_encarregado` WRITE;
/*!40000 ALTER TABLE `aluno_encarregado` DISABLE KEYS */;
INSERT INTO `aluno_encarregado` VALUES (1,1,1,'Pai','2026-11-26 14:20:43','2026-11-26 14:20:43'),(2,41,1,'Pai','2026-11-26 14:20:43','2026-11-26 14:20:43');
/*!40000 ALTER TABLE `aluno_encarregado` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `alunos`
--

DROP TABLE IF EXISTS `alunos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `alunos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `numero_matricula` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `data_nascimento` date DEFAULT NULL,
  `sexo` char(1) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bi` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `naturalidade` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `morada` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `encarregado_nome` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `encarregado_contacto` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `alunos_escola_id_numero_matricula_unique` (`escola_id`,`numero_matricula`),
  UNIQUE KEY `alunos_escola_id_user_id_unique` (`escola_id`,`user_id`),
  KEY `alunos_user_id_foreign` (`user_id`),
  CONSTRAINT `alunos_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `alunos_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=81 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `alunos`
--

LOCK TABLES `alunos` WRITE;
/*!40000 ALTER TABLE `alunos` DISABLE KEYS */;
INSERT INTO `alunos` VALUES (1,1,20,'20260001','2010-05-02','F',NULL,'Namaacha','Bairro Central','Samuel Mondlane','885321736','2026-11-26 14:20:27','2026-11-26 14:20:27'),(2,1,21,'20260002','2010-03-25','M',NULL,'Namaacha','Bairro Mahlampsene','Carlos Cossa','890784437','2026-11-26 14:20:27','2026-11-26 14:20:27'),(3,1,22,'20260003','2010-05-05','F',NULL,'Maputo','Bairro Mahlampsene','Paulo Bila','839867166','2026-11-26 14:20:27','2026-11-26 14:20:27'),(4,1,23,'20260004','2010-09-19','M',NULL,'Maputo','Bairro Marracuene','Zacarias Massinga','809410134','2026-11-26 14:20:27','2026-11-26 14:20:27'),(5,1,24,'20260005','2010-08-19','F',NULL,'Namaacha','Bairro Marracuene','Edson Massinga','879707793','2026-11-26 14:20:27','2026-11-26 14:20:27'),(6,1,25,'20260006','2010-08-25','M',NULL,'Matola','Bairro Central','Rui Bila','801513486','2026-11-26 14:20:27','2026-11-26 14:20:27'),(7,1,26,'20260007','2010-01-02','F',NULL,'Boane','Bairro Djuba','Lourenço Chissano','810234800','2026-11-26 14:20:27','2026-11-26 14:20:27'),(8,1,27,'20260008','2010-02-19','M',NULL,'Xai-Xai','Bairro Mafuiane','Samuel Uamusse','878445659','2026-11-26 14:20:27','2026-11-26 14:20:27'),(9,1,28,'20260009','2010-10-12','F',NULL,'Maputo','Bairro Central','Hélder Machava','882171786','2026-11-26 14:20:28','2026-11-26 14:20:28'),(10,1,29,'20260010','2010-04-27','M',NULL,'Boane','Bairro Marracuene','António Macuácua','818691390','2026-11-26 14:20:28','2026-11-26 14:20:28'),(11,1,30,'20260011','2010-05-20','F',NULL,'Namaacha','Bairro Mafuiane','Paulo Mabunda','875292536','2026-11-26 14:20:28','2026-11-26 14:20:28'),(12,1,31,'20260012','2010-02-03','M',NULL,'Maputo','Bairro Mahlampsene','Inácio Novela','823376917','2026-11-26 14:20:28','2026-11-26 14:20:28'),(13,1,32,'20260013','2010-12-25','F',NULL,'Boane','Bairro Mahlampsene','Fernando Muianga','823496854','2026-11-26 14:20:28','2026-11-26 14:20:28'),(14,1,33,'20260014','2010-12-24','M',NULL,'Boane','Bairro Central','António Mabunda','802823863','2026-11-26 14:20:28','2026-11-26 14:20:28'),(15,1,34,'20260015','2010-05-17','F',NULL,'Boane','Bairro Mahlampsene','Gildo Macuácua','869178466','2026-11-26 14:20:28','2026-11-26 14:20:28'),(16,1,35,'20260016','2010-05-20','M',NULL,'Namaacha','Bairro Central','Tomás Langa','808630147','2026-11-26 14:20:28','2026-11-26 14:20:28'),(17,1,36,'20260017','2010-10-04','F',NULL,'Namaacha','Bairro Mafuiane','Paulo Cossa','823917682','2026-11-26 14:20:28','2026-11-26 14:20:28'),(18,1,37,'20260018','2010-10-25','M',NULL,'Boane','Bairro Central','Nelson Tembe','828514246','2026-11-26 14:20:28','2026-11-26 14:20:28'),(19,1,38,'20260019','2010-11-01','F',NULL,'Maputo','Bairro Mafuiane','Paulo Langa','869052683','2026-11-26 14:20:28','2026-11-26 14:20:28'),(20,1,39,'20260020','2010-03-25','M',NULL,'Namaacha','Bairro Marracuene','Rui Mucavele','843597873','2026-11-26 14:20:28','2026-11-26 14:20:28'),(21,1,40,'20260021','2010-04-04','F',NULL,'Xai-Xai','Bairro Marracuene','Inácio Uamusse','838520069','2026-11-26 14:20:30','2026-11-26 14:20:30'),(22,1,41,'20260022','2010-04-13','M',NULL,'Maputo','Bairro Central','Edson Machava','813753041','2026-11-26 14:20:30','2026-11-26 14:20:30'),(23,1,42,'20260023','2010-10-01','F',NULL,'Maputo','Bairro Central','Hélder Macuácua','852653220','2026-11-26 14:20:30','2026-11-26 14:20:30'),(24,1,43,'20260024','2010-05-15','M',NULL,'Namaacha','Bairro Mafuiane','Edson Matsinhe','866486245','2026-11-26 14:20:30','2026-11-26 14:20:30'),(25,1,44,'20260025','2010-06-01','F',NULL,'Boane','Bairro Central','Carlos Chambal','880650593','2026-11-26 14:20:30','2026-11-26 14:20:30'),(26,1,45,'20260026','2010-07-21','M',NULL,'Namaacha','Bairro Mahlampsene','Inácio Cumbe','896317138','2026-11-26 14:20:30','2026-11-26 14:20:30'),(27,1,46,'20260027','2010-06-02','F',NULL,'Xai-Xai','Bairro Marracuene','Samuel Macuácua','855361105','2026-11-26 14:20:30','2026-11-26 14:20:30'),(28,1,47,'20260028','2010-04-25','M',NULL,'Maputo','Bairro Mahlampsene','Samuel Sitoe','867456039','2026-11-26 14:20:31','2026-11-26 14:20:31'),(29,1,48,'20260029','2010-12-06','F',NULL,'Xai-Xai','Bairro Mahlampsene','Inácio Mabunda','802816919','2026-11-26 14:20:31','2026-11-26 14:20:31'),(30,1,49,'20260030','2010-08-26','M',NULL,'Boane','Bairro Mafuiane','Fernando Langa','853302639','2026-11-26 14:20:31','2026-11-26 14:20:31'),(31,1,50,'20260031','2010-07-21','F',NULL,'Maputo','Bairro Mafuiane','António Tembe','815150565','2026-11-26 14:20:31','2026-11-26 14:20:31'),(32,1,51,'20260032','2010-08-22','M',NULL,'Matola','Bairro Mahlampsene','Hélder Chambal','891820526','2026-11-26 14:20:31','2026-11-26 14:20:31'),(33,1,52,'20260033','2010-08-20','F',NULL,'Namaacha','Bairro Central','Carlos Novela','851731384','2026-11-26 14:20:31','2026-11-26 14:20:31'),(34,1,53,'20260034','2010-02-24','M',NULL,'Matola','Bairro Mafuiane','Tomás Cossa','862759403','2026-11-26 14:20:31','2026-11-26 14:20:31'),(35,1,54,'20260035','2010-07-11','F',NULL,'Matola','Bairro Central','Tomás Uamusse','855987727','2026-11-26 14:20:31','2026-11-26 14:20:31'),(36,1,55,'20260036','2010-03-19','M',NULL,'Namaacha','Bairro Mafuiane','Carlos Chissano','805060890','2026-11-26 14:20:31','2026-11-26 14:20:31'),(37,1,56,'20260037','2010-07-26','F',NULL,'Matola','Bairro Marracuene','Lourenço Cumbe','834229782','2026-11-26 14:20:31','2026-11-26 14:20:31'),(38,1,57,'20260038','2010-01-11','M',NULL,'Namaacha','Bairro Central','Rui Chambal','880512261','2026-11-26 14:20:31','2026-11-26 14:20:31'),(39,1,58,'20260039','2010-05-08','F',NULL,'Boane','Bairro Central','António Bila','873992725','2026-11-26 14:20:31','2026-11-26 14:20:31'),(40,1,59,'20260040','2010-02-12','M',NULL,'Matola','Bairro Central','Nelson Bila','871994954','2026-11-26 14:20:31','2026-11-26 14:20:31'),(41,1,60,'20260041','2009-01-24','F',NULL,'Boane','Bairro Mahlampsene','Gildo Novela','801547266','2026-11-26 14:20:33','2026-11-26 14:20:33'),(42,1,61,'20260042','2009-11-06','M',NULL,'Matola','Bairro Djuba','Jaime Cossa','871296543','2026-11-26 14:20:34','2026-11-26 14:20:34'),(43,1,62,'20260043','2009-08-01','F',NULL,'Xai-Xai','Bairro Central','Carlos Nhantumbo','867636926','2026-11-26 14:20:34','2026-11-26 14:20:34'),(44,1,63,'20260044','2009-06-08','M',NULL,'Boane','Bairro Mahlampsene','Valter Zimba','830217744','2026-11-26 14:20:34','2026-11-26 14:20:34'),(45,1,64,'20260045','2009-07-06','F',NULL,'Boane','Bairro Djuba','Paulo Muianga','876180487','2026-11-26 14:20:34','2026-11-26 14:20:34'),(46,1,65,'20260046','2009-11-08','M',NULL,'Xai-Xai','Bairro Marracuene','Fernando Machava','808696699','2026-11-26 14:20:34','2026-11-26 14:20:34'),(47,1,66,'20260047','2009-10-21','F',NULL,'Xai-Xai','Bairro Mafuiane','Manuel Cossa','857778499','2026-11-26 14:20:34','2026-11-26 14:20:34'),(48,1,67,'20260048','2009-12-04','M',NULL,'Xai-Xai','Bairro Central','Hélder Chissano','811481133','2026-11-26 14:20:34','2026-11-26 14:20:34'),(49,1,68,'20260049','2009-07-12','F',NULL,'Xai-Xai','Bairro Mahlampsene','Jaime Cumbe','861509976','2026-11-26 14:20:34','2026-11-26 14:20:34'),(50,1,69,'20260050','2009-12-02','M',NULL,'Namaacha','Bairro Marracuene','Hélder Cossa','813688141','2026-11-26 14:20:34','2026-11-26 14:20:34'),(51,1,70,'20260051','2009-01-03','F',NULL,'Xai-Xai','Bairro Marracuene','Rui Cossa','850647354','2026-11-26 14:20:34','2026-11-26 14:20:34'),(52,1,71,'20260052','2009-03-07','M',NULL,'Namaacha','Bairro Djuba','Jaime Matsinhe','893652953','2026-11-26 14:20:34','2026-11-26 14:20:34'),(53,1,72,'20260053','2009-03-23','F',NULL,'Boane','Bairro Mafuiane','António Mondlane','840481247','2026-11-26 14:20:34','2026-11-26 14:20:34'),(54,1,73,'20260054','2009-03-19','M',NULL,'Xai-Xai','Bairro Mahlampsene','Nelson Tembe','869163046','2026-11-26 14:20:34','2026-11-26 14:20:34'),(55,1,74,'20260055','2009-07-03','F',NULL,'Maputo','Bairro Djuba','Nelson Matsinhe','874953674','2026-11-26 14:20:34','2026-11-26 14:20:34'),(56,1,75,'20260056','2009-01-24','M',NULL,'Maputo','Bairro Mafuiane','Celso Cumbe','899071979','2026-11-26 14:20:34','2026-11-26 14:20:34'),(57,1,76,'20260057','2009-01-19','F',NULL,'Maputo','Bairro Mafuiane','Lourenço Cossa','873267769','2026-11-26 14:20:34','2026-11-26 14:20:34'),(58,1,77,'20260058','2009-03-12','M',NULL,'Xai-Xai','Bairro Central','Inácio Bila','874348389','2026-11-26 14:20:34','2026-11-26 14:20:34'),(59,1,78,'20260059','2009-10-02','F',NULL,'Namaacha','Bairro Mahlampsene','Hélder Cossa','888304926','2026-11-26 14:20:34','2026-11-26 14:20:34'),(60,1,79,'20260060','2009-06-04','M',NULL,'Namaacha','Bairro Mafuiane','Fernando Macuácua','874356188','2026-11-26 14:20:34','2026-11-26 14:20:34'),(61,1,80,'20260061','2008-01-12','F',NULL,'Boane','Bairro Djuba','António Cossa','865989679','2026-11-26 14:20:37','2026-11-26 14:20:37'),(62,1,81,'20260062','2008-05-05','M',NULL,'Boane','Bairro Marracuene','Celso Machava','823781767','2026-11-26 14:20:37','2026-11-26 14:20:37'),(63,1,82,'20260063','2008-09-04','F',NULL,'Matola','Bairro Mahlampsene','Hélder Cumbe','877433787','2026-11-26 14:20:37','2026-11-26 14:20:37'),(64,1,83,'20260064','2008-05-06','M',NULL,'Boane','Bairro Mahlampsene','Gildo Chissano','802942240','2026-11-26 14:20:37','2026-11-26 14:20:37'),(65,1,84,'20260065','2008-04-19','F',NULL,'Boane','Bairro Mahlampsene','Rui Nhantumbo','813395362','2026-11-26 14:20:37','2026-11-26 14:20:37'),(66,1,85,'20260066','2008-11-18','M',NULL,'Maputo','Bairro Mafuiane','Carlos Novela','895355383','2026-11-26 14:20:37','2026-11-26 14:20:37'),(67,1,86,'20260067','2008-04-21','F',NULL,'Matola','Bairro Central','Manuel Mondlane','819762523','2026-11-26 14:20:37','2026-11-26 14:20:37'),(68,1,87,'20260068','2008-06-14','M',NULL,'Maputo','Bairro Mahlampsene','Nelson Machava','815147583','2026-11-26 14:20:37','2026-11-26 14:20:37'),(69,1,88,'20260069','2008-08-21','F',NULL,'Boane','Bairro Djuba','Manuel Muianga','894149924','2026-11-26 14:20:37','2026-11-26 14:20:37'),(70,1,89,'20260070','2008-08-24','M',NULL,'Maputo','Bairro Djuba','Manuel Sitoe','856160056','2026-11-26 14:20:37','2026-11-26 14:20:37'),(71,1,90,'20260071','2008-02-13','F',NULL,'Matola','Bairro Djuba','Fernando Tembe','829765024','2026-11-26 14:20:37','2026-11-26 14:20:37'),(72,1,91,'20260072','2008-05-16','M',NULL,'Xai-Xai','Bairro Mahlampsene','Edson Sitoe','878822539','2026-11-26 14:20:37','2026-11-26 14:20:37'),(73,1,92,'20260073','2008-10-25','F',NULL,'Xai-Xai','Bairro Marracuene','Hélder Mabunda','898480850','2026-11-26 14:20:37','2026-11-26 14:20:37'),(74,1,93,'20260074','2008-07-18','M',NULL,'Xai-Xai','Bairro Marracuene','Jaime Mondlane','818862830','2026-11-26 14:20:37','2026-11-26 14:20:37'),(75,1,94,'20260075','2008-05-01','F',NULL,'Matola','Bairro Mafuiane','Nelson Tembe','875189912','2026-11-26 14:20:37','2026-11-26 14:20:37'),(76,1,95,'20260076','2008-07-13','M',NULL,'Matola','Bairro Mafuiane','Edson Machava','884180737','2026-11-26 14:20:37','2026-11-26 14:20:37'),(77,1,96,'20260077','2008-01-25','F',NULL,'Maputo','Bairro Marracuene','Lourenço Zimba','884716629','2026-11-26 14:20:37','2026-11-26 14:20:37'),(78,1,97,'20260078','2008-06-04','M',NULL,'Namaacha','Bairro Djuba','Hélder Muianga','896480349','2026-11-26 14:20:37','2026-11-26 14:20:37'),(79,1,98,'20260079','2008-09-07','F',NULL,'Maputo','Bairro Mahlampsene','Inácio Bila','848526883','2026-11-26 14:20:37','2026-11-26 14:20:37'),(80,1,99,'20260080','2008-04-28','M',NULL,'Boane','Bairro Marracuene','Tomás Machava','874053099','2026-11-26 14:20:37','2026-11-26 14:20:37');
/*!40000 ALTER TABLE `alunos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `anos_lectivos`
--

DROP TABLE IF EXISTS `anos_lectivos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `anos_lectivos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `ano` smallint unsigned NOT NULL,
  `data_inicio` date DEFAULT NULL,
  `data_fim` date DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `anos_lectivos_escola_id_ano_unique` (`escola_id`,`ano`),
  KEY `anos_lectivos_activo_index` (`activo`),
  CONSTRAINT `anos_lectivos_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `anos_lectivos`
--

LOCK TABLES `anos_lectivos` WRITE;
/*!40000 ALTER TABLE `anos_lectivos` DISABLE KEYS */;
INSERT INTO `anos_lectivos` VALUES (1,1,2026,'2026-02-02','2026-12-11',1,'2026-11-26 14:20:26','2026-11-26 14:20:27'),(2,3,2026,NULL,NULL,1,'2026-11-26 14:20:27','2026-11-26 14:20:27'),(3,1,2025,'2025-02-03','2025-12-12',0,'2026-11-26 14:20:27','2026-11-26 14:20:27');
/*!40000 ALTER TABLE `anos_lectivos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `artigos`
--

DROP TABLE IF EXISTS `artigos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `artigos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `codigo` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `categoria` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unidade` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'un',
  `stock_minimo` decimal(12,2) NOT NULL DEFAULT '0.00',
  `quantidade` decimal(12,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `artigos_escola_id_codigo_unique` (`escola_id`,`codigo`),
  CONSTRAINT `artigos_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `artigos`
--

LOCK TABLES `artigos` WRITE;
/*!40000 ALTER TABLE `artigos` DISABLE KEYS */;
INSERT INTO `artigos` VALUES (1,1,NULL,'Resma de papel A4','Material de consumo','resma',10.00,28.00,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(2,1,NULL,'Giz branco (caixa)','Material de consumo','caixa',20.00,4.00,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(3,1,NULL,'Detergente','Material de consumo','litro',5.00,3.00,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(4,1,NULL,'Marcador para quadro','Material de consumo','un',15.00,12.00,'2026-11-26 14:20:48','2026-11-26 14:20:48');
/*!40000 ALTER TABLE `artigos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `atendimentos_saude`
--

DROP TABLE IF EXISTS `atendimentos_saude`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `atendimentos_saude` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `aluno_id` bigint unsigned NOT NULL,
  `data_hora` datetime NOT NULL,
  `motivo` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `accao` text COLLATE utf8mb4_unicode_ci,
  `encaminhado_para` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `encarregado_contactado` tinyint(1) NOT NULL DEFAULT '0',
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `atendimentos_saude_escola_id_foreign` (`escola_id`),
  KEY `atendimentos_saude_aluno_id_foreign` (`aluno_id`),
  KEY `atendimentos_saude_user_id_foreign` (`user_id`),
  CONSTRAINT `atendimentos_saude_aluno_id_foreign` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `atendimentos_saude_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `atendimentos_saude_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `atendimentos_saude`
--

LOCK TABLES `atendimentos_saude` WRITE;
/*!40000 ALTER TABLE `atendimentos_saude` DISABLE KEYS */;
/*!40000 ALTER TABLE `atendimentos_saude` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `aulas`
--

DROP TABLE IF EXISTS `aulas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `aulas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `turma_disciplina_id` bigint unsigned NOT NULL,
  `titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `data` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `aulas_turma_disciplina_id_foreign` (`turma_disciplina_id`),
  KEY `aulas_data_index` (`data`),
  CONSTRAINT `aulas_turma_disciplina_id_foreign` FOREIGN KEY (`turma_disciplina_id`) REFERENCES `turma_disciplinas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `aulas`
--

LOCK TABLES `aulas` WRITE;
/*!40000 ALTER TABLE `aulas` DISABLE KEYS */;
INSERT INTO `aulas` VALUES (1,1,'Português: Unidade 1','Introdução aos conteúdos da unidade temática 1 do programa.','2026-11-05','2026-11-26 14:20:28','2026-11-26 14:20:28'),(2,1,'Português: Unidade 2','Introdução aos conteúdos da unidade temática 2 do programa.','2026-11-12','2026-11-26 14:20:28','2026-11-26 14:20:28'),(3,1,'Português: Unidade 3','Introdução aos conteúdos da unidade temática 3 do programa.','2026-11-19','2026-11-26 14:20:28','2026-11-26 14:20:28'),(4,1,'Português: Unidade 4','Introdução aos conteúdos da unidade temática 4 do programa.','2026-11-28','2026-11-26 14:20:28','2026-11-26 14:20:28'),(5,3,'Matemática: Unidade 1','Introdução aos conteúdos da unidade temática 1 do programa.','2026-11-05','2026-11-26 14:20:29','2026-11-26 14:20:29'),(6,3,'Matemática: Unidade 2','Introdução aos conteúdos da unidade temática 2 do programa.','2026-11-12','2026-11-26 14:20:29','2026-11-26 14:20:29'),(7,3,'Matemática: Unidade 3','Introdução aos conteúdos da unidade temática 3 do programa.','2026-11-19','2026-11-26 14:20:29','2026-11-26 14:20:29'),(8,3,'Matemática: Unidade 4','Introdução aos conteúdos da unidade temática 4 do programa.','2026-11-28','2026-11-26 14:20:29','2026-11-26 14:20:29'),(9,6,'Biologia: Unidade 1','Introdução aos conteúdos da unidade temática 1 do programa.','2026-11-05','2026-11-26 14:20:29','2026-11-26 14:20:29'),(10,6,'Biologia: Unidade 2','Introdução aos conteúdos da unidade temática 2 do programa.','2026-11-12','2026-11-26 14:20:30','2026-11-26 14:20:30'),(11,6,'Biologia: Unidade 3','Introdução aos conteúdos da unidade temática 3 do programa.','2026-11-19','2026-11-26 14:20:30','2026-11-26 14:20:30'),(12,6,'Biologia: Unidade 4','Introdução aos conteúdos da unidade temática 4 do programa.','2026-11-28','2026-11-26 14:20:30','2026-11-26 14:20:30'),(13,13,'Português: Unidade 1','Introdução aos conteúdos da unidade temática 1 do programa.','2026-11-05','2026-11-26 14:20:31','2026-11-26 14:20:31'),(14,13,'Português: Unidade 2','Introdução aos conteúdos da unidade temática 2 do programa.','2026-11-12','2026-11-26 14:20:31','2026-11-26 14:20:31'),(15,13,'Português: Unidade 3','Introdução aos conteúdos da unidade temática 3 do programa.','2026-11-19','2026-11-26 14:20:31','2026-11-26 14:20:31'),(16,13,'Português: Unidade 4','Introdução aos conteúdos da unidade temática 4 do programa.','2026-11-28','2026-11-26 14:20:31','2026-11-26 14:20:31'),(17,15,'Matemática: Unidade 1','Introdução aos conteúdos da unidade temática 1 do programa.','2026-11-05','2026-11-26 14:20:32','2026-11-26 14:20:32'),(18,15,'Matemática: Unidade 2','Introdução aos conteúdos da unidade temática 2 do programa.','2026-11-12','2026-11-26 14:20:32','2026-11-26 14:20:32'),(19,15,'Matemática: Unidade 3','Introdução aos conteúdos da unidade temática 3 do programa.','2026-11-19','2026-11-26 14:20:32','2026-11-26 14:20:32'),(20,15,'Matemática: Unidade 4','Introdução aos conteúdos da unidade temática 4 do programa.','2026-11-28','2026-11-26 14:20:32','2026-11-26 14:20:32'),(21,18,'Biologia: Unidade 1','Introdução aos conteúdos da unidade temática 1 do programa.','2026-11-05','2026-11-26 14:20:33','2026-11-26 14:20:33'),(22,18,'Biologia: Unidade 2','Introdução aos conteúdos da unidade temática 2 do programa.','2026-11-12','2026-11-26 14:20:33','2026-11-26 14:20:33'),(23,18,'Biologia: Unidade 3','Introdução aos conteúdos da unidade temática 3 do programa.','2026-11-19','2026-11-26 14:20:33','2026-11-26 14:20:33'),(24,18,'Biologia: Unidade 4','Introdução aos conteúdos da unidade temática 4 do programa.','2026-11-28','2026-11-26 14:20:33','2026-11-26 14:20:33'),(25,25,'Português: Unidade 1','Introdução aos conteúdos da unidade temática 1 do programa.','2026-11-05','2026-11-26 14:20:34','2026-11-26 14:20:34'),(26,25,'Português: Unidade 2','Introdução aos conteúdos da unidade temática 2 do programa.','2026-11-12','2026-11-26 14:20:34','2026-11-26 14:20:34'),(27,25,'Português: Unidade 3','Introdução aos conteúdos da unidade temática 3 do programa.','2026-11-19','2026-11-26 14:20:34','2026-11-26 14:20:34'),(28,25,'Português: Unidade 4','Introdução aos conteúdos da unidade temática 4 do programa.','2026-11-28','2026-11-26 14:20:35','2026-11-26 14:20:35'),(29,27,'Matemática: Unidade 1','Introdução aos conteúdos da unidade temática 1 do programa.','2026-11-05','2026-11-26 14:20:35','2026-11-26 14:20:35'),(30,27,'Matemática: Unidade 2','Introdução aos conteúdos da unidade temática 2 do programa.','2026-11-12','2026-11-26 14:20:35','2026-11-26 14:20:35'),(31,27,'Matemática: Unidade 3','Introdução aos conteúdos da unidade temática 3 do programa.','2026-11-19','2026-11-26 14:20:35','2026-11-26 14:20:35'),(32,27,'Matemática: Unidade 4','Introdução aos conteúdos da unidade temática 4 do programa.','2026-11-28','2026-11-26 14:20:35','2026-11-26 14:20:35'),(33,30,'Biologia: Unidade 1','Introdução aos conteúdos da unidade temática 1 do programa.','2026-11-05','2026-11-26 14:20:36','2026-11-26 14:20:36'),(34,30,'Biologia: Unidade 2','Introdução aos conteúdos da unidade temática 2 do programa.','2026-11-12','2026-11-26 14:20:36','2026-11-26 14:20:36'),(35,30,'Biologia: Unidade 3','Introdução aos conteúdos da unidade temática 3 do programa.','2026-11-19','2026-11-26 14:20:36','2026-11-26 14:20:36'),(36,30,'Biologia: Unidade 4','Introdução aos conteúdos da unidade temática 4 do programa.','2026-11-28','2026-11-26 14:20:36','2026-11-26 14:20:36'),(37,37,'Português: Unidade 1','Introdução aos conteúdos da unidade temática 1 do programa.','2026-11-05','2026-11-26 14:20:37','2026-11-26 14:20:37'),(38,37,'Português: Unidade 2','Introdução aos conteúdos da unidade temática 2 do programa.','2026-11-12','2026-11-26 14:20:37','2026-11-26 14:20:37'),(39,37,'Português: Unidade 3','Introdução aos conteúdos da unidade temática 3 do programa.','2026-11-19','2026-11-26 14:20:38','2026-11-26 14:20:38'),(40,37,'Português: Unidade 4','Introdução aos conteúdos da unidade temática 4 do programa.','2026-11-28','2026-11-26 14:20:38','2026-11-26 14:20:38'),(41,39,'Matemática: Unidade 1','Introdução aos conteúdos da unidade temática 1 do programa.','2026-11-05','2026-11-26 14:20:38','2026-11-26 14:20:38'),(42,39,'Matemática: Unidade 2','Introdução aos conteúdos da unidade temática 2 do programa.','2026-11-12','2026-11-26 14:20:38','2026-11-26 14:20:38'),(43,39,'Matemática: Unidade 3','Introdução aos conteúdos da unidade temática 3 do programa.','2026-11-19','2026-11-26 14:20:38','2026-11-26 14:20:38'),(44,39,'Matemática: Unidade 4','Introdução aos conteúdos da unidade temática 4 do programa.','2026-11-28','2026-11-26 14:20:39','2026-11-26 14:20:39'),(45,42,'Biologia: Unidade 1','Introdução aos conteúdos da unidade temática 1 do programa.','2026-11-05','2026-11-26 14:20:39','2026-11-26 14:20:39'),(46,42,'Biologia: Unidade 2','Introdução aos conteúdos da unidade temática 2 do programa.','2026-11-12','2026-11-26 14:20:39','2026-11-26 14:20:39'),(47,42,'Biologia: Unidade 3','Introdução aos conteúdos da unidade temática 3 do programa.','2026-11-19','2026-11-26 14:20:39','2026-11-26 14:20:39'),(48,42,'Biologia: Unidade 4','Introdução aos conteúdos da unidade temática 4 do programa.','2026-11-28','2026-11-26 14:20:39','2026-11-26 14:20:39');
/*!40000 ALTER TABLE `aulas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ausencias`
--

DROP TABLE IF EXISTS `ausencias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ausencias` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `funcionario_id` bigint unsigned NOT NULL,
  `tipo` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `inicio` date NOT NULL,
  `fim` date NOT NULL,
  `dias` smallint unsigned NOT NULL,
  `motivo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pedida',
  `decidido_por` bigint unsigned DEFAULT NULL,
  `decidido_em` datetime DEFAULT NULL,
  `observacao_decisao` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ausencias_escola_id_foreign` (`escola_id`),
  KEY `ausencias_funcionario_id_foreign` (`funcionario_id`),
  KEY `ausencias_decidido_por_foreign` (`decidido_por`),
  KEY `ausencias_user_id_foreign` (`user_id`),
  CONSTRAINT `ausencias_decidido_por_foreign` FOREIGN KEY (`decidido_por`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ausencias_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `ausencias_funcionario_id_foreign` FOREIGN KEY (`funcionario_id`) REFERENCES `funcionarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ausencias_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ausencias`
--

LOCK TABLES `ausencias` WRITE;
/*!40000 ALTER TABLE `ausencias` DISABLE KEYS */;
/*!40000 ALTER TABLE `ausencias` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `avaliacoes_caa`
--

DROP TABLE IF EXISTS `avaliacoes_caa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `avaliacoes_caa` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `modulo_id` bigint unsigned NOT NULL,
  `aluno_id` bigint unsigned NOT NULL,
  `data` date NOT NULL,
  `nota` decimal(4,1) DEFAULT NULL,
  `observacoes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `resultado_entregue_em` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `avaliacoes_caa_modulo_id_aluno_id_unique` (`modulo_id`,`aluno_id`),
  KEY `avaliacoes_caa_escola_id_foreign` (`escola_id`),
  KEY `avaliacoes_caa_aluno_id_foreign` (`aluno_id`),
  CONSTRAINT `avaliacoes_caa_aluno_id_foreign` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `avaliacoes_caa_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `avaliacoes_caa_modulo_id_foreign` FOREIGN KEY (`modulo_id`) REFERENCES `modulos_caa` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `avaliacoes_caa`
--

LOCK TABLES `avaliacoes_caa` WRITE;
/*!40000 ALTER TABLE `avaliacoes_caa` DISABLE KEYS */;
/*!40000 ALTER TABLE `avaliacoes_caa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `avaliacoes_desempenho`
--

DROP TABLE IF EXISTS `avaliacoes_desempenho`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `avaliacoes_desempenho` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `professor_id` bigint unsigned DEFAULT NULL,
  `funcionario_id` bigint unsigned DEFAULT NULL,
  `ano` smallint unsigned NOT NULL,
  `trimestre` tinyint unsigned DEFAULT NULL,
  `criterios` json NOT NULL,
  `classificacao` decimal(4,1) NOT NULL,
  `mencao` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pontos_fortes` text COLLATE utf8mb4_unicode_ci,
  `a_melhorar` text COLLATE utf8mb4_unicode_ci,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'concluida',
  `avaliador_id` bigint unsigned DEFAULT NULL,
  `homologado_por` bigint unsigned DEFAULT NULL,
  `homologado_em` timestamp NULL DEFAULT NULL,
  `premiado` tinyint(1) NOT NULL DEFAULT '0',
  `premio` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `comentario_avaliado` text COLLATE utf8mb4_unicode_ci,
  `visto_em` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `avaliacoes_desempenho_escola_id_foreign` (`escola_id`),
  KEY `avaliacoes_desempenho_professor_id_foreign` (`professor_id`),
  KEY `avaliacoes_desempenho_funcionario_id_foreign` (`funcionario_id`),
  KEY `avaliacoes_desempenho_avaliador_id_foreign` (`avaliador_id`),
  KEY `avaliacoes_desempenho_homologado_por_foreign` (`homologado_por`),
  CONSTRAINT `avaliacoes_desempenho_avaliador_id_foreign` FOREIGN KEY (`avaliador_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `avaliacoes_desempenho_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `avaliacoes_desempenho_funcionario_id_foreign` FOREIGN KEY (`funcionario_id`) REFERENCES `funcionarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `avaliacoes_desempenho_homologado_por_foreign` FOREIGN KEY (`homologado_por`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `avaliacoes_desempenho_professor_id_foreign` FOREIGN KEY (`professor_id`) REFERENCES `professores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `avaliacoes_desempenho`
--

LOCK TABLES `avaliacoes_desempenho` WRITE;
/*!40000 ALTER TABLE `avaliacoes_desempenho` DISABLE KEYS */;
/*!40000 ALTER TABLE `avaliacoes_desempenho` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bens`
--

DROP TABLE IF EXISTS `bens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `codigo` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `categoria` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `localizacao` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'bom',
  `data_aquisicao` date DEFAULT NULL,
  `valor_aquisicao` decimal(14,2) DEFAULT NULL,
  `fornecedor` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `numero_serie` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `responsavel` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bens_escola_id_codigo_unique` (`escola_id`,`codigo`),
  CONSTRAINT `bens_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bens`
--

LOCK TABLES `bens` WRITE;
/*!40000 ALTER TABLE `bens` DISABLE KEYS */;
INSERT INTO `bens` VALUES (1,1,'INV-0001','Carteira dupla','Mobiliário','Sala 1','bom','2024-11-26',2500.00,NULL,NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(2,1,'INV-0002','Computador portátil','Equipamento informático','Secretaria','bom','2024-11-26',35000.00,NULL,NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(3,1,'INV-0003','Projector multimédia','Equipamento informático','Sala de reuniões','avariado','2024-11-26',28000.00,NULL,NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(4,1,'INV-0004','Microscópio','Equipamento de laboratório','Laboratório','bom','2024-11-26',15000.00,NULL,NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48');
/*!40000 ALTER TABLE `bens` ENABLE KEYS */;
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
INSERT INTO `cache` VALUES ('siga-cache-12749591875fc7de94aad4c5ea4918b8','i:1;',1795720001),('siga-cache-12749591875fc7de94aad4c5ea4918b8:timer','i:1795720001;',1795720001),('siga-cache-722fb25d9de14ab8c43f4c261024e730','i:1;',1795712589),('siga-cache-722fb25d9de14ab8c43f4c261024e730:timer','i:1795712589;',1795712589),('siga-cache-88f7e5794f7aaf1d38f50616b9480828','i:1;',1795715348),('siga-cache-88f7e5794f7aaf1d38f50616b9480828:timer','i:1795715348;',1795715348),('siga-cache-9d5d409155f7e17dc8f81a73ccd39eb5','i:1;',1795712905),('siga-cache-9d5d409155f7e17dc8f81a73ccd39eb5:timer','i:1795712905;',1795712905),('siga-cache-b7c1d0d0aa629a439b121e57d2cd45e7','i:1;',1795712891),('siga-cache-b7c1d0d0aa629a439b121e57d2cd45e7:timer','i:1795712891;',1795712891),('siga-cache-ba2031747673bd40dfaeb5449505410d','i:1;',1795719346),('siga-cache-ba2031747673bd40dfaeb5449505410d:timer','i:1795719346;',1795719346),('siga-cache-comparativo.1','a:9:{s:2:\"id\";i:1;s:4:\"nome\";s:36:\"Escola Secundária de Demonstração\";s:6:\"alunos\";i:80;s:6:\"turmas\";i:4;s:11:\"professores\";i:12;s:9:\"positivas\";d:75.3;s:5:\"media\";d:12.3;s:11:\"assiduidade\";d:83.8;s:8:\"cobranca\";d:31.5;}',1795719701),('siga-cache-comparativo.3','a:9:{s:2:\"id\";i:3;s:4:\"nome\";s:40:\"Escola Secundária Comunitária de Boane\";s:6:\"alunos\";i:0;s:6:\"turmas\";i:0;s:11:\"professores\";i:0;s:9:\"positivas\";N;s:5:\"media\";N;s:11:\"assiduidade\";N;s:8:\"cobranca\";N;}',1795719701),('siga-cache-painel.aproveitamento.1.1','a:4:{i:0;a:5:{s:5:\"turma\";s:6:\"10ª A\";s:6:\"alunos\";i:20;s:9:\"positivas\";s:3:\"80%\";s:4:\"alto\";i:0;s:5:\"medio\";i:10;}i:1;a:5:{s:5:\"turma\";s:6:\"10ª B\";s:6:\"alunos\";i:20;s:9:\"positivas\";s:3:\"75%\";s:4:\"alto\";i:0;s:5:\"medio\";i:13;}i:2;a:5:{s:5:\"turma\";s:6:\"11ª A\";s:6:\"alunos\";i:20;s:9:\"positivas\";s:3:\"80%\";s:4:\"alto\";i:0;s:5:\"medio\";i:10;}i:3;a:5:{s:5:\"turma\";s:6:\"12ª A\";s:6:\"alunos\";i:20;s:9:\"positivas\";s:3:\"60%\";s:4:\"alto\";i:2;s:5:\"medio\";i:14;}}',1795719887),('siga-cache-painel.aproveitamento.3.1','a:0:{}',1795713403),('siga-cache-painel.risco.1.1.escola','a:49:{i:0;a:9:{s:6:\"numero\";i:14;s:8:\"aluno_id\";i:68;s:4:\"nome\";s:18:\"Rui Chissano Tembe\";s:5:\"media\";d:7.7;s:9:\"negativas\";a:3:{i:0;s:8:\"Biologia\";i:1;s:11:\"Matemática\";i:2;s:10:\"Português\";}s:6:\"faltas\";i:3;s:5:\"risco\";s:4:\"alto\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:1;a:9:{s:6:\"numero\";i:19;s:8:\"aluno_id\";i:78;s:4:\"nome\";s:22:\"Valter Nhantumbo Langa\";s:5:\"media\";d:8.1;s:9:\"negativas\";a:3:{i:0;s:8:\"Biologia\";i:1;s:11:\"Matemática\";i:2;s:10:\"Português\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:4:\"alto\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:2;a:9:{s:6:\"numero\";i:4;s:8:\"aluno_id\";i:6;s:4:\"nome\";s:23:\"Celso Mucavele Matsinhe\";s:5:\"media\";d:10.4;s:9:\"negativas\";a:2:{i:0;s:11:\"Matemática\";i:1;s:10:\"Português\";}s:6:\"faltas\";i:0;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:1;s:5:\"turma\";s:6:\"10ª A\";}i:3;a:9:{s:6:\"numero\";i:7;s:8:\"aluno_id\";i:17;s:4:\"nome\";s:25:\"Esperança Sitoe Mondlane\";s:5:\"media\";d:10.1;s:9:\"negativas\";a:2:{i:0;s:11:\"Matemática\";i:1;s:10:\"Português\";}s:6:\"faltas\";i:0;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:1;s:5:\"turma\";s:6:\"10ª A\";}i:4;a:9:{s:6:\"numero\";i:9;s:8:\"aluno_id\";i:21;s:4:\"nome\";s:24:\"Isabel Mucavele Chissano\";s:5:\"media\";d:10.8;s:9:\"negativas\";a:2:{i:0;s:11:\"Matemática\";i:1;s:10:\"Português\";}s:6:\"faltas\";i:0;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:5;a:9:{s:6:\"numero\";i:10;s:8:\"aluno_id\";i:33;s:4:\"nome\";s:22:\"Isabel Muianga Muianga\";s:5:\"media\";d:8.3;s:9:\"negativas\";a:2:{i:0;s:8:\"Biologia\";i:1;s:10:\"Português\";}s:6:\"faltas\";i:0;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:6;a:9:{s:6:\"numero\";i:2;s:8:\"aluno_id\";i:54;s:4:\"nome\";s:22:\"Carlos Massinga Novela\";s:5:\"media\";d:9.9;s:9:\"negativas\";a:2:{i:0;s:11:\"Matemática\";i:1;s:10:\"Português\";}s:6:\"faltas\";i:4;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:3;s:5:\"turma\";s:6:\"11ª A\";}i:7;a:9:{s:6:\"numero\";i:13;s:8:\"aluno_id\";i:49;s:4:\"nome\";s:26:\"Luísa Nhantumbo Nhantumbo\";s:5:\"media\";d:10;s:9:\"negativas\";a:2:{i:0;s:11:\"Matemática\";i:1;s:10:\"Português\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:3;s:5:\"turma\";s:6:\"11ª A\";}i:8;a:9:{s:6:\"numero\";i:2;s:8:\"aluno_id\";i:66;s:4:\"nome\";s:24:\"Carlos Mabunda Nhantumbo\";s:5:\"media\";d:10.2;s:9:\"negativas\";a:2:{i:0;s:11:\"Matemática\";i:1;s:10:\"Português\";}s:6:\"faltas\";i:3;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:9;a:9:{s:6:\"numero\";i:8;s:8:\"aluno_id\";i:63;s:4:\"nome\";s:22:\"Hortência Cumbe Cumbe\";s:5:\"media\";d:9.3;s:9:\"negativas\";a:2:{i:0;s:8:\"Biologia\";i:1;s:11:\"Matemática\";}s:6:\"faltas\";i:3;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:10;a:9:{s:6:\"numero\";i:9;s:8:\"aluno_id\";i:76;s:4:\"nome\";s:23:\"Jaime Chissano Mucavele\";s:5:\"media\";d:9.7;s:9:\"negativas\";a:2:{i:0;s:8:\"Biologia\";i:1;s:10:\"Português\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:11;a:9:{s:6:\"numero\";i:16;s:8:\"aluno_id\";i:65;s:4:\"nome\";s:20:\"Sónia Langa Uamusse\";s:5:\"media\";d:9.9;s:9:\"negativas\";a:2:{i:0;s:8:\"Biologia\";i:1;s:11:\"Matemática\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:12;a:9:{s:6:\"numero\";i:1;s:8:\"aluno_id\";i:4;s:4:\"nome\";s:22:\"Carlos Nhantumbo Cossa\";s:5:\"media\";d:11.4;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:1;s:5:\"turma\";s:6:\"10ª A\";}i:13;a:9:{s:6:\"numero\";i:2;s:8:\"aluno_id\";i:5;s:4:\"nome\";s:19:\"Celeste Sitoe Tembe\";s:5:\"media\";d:11.8;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:1;s:5:\"turma\";s:6:\"10ª A\";}i:14;a:9:{s:6:\"numero\";i:5;s:8:\"aluno_id\";i:10;s:4:\"nome\";s:16:\"Edson Cossa Bila\";s:5:\"media\";d:13.1;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:1;s:5:\"turma\";s:6:\"10ª A\";}i:15;a:9:{s:6:\"numero\";i:6;s:8:\"aluno_id\";i:18;s:4:\"nome\";s:17:\"Edson Cumbe Cossa\";s:5:\"media\";d:10.3;s:9:\"negativas\";a:1:{i:0;s:8:\"Biologia\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:1;s:5:\"turma\";s:6:\"10ª A\";}i:16;a:9:{s:6:\"numero\";i:12;s:8:\"aluno_id\";i:8;s:4:\"nome\";s:25:\"Manuel Chissano Macuácua\";s:5:\"media\";d:10.9;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:1;s:5:\"turma\";s:6:\"10ª A\";}i:17;a:9:{s:6:\"numero\";i:15;s:8:\"aluno_id\";i:20;s:4:\"nome\";s:19:\"Paulo Cumbe Uamusse\";s:5:\"media\";d:11.9;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:1;s:5:\"turma\";s:6:\"10ª A\";}i:18;a:9:{s:6:\"numero\";i:16;s:8:\"aluno_id\";i:19;s:4:\"nome\";s:18:\"Sónia Cumbe Sitoe\";s:5:\"media\";d:14;s:9:\"negativas\";a:1:{i:0;s:8:\"Biologia\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:1;s:5:\"turma\";s:6:\"10ª A\";}i:19;a:9:{s:6:\"numero\";i:19;s:8:\"aluno_id\";i:16;s:4:\"nome\";s:21:\"Valter Mucavele Cossa\";s:5:\"media\";d:11.9;s:9:\"negativas\";a:1:{i:0;s:8:\"Biologia\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:1;s:5:\"turma\";s:6:\"10ª A\";}i:20;a:9:{s:6:\"numero\";i:3;s:8:\"aluno_id\";i:29;s:4:\"nome\";s:27:\"Esperança Muianga Mucavele\";s:5:\"media\";d:12.4;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:21;a:9:{s:6:\"numero\";i:4;s:8:\"aluno_id\";i:37;s:4:\"nome\";s:25:\"Felismina Mabunda Chambal\";s:5:\"media\";d:11.9;s:9:\"negativas\";a:1:{i:0;s:8:\"Biologia\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:22;a:9:{s:6:\"numero\";i:5;s:8:\"aluno_id\";i:27;s:4:\"nome\";s:23:\"Hortência Bila Mabunda\";s:5:\"media\";d:11.6;s:9:\"negativas\";a:1:{i:0;s:8:\"Biologia\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:23;a:9:{s:6:\"numero\";i:6;s:8:\"aluno_id\";i:28;s:4:\"nome\";s:26:\"Inácio Nhantumbo Massinga\";s:5:\"media\";d:12.2;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:24;a:9:{s:6:\"numero\";i:7;s:8:\"aluno_id\";i:23;s:4:\"nome\";s:19:\"Isabel Chambal Bila\";s:5:\"media\";d:11.1;s:9:\"negativas\";a:1:{i:0;s:8:\"Biologia\";}s:6:\"faltas\";i:0;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:25;a:9:{s:6:\"numero\";i:11;s:8:\"aluno_id\";i:34;s:4:\"nome\";s:20:\"Nelson Zimba Mabunda\";s:5:\"media\";d:12.4;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:26;a:9:{s:6:\"numero\";i:13;s:8:\"aluno_id\";i:35;s:4:\"nome\";s:19:\"Palmira Cossa Langa\";s:5:\"media\";d:12.2;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:27;a:9:{s:6:\"numero\";i:15;s:8:\"aluno_id\";i:38;s:4:\"nome\";s:21:\"Paulo Sitoe Macuácua\";s:5:\"media\";d:13;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:28;a:9:{s:6:\"numero\";i:16;s:8:\"aluno_id\";i:24;s:4:\"nome\";s:17:\"Rui Cossa Muianga\";s:5:\"media\";d:12.9;s:9:\"negativas\";a:1:{i:0;s:8:\"Biologia\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:29;a:9:{s:6:\"numero\";i:17;s:8:\"aluno_id\";i:30;s:4:\"nome\";s:21:\"Samuel Cumbe Mondlane\";s:5:\"media\";d:11;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:30;a:9:{s:6:\"numero\";i:19;s:8:\"aluno_id\";i:26;s:4:\"nome\";s:24:\"Zacarias Machava Chambal\";s:5:\"media\";d:11.9;s:9:\"negativas\";a:1:{i:0;s:8:\"Biologia\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:31;a:9:{s:6:\"numero\";i:1;s:8:\"aluno_id\";i:46;s:4:\"nome\";s:18:\"Carlos Langa Sitoe\";s:5:\"media\";d:10.1;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:3;s:5:\"turma\";s:6:\"11ª A\";}i:32;a:9:{s:6:\"numero\";i:4;s:8:\"aluno_id\";i:44;s:4:\"nome\";s:22:\"Celso Mabunda Mucavele\";s:5:\"media\";d:11;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:3;s:5:\"turma\";s:6:\"11ª A\";}i:33;a:9:{s:6:\"numero\";i:6;s:8:\"aluno_id\";i:48;s:4:\"nome\";s:19:\"Edson Tembe Uamusse\";s:5:\"media\";d:10.9;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:3;s:5:\"turma\";s:6:\"11ª A\";}i:34;a:9:{s:6:\"numero\";i:9;s:8:\"aluno_id\";i:60;s:4:\"nome\";s:22:\"Gildo Muianga Mondlane\";s:5:\"media\";d:11.8;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:3;s:5:\"turma\";s:6:\"11ª A\";}i:35;a:9:{s:6:\"numero\";i:11;s:8:\"aluno_id\";i:41;s:4:\"nome\";s:21:\"Isabel Matsinhe Cumbe\";s:5:\"media\";d:13.6;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:3;s:5:\"turma\";s:6:\"11ª A\";}i:36;a:9:{s:6:\"numero\";i:14;s:8:\"aluno_id\";i:58;s:4:\"nome\";s:23:\"Manuel Chissano Mabunda\";s:5:\"media\";d:11.1;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:0;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:3;s:5:\"turma\";s:6:\"11ª A\";}i:37;a:9:{s:6:\"numero\";i:17;s:8:\"aluno_id\";i:43;s:4:\"nome\";s:24:\"Sónia Matsinhe Massinga\";s:5:\"media\";d:11;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:3;s:5:\"turma\";s:6:\"11ª A\";}i:38;a:9:{s:6:\"numero\";i:18;s:8:\"aluno_id\";i:55;s:4:\"nome\";s:21:\"Sónia Mucavele Sitoe\";s:5:\"media\";d:9.6;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:0;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:3;s:5:\"turma\";s:6:\"11ª A\";}i:39;a:9:{s:6:\"numero\";i:1;s:8:\"aluno_id\";i:69;s:4:\"nome\";s:24:\"Albertina Sitoe Mondlane\";s:5:\"media\";d:12;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:40;a:9:{s:6:\"numero\";i:4;s:8:\"aluno_id\";i:67;s:4:\"nome\";s:19:\"Dércia Tembe Cossa\";s:5:\"media\";d:12.4;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:41;a:9:{s:6:\"numero\";i:5;s:8:\"aluno_id\";i:75;s:4:\"nome\";s:26:\"Esperança Chambal Chambal\";s:5:\"media\";d:12.3;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:0;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:42;a:9:{s:6:\"numero\";i:6;s:8:\"aluno_id\";i:71;s:4:\"nome\";s:18:\"Graça Cumbe Sitoe\";s:5:\"media\";d:12;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:43;a:9:{s:6:\"numero\";i:7;s:8:\"aluno_id\";i:79;s:4:\"nome\";s:20:\"Graça Langa Uamusse\";s:5:\"media\";d:13.2;s:9:\"negativas\";a:1:{i:0;s:8:\"Biologia\";}s:6:\"faltas\";i:0;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:44;a:9:{s:6:\"numero\";i:10;s:8:\"aluno_id\";i:73;s:4:\"nome\";s:20:\"Luísa Cossa Machava\";s:5:\"media\";d:12.1;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:0;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:45;a:9:{s:6:\"numero\";i:12;s:8:\"aluno_id\";i:64;s:4:\"nome\";s:21:\"Nelson Matsinhe Zimba\";s:5:\"media\";d:12.2;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:4;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:46;a:9:{s:6:\"numero\";i:13;s:8:\"aluno_id\";i:61;s:4:\"nome\";s:21:\"Palmira Tembe Uamusse\";s:5:\"media\";d:11.4;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:47;a:9:{s:6:\"numero\";i:17;s:8:\"aluno_id\";i:77;s:4:\"nome\";s:23:\"Sónia Massinga Mabunda\";s:5:\"media\";d:10.7;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:3;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:48;a:9:{s:6:\"numero\";i:20;s:8:\"aluno_id\";i:74;s:4:\"nome\";s:20:\"Valter Uamusse Langa\";s:5:\"media\";d:12.4;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}}',1795719887),('siga-cache-painel.risco.1.1.professor6','a:49:{i:0;a:9:{s:6:\"numero\";i:14;s:8:\"aluno_id\";i:68;s:4:\"nome\";s:18:\"Rui Chissano Tembe\";s:5:\"media\";d:7.7;s:9:\"negativas\";a:3:{i:0;s:8:\"Biologia\";i:1;s:11:\"Matemática\";i:2;s:10:\"Português\";}s:6:\"faltas\";i:3;s:5:\"risco\";s:4:\"alto\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:1;a:9:{s:6:\"numero\";i:19;s:8:\"aluno_id\";i:78;s:4:\"nome\";s:22:\"Valter Nhantumbo Langa\";s:5:\"media\";d:8.1;s:9:\"negativas\";a:3:{i:0;s:8:\"Biologia\";i:1;s:11:\"Matemática\";i:2;s:10:\"Português\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:4:\"alto\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:2;a:9:{s:6:\"numero\";i:4;s:8:\"aluno_id\";i:6;s:4:\"nome\";s:23:\"Celso Mucavele Matsinhe\";s:5:\"media\";d:10.4;s:9:\"negativas\";a:2:{i:0;s:11:\"Matemática\";i:1;s:10:\"Português\";}s:6:\"faltas\";i:0;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:1;s:5:\"turma\";s:6:\"10ª A\";}i:3;a:9:{s:6:\"numero\";i:7;s:8:\"aluno_id\";i:17;s:4:\"nome\";s:25:\"Esperança Sitoe Mondlane\";s:5:\"media\";d:10.1;s:9:\"negativas\";a:2:{i:0;s:11:\"Matemática\";i:1;s:10:\"Português\";}s:6:\"faltas\";i:0;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:1;s:5:\"turma\";s:6:\"10ª A\";}i:4;a:9:{s:6:\"numero\";i:9;s:8:\"aluno_id\";i:21;s:4:\"nome\";s:24:\"Isabel Mucavele Chissano\";s:5:\"media\";d:10.8;s:9:\"negativas\";a:2:{i:0;s:11:\"Matemática\";i:1;s:10:\"Português\";}s:6:\"faltas\";i:0;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:5;a:9:{s:6:\"numero\";i:10;s:8:\"aluno_id\";i:33;s:4:\"nome\";s:22:\"Isabel Muianga Muianga\";s:5:\"media\";d:8.3;s:9:\"negativas\";a:2:{i:0;s:8:\"Biologia\";i:1;s:10:\"Português\";}s:6:\"faltas\";i:0;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:6;a:9:{s:6:\"numero\";i:2;s:8:\"aluno_id\";i:54;s:4:\"nome\";s:22:\"Carlos Massinga Novela\";s:5:\"media\";d:9.9;s:9:\"negativas\";a:2:{i:0;s:11:\"Matemática\";i:1;s:10:\"Português\";}s:6:\"faltas\";i:4;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:3;s:5:\"turma\";s:6:\"11ª A\";}i:7;a:9:{s:6:\"numero\";i:13;s:8:\"aluno_id\";i:49;s:4:\"nome\";s:26:\"Luísa Nhantumbo Nhantumbo\";s:5:\"media\";d:10;s:9:\"negativas\";a:2:{i:0;s:11:\"Matemática\";i:1;s:10:\"Português\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:3;s:5:\"turma\";s:6:\"11ª A\";}i:8;a:9:{s:6:\"numero\";i:2;s:8:\"aluno_id\";i:66;s:4:\"nome\";s:24:\"Carlos Mabunda Nhantumbo\";s:5:\"media\";d:10.2;s:9:\"negativas\";a:2:{i:0;s:11:\"Matemática\";i:1;s:10:\"Português\";}s:6:\"faltas\";i:3;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:9;a:9:{s:6:\"numero\";i:8;s:8:\"aluno_id\";i:63;s:4:\"nome\";s:22:\"Hortência Cumbe Cumbe\";s:5:\"media\";d:9.3;s:9:\"negativas\";a:2:{i:0;s:8:\"Biologia\";i:1;s:11:\"Matemática\";}s:6:\"faltas\";i:3;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:10;a:9:{s:6:\"numero\";i:9;s:8:\"aluno_id\";i:76;s:4:\"nome\";s:23:\"Jaime Chissano Mucavele\";s:5:\"media\";d:9.7;s:9:\"negativas\";a:2:{i:0;s:8:\"Biologia\";i:1;s:10:\"Português\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:11;a:9:{s:6:\"numero\";i:16;s:8:\"aluno_id\";i:65;s:4:\"nome\";s:20:\"Sónia Langa Uamusse\";s:5:\"media\";d:9.9;s:9:\"negativas\";a:2:{i:0;s:8:\"Biologia\";i:1;s:11:\"Matemática\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:12;a:9:{s:6:\"numero\";i:1;s:8:\"aluno_id\";i:4;s:4:\"nome\";s:22:\"Carlos Nhantumbo Cossa\";s:5:\"media\";d:11.4;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:1;s:5:\"turma\";s:6:\"10ª A\";}i:13;a:9:{s:6:\"numero\";i:2;s:8:\"aluno_id\";i:5;s:4:\"nome\";s:19:\"Celeste Sitoe Tembe\";s:5:\"media\";d:11.8;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:1;s:5:\"turma\";s:6:\"10ª A\";}i:14;a:9:{s:6:\"numero\";i:5;s:8:\"aluno_id\";i:10;s:4:\"nome\";s:16:\"Edson Cossa Bila\";s:5:\"media\";d:13.1;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:1;s:5:\"turma\";s:6:\"10ª A\";}i:15;a:9:{s:6:\"numero\";i:6;s:8:\"aluno_id\";i:18;s:4:\"nome\";s:17:\"Edson Cumbe Cossa\";s:5:\"media\";d:10.3;s:9:\"negativas\";a:1:{i:0;s:8:\"Biologia\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:1;s:5:\"turma\";s:6:\"10ª A\";}i:16;a:9:{s:6:\"numero\";i:12;s:8:\"aluno_id\";i:8;s:4:\"nome\";s:25:\"Manuel Chissano Macuácua\";s:5:\"media\";d:10.9;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:1;s:5:\"turma\";s:6:\"10ª A\";}i:17;a:9:{s:6:\"numero\";i:15;s:8:\"aluno_id\";i:20;s:4:\"nome\";s:19:\"Paulo Cumbe Uamusse\";s:5:\"media\";d:11.9;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:1;s:5:\"turma\";s:6:\"10ª A\";}i:18;a:9:{s:6:\"numero\";i:16;s:8:\"aluno_id\";i:19;s:4:\"nome\";s:18:\"Sónia Cumbe Sitoe\";s:5:\"media\";d:14;s:9:\"negativas\";a:1:{i:0;s:8:\"Biologia\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:1;s:5:\"turma\";s:6:\"10ª A\";}i:19;a:9:{s:6:\"numero\";i:19;s:8:\"aluno_id\";i:16;s:4:\"nome\";s:21:\"Valter Mucavele Cossa\";s:5:\"media\";d:11.9;s:9:\"negativas\";a:1:{i:0;s:8:\"Biologia\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:1;s:5:\"turma\";s:6:\"10ª A\";}i:20;a:9:{s:6:\"numero\";i:3;s:8:\"aluno_id\";i:29;s:4:\"nome\";s:27:\"Esperança Muianga Mucavele\";s:5:\"media\";d:12.4;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:21;a:9:{s:6:\"numero\";i:4;s:8:\"aluno_id\";i:37;s:4:\"nome\";s:25:\"Felismina Mabunda Chambal\";s:5:\"media\";d:11.9;s:9:\"negativas\";a:1:{i:0;s:8:\"Biologia\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:22;a:9:{s:6:\"numero\";i:5;s:8:\"aluno_id\";i:27;s:4:\"nome\";s:23:\"Hortência Bila Mabunda\";s:5:\"media\";d:11.6;s:9:\"negativas\";a:1:{i:0;s:8:\"Biologia\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:23;a:9:{s:6:\"numero\";i:6;s:8:\"aluno_id\";i:28;s:4:\"nome\";s:26:\"Inácio Nhantumbo Massinga\";s:5:\"media\";d:12.2;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:24;a:9:{s:6:\"numero\";i:7;s:8:\"aluno_id\";i:23;s:4:\"nome\";s:19:\"Isabel Chambal Bila\";s:5:\"media\";d:11.1;s:9:\"negativas\";a:1:{i:0;s:8:\"Biologia\";}s:6:\"faltas\";i:0;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:25;a:9:{s:6:\"numero\";i:11;s:8:\"aluno_id\";i:34;s:4:\"nome\";s:20:\"Nelson Zimba Mabunda\";s:5:\"media\";d:12.4;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:26;a:9:{s:6:\"numero\";i:13;s:8:\"aluno_id\";i:35;s:4:\"nome\";s:19:\"Palmira Cossa Langa\";s:5:\"media\";d:12.2;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:27;a:9:{s:6:\"numero\";i:15;s:8:\"aluno_id\";i:38;s:4:\"nome\";s:21:\"Paulo Sitoe Macuácua\";s:5:\"media\";d:13;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:28;a:9:{s:6:\"numero\";i:16;s:8:\"aluno_id\";i:24;s:4:\"nome\";s:17:\"Rui Cossa Muianga\";s:5:\"media\";d:12.9;s:9:\"negativas\";a:1:{i:0;s:8:\"Biologia\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:29;a:9:{s:6:\"numero\";i:17;s:8:\"aluno_id\";i:30;s:4:\"nome\";s:21:\"Samuel Cumbe Mondlane\";s:5:\"media\";d:11;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:30;a:9:{s:6:\"numero\";i:19;s:8:\"aluno_id\";i:26;s:4:\"nome\";s:24:\"Zacarias Machava Chambal\";s:5:\"media\";d:11.9;s:9:\"negativas\";a:1:{i:0;s:8:\"Biologia\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:2;s:5:\"turma\";s:6:\"10ª B\";}i:31;a:9:{s:6:\"numero\";i:1;s:8:\"aluno_id\";i:46;s:4:\"nome\";s:18:\"Carlos Langa Sitoe\";s:5:\"media\";d:10.1;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:3;s:5:\"turma\";s:6:\"11ª A\";}i:32;a:9:{s:6:\"numero\";i:4;s:8:\"aluno_id\";i:44;s:4:\"nome\";s:22:\"Celso Mabunda Mucavele\";s:5:\"media\";d:11;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:3;s:5:\"turma\";s:6:\"11ª A\";}i:33;a:9:{s:6:\"numero\";i:6;s:8:\"aluno_id\";i:48;s:4:\"nome\";s:19:\"Edson Tembe Uamusse\";s:5:\"media\";d:10.9;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:3;s:5:\"turma\";s:6:\"11ª A\";}i:34;a:9:{s:6:\"numero\";i:9;s:8:\"aluno_id\";i:60;s:4:\"nome\";s:22:\"Gildo Muianga Mondlane\";s:5:\"media\";d:11.8;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:3;s:5:\"turma\";s:6:\"11ª A\";}i:35;a:9:{s:6:\"numero\";i:11;s:8:\"aluno_id\";i:41;s:4:\"nome\";s:21:\"Isabel Matsinhe Cumbe\";s:5:\"media\";d:13.6;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:3;s:5:\"turma\";s:6:\"11ª A\";}i:36;a:9:{s:6:\"numero\";i:14;s:8:\"aluno_id\";i:58;s:4:\"nome\";s:23:\"Manuel Chissano Mabunda\";s:5:\"media\";d:11.1;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:0;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:3;s:5:\"turma\";s:6:\"11ª A\";}i:37;a:9:{s:6:\"numero\";i:17;s:8:\"aluno_id\";i:43;s:4:\"nome\";s:24:\"Sónia Matsinhe Massinga\";s:5:\"media\";d:11;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:3;s:5:\"turma\";s:6:\"11ª A\";}i:38;a:9:{s:6:\"numero\";i:18;s:8:\"aluno_id\";i:55;s:4:\"nome\";s:21:\"Sónia Mucavele Sitoe\";s:5:\"media\";d:9.6;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:0;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:3;s:5:\"turma\";s:6:\"11ª A\";}i:39;a:9:{s:6:\"numero\";i:1;s:8:\"aluno_id\";i:69;s:4:\"nome\";s:24:\"Albertina Sitoe Mondlane\";s:5:\"media\";d:12;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:40;a:9:{s:6:\"numero\";i:4;s:8:\"aluno_id\";i:67;s:4:\"nome\";s:19:\"Dércia Tembe Cossa\";s:5:\"media\";d:12.4;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:41;a:9:{s:6:\"numero\";i:5;s:8:\"aluno_id\";i:75;s:4:\"nome\";s:26:\"Esperança Chambal Chambal\";s:5:\"media\";d:12.3;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:0;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:42;a:9:{s:6:\"numero\";i:6;s:8:\"aluno_id\";i:71;s:4:\"nome\";s:18:\"Graça Cumbe Sitoe\";s:5:\"media\";d:12;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:2;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:43;a:9:{s:6:\"numero\";i:7;s:8:\"aluno_id\";i:79;s:4:\"nome\";s:20:\"Graça Langa Uamusse\";s:5:\"media\";d:13.2;s:9:\"negativas\";a:1:{i:0;s:8:\"Biologia\";}s:6:\"faltas\";i:0;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:44;a:9:{s:6:\"numero\";i:10;s:8:\"aluno_id\";i:73;s:4:\"nome\";s:20:\"Luísa Cossa Machava\";s:5:\"media\";d:12.1;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:0;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:45;a:9:{s:6:\"numero\";i:12;s:8:\"aluno_id\";i:64;s:4:\"nome\";s:21:\"Nelson Matsinhe Zimba\";s:5:\"media\";d:12.2;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:4;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:46;a:9:{s:6:\"numero\";i:13;s:8:\"aluno_id\";i:61;s:4:\"nome\";s:21:\"Palmira Tembe Uamusse\";s:5:\"media\";d:11.4;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:47;a:9:{s:6:\"numero\";i:17;s:8:\"aluno_id\";i:77;s:4:\"nome\";s:23:\"Sónia Massinga Mabunda\";s:5:\"media\";d:10.7;s:9:\"negativas\";a:1:{i:0;s:10:\"Português\";}s:6:\"faltas\";i:3;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}i:48;a:9:{s:6:\"numero\";i:20;s:8:\"aluno_id\";i:74;s:4:\"nome\";s:20:\"Valter Uamusse Langa\";s:5:\"media\";d:12.4;s:9:\"negativas\";a:1:{i:0;s:11:\"Matemática\";}s:6:\"faltas\";i:1;s:5:\"risco\";s:5:\"medio\";s:8:\"turma_id\";i:4;s:5:\"turma\";s:6:\"12ª A\";}}',1795720542),('siga-cache-painel.risco.3.1.escola','a:0:{}',1795713403);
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
-- Table structure for table `candidaturas`
--

DROP TABLE IF EXISTS `candidaturas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `candidaturas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `vaga_id` bigint unsigned NOT NULL,
  `nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contacto` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cv_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nome_original` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'recebida',
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `funcionario_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `candidaturas_escola_id_foreign` (`escola_id`),
  KEY `candidaturas_vaga_id_foreign` (`vaga_id`),
  KEY `candidaturas_funcionario_id_foreign` (`funcionario_id`),
  CONSTRAINT `candidaturas_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `candidaturas_funcionario_id_foreign` FOREIGN KEY (`funcionario_id`) REFERENCES `funcionarios` (`id`) ON DELETE SET NULL,
  CONSTRAINT `candidaturas_vaga_id_foreign` FOREIGN KEY (`vaga_id`) REFERENCES `vagas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `candidaturas`
--

LOCK TABLES `candidaturas` WRITE;
/*!40000 ALTER TABLE `candidaturas` DISABLE KEYS */;
/*!40000 ALTER TABLE `candidaturas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ciclos_ensino`
--

DROP TABLE IF EXISTS `ciclos_ensino`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ciclos_ensino` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tipo_ensino_id` bigint unsigned NOT NULL,
  `ciclo` tinyint unsigned NOT NULL,
  `classe_inicial` tinyint unsigned NOT NULL,
  `classe_final` tinyint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ciclos_ensino_tipo_ensino_id_ciclo_unique` (`tipo_ensino_id`,`ciclo`),
  CONSTRAINT `ciclos_ensino_tipo_ensino_id_foreign` FOREIGN KEY (`tipo_ensino_id`) REFERENCES `tipos_ensino` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ciclos_ensino`
--

LOCK TABLES `ciclos_ensino` WRITE;
/*!40000 ALTER TABLE `ciclos_ensino` DISABLE KEYS */;
INSERT INTO `ciclos_ensino` VALUES (1,1,1,7,9,'2026-11-26 16:08:27','2026-11-26 16:08:27'),(2,1,2,10,12,'2026-11-26 16:08:27','2026-11-26 16:08:27');
/*!40000 ALTER TABLE `ciclos_ensino` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cobrancas`
--

DROP TABLE IF EXISTS `cobrancas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cobrancas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `aluno_id` bigint unsigned NOT NULL,
  `rubrica_id` bigint unsigned DEFAULT NULL,
  `descricao` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `referencia` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `valor` decimal(14,2) NOT NULL,
  `valor_pago` decimal(14,2) NOT NULL DEFAULT '0.00',
  `vencimento` date NOT NULL,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendente',
  `lembrete_em` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cobrancas_aluno_id_rubrica_id_referencia_unique` (`aluno_id`,`rubrica_id`,`referencia`),
  KEY `cobrancas_escola_id_foreign` (`escola_id`),
  KEY `cobrancas_rubrica_id_foreign` (`rubrica_id`),
  CONSTRAINT `cobrancas_aluno_id_foreign` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cobrancas_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `cobrancas_rubrica_id_foreign` FOREIGN KEY (`rubrica_id`) REFERENCES `rubricas` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=161 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cobrancas`
--

LOCK TABLES `cobrancas` WRITE;
/*!40000 ALTER TABLE `cobrancas` DISABLE KEYS */;
INSERT INTO `cobrancas` VALUES (1,1,1,1,'Propina mensal (2026-10)','2026-10',1500.00,1000.00,'2026-10-10','parcial',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:44'),(2,1,2,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:44'),(3,1,3,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(4,1,4,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:44'),(5,1,5,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:44'),(6,1,6,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(7,1,7,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:44'),(8,1,8,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:44'),(9,1,9,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(10,1,10,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:44'),(11,1,11,1,'Propina mensal (2026-10)','2026-10',1500.00,1000.00,'2026-10-10','parcial',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:45'),(12,1,12,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(13,1,13,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:45'),(14,1,14,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:45'),(15,1,15,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(16,1,16,1,'Propina mensal (2026-10)','2026-10',1500.00,1000.00,'2026-10-10','parcial',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:45'),(17,1,17,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:45'),(18,1,18,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(19,1,19,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:45'),(20,1,20,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:45'),(21,1,21,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(22,1,22,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:45'),(23,1,23,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:45'),(24,1,24,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(25,1,25,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:45'),(26,1,26,1,'Propina mensal (2026-10)','2026-10',1500.00,1000.00,'2026-10-10','parcial',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:45'),(27,1,27,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(28,1,28,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:45'),(29,1,29,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:45'),(30,1,30,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(31,1,31,1,'Propina mensal (2026-10)','2026-10',1500.00,1000.00,'2026-10-10','parcial',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:45'),(32,1,32,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:45'),(33,1,33,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(34,1,34,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:43','2026-11-26 14:20:45'),(35,1,35,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:46'),(36,1,36,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(37,1,37,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:46'),(38,1,38,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:46'),(39,1,39,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(40,1,40,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:46'),(41,1,41,1,'Propina mensal (2026-10)','2026-10',1500.00,1000.00,'2026-10-10','parcial',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:46'),(42,1,42,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(43,1,43,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:46'),(44,1,44,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:46'),(45,1,45,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(46,1,46,1,'Propina mensal (2026-10)','2026-10',1500.00,1000.00,'2026-10-10','parcial',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:46'),(47,1,47,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:46'),(48,1,48,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(49,1,49,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:46'),(50,1,50,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:46'),(51,1,51,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(52,1,52,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:46'),(53,1,53,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:47'),(54,1,54,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(55,1,55,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:47'),(56,1,56,1,'Propina mensal (2026-10)','2026-10',1500.00,1000.00,'2026-10-10','parcial',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:47'),(57,1,57,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(58,1,58,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:47'),(59,1,59,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:47'),(60,1,60,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(61,1,61,1,'Propina mensal (2026-10)','2026-10',1500.00,1000.00,'2026-10-10','parcial',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:47'),(62,1,62,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:47'),(63,1,63,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(64,1,64,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:47'),(65,1,65,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:47'),(66,1,66,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(67,1,67,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:47'),(68,1,68,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:47'),(69,1,69,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(70,1,70,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:47'),(71,1,71,1,'Propina mensal (2026-10)','2026-10',1500.00,1000.00,'2026-10-10','parcial',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:48'),(72,1,72,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(73,1,73,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:48'),(74,1,74,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:48'),(75,1,75,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(76,1,76,1,'Propina mensal (2026-10)','2026-10',1500.00,1000.00,'2026-10-10','parcial',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:48'),(77,1,77,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:48'),(78,1,78,1,'Propina mensal (2026-10)','2026-10',1500.00,0.00,'2026-10-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(79,1,79,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:48'),(80,1,80,1,'Propina mensal (2026-10)','2026-10',1500.00,1500.00,'2026-10-10','paga',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:48'),(81,1,1,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(82,1,2,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(83,1,3,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(84,1,4,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(85,1,5,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(86,1,6,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(87,1,7,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(88,1,8,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(89,1,9,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(90,1,10,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(91,1,11,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(92,1,12,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(93,1,13,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(94,1,14,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(95,1,15,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(96,1,16,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(97,1,17,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(98,1,18,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(99,1,19,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(100,1,20,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(101,1,21,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(102,1,22,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(103,1,23,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(104,1,24,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(105,1,25,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(106,1,26,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(107,1,27,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(108,1,28,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(109,1,29,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(110,1,30,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(111,1,31,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(112,1,32,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(113,1,33,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(114,1,34,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(115,1,35,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(116,1,36,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(117,1,37,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(118,1,38,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(119,1,39,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(120,1,40,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(121,1,41,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(122,1,42,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(123,1,43,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(124,1,44,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(125,1,45,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(126,1,46,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(127,1,47,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(128,1,48,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(129,1,49,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(130,1,50,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(131,1,51,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(132,1,52,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(133,1,53,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(134,1,54,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(135,1,55,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(136,1,56,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(137,1,57,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(138,1,58,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(139,1,59,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(140,1,60,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(141,1,61,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(142,1,62,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(143,1,63,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(144,1,64,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(145,1,65,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(146,1,66,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(147,1,67,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(148,1,68,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(149,1,69,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(150,1,70,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(151,1,71,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(152,1,72,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(153,1,73,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(154,1,74,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(155,1,75,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(156,1,76,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(157,1,77,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(158,1,78,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(159,1,79,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(160,1,80,1,'Propina mensal (2026-11)','2026-11',1500.00,0.00,'2026-11-10','pendente',NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44');
/*!40000 ALTER TABLE `cobrancas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `comunicacoes`
--

DROP TABLE IF EXISTS `comunicacoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `comunicacoes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `canal` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `assunto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mensagem` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `criterios` json NOT NULL,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendente',
  `total` int unsigned NOT NULL DEFAULT '0',
  `enviados` int unsigned NOT NULL DEFAULT '0',
  `falhados` int unsigned NOT NULL DEFAULT '0',
  `enviado_em` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `comunicacoes_escola_id_foreign` (`escola_id`),
  KEY `comunicacoes_user_id_foreign` (`user_id`),
  CONSTRAINT `comunicacoes_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `comunicacoes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=55 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `comunicacoes`
--

LOCK TABLES `comunicacoes` WRITE;
/*!40000 ALTER TABLE `comunicacoes` DISABLE KEYS */;
INSERT INTO `comunicacoes` VALUES (1,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 000,00 MT de Propina mensal (2026-10) (recibo R2026/00001). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [100, 20]}','pendente',2,0,0,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(2,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00002). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [21]}','pendente',1,0,0,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(3,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00003). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [23]}','pendente',1,0,0,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(4,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00004). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [24]}','pendente',1,0,0,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(5,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00005). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [26]}','pendente',1,0,0,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(6,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00006). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [27]}','pendente',1,0,0,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(7,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00007). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [29]}','pendente',1,0,0,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(8,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 000,00 MT de Propina mensal (2026-10) (recibo R2026/00008). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [30]}','pendente',1,0,0,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(9,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00009). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [32]}','pendente',1,0,0,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(10,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00010). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [33]}','pendente',1,0,0,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(11,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 000,00 MT de Propina mensal (2026-10) (recibo R2026/00011). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [35]}','pendente',1,0,0,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(12,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00012). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [36]}','pendente',1,0,0,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(13,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00013). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [38]}','pendente',1,0,0,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(14,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00014). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [39]}','pendente',1,0,0,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(15,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00015). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [41]}','pendente',1,0,0,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(16,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00016). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [42]}','pendente',1,0,0,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(17,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00017). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [44]}','pendente',1,0,0,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(18,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 000,00 MT de Propina mensal (2026-10) (recibo R2026/00018). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [45]}','pendente',1,0,0,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(19,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00019). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [47]}','pendente',1,0,0,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(20,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00020). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [48]}','pendente',1,0,0,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(21,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 000,00 MT de Propina mensal (2026-10) (recibo R2026/00021). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [50]}','pendente',1,0,0,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(22,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00022). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [51]}','pendente',1,0,0,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(23,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00023). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [53]}','pendente',1,0,0,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(24,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00024). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [54]}','pendente',1,0,0,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(25,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00025). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [56]}','pendente',1,0,0,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(26,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00026). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [57]}','pendente',1,0,0,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(27,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00027). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [59]}','pendente',1,0,0,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(28,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 000,00 MT de Propina mensal (2026-10) (recibo R2026/00028). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [100, 60]}','pendente',2,0,0,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(29,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00029). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [62]}','pendente',1,0,0,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(30,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00030). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [63]}','pendente',1,0,0,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(31,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 000,00 MT de Propina mensal (2026-10) (recibo R2026/00031). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [65]}','pendente',1,0,0,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(32,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00032). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [66]}','pendente',1,0,0,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(33,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00033). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [68]}','pendente',1,0,0,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(34,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00034). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [69]}','pendente',1,0,0,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(35,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00035). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [71]}','pendente',1,0,0,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(36,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00036). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [72]}','pendente',1,0,0,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(37,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00037). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [74]}','pendente',1,0,0,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(38,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 000,00 MT de Propina mensal (2026-10) (recibo R2026/00038). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [75]}','pendente',1,0,0,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(39,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00039). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [77]}','pendente',1,0,0,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(40,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00040). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [78]}','pendente',1,0,0,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(41,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 000,00 MT de Propina mensal (2026-10) (recibo R2026/00041). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [80]}','pendente',1,0,0,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(42,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00042). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [81]}','pendente',1,0,0,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(43,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00043). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [83]}','pendente',1,0,0,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(44,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00044). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [84]}','pendente',1,0,0,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(45,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00045). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [86]}','pendente',1,0,0,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(46,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00046). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [87]}','pendente',1,0,0,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(47,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00047). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [89]}','pendente',1,0,0,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(48,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 000,00 MT de Propina mensal (2026-10) (recibo R2026/00048). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [90]}','pendente',1,0,0,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(49,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00049). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [92]}','pendente',1,0,0,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(50,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00050). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [93]}','pendente',1,0,0,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(51,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 000,00 MT de Propina mensal (2026-10) (recibo R2026/00051). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [95]}','pendente',1,0,0,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(52,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00052). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [96]}','pendente',1,0,0,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(53,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00053). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [98]}','pendente',1,0,0,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(54,1,NULL,'plataforma','Pagamento recebido','Recebemos 1 500,00 MT de Propina mensal (2026-10) (recibo R2026/00054). Obrigado.','{\"tipo\": \"utilizadores\", \"utilizadores\": [99]}','pendente',1,0,0,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48');
/*!40000 ALTER TABLE `comunicacoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `configuracoes`
--

DROP TABLE IF EXISTS `configuracoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `configuracoes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `chave` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `valor` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `configuracoes_escola_id_chave_unique` (`escola_id`,`chave`),
  CONSTRAINT `configuracoes_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `configuracoes`
--

LOCK TABLES `configuracoes` WRITE;
/*!40000 ALTER TABLE `configuracoes` DISABLE KEYS */;
INSERT INTO `configuracoes` VALUES (1,1,'escola_nome','Escola Secundária de Demonstração','2026-11-26 14:20:26','2026-11-26 14:20:26'),(2,1,'escola_codigo','ESG-NMC-001','2026-11-26 14:20:26','2026-11-26 14:20:26'),(3,1,'escola_provincia','Maputo','2026-11-26 14:20:26','2026-11-26 14:20:26'),(4,1,'escola_distrito','Namaacha','2026-11-26 14:20:26','2026-11-26 14:20:26'),(5,1,'escola_zip','ZIP Namaacha-Sede','2026-11-26 14:20:26','2026-11-26 14:20:26'),(6,1,'escola_endereco','Vila da Namaacha','2026-11-26 14:20:26','2026-11-26 14:20:26'),(7,1,'escola_contacto','21 000 000','2026-11-26 14:20:26','2026-11-26 14:20:26'),(8,1,'escola_email',NULL,'2026-11-26 14:20:26','2026-11-26 14:20:26'),(9,1,'escola_tipo','Pública','2026-11-26 14:20:26','2026-11-26 14:20:26'),(10,1,'escola_nivel_ensino','Ensino Secundário Geral','2026-11-26 14:20:26','2026-11-26 14:20:26'),(11,3,'escola_nome','Escola Secundária Comunitária de Boane','2026-11-26 14:20:27','2026-11-26 14:20:27'),(12,3,'escola_codigo','ESG-BOA-001','2026-11-26 14:20:27','2026-11-26 14:20:27'),(13,3,'escola_provincia','Maputo','2026-11-26 14:20:27','2026-11-26 14:20:27'),(14,3,'escola_distrito','Boane','2026-11-26 14:20:27','2026-11-26 14:20:27'),(15,3,'escola_zip',NULL,'2026-11-26 14:20:27','2026-11-26 14:20:27'),(16,3,'escola_endereco',NULL,'2026-11-26 14:20:27','2026-11-26 14:20:27'),(17,3,'escola_contacto',NULL,'2026-11-26 14:20:27','2026-11-26 14:20:27'),(18,3,'escola_email',NULL,'2026-11-26 14:20:27','2026-11-26 14:20:27'),(19,3,'escola_tipo','Comunitária','2026-11-26 14:20:27','2026-11-26 14:20:27'),(20,3,'escola_nivel_ensino','Ensino Secundário Geral','2026-11-26 14:20:27','2026-11-26 14:20:27'),(21,1,'trimestre_actual','1','2026-11-26 14:20:27','2026-11-26 14:20:27'),(22,1,'inscricoes_abertas','1','2026-11-26 14:20:48','2026-11-26 14:20:48'),(23,1,'inscricoes_classes','8,9,10,11,12','2026-11-26 14:20:48','2026-11-26 14:20:48'),(24,1,'inscricoes_vagas','8:40','2026-11-26 14:20:48','2026-11-26 14:20:48'),(25,1,'financas_lembretes','1','2026-11-26 14:20:48','2026-11-26 14:20:48'),(26,1,'financas_lembretes_canal','plataforma','2026-11-26 14:20:48','2026-11-26 14:20:48');
/*!40000 ALTER TABLE `configuracoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contas_contabilisticas`
--

DROP TABLE IF EXISTS `contas_contabilisticas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `contas_contabilisticas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `codigo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sistema` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `contas_contabilisticas_escola_id_codigo_unique` (`escola_id`,`codigo`),
  CONSTRAINT `contas_contabilisticas_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contas_contabilisticas`
--

LOCK TABLES `contas_contabilisticas` WRITE;
/*!40000 ALTER TABLE `contas_contabilisticas` DISABLE KEYS */;
INSERT INTO `contas_contabilisticas` VALUES (1,1,'11','Caixa','activo',1,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(2,1,'12','Depósitos bancários','activo',1,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(3,1,'21','Alunos e encarregados (contas a receber)','activo',1,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(4,1,'22','Fornecedores','passivo',1,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(5,1,'24','Estado e outros entes públicos','passivo',1,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(6,1,'26','Outras contas a pagar','passivo',1,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(7,1,'51','Fundo social / capital','capital',1,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(8,1,'59','Resultados transitados','capital',1,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(9,1,'61','Custo dos materiais consumidos','gasto',1,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(10,1,'62','Fornecimentos e serviços de terceiros','gasto',1,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(11,1,'63','Gastos com o pessoal','gasto',1,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(12,1,'68','Outros gastos','gasto',1,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(13,1,'71','Prestação de serviços de ensino','rendimento',1,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(14,1,'72','Taxas e emolumentos','rendimento',1,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(15,1,'75','Subsídios e doações','rendimento',1,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(16,1,'78','Outros rendimentos','rendimento',1,'2026-11-26 14:20:43','2026-11-26 14:20:43');
/*!40000 ALTER TABLE `contas_contabilisticas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `conteudos_aula`
--

DROP TABLE IF EXISTS `conteudos_aula`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `conteudos_aula` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `aula_id` bigint unsigned NOT NULL,
  `tipo` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `titulo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `conteudo` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `conteudos_aula_aula_id_foreign` (`aula_id`),
  CONSTRAINT `conteudos_aula_aula_id_foreign` FOREIGN KEY (`aula_id`) REFERENCES `aulas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=98 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `conteudos_aula`
--

LOCK TABLES `conteudos_aula` WRITE;
/*!40000 ALTER TABLE `conteudos_aula` DISABLE KEYS */;
INSERT INTO `conteudos_aula` VALUES (1,1,'texto','Resumo da aula','Neque et consequatur consequuntur est voluptatum dolore. Est ut cum natus magni quidem impedit. Rem non error illum similique quo dolorem qui qui. Exercitationem veritatis expedita tempore non cum.\n\nNihil aut doloremque et nobis quis qui. Qui ipsum voluptas autem repudiandae commodi. Optio commodi deserunt iusto id voluptate saepe.\n\nId incidunt nobis magni. Consequatur atque odio odio doloribus voluptatum illo. Iusto aspernatur facilis provident voluptatibus aspernatur similique iste.','2026-11-26 14:20:28','2026-11-26 14:20:28'),(2,1,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Portugu%C3%AAs','2026-11-26 14:20:28','2026-11-26 14:20:28'),(3,2,'texto','Resumo da aula','Dolores quia error minus reprehenderit. Earum qui reprehenderit consequatur officiis eveniet consequuntur. Et dolorem totam minus veritatis et. Atque culpa quo distinctio tempora laudantium ut.\n\nFuga enim omnis repellendus blanditiis. Illo dolorum et voluptatem delectus soluta molestiae possimus. Esse consectetur doloribus et cumque ipsa nesciunt est. Eos laborum necessitatibus reiciendis maxime reiciendis doloribus.\n\nItaque officiis deleniti dolorum corrupti itaque. Blanditiis incidunt dolorem doloribus deleniti qui. Dolorem eveniet voluptas dolorem error ut. Ex architecto molestias ad praesentium ea architecto et. Incidunt provident nostrum voluptatum consequatur maiores.','2026-11-26 14:20:28','2026-11-26 14:20:28'),(4,2,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Portugu%C3%AAs','2026-11-26 14:20:28','2026-11-26 14:20:28'),(5,3,'texto','Resumo da aula','Facilis doloremque exercitationem aut id enim fuga. Voluptatibus repudiandae eos omnis dolores ipsa. Iure iure qui soluta sapiente sequi facilis et enim.\n\nEst eum harum architecto repudiandae ducimus in. Ullam aut doloribus totam sapiente voluptatem blanditiis. Quo laboriosam ad laboriosam qui excepturi dicta. Doloribus corporis culpa ut ea deserunt totam.\n\nSed sed et expedita qui quod sunt facere. Pariatur assumenda mollitia quos totam voluptas cumque. Consequatur quisquam vero facilis. Quisquam autem quia aliquid molestias illo.','2026-11-26 14:20:28','2026-11-26 14:20:28'),(6,3,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Portugu%C3%AAs','2026-11-26 14:20:28','2026-11-26 14:20:28'),(7,4,'texto','Resumo da aula','Perspiciatis modi blanditiis reiciendis sit dolorem similique. Qui reprehenderit tempore commodi similique. Non harum hic excepturi ut.\n\nMagni qui incidunt deserunt aut inventore. Quasi soluta dicta qui. Blanditiis ut neque esse. Laboriosam sit quia quia et aut.\n\nAd dignissimos illum dicta. Sit porro quos nostrum et. Reprehenderit quis molestias consectetur nisi.','2026-11-26 14:20:28','2026-11-26 14:20:28'),(8,4,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Portugu%C3%AAs','2026-11-26 14:20:28','2026-11-26 14:20:28'),(9,5,'texto','Resumo da aula','Eligendi amet beatae porro. Asperiores non nisi sequi aut inventore quidem quo. Eaque voluptatem nam quod reiciendis aut et.\n\nEt sequi ut omnis doloremque est cupiditate fuga commodi. Ut quo omnis dolor molestiae eos sit voluptas. Aliquid qui cum minus ab nesciunt harum. Alias soluta possimus voluptas omnis.\n\nEst eum enim et accusamus velit. Dolores eos amet quis quia non consectetur culpa. Rerum non in neque ut ducimus.','2026-11-26 14:20:29','2026-11-26 14:20:29'),(10,5,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Matem%C3%A1tica','2026-11-26 14:20:29','2026-11-26 14:20:29'),(11,6,'texto','Resumo da aula','Cum similique tenetur voluptas vero laborum provident non. Ea natus laboriosam et placeat est quis nesciunt consequatur. Ut non sapiente voluptatem architecto. Commodi tempora ratione eum iusto nobis placeat ab.\n\nVelit ullam dicta dolorem quia. Et cumque dicta accusamus quia dolores odit in. Nulla expedita nostrum et et. Nesciunt mollitia animi non et labore ut voluptas velit. Rerum similique quidem vitae maiores mollitia sed aut.\n\nEt ut voluptatem sint voluptas. Enim rerum voluptatum asperiores impedit et nostrum quis in. Blanditiis aut magni eos eos et animi. Beatae sint omnis porro quia nostrum et. Sed aut possimus non sint.','2026-11-26 14:20:29','2026-11-26 14:20:29'),(12,6,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Matem%C3%A1tica','2026-11-26 14:20:29','2026-11-26 14:20:29'),(13,7,'texto','Resumo da aula','Necessitatibus asperiores nesciunt mollitia vitae qui cum aliquid quisquam. Dignissimos eos et quam velit quam. Aut corporis reprehenderit distinctio sit sit non similique.\n\nFugit dolor quidem consequuntur labore possimus quam. Placeat est officia eos aspernatur velit sit.\n\nAut possimus dolorem temporibus neque numquam dolorem fugit. Et esse unde asperiores voluptatum qui. Eum nihil et explicabo totam ut mollitia sed.','2026-11-26 14:20:29','2026-11-26 14:20:29'),(14,7,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Matem%C3%A1tica','2026-11-26 14:20:29','2026-11-26 14:20:29'),(15,8,'texto','Resumo da aula','Vel debitis quis adipisci consequatur non illo. Reiciendis eos minus aperiam cumque autem sunt itaque ipsa. Quam eveniet quia amet dolorem repellat ad qui quia.\n\nModi et est nemo voluptatum. Ducimus sunt qui sit quidem. Expedita fugiat error beatae veniam quibusdam rerum. Qui vero ex nobis perspiciatis rerum fugiat soluta.\n\nOfficia fuga velit cupiditate ducimus. Sint ut ea placeat. Ducimus molestias incidunt quo officia aperiam vel atque fuga. In reprehenderit a cupiditate omnis similique debitis earum delectus.','2026-11-26 14:20:29','2026-11-26 14:20:29'),(16,8,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Matem%C3%A1tica','2026-11-26 14:20:29','2026-11-26 14:20:29'),(17,9,'texto','Resumo da aula','Et dolorem placeat iure eius et. Sint repudiandae distinctio reprehenderit nihil sint architecto. Eius repudiandae blanditiis voluptatum est. Minus et impedit et perspiciatis.\n\nNam dolor voluptates laboriosam maiores. Suscipit quis nemo assumenda nostrum voluptas saepe. Dolores aliquam debitis ut fugiat quod corporis.\n\nDoloribus in et magni sequi accusantium vel ipsam. Quia et atque cupiditate qui qui explicabo. Aperiam consequuntur quaerat qui dolorum. Est pariatur eius esse dolores sunt et. Sequi eum sit quis illum natus dolores quaerat.','2026-11-26 14:20:29','2026-11-26 14:20:29'),(18,9,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Biologia','2026-11-26 14:20:29','2026-11-26 14:20:29'),(19,10,'texto','Resumo da aula','Et cumque facere dicta ipsum ab. Praesentium aut provident repellendus in laudantium. Quis ipsum ea magnam fugiat.\n\nRatione omnis quod accusamus eos corrupti magni et. Esse dolorem ut nisi laudantium eius. Ex ut sit odio delectus. Qui et maxime et exercitationem iusto esse eum. Itaque enim fugiat enim modi.\n\nEst ut praesentium cum. Omnis perspiciatis quia eos ullam quisquam aperiam odio. Dolorum aut soluta et nemo ipsum.','2026-11-26 14:20:30','2026-11-26 14:20:30'),(20,10,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Biologia','2026-11-26 14:20:30','2026-11-26 14:20:30'),(21,11,'texto','Resumo da aula','Tempore aut ratione omnis occaecati sint in voluptas. Magnam architecto molestiae molestiae commodi.\n\nQuo ea consequatur vero. Qui sed tempore nostrum consequatur accusamus et. Fugiat corrupti quaerat omnis.\n\nDolor ea ducimus sequi. Perferendis officia in maiores. Dolorem et distinctio quasi dolor reiciendis ipsum. Deleniti ut facilis earum sapiente a qui harum dolor.','2026-11-26 14:20:30','2026-11-26 14:20:30'),(22,11,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Biologia','2026-11-26 14:20:30','2026-11-26 14:20:30'),(23,12,'texto','Resumo da aula','Et laboriosam sed ad similique. Qui quod aut illo consequuntur natus quo beatae. A impedit exercitationem inventore quis dolorum. Voluptas earum repellat dolorum amet modi.\n\nMaiores ad dolorem similique veniam non. Cupiditate animi voluptas quo placeat quia et qui. Debitis sed voluptatum qui assumenda. Molestiae facilis quis eligendi eum maxime.\n\nCumque eaque praesentium non quos pariatur deserunt eum. Sunt tempora sit eligendi ipsam. Est magni officia voluptatibus praesentium necessitatibus.','2026-11-26 14:20:30','2026-11-26 14:20:30'),(24,12,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Biologia','2026-11-26 14:20:30','2026-11-26 14:20:30'),(25,13,'texto','Resumo da aula','Temporibus et ut sit. Quibusdam qui rerum deserunt quis aut. At nesciunt nulla sequi voluptatem velit quo. Quae quisquam illum sed non ex. Dignissimos dolores est dolore aut voluptate.\n\nReiciendis quibusdam quidem tempore esse qui. Est rem odit beatae id dolorem.\n\nQuia illum ad omnis. Ullam explicabo ad illo qui sint velit optio. Est quo non aut in. Sit possimus natus sed iste qui est pariatur.','2026-11-26 14:20:31','2026-11-26 14:20:31'),(26,13,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Portugu%C3%AAs','2026-11-26 14:20:31','2026-11-26 14:20:31'),(27,14,'texto','Resumo da aula','Earum fugiat et sit laudantium ut minus quibusdam repellendus. Est possimus nemo eligendi voluptatibus magnam corrupti ut. Voluptas occaecati fugit aut quo tempora. Iste et voluptas nulla accusamus iste.\n\nNecessitatibus et et in reiciendis quia. Voluptas tempora quis quisquam incidunt. Qui dignissimos est aut molestias sunt dicta laborum aut.\n\nEt voluptatem natus et soluta. Sed consequatur et eum odit minus nulla repellat. In tempore deserunt vel sed. Id ipsam sunt explicabo nostrum sed voluptas.','2026-11-26 14:20:31','2026-11-26 14:20:31'),(28,14,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Portugu%C3%AAs','2026-11-26 14:20:31','2026-11-26 14:20:31'),(29,15,'texto','Resumo da aula','Ut minima quibusdam dicta deleniti earum. Harum tenetur ipsa nihil est commodi dolores quam blanditiis. Voluptatem et repudiandae voluptatem enim inventore.\n\nDicta et corrupti est commodi quod non expedita. Tempore qui minus dolor non assumenda sunt. Praesentium et aut praesentium sed non. Dolor corrupti dolores quia.\n\nProvident doloremque quod sed. Iusto qui iure hic voluptate sit modi pariatur perspiciatis. Neque et atque officiis odit consequatur soluta quas. Incidunt rerum sit fuga eos consequatur libero. Quia laborum sit ipsa quo.','2026-11-26 14:20:31','2026-11-26 14:20:31'),(30,15,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Portugu%C3%AAs','2026-11-26 14:20:31','2026-11-26 14:20:31'),(31,16,'texto','Resumo da aula','Fugit et sequi ut illum. Enim tenetur inventore nulla alias iusto vel. Corrupti cum ratione totam expedita ut nihil cum.\n\nLibero facere omnis laudantium eligendi fugit odit. Illum similique provident fugiat et quo fugiat accusamus nam. Nostrum laudantium animi deleniti iure.\n\nOmnis qui magnam expedita at ut rerum cupiditate. Esse quaerat modi hic qui dolores in. Illo veniam cupiditate voluptatem assumenda illo. Ratione vero rem explicabo sequi.','2026-11-26 14:20:31','2026-11-26 14:20:31'),(32,16,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Portugu%C3%AAs','2026-11-26 14:20:31','2026-11-26 14:20:31'),(33,17,'texto','Resumo da aula','Corporis quas nam voluptatibus voluptates sint sit consequuntur. Est sapiente vel ipsum qui delectus quidem sit. Cum recusandae consequatur itaque dolor incidunt qui. Assumenda est aut quasi inventore libero est.\n\nProvident neque ut aut tempore expedita voluptate sequi. Facilis ullam et asperiores commodi non quasi. Ullam dolores voluptate et voluptas sit sed repudiandae. Laudantium ipsa libero aut.\n\nSed debitis odit quam assumenda. Cumque quo voluptatum rem ullam.','2026-11-26 14:20:32','2026-11-26 14:20:32'),(34,17,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Matem%C3%A1tica','2026-11-26 14:20:32','2026-11-26 14:20:32'),(35,18,'texto','Resumo da aula','Dolores voluptatibus aliquid voluptatem qui. Est quam neque incidunt ipsam qui. Enim rerum voluptate voluptas sed.\n\nQuam aut maiores laudantium. Sed qui repudiandae sunt consequatur. Et quis excepturi sequi quo voluptatum repudiandae minus excepturi. Dolor quo tenetur cumque quibusdam itaque aut.\n\nMinima esse rem iure accusamus eum. Sit delectus sed velit quibusdam deserunt vel molestias repellendus. Totam error rem delectus id aut magnam. Et nobis tenetur blanditiis temporibus in maiores.','2026-11-26 14:20:32','2026-11-26 14:20:32'),(36,18,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Matem%C3%A1tica','2026-11-26 14:20:32','2026-11-26 14:20:32'),(37,19,'texto','Resumo da aula','Cumque quo aut eum aut est. Nulla vitae quia qui. Dignissimos adipisci ipsa porro vitae. Omnis aut cupiditate assumenda doloremque.\n\nOmnis vel voluptatibus quibusdam placeat. Molestiae ad sunt aliquam nostrum. Sit nihil et nulla. Hic aut sit et dolores consequuntur laborum nesciunt.\n\nUt consequatur culpa cum voluptatem qui cum. Quia excepturi doloribus facilis. Cumque et eveniet fugiat.','2026-11-26 14:20:32','2026-11-26 14:20:32'),(38,19,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Matem%C3%A1tica','2026-11-26 14:20:32','2026-11-26 14:20:32'),(39,20,'texto','Resumo da aula','Et et et quo sed harum. Ea dolore aut sit accusantium quibusdam maiores sed quidem. Facere vitae architecto quia modi error. Sed rerum commodi voluptatem harum tempora eius.\n\nHarum aliquam perspiciatis vel dolorem vel repudiandae officiis. Eos et ullam autem corporis tempora.\n\nVelit voluptas sapiente vitae dignissimos. Necessitatibus molestias nesciunt accusamus ducimus animi. Accusamus et consequuntur aliquam atque ut autem.','2026-11-26 14:20:32','2026-11-26 14:20:32'),(40,20,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Matem%C3%A1tica','2026-11-26 14:20:32','2026-11-26 14:20:32'),(41,21,'texto','Resumo da aula','Consectetur nisi est suscipit nihil laudantium quis vel. Maxime ducimus at nesciunt. Autem ea est quae.\n\nEligendi blanditiis reprehenderit eaque minima magni suscipit in autem. Voluptatibus dignissimos vel praesentium cupiditate ipsum fuga sunt. Autem nemo ut veniam ipsam voluptatibus.\n\nFacere tempore est ratione autem et sapiente nihil. Autem dolores et rem est.','2026-11-26 14:20:33','2026-11-26 14:20:33'),(42,21,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Biologia','2026-11-26 14:20:33','2026-11-26 14:20:33'),(43,22,'texto','Resumo da aula','Atque nam sequi est et dicta reprehenderit. Omnis et in earum occaecati eum nisi. Ut et reiciendis et quod magnam. Beatae iure laborum excepturi natus praesentium.\n\nMinima at accusamus enim dolor dolores animi. Qui eum necessitatibus voluptas id sint. Doloribus tempore animi commodi.\n\nAb doloribus dolor sequi quos consequatur sapiente et nostrum. Nesciunt architecto dolorum ut cumque. Ut in nulla beatae autem explicabo dolor.','2026-11-26 14:20:33','2026-11-26 14:20:33'),(44,22,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Biologia','2026-11-26 14:20:33','2026-11-26 14:20:33'),(45,23,'texto','Resumo da aula','Minima rem libero temporibus adipisci dolor. Dignissimos vero ut maxime possimus ea est qui. Ipsam qui dolor aspernatur aliquid.\n\nNihil qui ea quis sed nobis et voluptas. Est aut aperiam ipsum assumenda voluptates. Iusto eaque dicta id nesciunt expedita placeat nostrum. Est pariatur sed quam repudiandae et nihil.\n\nEsse quis sit quia quasi perspiciatis facilis vitae maxime. Eveniet soluta molestiae corporis suscipit quod. Est praesentium earum laudantium est ea corporis. Rerum repellat porro quisquam ut reprehenderit harum.','2026-11-26 14:20:33','2026-11-26 14:20:33'),(46,23,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Biologia','2026-11-26 14:20:33','2026-11-26 14:20:33'),(47,24,'texto','Resumo da aula','Sint totam sit dignissimos nihil. Sequi suscipit enim quia aut molestiae consectetur consequuntur. Pariatur sit fuga voluptas qui officiis non aliquam non.\n\nTempore exercitationem officiis exercitationem cum inventore tenetur quas. Aut ullam quos doloribus in rem. Sed dolor sint quia in consequatur sunt sunt voluptatibus.\n\nAlias id consectetur est qui voluptatem. Dicta vel minima esse officia consequatur. Autem quas molestias ut.','2026-11-26 14:20:33','2026-11-26 14:20:33'),(48,24,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Biologia','2026-11-26 14:20:33','2026-11-26 14:20:33'),(49,25,'texto','Resumo da aula','Quo eveniet tempora a modi rerum quia. Ullam ea rerum itaque eligendi exercitationem sit. Fuga fugiat sint suscipit qui eum fugiat voluptatum. Quod repudiandae itaque quo sed beatae minus quisquam.\n\nDeserunt natus eius quaerat voluptatem. Dolorem repellat porro ipsa tempora beatae aut hic debitis. Magnam harum deleniti impedit et. Et totam a aut velit explicabo quo quis inventore.\n\nVeniam hic quas sit nisi voluptates autem modi. Debitis laboriosam et minus quisquam. Quo ratione iusto qui quia animi sed cupiditate.','2026-11-26 14:20:34','2026-11-26 14:20:34'),(50,25,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Portugu%C3%AAs','2026-11-26 14:20:34','2026-11-26 14:20:34'),(51,26,'texto','Resumo da aula','Delectus sit consequatur illo a aut omnis similique. Qui eveniet modi animi nesciunt beatae quas sed sunt. Molestiae omnis sunt assumenda deleniti quia ipsam. Harum officiis quasi et unde id aliquam ut.\n\nSunt fuga explicabo mollitia eum id dolores maxime. Eligendi qui nemo sit unde beatae. Sed optio reprehenderit est. Fugiat amet dicta qui.\n\nMagni sit repudiandae quis. Et autem hic explicabo. Illo et ut impedit quisquam excepturi laborum. Dolorem consequatur velit quia sed reiciendis est blanditiis.','2026-11-26 14:20:34','2026-11-26 14:20:34'),(52,26,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Portugu%C3%AAs','2026-11-26 14:20:34','2026-11-26 14:20:34'),(53,27,'texto','Resumo da aula','Ut sit id dicta totam deleniti quia. Hic voluptas dolor culpa. Animi nobis quia explicabo autem accusamus sed dicta tenetur. Ullam aut sequi aliquam quos consectetur.\n\nQuasi explicabo corrupti laborum omnis tenetur aut. Quam voluptas voluptatem exercitationem quam aspernatur et. Et et voluptas cumque aliquam aut sint.\n\nQui autem qui nisi quibusdam sequi. Dolor excepturi nobis accusamus. Necessitatibus harum autem magnam quo modi. Est ullam veniam voluptatem accusantium.','2026-11-26 14:20:34','2026-11-26 14:20:34'),(54,27,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Portugu%C3%AAs','2026-11-26 14:20:34','2026-11-26 14:20:34'),(55,28,'texto','Resumo da aula','Voluptate sunt fuga magnam sed a illum mollitia quibusdam. Quisquam porro et quasi natus dolore omnis hic. Qui perspiciatis ipsam est.\n\nVoluptatem at quo id maxime. Dolor nisi et non. Magni temporibus unde blanditiis sit omnis voluptatibus ut. Nihil aut et voluptatem a ipsum.\n\nEos sunt similique dolorum autem. Nobis qui non sint omnis. Molestiae eveniet quidem eaque ut cumque. At blanditiis aliquid provident aut fugit dolor.','2026-11-26 14:20:35','2026-11-26 14:20:35'),(56,28,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Portugu%C3%AAs','2026-11-26 14:20:35','2026-11-26 14:20:35'),(57,29,'texto','Resumo da aula','Sint repudiandae rerum velit itaque. Dignissimos sequi repudiandae distinctio quos est qui. Aut porro tempora autem dolorum aliquam labore. Voluptatibus iste unde ad.\n\nImpedit et expedita eligendi nam. Maiores distinctio ratione eligendi est. Eos et sit ad animi qui.\n\nNostrum quae sit et laboriosam. Cumque quia assumenda accusantium sint quae iusto. Fugiat quos voluptatum quisquam qui facilis itaque. Qui aut voluptatibus velit molestiae rerum quo et. Ex placeat maxime doloribus omnis qui numquam eaque.','2026-11-26 14:20:35','2026-11-26 14:20:35'),(58,29,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Matem%C3%A1tica','2026-11-26 14:20:35','2026-11-26 14:20:35'),(59,30,'texto','Resumo da aula','Maiores sunt et tempora perspiciatis odit mollitia nam quia. Iusto mollitia enim ad quo a esse quis. Beatae minima quia ab fugit enim asperiores cupiditate. Minus enim ipsam nemo minima facere.\n\nSint officiis et reiciendis. Architecto eum minus impedit aperiam beatae nemo. Consequatur quod mollitia sed vitae qui suscipit. Nobis mollitia et ut atque.\n\nAut quia dolorem perspiciatis qui. Ab ut quidem atque deleniti vero vel et. Qui minus laborum sit magni. Et iure recusandae ipsam doloremque.','2026-11-26 14:20:35','2026-11-26 14:20:35'),(60,30,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Matem%C3%A1tica','2026-11-26 14:20:35','2026-11-26 14:20:35'),(61,31,'texto','Resumo da aula','Asperiores ipsum dicta sunt sit iste officiis qui. Et sed distinctio officiis totam. Voluptate aut et qui voluptatum occaecati. Quod excepturi aut sunt quae doloribus.\n\nSit dicta et cupiditate quas. Harum assumenda eum consectetur harum iste.\n\nAdipisci aut est aut incidunt nostrum ullam. Labore et ut dicta ut dolor saepe. Laboriosam dicta commodi ut. Sunt occaecati sit aut omnis.','2026-11-26 14:20:35','2026-11-26 14:20:35'),(62,31,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Matem%C3%A1tica','2026-11-26 14:20:35','2026-11-26 14:20:35'),(63,32,'texto','Resumo da aula','In alias repellendus occaecati quis. Autem quos facilis culpa quibusdam molestias est. Molestiae blanditiis cum magni ea id. Vitae veritatis reiciendis dignissimos sed quod eum. Libero voluptatibus in dolores accusamus voluptatem placeat ex.\n\nEum hic tempora consectetur blanditiis quia corporis ipsa. Et reprehenderit molestias saepe qui deserunt recusandae. Et est fuga nihil voluptas nihil similique. Dolorem quos sit maiores aut soluta temporibus reiciendis. Necessitatibus debitis qui modi blanditiis mollitia quisquam qui veniam.\n\nEt laborum dolorem quae deserunt qui qui sed. Odio voluptates maxime sequi alias error rerum. Beatae quis at vero omnis tenetur aut.','2026-11-26 14:20:35','2026-11-26 14:20:35'),(64,32,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Matem%C3%A1tica','2026-11-26 14:20:35','2026-11-26 14:20:35'),(65,33,'texto','Resumo da aula','Aut aliquid in et ipsam. Eum quibusdam laborum voluptate tenetur aut eaque. Earum mollitia laudantium sed eos necessitatibus ad hic molestiae.\n\nOmnis autem et voluptas natus ab voluptatem deserunt quaerat. Sunt veritatis placeat non aliquid commodi deleniti. Autem nostrum nihil sed quae veritatis inventore.\n\nQuis et dolorum est assumenda est. Veritatis ipsam nesciunt nam qui enim assumenda reiciendis. Veritatis sit atque voluptas est iste sunt aut qui. Distinctio est voluptas et ut.','2026-11-26 14:20:36','2026-11-26 14:20:36'),(66,33,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Biologia','2026-11-26 14:20:36','2026-11-26 14:20:36'),(67,34,'texto','Resumo da aula','Facilis ea et consequatur eligendi aut et. Eos quia nam aspernatur id. Iure harum omnis dicta omnis. Fuga quasi dolorem aut iusto. Dolor et sint voluptatem ducimus harum pariatur et amet.\n\nIn necessitatibus vel consectetur sed sunt ipsam voluptatem. Exercitationem nam tempore sit odit dolores. Commodi inventore provident odio quis. Rerum accusamus iusto eos sint qui placeat.\n\nVel quisquam quis ut est eum. Omnis distinctio neque fugiat quo tempore reiciendis. Nostrum laborum excepturi reprehenderit pariatur officia.','2026-11-26 14:20:36','2026-11-26 14:20:36'),(68,34,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Biologia','2026-11-26 14:20:36','2026-11-26 14:20:36'),(69,35,'texto','Resumo da aula','Placeat et hic sapiente placeat quos omnis suscipit. Eligendi cumque aperiam rem molestiae quas molestiae voluptate. Neque ex qui dolorem tempore in.\n\nQuo esse vitae quidem consequuntur delectus. Maxime omnis expedita magnam est ipsa ut. Sint reiciendis repellendus laboriosam sed et accusantium possimus.\n\nAperiam aut consequatur quas in. Et qui aut omnis adipisci aut necessitatibus voluptas. Distinctio vero rem iste neque. Fuga dolorem officia accusantium reiciendis qui et. Earum hic praesentium quas deleniti sit.','2026-11-26 14:20:36','2026-11-26 14:20:36'),(70,35,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Biologia','2026-11-26 14:20:36','2026-11-26 14:20:36'),(71,36,'texto','Resumo da aula','Est quae consequuntur nihil commodi facere fugit. Exercitationem quod sit ut aut qui. A ea minus quia ab.\n\nMagni accusantium incidunt consequuntur aut cupiditate facilis nihil. Exercitationem recusandae atque tempora. Accusantium ea nulla quaerat fugit quas.\n\nConsequatur ipsam quae inventore. Esse sit numquam ut et quisquam et accusamus. Iusto culpa aut mollitia repellat libero autem. Quae mollitia ad praesentium ullam delectus.','2026-11-26 14:20:36','2026-11-26 14:20:36'),(72,36,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Biologia','2026-11-26 14:20:36','2026-11-26 14:20:36'),(73,37,'texto','Resumo da aula','Aut cumque atque provident dolorum perferendis et dignissimos. Voluptas enim fuga reprehenderit. Aliquam blanditiis delectus culpa ea aliquam ut. Illo et et eum repellat non corrupti pariatur amet.\n\nReprehenderit aliquam ab non aliquam nam maiores commodi. Laborum sit ut quo ipsum mollitia ut. Inventore et ducimus ratione. Suscipit sit qui et totam facilis omnis.\n\nEst esse incidunt et error necessitatibus quas numquam quo. Quia assumenda veritatis aut placeat autem quos.','2026-11-26 14:20:37','2026-11-26 14:20:37'),(74,37,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Portugu%C3%AAs','2026-11-26 14:20:37','2026-11-26 14:20:37'),(75,38,'texto','Resumo da aula','Blanditiis ad voluptatem voluptatum nesciunt. In sint dolorem qui est est perspiciatis sint. Atque expedita itaque perspiciatis eaque nobis.\n\nTotam omnis maxime aut porro. Unde dolores est esse consequuntur vel numquam. Dignissimos iure voluptate recusandae minus beatae consectetur.\n\nMinus tempore quia repellendus. Aut numquam recusandae architecto. Minus consequatur pariatur et est.','2026-11-26 14:20:37','2026-11-26 14:20:37'),(76,38,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Portugu%C3%AAs','2026-11-26 14:20:37','2026-11-26 14:20:37'),(77,39,'texto','Resumo da aula','Facere ut maxime perspiciatis qui molestiae non est. Placeat rerum tenetur perferendis corrupti minus doloremque. Eos doloribus voluptas aut rerum praesentium. Sed rerum quo modi vitae saepe error necessitatibus.\n\nRerum perferendis ab qui rerum voluptatem facere eaque. Rerum voluptate cupiditate eum ut tempore reiciendis officia. Laboriosam vel deserunt provident. Ad maxime fugit voluptates voluptatem laudantium non velit quia.\n\nDeleniti est autem ut nemo dolor velit. Vel in accusantium ad quos. Ipsam commodi quasi modi placeat. Accusantium quia laboriosam et quasi assumenda velit aperiam.','2026-11-26 14:20:38','2026-11-26 14:20:38'),(78,39,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Portugu%C3%AAs','2026-11-26 14:20:38','2026-11-26 14:20:38'),(79,40,'texto','Resumo da aula','Eos sit aperiam a omnis. Voluptatem a illo similique ex. Veritatis nobis dolor in iste.\n\nCumque dolores vel voluptatem quo quo quis ipsam eos. Omnis nesciunt modi corporis aut voluptas dolor ducimus adipisci. Non necessitatibus provident veritatis nam ipsam possimus et officia.\n\nLaborum cum voluptatum nihil. Libero id sint in ipsum adipisci. Et eaque nesciunt nesciunt eum cupiditate nostrum dolor.','2026-11-26 14:20:38','2026-11-26 14:20:38'),(80,40,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Portugu%C3%AAs','2026-11-26 14:20:38','2026-11-26 14:20:38'),(81,41,'texto','Resumo da aula','Asperiores corrupti voluptas in harum. Repellendus ea dolore cum autem ipsam quia voluptatem. Rerum delectus fugiat enim voluptatem ad aut quia atque. Sint optio ullam sit amet mollitia beatae odit modi.\n\nEsse perspiciatis nisi impedit est ea. Amet laudantium sed omnis et unde. Quasi aut quo ipsam sint itaque aut laboriosam. Autem doloribus iusto ex explicabo sapiente hic.\n\nMolestiae saepe aut incidunt autem harum aliquid quis voluptatem. Veniam dolores laborum dolorum commodi neque. Corrupti aut iste vel asperiores accusamus deleniti et. Assumenda amet fuga autem nesciunt et dolores error.','2026-11-26 14:20:38','2026-11-26 14:20:38'),(82,41,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Matem%C3%A1tica','2026-11-26 14:20:38','2026-11-26 14:20:38'),(83,42,'texto','Resumo da aula','Facere sunt aut et et ut dolor. Animi iusto qui in sint laudantium aliquam aperiam voluptatem. Ea fugit molestiae voluptatem tempora rerum iusto occaecati.\n\nQuidem voluptas quia voluptas culpa dolores et est. Quos perspiciatis quia ducimus nihil est. Mollitia omnis similique voluptatem enim.\n\nNulla aut omnis atque soluta deleniti eveniet. Commodi maiores cupiditate tempore. Quasi sapiente inventore maxime dolor.','2026-11-26 14:20:38','2026-11-26 14:20:38'),(84,42,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Matem%C3%A1tica','2026-11-26 14:20:38','2026-11-26 14:20:38'),(85,43,'texto','Resumo da aula','Qui ut modi voluptatem magni magni. Molestias repellat quidem aut sit alias sit ut. Ut debitis error tempora enim placeat repudiandae. Minus in nihil ea quos. Quod suscipit assumenda in animi rerum.\n\nOdit ut et ducimus earum voluptatum facilis. Sit minus impedit nobis expedita sunt impedit. Earum nisi eos esse quo vel. Ea sint inventore dolorem eum sed quos.\n\nQuam dolore aperiam quia vitae eius quis ea aut. Est fuga qui dolor pariatur omnis. Ea quisquam nemo minus error laborum.','2026-11-26 14:20:38','2026-11-26 14:20:38'),(86,43,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Matem%C3%A1tica','2026-11-26 14:20:38','2026-11-26 14:20:38'),(87,44,'texto','Resumo da aula','Veniam quibusdam ut animi deleniti. Est ex assumenda voluptates.\n\nEos et quis est. Voluptatem dolor voluptatem accusantium quia. Delectus quo rerum aliquid inventore quisquam.\n\nNon dignissimos laboriosam vel et. Eos praesentium autem ut repellendus necessitatibus fugit quod. Itaque quasi recusandae impedit. Consequatur aut facilis porro aut in repudiandae.','2026-11-26 14:20:39','2026-11-26 14:20:39'),(88,44,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Matem%C3%A1tica','2026-11-26 14:20:39','2026-11-26 14:20:39'),(89,45,'texto','Resumo da aula','Fugit autem nulla optio possimus laborum perspiciatis dolor. Harum temporibus mollitia voluptas officiis voluptate fugit fugit. Aut velit eaque maxime voluptatem fugit occaecati excepturi qui. Voluptatum provident consequatur unde quos vel reprehenderit ex.\n\nMagnam dolores qui voluptatibus excepturi quaerat eius. Sint nihil rerum quaerat ut vitae quia possimus. Illo tenetur culpa excepturi.\n\nIncidunt sequi tempore hic dicta veritatis. Quae sunt eos similique eligendi beatae. Minima tempore voluptatibus reprehenderit blanditiis voluptas dolores.','2026-11-26 14:20:39','2026-11-26 14:20:39'),(90,45,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Biologia','2026-11-26 14:20:39','2026-11-26 14:20:39'),(91,46,'texto','Resumo da aula','Enim maxime voluptate eligendi et consequatur. Cum et velit cumque. Voluptatum itaque natus rerum dolores quo dolores. Quia voluptatem aliquam eum consequatur consectetur.\n\nMaxime atque aliquam laudantium voluptates qui sed. Modi reprehenderit cum et iure. Autem nobis repudiandae ut qui qui.\n\nOfficia optio nobis repudiandae quae. Vel velit nam minus fuga quod eveniet perferendis ea. Sit eum ea possimus id quis. Accusantium ad quasi deleniti vitae ipsa et excepturi.','2026-11-26 14:20:39','2026-11-26 14:20:39'),(92,46,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Biologia','2026-11-26 14:20:39','2026-11-26 14:20:39'),(93,47,'texto','Resumo da aula','Omnis saepe dolorem officiis ea. Qui assumenda adipisci fugit repellendus inventore quia. Asperiores libero neque perspiciatis. Nam architecto nam consectetur voluptatibus eius.\n\nDolor veniam eaque beatae ducimus quod. Quia quia non numquam porro. Eos soluta doloremque earum praesentium ex vel est. Dolore porro facere et nostrum repellendus officiis.\n\nOmnis sed ducimus consectetur magnam. Asperiores laboriosam voluptas voluptatem doloribus officiis repellat ad. Aut blanditiis beatae magnam quisquam unde ea.','2026-11-26 14:20:39','2026-11-26 14:20:39'),(94,47,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Biologia','2026-11-26 14:20:39','2026-11-26 14:20:39'),(95,48,'texto','Resumo da aula','Laboriosam architecto natus facere quia. Omnis iusto voluptatem eum ea. Error soluta reiciendis eveniet quaerat soluta voluptatem. Cupiditate aspernatur suscipit ad sint similique.\n\nMolestiae corrupti pariatur corrupti. Eos praesentium quia est. Iure ratione doloremque rem corporis qui laboriosam adipisci dolores. Asperiores ut porro nam exercitationem.\n\nCorporis sed qui qui omnis. Quo laborum nihil possimus quidem esse. Accusantium omnis eaque quia provident minima adipisci natus et.','2026-11-26 14:20:39','2026-11-26 14:20:39'),(96,48,'link','Leitura complementar','https://pt.wikipedia.org/wiki/Biologia','2026-11-26 14:20:39','2026-11-26 14:20:39'),(97,12,'texto','tipos de celulas','bababba\nabana\nbanna','2026-11-26 17:35:33','2026-11-26 17:35:33');
/*!40000 ALTER TABLE `conteudos_aula` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `conversas_ia`
--

DROP TABLE IF EXISTS `conversas_ia`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `conversas_ia` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `tipo` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `referencia_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `referencia_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `conversas_ia_escola_id_foreign` (`escola_id`),
  KEY `conversas_ia_user_id_foreign` (`user_id`),
  KEY `conversas_ia_referencia_type_referencia_id_index` (`referencia_type`,`referencia_id`),
  KEY `conversas_ia_tipo_index` (`tipo`),
  CONSTRAINT `conversas_ia_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE CASCADE,
  CONSTRAINT `conversas_ia_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `conversas_ia`
--

LOCK TABLES `conversas_ia` WRITE;
/*!40000 ALTER TABLE `conversas_ia` DISABLE KEYS */;
/*!40000 ALTER TABLE `conversas_ia` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `correspondencias`
--

DROP TABLE IF EXISTS `correspondencias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `correspondencias` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `sentido` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `numero` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `data` date NOT NULL,
  `entidade_externa` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `assunto` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo_documento` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'oficio',
  `referencia_externa` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `prioridade` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'normal',
  `prazo` date DEFAULT NULL,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'registada',
  `despacho` text COLLATE utf8mb4_unicode_ci,
  `encaminhado_para_id` bigint unsigned DEFAULT NULL,
  `ficheiro_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nome_original` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `correspondencias_escola_id_numero_unique` (`escola_id`,`numero`),
  KEY `correspondencias_encaminhado_para_id_foreign` (`encaminhado_para_id`),
  KEY `correspondencias_user_id_foreign` (`user_id`),
  CONSTRAINT `correspondencias_encaminhado_para_id_foreign` FOREIGN KEY (`encaminhado_para_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `correspondencias_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `correspondencias_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `correspondencias`
--

LOCK TABLES `correspondencias` WRITE;
/*!40000 ALTER TABLE `correspondencias` DISABLE KEYS */;
/*!40000 ALTER TABLE `correspondencias` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `destinatarios_comunicacoes`
--

DROP TABLE IF EXISTS `destinatarios_comunicacoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `destinatarios_comunicacoes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `comunicacao_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contacto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendente',
  `erro` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `enviado_em` datetime DEFAULT NULL,
  `lido_em` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `destinatarios_comunicacoes_comunicacao_id_foreign` (`comunicacao_id`),
  KEY `destinatarios_comunicacoes_user_id_foreign` (`user_id`),
  CONSTRAINT `destinatarios_comunicacoes_comunicacao_id_foreign` FOREIGN KEY (`comunicacao_id`) REFERENCES `comunicacoes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `destinatarios_comunicacoes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=57 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `destinatarios_comunicacoes`
--

LOCK TABLES `destinatarios_comunicacoes` WRITE;
/*!40000 ALTER TABLE `destinatarios_comunicacoes` DISABLE KEYS */;
INSERT INTO `destinatarios_comunicacoes` VALUES (1,1,20,'Felismina Machava Matsinhe',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(2,1,100,'Ernesto Macuácua',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(3,2,21,'Hélder Machava Macuácua',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(4,3,23,'Carlos Nhantumbo Cossa',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(5,4,24,'Celeste Sitoe Tembe',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(6,5,26,'Sónia Muianga Cossa',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(7,6,27,'Manuel Chissano Macuácua',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(8,7,29,'Edson Cossa Bila',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(9,8,30,'Palmira Matsinhe Novela',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(10,9,32,'Isabel Tembe Machava',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(11,10,33,'Celso Mabunda Muianga',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(12,11,35,'Valter Mucavele Cossa',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(13,12,36,'Esperança Sitoe Mondlane',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(14,13,38,'Sónia Cumbe Sitoe',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(15,14,39,'Paulo Cumbe Uamusse',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(16,15,41,'Paulo Mucavele Machava',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(17,16,42,'Isabel Chambal Bila',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(18,17,44,'Olga Machava Machava',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(19,18,45,'Zacarias Machava Chambal',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(20,19,47,'Inácio Nhantumbo Massinga',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(21,20,48,'Esperança Muianga Mucavele',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(22,21,50,'Celeste Matsinhe Bila',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(23,22,51,'Zacarias Muianga Uamusse',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(24,23,53,'Nelson Zimba Mabunda',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(25,24,54,'Palmira Cossa Langa',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(26,25,56,'Felismina Mabunda Chambal',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(27,26,57,'Paulo Sitoe Macuácua',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(28,27,59,'Zacarias Chambal Tembe',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(29,28,60,'Isabel Matsinhe Cumbe',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(30,28,100,'Ernesto Macuácua',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(31,29,62,'Sónia Matsinhe Massinga',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(32,30,63,'Celso Mabunda Mucavele',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(33,31,65,'Carlos Langa Sitoe',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(34,32,66,'Luísa Chambal Macuácua',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(35,33,68,'Luísa Nhantumbo Nhantumbo',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(36,34,69,'Zacarias Mabunda Langa',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(37,35,71,'Samuel Cumbe Machava',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(38,36,72,'Celeste Zimba Langa',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(39,37,74,'Sónia Mucavele Sitoe',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(40,38,75,'Edson Zimba Zimba',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(41,39,77,'Manuel Chissano Mabunda',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(42,40,78,'Esperança Langa Macuácua',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(43,41,80,'Palmira Tembe Uamusse',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(44,42,81,'Celso Chambal Cossa',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(45,43,83,'Nelson Matsinhe Zimba',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(46,44,84,'Sónia Langa Uamusse',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(47,45,86,'Dércia Tembe Cossa',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(48,46,87,'Rui Chissano Tembe',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(49,47,89,'Tomás Langa Machava',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(50,48,90,'Graça Cumbe Sitoe',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(51,49,92,'Luísa Cossa Machava',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(52,50,93,'Valter Uamusse Langa',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(53,51,95,'Jaime Chissano Mucavele',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(54,52,96,'Sónia Massinga Mabunda',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(55,53,98,'Graça Langa Uamusse',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(56,54,99,'Manuel Zimba Chambal',NULL,'pendente',NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48');
/*!40000 ALTER TABLE `destinatarios_comunicacoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `disciplinas`
--

DROP TABLE IF EXISTS `disciplinas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `disciplinas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `nome` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `codigo` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `disciplinas_escola_id_nome_unique` (`escola_id`,`nome`),
  UNIQUE KEY `disciplinas_escola_id_codigo_unique` (`escola_id`,`codigo`),
  CONSTRAINT `disciplinas_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `disciplinas`
--

LOCK TABLES `disciplinas` WRITE;
/*!40000 ALTER TABLE `disciplinas` DISABLE KEYS */;
INSERT INTO `disciplinas` VALUES (1,1,'Português','PORT','2026-11-26 14:20:27','2026-11-26 14:20:27'),(2,1,'Inglês','ING','2026-11-26 14:20:27','2026-11-26 14:20:27'),(3,1,'Matemática','MAT','2026-11-26 14:20:27','2026-11-26 14:20:27'),(4,1,'Física','FIS','2026-11-26 14:20:27','2026-11-26 14:20:27'),(5,1,'Química','QUIM','2026-11-26 14:20:27','2026-11-26 14:20:27'),(6,1,'Biologia','BIO','2026-11-26 14:20:27','2026-11-26 14:20:27'),(7,1,'Geografia','GEO','2026-11-26 14:20:27','2026-11-26 14:20:27'),(8,1,'História','HIST','2026-11-26 14:20:27','2026-11-26 14:20:27'),(9,1,'Filosofia','FIL','2026-11-26 14:20:27','2026-11-26 14:20:27'),(10,1,'Educação Física','EF','2026-11-26 14:20:27','2026-11-26 14:20:27'),(11,1,'Desenho e Geometria Descritiva','DGD','2026-11-26 14:20:27','2026-11-26 14:20:27'),(12,1,'Tecnologias de Informação e Comunicação','TIC','2026-11-26 14:20:27','2026-11-26 14:20:27');
/*!40000 ALTER TABLE `disciplinas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `documento_partilhas`
--

DROP TABLE IF EXISTS `documento_partilhas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `documento_partilhas` (
  `documento_id` bigint unsigned NOT NULL,
  `perfil_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`documento_id`,`perfil_id`),
  KEY `documento_partilhas_perfil_id_foreign` (`perfil_id`),
  CONSTRAINT `documento_partilhas_documento_id_foreign` FOREIGN KEY (`documento_id`) REFERENCES `documentos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `documento_partilhas_perfil_id_foreign` FOREIGN KEY (`perfil_id`) REFERENCES `perfis` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `documento_partilhas`
--

LOCK TABLES `documento_partilhas` WRITE;
/*!40000 ALTER TABLE `documento_partilhas` DISABLE KEYS */;
/*!40000 ALTER TABLE `documento_partilhas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `documento_utilizadores`
--

DROP TABLE IF EXISTS `documento_utilizadores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `documento_utilizadores` (
  `documento_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`documento_id`,`user_id`),
  KEY `documento_utilizadores_user_id_foreign` (`user_id`),
  CONSTRAINT `documento_utilizadores_documento_id_foreign` FOREIGN KEY (`documento_id`) REFERENCES `documentos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `documento_utilizadores_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `documento_utilizadores`
--

LOCK TABLES `documento_utilizadores` WRITE;
/*!40000 ALTER TABLE `documento_utilizadores` DISABLE KEYS */;
/*!40000 ALTER TABLE `documento_utilizadores` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `documentos`
--

DROP TABLE IF EXISTS `documentos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `documentos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `categoria` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ficheiro_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nome_original` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tamanho` bigint unsigned NOT NULL DEFAULT '0',
  `visibilidade` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'privado',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `documentos_escola_id_foreign` (`escola_id`),
  KEY `documentos_user_id_foreign` (`user_id`),
  CONSTRAINT `documentos_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `documentos_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `documentos`
--

LOCK TABLES `documentos` WRITE;
/*!40000 ALTER TABLE `documentos` DISABLE KEYS */;
/*!40000 ALTER TABLE `documentos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `documentos_oficiais`
--

DROP TABLE IF EXISTS `documentos_oficiais`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `documentos_oficiais` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `numero` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `aluno_id` bigint unsigned NOT NULL,
  `matricula_id` bigint unsigned DEFAULT NULL,
  `pedido_id` bigint unsigned DEFAULT NULL,
  `conteudo` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `dados` json DEFAULT NULL,
  `codigo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'por_aprovar',
  `emitido_por` bigint unsigned DEFAULT NULL,
  `aprovado_por` bigint unsigned DEFAULT NULL,
  `aprovado_em` timestamp NULL DEFAULT NULL,
  `anulado_em` timestamp NULL DEFAULT NULL,
  `motivo_anulacao` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `documentos_oficiais_escola_id_numero_unique` (`escola_id`,`numero`),
  UNIQUE KEY `documentos_oficiais_codigo_unique` (`codigo`),
  KEY `documentos_oficiais_aluno_id_foreign` (`aluno_id`),
  KEY `documentos_oficiais_matricula_id_foreign` (`matricula_id`),
  KEY `documentos_oficiais_pedido_id_foreign` (`pedido_id`),
  KEY `documentos_oficiais_emitido_por_foreign` (`emitido_por`),
  KEY `documentos_oficiais_aprovado_por_foreign` (`aprovado_por`),
  CONSTRAINT `documentos_oficiais_aluno_id_foreign` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `documentos_oficiais_aprovado_por_foreign` FOREIGN KEY (`aprovado_por`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `documentos_oficiais_emitido_por_foreign` FOREIGN KEY (`emitido_por`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `documentos_oficiais_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `documentos_oficiais_matricula_id_foreign` FOREIGN KEY (`matricula_id`) REFERENCES `matriculas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `documentos_oficiais_pedido_id_foreign` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos_documento` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `documentos_oficiais`
--

LOCK TABLES `documentos_oficiais` WRITE;
/*!40000 ALTER TABLE `documentos_oficiais` DISABLE KEYS */;
/*!40000 ALTER TABLE `documentos_oficiais` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `documentos_pre_inscricao`
--

DROP TABLE IF EXISTS `documentos_pre_inscricao`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `documentos_pre_inscricao` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pre_inscricao_id` bigint unsigned NOT NULL,
  `nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `caminho` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tamanho` bigint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `documentos_pre_inscricao_pre_inscricao_id_foreign` (`pre_inscricao_id`),
  CONSTRAINT `documentos_pre_inscricao_pre_inscricao_id_foreign` FOREIGN KEY (`pre_inscricao_id`) REFERENCES `pre_inscricoes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `documentos_pre_inscricao`
--

LOCK TABLES `documentos_pre_inscricao` WRITE;
/*!40000 ALTER TABLE `documentos_pre_inscricao` DISABLE KEYS */;
/*!40000 ALTER TABLE `documentos_pre_inscricao` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ementas`
--

DROP TABLE IF EXISTS `ementas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ementas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `data` date NOT NULL,
  `refeicao` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prato` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `preco` decimal(10,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ementas_escola_id_data_refeicao_unique` (`escola_id`,`data`,`refeicao`),
  CONSTRAINT `ementas_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ementas`
--

LOCK TABLES `ementas` WRITE;
/*!40000 ALTER TABLE `ementas` DISABLE KEYS */;
INSERT INTO `ementas` VALUES (1,1,'2026-11-23','almoco','Xima com caril de amendoim',NULL,60.00,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(2,1,'2026-11-24','almoco','Arroz com feijão',NULL,60.00,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(3,1,'2026-11-25','almoco','Massa com frango',NULL,60.00,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(4,1,'2026-11-26','almoco','Matapa com arroz',NULL,60.00,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(5,1,'2026-11-27','almoco','Peixe grelhado com batata',NULL,60.00,'2026-11-26 14:20:48','2026-11-26 14:20:48');
/*!40000 ALTER TABLE `ementas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `emprestimos`
--

DROP TABLE IF EXISTS `emprestimos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `emprestimos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `livro_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `emprestado_em` date NOT NULL,
  `devolver_ate` date NOT NULL,
  `devolvido_em` date DEFAULT NULL,
  `observacoes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `registado_por` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `emprestimos_escola_id_foreign` (`escola_id`),
  KEY `emprestimos_livro_id_foreign` (`livro_id`),
  KEY `emprestimos_user_id_foreign` (`user_id`),
  KEY `emprestimos_registado_por_foreign` (`registado_por`),
  CONSTRAINT `emprestimos_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `emprestimos_livro_id_foreign` FOREIGN KEY (`livro_id`) REFERENCES `livros` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `emprestimos_registado_por_foreign` FOREIGN KEY (`registado_por`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `emprestimos_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `emprestimos`
--

LOCK TABLES `emprestimos` WRITE;
/*!40000 ALTER TABLE `emprestimos` DISABLE KEYS */;
/*!40000 ALTER TABLE `emprestimos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `encarregados`
--

DROP TABLE IF EXISTS `encarregados`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `encarregados` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `contacto` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `profissao` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `encarregados_user_id_unique` (`user_id`),
  CONSTRAINT `encarregados_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `encarregados`
--

LOCK TABLES `encarregados` WRITE;
/*!40000 ALTER TABLE `encarregados` DISABLE KEYS */;
INSERT INTO `encarregados` VALUES (1,100,'841234567','Enfermeiro','2026-11-26 14:20:43','2026-11-26 14:20:43');
/*!40000 ALTER TABLE `encarregados` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `entidades`
--

DROP TABLE IF EXISTS `entidades`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `entidades` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nivel` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rede_id` bigint unsigned DEFAULT NULL,
  `nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `codigo` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `provincia` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `distrito` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `zip` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `localizacao` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contacto` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipo_escola` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nivel_ensino` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `entidades_nivel_codigo_unique` (`nivel`,`codigo`),
  KEY `entidades_rede_id_foreign` (`rede_id`),
  KEY `entidades_nivel_index` (`nivel`),
  CONSTRAINT `entidades_rede_id_foreign` FOREIGN KEY (`rede_id`) REFERENCES `entidades` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `entidades`
--

LOCK TABLES `entidades` WRITE;
/*!40000 ALTER TABLE `entidades` DISABLE KEYS */;
INSERT INTO `entidades` VALUES (1,'escola',NULL,'Escola Secundária de Demonstração','ESG-NMC-001','Maputo','Namaacha','ZIP Namaacha-Sede','Vila da Namaacha','21 000 000',NULL,'Pública','Ensino Secundário Geral',1,'2026-11-26 14:20:25','2026-11-26 14:20:25'),(2,'rede',NULL,'Rede de Escolas Comunitárias','REDE-01',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-26 14:20:26','2026-11-26 14:20:26'),(3,'escola',2,'Escola Secundária Comunitária de Boane','ESG-BOA-001','Maputo','Boane',NULL,NULL,NULL,NULL,'Comunitária','Ensino Secundário Geral',1,'2026-11-26 14:20:26','2026-11-26 14:20:26');
/*!40000 ALTER TABLE `entidades` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `entregas_modulo_caa`
--

DROP TABLE IF EXISTS `entregas_modulo_caa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `entregas_modulo_caa` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `modulo_id` bigint unsigned NOT NULL,
  `aluno_id` bigint unsigned NOT NULL,
  `entregue_em` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `entregas_modulo_caa_modulo_id_aluno_id_unique` (`modulo_id`,`aluno_id`),
  KEY `entregas_modulo_caa_aluno_id_foreign` (`aluno_id`),
  CONSTRAINT `entregas_modulo_caa_aluno_id_foreign` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `entregas_modulo_caa_modulo_id_foreign` FOREIGN KEY (`modulo_id`) REFERENCES `modulos_caa` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `entregas_modulo_caa`
--

LOCK TABLES `entregas_modulo_caa` WRITE;
/*!40000 ALTER TABLE `entregas_modulo_caa` DISABLE KEYS */;
/*!40000 ALTER TABLE `entregas_modulo_caa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `eventos`
--

DROP TABLE IF EXISTS `eventos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `eventos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'actividade',
  `inicio` datetime NOT NULL,
  `fim` datetime DEFAULT NULL,
  `local` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `publico` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'todos',
  `acta` longtext COLLATE utf8mb4_unicode_ci,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `eventos_escola_id_foreign` (`escola_id`),
  KEY `eventos_user_id_foreign` (`user_id`),
  CONSTRAINT `eventos_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `eventos_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `eventos`
--

LOCK TABLES `eventos` WRITE;
/*!40000 ALTER TABLE `eventos` DISABLE KEYS */;
INSERT INTO `eventos` VALUES (1,1,'Reunião de pais e encarregados','reuniao','2026-12-03 09:00:00',NULL,'Escola',NULL,'encarregados',NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(2,1,'Conselho de notas do trimestre','reuniao','2026-12-06 09:00:00',NULL,'Escola',NULL,'professores',NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(3,1,'Feira de Ciências','actividade','2026-12-10 09:00:00',NULL,'Escola',NULL,'todos',NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(4,1,'Dia da Família','feriado','2026-12-21 09:00:00',NULL,'Escola',NULL,'todos',NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48');
/*!40000 ALTER TABLE `eventos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `exame_vigilantes`
--

DROP TABLE IF EXISTS `exame_vigilantes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `exame_vigilantes` (
  `exame_id` bigint unsigned NOT NULL,
  `professor_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`exame_id`,`professor_id`),
  KEY `exame_vigilantes_professor_id_foreign` (`professor_id`),
  CONSTRAINT `exame_vigilantes_exame_id_foreign` FOREIGN KEY (`exame_id`) REFERENCES `exames` (`id`) ON DELETE CASCADE,
  CONSTRAINT `exame_vigilantes_professor_id_foreign` FOREIGN KEY (`professor_id`) REFERENCES `professores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `exame_vigilantes`
--

LOCK TABLES `exame_vigilantes` WRITE;
/*!40000 ALTER TABLE `exame_vigilantes` DISABLE KEYS */;
INSERT INTO `exame_vigilantes` VALUES (1,1),(1,2);
/*!40000 ALTER TABLE `exame_vigilantes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `exames`
--

DROP TABLE IF EXISTS `exames`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `exames` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `ano_lectivo_id` bigint unsigned NOT NULL,
  `disciplina_id` bigint unsigned NOT NULL,
  `classe` tinyint unsigned NOT NULL,
  `epoca` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'normal',
  `data` date NOT NULL,
  `hora_inicio` time NOT NULL,
  `duracao` smallint unsigned NOT NULL,
  `sala` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'agendado',
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `exames_escola_id_foreign` (`escola_id`),
  KEY `exames_ano_lectivo_id_foreign` (`ano_lectivo_id`),
  KEY `exames_disciplina_id_foreign` (`disciplina_id`),
  CONSTRAINT `exames_ano_lectivo_id_foreign` FOREIGN KEY (`ano_lectivo_id`) REFERENCES `anos_lectivos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `exames_disciplina_id_foreign` FOREIGN KEY (`disciplina_id`) REFERENCES `disciplinas` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `exames_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `exames`
--

LOCK TABLES `exames` WRITE;
/*!40000 ALTER TABLE `exames` DISABLE KEYS */;
INSERT INTO `exames` VALUES (1,1,1,3,12,'normal','2026-12-11','08:00:00',120,'Sala 4','agendado',NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48');
/*!40000 ALTER TABLE `exames` ENABLE KEYS */;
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
-- Table structure for table `faltas_funcionarios`
--

DROP TABLE IF EXISTS `faltas_funcionarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `faltas_funcionarios` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `funcionario_id` bigint unsigned NOT NULL,
  `data` date NOT NULL,
  `tipo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'injustificada',
  `dias` decimal(4,1) NOT NULL DEFAULT '1.0',
  `motivo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `faltas_funcionarios_escola_id_foreign` (`escola_id`),
  KEY `faltas_funcionarios_funcionario_id_foreign` (`funcionario_id`),
  KEY `faltas_funcionarios_user_id_foreign` (`user_id`),
  CONSTRAINT `faltas_funcionarios_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `faltas_funcionarios_funcionario_id_foreign` FOREIGN KEY (`funcionario_id`) REFERENCES `funcionarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `faltas_funcionarios_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `faltas_funcionarios`
--

LOCK TABLES `faltas_funcionarios` WRITE;
/*!40000 ALTER TABLE `faltas_funcionarios` DISABLE KEYS */;
/*!40000 ALTER TABLE `faltas_funcionarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fichas_saude`
--

DROP TABLE IF EXISTS `fichas_saude`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fichas_saude` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `aluno_id` bigint unsigned NOT NULL,
  `grupo_sanguineo` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alergias` text COLLATE utf8mb4_unicode_ci,
  `doencas_cronicas` text COLLATE utf8mb4_unicode_ci,
  `medicacao` text COLLATE utf8mb4_unicode_ci,
  `necessidades_especiais` text COLLATE utf8mb4_unicode_ci,
  `contacto_emergencia_nome` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contacto_emergencia_telefone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fichas_saude_aluno_id_unique` (`aluno_id`),
  KEY `fichas_saude_escola_id_foreign` (`escola_id`),
  CONSTRAINT `fichas_saude_aluno_id_foreign` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fichas_saude_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fichas_saude`
--

LOCK TABLES `fichas_saude` WRITE;
/*!40000 ALTER TABLE `fichas_saude` DISABLE KEYS */;
/*!40000 ALTER TABLE `fichas_saude` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fotos`
--

DROP TABLE IF EXISTS `fotos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fotos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `album_id` bigint unsigned NOT NULL,
  `caminho` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `legenda` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ordem` int unsigned NOT NULL DEFAULT '0',
  `tamanho` bigint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fotos_album_id_foreign` (`album_id`),
  CONSTRAINT `fotos_album_id_foreign` FOREIGN KEY (`album_id`) REFERENCES `albuns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fotos`
--

LOCK TABLES `fotos` WRITE;
/*!40000 ALTER TABLE `fotos` DISABLE KEYS */;
/*!40000 ALTER TABLE `fotos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `funcionarios`
--

DROP TABLE IF EXISTS `funcionarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `funcionarios` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `professor_id` bigint unsigned DEFAULT NULL,
  `nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `bi` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nuit` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sexo` char(1) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data_nascimento` date DEFAULT NULL,
  `contacto` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cargo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `departamento` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipo_vinculo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'efectivo',
  `data_admissao` date NOT NULL,
  `data_saida` date DEFAULT NULL,
  `salario_base` decimal(14,2) NOT NULL DEFAULT '0.00',
  `subsidios` decimal(14,2) NOT NULL DEFAULT '0.00',
  `banco` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nib` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'activo',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `funcionarios_escola_id_foreign` (`escola_id`),
  KEY `funcionarios_user_id_foreign` (`user_id`),
  KEY `funcionarios_professor_id_foreign` (`professor_id`),
  CONSTRAINT `funcionarios_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `funcionarios_professor_id_foreign` FOREIGN KEY (`professor_id`) REFERENCES `professores` (`id`) ON DELETE SET NULL,
  CONSTRAINT `funcionarios_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `funcionarios`
--

LOCK TABLES `funcionarios` WRITE;
/*!40000 ALTER TABLE `funcionarios` DISABLE KEYS */;
INSERT INTO `funcionarios` VALUES (1,1,8,1,'Tomás Muianga',NULL,NULL,NULL,NULL,NULL,'prof.1@siga.test','Professor','Pedagógico','efectivo','2020-02-03',NULL,22000.00,1500.00,NULL,NULL,'activo','2026-11-26 14:20:48','2026-11-26 14:20:48'),(2,1,9,2,'Beatriz Sitoe',NULL,NULL,NULL,NULL,NULL,'prof.2@siga.test','Professor','Pedagógico','efectivo','2020-02-03',NULL,22000.00,1500.00,NULL,NULL,'activo','2026-11-26 14:20:48','2026-11-26 14:20:48'),(3,1,10,3,'Samuel Macuácua',NULL,NULL,NULL,NULL,NULL,'prof.3@siga.test','Professor','Pedagógico','efectivo','2020-02-03',NULL,22000.00,1500.00,NULL,NULL,'activo','2026-11-26 14:20:48','2026-11-26 14:20:48'),(4,1,11,4,'Hortência Uamusse',NULL,NULL,NULL,NULL,NULL,'prof.4@siga.test','Professor','Pedagógico','efectivo','2020-02-03',NULL,22000.00,1500.00,NULL,NULL,'activo','2026-11-26 14:20:48','2026-11-26 14:20:48'),(5,1,12,5,'Valter Tembe',NULL,NULL,NULL,NULL,NULL,'prof.5@siga.test','Professor','Pedagógico','efectivo','2020-02-03',NULL,22000.00,1500.00,NULL,NULL,'activo','2026-11-26 14:20:48','2026-11-26 14:20:48'),(6,1,13,6,'Celeste Mucavele',NULL,NULL,NULL,NULL,NULL,'professor@siga.test','Professor','Pedagógico','efectivo','2020-02-03',NULL,22000.00,1500.00,NULL,NULL,'activo','2026-11-26 14:20:48','2026-11-26 14:20:48'),(7,1,14,7,'Inácio Novela',NULL,NULL,NULL,NULL,NULL,'prof.7@siga.test','Professor','Pedagógico','efectivo','2020-02-03',NULL,22000.00,1500.00,NULL,NULL,'activo','2026-11-26 14:20:48','2026-11-26 14:20:48'),(8,1,15,8,'Rosa Cossa',NULL,NULL,NULL,NULL,NULL,'prof.8@siga.test','Professor','Pedagógico','efectivo','2020-02-03',NULL,22000.00,1500.00,NULL,NULL,'activo','2026-11-26 14:20:48','2026-11-26 14:20:48'),(9,1,16,9,'Carlos Tembe',NULL,NULL,NULL,NULL,NULL,'prof.9@siga.test','Professor','Pedagógico','efectivo','2020-02-03',NULL,22000.00,1500.00,NULL,NULL,'activo','2026-11-26 14:20:48','2026-11-26 14:20:48'),(10,1,17,10,'Palmira Chissano',NULL,NULL,NULL,NULL,NULL,'prof.10@siga.test','Professor','Pedagógico','efectivo','2020-02-03',NULL,22000.00,1500.00,NULL,NULL,'activo','2026-11-26 14:20:48','2026-11-26 14:20:48'),(11,1,18,11,'Tomás Sitoe',NULL,NULL,NULL,NULL,NULL,'prof.11@siga.test','Professor','Pedagógico','efectivo','2020-02-03',NULL,22000.00,1500.00,NULL,NULL,'activo','2026-11-26 14:20:48','2026-11-26 14:20:48'),(12,1,19,12,'Telma Sitoe',NULL,NULL,NULL,NULL,NULL,'prof.12@siga.test','Professor','Pedagógico','efectivo','2020-02-03',NULL,22000.00,1500.00,NULL,NULL,'activo','2026-11-26 14:20:48','2026-11-26 14:20:48'),(13,1,105,NULL,'Bibliotecária',NULL,NULL,NULL,NULL,NULL,'biblioteca@siga.test','Bibliotecária','Administrativo','contratado','2022-01-10',NULL,14000.00,0.00,NULL,NULL,'activo','2026-11-26 14:20:48','2026-11-26 14:20:48'),(14,1,104,NULL,'Porteiro',NULL,NULL,NULL,NULL,NULL,'porteiro@siga.test','Porteiro','Administrativo','contratado','2022-01-10',NULL,14000.00,0.00,NULL,NULL,'activo','2026-11-26 14:20:48','2026-11-26 14:20:48'),(15,1,103,NULL,'Técnico de Recursos Humanos',NULL,NULL,NULL,NULL,NULL,'rh@siga.test','Técnico de Recursos Humanos','Administrativo','contratado','2022-01-10',NULL,14000.00,0.00,NULL,NULL,'activo','2026-11-26 14:20:48','2026-11-26 14:20:48'),(16,1,4,NULL,'Secretaria Académica',NULL,NULL,NULL,NULL,NULL,'secretaria@siga.test','Secretaria Académica','Administrativo','contratado','2022-01-10',NULL,14000.00,0.00,NULL,NULL,'activo','2026-11-26 14:20:48','2026-11-26 14:20:48'),(17,1,101,NULL,'Tesoureira da Escola',NULL,NULL,NULL,NULL,NULL,'tesoureiro@siga.test','Tesoureira da Escola','Administrativo','contratado','2022-01-10',NULL,14000.00,0.00,NULL,NULL,'activo','2026-11-26 14:20:48','2026-11-26 14:20:48'),(18,1,108,NULL,'Motorista',NULL,NULL,NULL,NULL,NULL,NULL,'Motorista',NULL,'contratado','2023-01-09',NULL,12000.00,0.00,NULL,NULL,'activo','2026-11-26 14:20:48','2026-11-26 14:20:48');
/*!40000 ALTER TABLE `funcionarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `horarios`
--

DROP TABLE IF EXISTS `horarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `horarios` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `turma_id` bigint unsigned NOT NULL,
  `turma_disciplina_id` bigint unsigned NOT NULL,
  `dia_semana` tinyint unsigned NOT NULL,
  `tempo_lectivo_id` bigint unsigned NOT NULL,
  `sala` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `horarios_turma_id_dia_semana_tempo_lectivo_id_unique` (`turma_id`,`dia_semana`,`tempo_lectivo_id`),
  KEY `horarios_turma_disciplina_id_foreign` (`turma_disciplina_id`),
  KEY `horarios_tempo_lectivo_id_foreign` (`tempo_lectivo_id`),
  KEY `horarios_dia_semana_tempo_lectivo_id_index` (`dia_semana`,`tempo_lectivo_id`),
  CONSTRAINT `horarios_tempo_lectivo_id_foreign` FOREIGN KEY (`tempo_lectivo_id`) REFERENCES `tempos_lectivos` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `horarios_turma_disciplina_id_foreign` FOREIGN KEY (`turma_disciplina_id`) REFERENCES `turma_disciplinas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `horarios_turma_id_foreign` FOREIGN KEY (`turma_id`) REFERENCES `turmas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=129 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `horarios`
--

LOCK TABLES `horarios` WRITE;
/*!40000 ALTER TABLE `horarios` DISABLE KEYS */;
INSERT INTO `horarios` VALUES (1,1,1,3,5,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(2,1,1,1,7,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(3,1,1,4,2,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(4,1,1,5,3,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(5,1,3,4,7,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(6,1,3,3,6,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(7,1,3,2,1,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(8,1,3,1,6,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(9,1,2,4,1,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(10,1,2,5,4,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(11,1,2,3,3,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(12,1,4,4,5,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(13,1,4,2,4,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(14,1,4,1,5,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(15,1,5,2,3,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(16,1,5,5,1,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(17,1,5,4,4,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(18,1,6,2,6,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(19,1,6,3,7,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(20,1,6,5,2,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(21,1,7,1,4,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(22,1,7,3,2,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(23,1,8,5,7,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(24,1,8,2,2,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(25,1,9,2,7,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(26,1,9,5,6,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(27,1,10,4,6,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(28,1,10,2,5,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(29,1,11,5,5,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(30,1,11,1,1,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(31,1,12,1,2,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(32,1,12,3,4,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(33,2,13,4,8,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(34,2,13,5,9,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(35,2,13,2,9,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(36,2,13,1,13,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(37,2,15,3,10,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(38,2,15,5,10,NULL,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(39,2,15,4,10,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(40,2,15,2,11,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(41,2,14,2,14,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(42,2,14,3,12,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(43,2,14,5,11,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(44,2,16,5,14,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(45,2,16,1,14,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(46,2,16,4,12,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(47,2,17,2,10,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(48,2,17,1,10,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(49,2,17,3,11,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(50,2,18,1,12,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(51,2,18,3,9,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(52,2,18,4,9,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(53,2,19,2,13,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(54,2,19,1,9,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(55,2,20,4,13,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(56,2,20,2,8,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(57,2,21,1,8,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(58,2,21,3,8,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(59,2,22,5,12,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(60,2,22,4,11,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(61,2,23,3,13,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(62,2,23,5,8,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(63,2,24,5,13,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(64,2,24,2,12,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(65,3,25,2,3,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(66,3,25,3,1,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(67,3,25,4,5,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(68,3,25,5,7,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(69,3,27,3,5,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(70,3,27,5,2,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(71,3,27,2,7,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(72,3,27,1,3,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(73,3,26,2,1,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(74,3,26,1,2,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(75,3,26,3,6,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(76,3,28,4,6,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(77,3,28,2,6,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(78,3,28,1,1,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(79,3,29,3,7,NULL,'2026-11-26 14:20:41','2026-11-26 14:20:41'),(80,3,29,4,1,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(81,3,29,5,4,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(82,3,30,2,4,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(83,3,30,1,6,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(84,3,30,4,7,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(85,3,31,5,6,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(86,3,31,3,3,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(87,3,32,2,5,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(88,3,32,1,7,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(89,3,33,5,1,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(90,3,33,3,2,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(91,3,34,4,2,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(92,3,34,1,5,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(93,3,35,4,3,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(94,3,35,2,2,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(95,3,36,4,4,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(96,3,36,1,4,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(97,4,37,2,13,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(98,4,37,5,13,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(99,4,37,3,9,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(100,4,37,4,9,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(101,4,39,2,10,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(102,4,39,3,12,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(103,4,39,1,13,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(104,4,39,5,14,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(105,4,38,2,11,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(106,4,38,1,10,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(107,4,38,3,14,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(108,4,40,3,8,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(109,4,40,1,9,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(110,4,40,4,13,NULL,'2026-11-26 14:20:42','2026-11-26 14:20:42'),(111,4,41,5,8,NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(112,4,41,3,13,NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(113,4,41,2,14,NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(114,4,42,5,12,NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(115,4,42,4,12,NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(116,4,42,1,11,NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(117,4,43,1,8,NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(118,4,43,5,9,NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(119,4,44,3,11,NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(120,4,44,5,10,NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(121,4,45,4,11,NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(122,4,45,2,12,NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(123,4,46,4,8,NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(124,4,46,2,8,NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(125,4,47,1,14,NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(126,4,47,4,14,NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(127,4,48,1,12,NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(128,4,48,5,11,NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43');
/*!40000 ALTER TABLE `horarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `identidades_visuais`
--

DROP TABLE IF EXISTS `identidades_visuais`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `identidades_visuais` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `entidade_id` bigint unsigned DEFAULT NULL,
  `nome` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sigla` varchar(12) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `slogan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cor_primaria` varchar(7) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cor_secundaria` varchar(7) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `favicon_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `website` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rodape` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `identidades_visuais_entidade_id_unique` (`entidade_id`),
  CONSTRAINT `identidades_visuais_entidade_id_foreign` FOREIGN KEY (`entidade_id`) REFERENCES `entidades` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `identidades_visuais`
--

LOCK TABLES `identidades_visuais` WRITE;
/*!40000 ALTER TABLE `identidades_visuais` DISABLE KEYS */;
INSERT INTO `identidades_visuais` VALUES (1,NULL,NULL,NULL,NULL,NULL,'#142a5c','identidade/plataforma/Tx0mucPzldXnmLmxxX4o2ngyq5XbL7p6xGuYCxW7.webp','identidade/plataforma/7ohITKWQxmcEDH618B5Pl4qcbaOjxy2LJv6BxmXL.png',NULL,NULL,NULL,'WSystems & TDR','2026-11-26 14:23:21','2026-11-26 14:24:00');
/*!40000 ALTER TABLE `identidades_visuais` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inscricoes_exames`
--

DROP TABLE IF EXISTS `inscricoes_exames`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `inscricoes_exames` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `exame_id` bigint unsigned NOT NULL,
  `aluno_id` bigint unsigned NOT NULL,
  `presente` tinyint(1) DEFAULT NULL,
  `nota` decimal(4,1) DEFAULT NULL,
  `ocorrencia` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inscricoes_exames_exame_id_aluno_id_unique` (`exame_id`,`aluno_id`),
  KEY `inscricoes_exames_aluno_id_foreign` (`aluno_id`),
  CONSTRAINT `inscricoes_exames_aluno_id_foreign` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inscricoes_exames_exame_id_foreign` FOREIGN KEY (`exame_id`) REFERENCES `exames` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inscricoes_exames`
--

LOCK TABLES `inscricoes_exames` WRITE;
/*!40000 ALTER TABLE `inscricoes_exames` DISABLE KEYS */;
INSERT INTO `inscricoes_exames` VALUES (1,1,61,NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(2,1,62,NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(3,1,63,NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(4,1,64,NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(5,1,65,NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(6,1,66,NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(7,1,67,NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(8,1,68,NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(9,1,69,NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(10,1,70,NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(11,1,71,NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(12,1,72,NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(13,1,73,NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(14,1,74,NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(15,1,75,NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(16,1,76,NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(17,1,77,NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(18,1,78,NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(19,1,79,NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(20,1,80,NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48');
/*!40000 ALTER TABLE `inscricoes_exames` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inscricoes_transporte`
--

DROP TABLE IF EXISTS `inscricoes_transporte`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `inscricoes_transporte` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `rota_id` bigint unsigned NOT NULL,
  `aluno_id` bigint unsigned NOT NULL,
  `paragem` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'activa',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inscricoes_transporte_rota_id_aluno_id_unique` (`rota_id`,`aluno_id`),
  KEY `inscricoes_transporte_escola_id_foreign` (`escola_id`),
  KEY `inscricoes_transporte_aluno_id_foreign` (`aluno_id`),
  CONSTRAINT `inscricoes_transporte_aluno_id_foreign` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inscricoes_transporte_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `inscricoes_transporte_rota_id_foreign` FOREIGN KEY (`rota_id`) REFERENCES `rotas_transporte` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inscricoes_transporte`
--

LOCK TABLES `inscricoes_transporte` WRITE;
/*!40000 ALTER TABLE `inscricoes_transporte` DISABLE KEYS */;
INSERT INTO `inscricoes_transporte` VALUES (1,1,1,1,'Mercado da Vila','activa','2026-11-26 14:20:48','2026-11-26 14:20:48'),(2,1,1,2,'Mercado da Vila','activa','2026-11-26 14:20:48','2026-11-26 14:20:48'),(3,1,1,3,'Mercado da Vila','activa','2026-11-26 14:20:48','2026-11-26 14:20:48'),(4,1,1,4,'Mercado da Vila','activa','2026-11-26 14:20:48','2026-11-26 14:20:48'),(5,1,1,5,'Mercado da Vila','activa','2026-11-26 14:20:48','2026-11-26 14:20:48'),(6,1,1,6,'Mercado da Vila','activa','2026-11-26 14:20:48','2026-11-26 14:20:48'),(7,1,1,7,'Mercado da Vila','activa','2026-11-26 14:20:48','2026-11-26 14:20:48'),(8,1,1,8,'Mercado da Vila','activa','2026-11-26 14:20:48','2026-11-26 14:20:48');
/*!40000 ALTER TABLE `inscricoes_transporte` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `integracoes`
--

DROP TABLE IF EXISTS `integracoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `integracoes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `entidade_id` bigint unsigned NOT NULL,
  `tipo` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '0',
  `driver` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `credenciais` text COLLATE utf8mb4_unicode_ci,
  `opcoes` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `integracoes_entidade_id_tipo_unique` (`entidade_id`,`tipo`),
  CONSTRAINT `integracoes_entidade_id_foreign` FOREIGN KEY (`entidade_id`) REFERENCES `entidades` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `integracoes`
--

LOCK TABLES `integracoes` WRITE;
/*!40000 ALTER TABLE `integracoes` DISABLE KEYS */;
INSERT INTO `integracoes` VALUES (1,1,'ia',1,'simulado','eyJpdiI6InVzVlUyb0VxQXhLWFNFMjNmeExDVVE9PSIsInZhbHVlIjoienNMN2MrdWY5QzJ2aWo5WHVwbmR5UT09IiwibWFjIjoiM2I5MTQ5Y2I2MmI4MmFiNWZmMTE5N2M3NjUzMDRlZjJhNjZhZjhkZDA0NDVjZDdkM2Q2NDY2ODdjZTg0YzNjMCIsInRhZyI6IiJ9','[]','2026-11-26 14:20:43','2026-11-26 14:20:43'),(2,1,'sms',1,'registo','eyJpdiI6IkRXQlZndUd0d053eFdhZCs0RmdCbGc9PSIsInZhbHVlIjoiVUxyZWplRHVuY0FSLzBOZXNiR0lrUT09IiwibWFjIjoiNDk5Mzc5OTQ4OGI3ZTY1YjVlNDYwM2YxYzE5MmYwMDcxOTAzNmJlN2NiMWNjMDgwMTljNDA0YjVlNjYxNTZiOCIsInRhZyI6IiJ9','[]','2026-11-26 14:20:43','2026-11-26 14:20:43'),(3,1,'mpesa',0,'simulado','eyJpdiI6Im56dkZKeHBBSU54cmE2M1YvR3dXK3c9PSIsInZhbHVlIjoiS1hyTkovQUp5anRsbmVnQVNzMHhnUT09IiwibWFjIjoiYTI0OTk2M2YxNzk3ZmEwOTczOWZhMDlmMmE3YTY5MmQyNzBjYjI5OTUzYTQ4MGJiNmNjMWQwNzFkNTRkMjdmNyIsInRhZyI6IiJ9','[]','2026-11-26 14:20:43','2026-11-26 16:55:49');
/*!40000 ALTER TABLE `integracoes` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=55 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
INSERT INTO `jobs` VALUES (1,'default','{\"uuid\":\"22c8854c-978c-4ffc-8b99-4ecce90f5633\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:1;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710044,\"delay\":null}',0,NULL,1795710044,1795710044),(2,'default','{\"uuid\":\"d4fef45f-72bd-4c76-88a5-0a28e6a75055\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:2;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710044,\"delay\":null}',0,NULL,1795710044,1795710044),(3,'default','{\"uuid\":\"74ef2121-f2f3-4d68-97d6-4adaec073e59\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:3;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710044,\"delay\":null}',0,NULL,1795710044,1795710044),(4,'default','{\"uuid\":\"3087f976-50de-4c41-8f88-173d6edfe4cb\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:4;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710044,\"delay\":null}',0,NULL,1795710044,1795710044),(5,'default','{\"uuid\":\"1a5bd520-a784-431e-a551-c65090c2b65e\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:5;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710044,\"delay\":null}',0,NULL,1795710044,1795710044),(6,'default','{\"uuid\":\"f7c2679d-35cf-4e0e-8c27-9ebc9d5b0ed2\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:6;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710044,\"delay\":null}',0,NULL,1795710044,1795710044),(7,'default','{\"uuid\":\"725fbb4e-825b-4992-8799-63b076219696\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:7;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710044,\"delay\":null}',0,NULL,1795710044,1795710044),(8,'default','{\"uuid\":\"59501fed-3ac2-406f-a70c-15f73f6d9ff7\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:8;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710045,\"delay\":null}',0,NULL,1795710045,1795710045),(9,'default','{\"uuid\":\"ab974bc6-6fc8-42ea-a9e0-a7b50ccec6b2\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:9;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710045,\"delay\":null}',0,NULL,1795710045,1795710045),(10,'default','{\"uuid\":\"d5a241a4-86b0-4586-940b-fa4a4ba8d45a\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:10;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710045,\"delay\":null}',0,NULL,1795710045,1795710045),(11,'default','{\"uuid\":\"11086cae-a565-4e3f-b212-e5f30012bfbe\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:11;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710045,\"delay\":null}',0,NULL,1795710045,1795710045),(12,'default','{\"uuid\":\"9deb1931-1be0-4853-811c-bacd31d6a9e3\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:12;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710045,\"delay\":null}',0,NULL,1795710045,1795710045),(13,'default','{\"uuid\":\"e94de754-9621-4f82-8134-376e68c555c8\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:13;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710045,\"delay\":null}',0,NULL,1795710045,1795710045),(14,'default','{\"uuid\":\"85987405-e609-4a69-bb3a-5cff1de4fb71\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:14;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710045,\"delay\":null}',0,NULL,1795710045,1795710045),(15,'default','{\"uuid\":\"5cbd643d-ba72-452c-9887-d8cfc7469dc3\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:15;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710045,\"delay\":null}',0,NULL,1795710045,1795710045),(16,'default','{\"uuid\":\"0bd070a8-c276-473d-9aff-f3f2fd974b8f\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:16;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710045,\"delay\":null}',0,NULL,1795710045,1795710045),(17,'default','{\"uuid\":\"e3b32038-8689-4022-9fb2-44fdfba9e458\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:17;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710045,\"delay\":null}',0,NULL,1795710045,1795710045),(18,'default','{\"uuid\":\"a0b544d9-6cf3-4cae-bc71-a4fba3aa383c\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:18;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710045,\"delay\":null}',0,NULL,1795710045,1795710045),(19,'default','{\"uuid\":\"9178637d-295a-4503-a902-317c4c6f51c1\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:19;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710045,\"delay\":null}',0,NULL,1795710045,1795710045),(20,'default','{\"uuid\":\"164e058d-37f1-4a3d-a9f0-e52d3587c183\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:20;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710045,\"delay\":null}',0,NULL,1795710045,1795710045),(21,'default','{\"uuid\":\"984fbcf4-9766-4574-b106-1c4028d0ea3b\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:21;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710045,\"delay\":null}',0,NULL,1795710045,1795710045),(22,'default','{\"uuid\":\"2614a4e5-16b7-4065-8a14-93fd239d660f\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:22;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710045,\"delay\":null}',0,NULL,1795710045,1795710045),(23,'default','{\"uuid\":\"bb24f863-5203-4f23-8cdb-cdbc7c4a7ab7\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:23;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710046,\"delay\":null}',0,NULL,1795710046,1795710046),(24,'default','{\"uuid\":\"d7d6b8b8-2b93-4dcc-8516-50968b9e9477\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:24;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710046,\"delay\":null}',0,NULL,1795710046,1795710046),(25,'default','{\"uuid\":\"e4d3cce8-0235-4745-b1ff-69bce2b641bf\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:25;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710046,\"delay\":null}',0,NULL,1795710046,1795710046),(26,'default','{\"uuid\":\"752ffebe-7f56-4785-bd43-79ee6a847ffe\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:26;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710046,\"delay\":null}',0,NULL,1795710046,1795710046),(27,'default','{\"uuid\":\"6d7675bf-e9f1-4660-b85d-4fc4193ae707\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:27;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710046,\"delay\":null}',0,NULL,1795710046,1795710046),(28,'default','{\"uuid\":\"1594bc7d-1a72-4a78-84dc-c15d6dbe64b6\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:28;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710046,\"delay\":null}',0,NULL,1795710046,1795710046),(29,'default','{\"uuid\":\"61c50043-2896-47ea-89c5-6e6b56e2e9a2\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:29;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710046,\"delay\":null}',0,NULL,1795710046,1795710046),(30,'default','{\"uuid\":\"4bf23c58-d53e-4487-b9e3-3c24da819086\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:30;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710046,\"delay\":null}',0,NULL,1795710046,1795710046),(31,'default','{\"uuid\":\"b0a8b3e4-f050-414e-83ee-0d618cf3b29e\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:31;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710046,\"delay\":null}',0,NULL,1795710046,1795710046),(32,'default','{\"uuid\":\"30d83fc4-6d5b-4fe6-adf6-1d701b1b422b\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:32;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710046,\"delay\":null}',0,NULL,1795710046,1795710046),(33,'default','{\"uuid\":\"51398542-3543-4784-93f4-676bcf4af6e3\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:33;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710046,\"delay\":null}',0,NULL,1795710046,1795710046),(34,'default','{\"uuid\":\"bccc2419-8dff-478f-94d9-c7ce51784554\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:34;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710046,\"delay\":null}',0,NULL,1795710046,1795710046),(35,'default','{\"uuid\":\"cd8a499c-36de-4f49-8553-6b9f575b79c0\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:35;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710047,\"delay\":null}',0,NULL,1795710047,1795710047),(36,'default','{\"uuid\":\"86692ca4-ee9f-4094-9952-f991c232b12c\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:36;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710047,\"delay\":null}',0,NULL,1795710047,1795710047),(37,'default','{\"uuid\":\"24197b9c-be04-4194-82d5-8e7e9ac46482\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:37;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710047,\"delay\":null}',0,NULL,1795710047,1795710047),(38,'default','{\"uuid\":\"52b3da2e-643a-4ddc-b8c5-1340c01b4a52\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:38;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710047,\"delay\":null}',0,NULL,1795710047,1795710047),(39,'default','{\"uuid\":\"a7582096-1057-41ae-97da-739e62a36663\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:39;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710047,\"delay\":null}',0,NULL,1795710047,1795710047),(40,'default','{\"uuid\":\"eafe01fa-a9d3-4ed1-a1d3-34d8c4ac2f36\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:40;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710047,\"delay\":null}',0,NULL,1795710047,1795710047),(41,'default','{\"uuid\":\"1140ff38-f644-4cf0-84a9-950bb37e4c4b\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:41;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710047,\"delay\":null}',0,NULL,1795710047,1795710047),(42,'default','{\"uuid\":\"7fae498e-bd13-43ef-a211-97dae88afca6\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:42;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710047,\"delay\":null}',0,NULL,1795710047,1795710047),(43,'default','{\"uuid\":\"30c84d4d-3ac9-40ee-8171-771d9dbee44f\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:43;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710047,\"delay\":null}',0,NULL,1795710047,1795710047),(44,'default','{\"uuid\":\"663549d0-ea7c-4cd7-a54c-842836502b53\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:44;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710047,\"delay\":null}',0,NULL,1795710047,1795710047),(45,'default','{\"uuid\":\"02206d90-1386-4993-8620-439904e7b2c2\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:45;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710047,\"delay\":null}',0,NULL,1795710047,1795710047),(46,'default','{\"uuid\":\"4547745a-d2ac-4224-8839-e9fffe9d2f02\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:46;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710047,\"delay\":null}',0,NULL,1795710047,1795710047),(47,'default','{\"uuid\":\"f97e7652-3385-4095-9954-a2c84d3bf5a6\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:47;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710048,\"delay\":null}',0,NULL,1795710048,1795710048),(48,'default','{\"uuid\":\"e184104c-7da5-41f6-9ad8-9026db62bf88\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:48;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710048,\"delay\":null}',0,NULL,1795710048,1795710048),(49,'default','{\"uuid\":\"1340183b-7b24-45f3-9445-b5b48ebb12b1\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:49;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710048,\"delay\":null}',0,NULL,1795710048,1795710048),(50,'default','{\"uuid\":\"11d8f834-c124-40c0-8cef-7b4162bcad1a\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:50;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710048,\"delay\":null}',0,NULL,1795710048,1795710048),(51,'default','{\"uuid\":\"684fd620-8129-4345-92bd-705afc1157c4\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:51;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710048,\"delay\":null}',0,NULL,1795710048,1795710048),(52,'default','{\"uuid\":\"20dd517c-6b27-4239-b8e2-e23dd722f81b\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:52;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710048,\"delay\":null}',0,NULL,1795710048,1795710048),(53,'default','{\"uuid\":\"fed596a5-edf4-4a41-8451-22c1b50c9961\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:53;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710048,\"delay\":null}',0,NULL,1795710048,1795710048),(54,'default','{\"uuid\":\"283e8d7e-096f-493e-b9b7-2157e0c3bcff\",\"displayName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\",\"command\":\"O:48:\\\"App\\\\Modules\\\\Communication\\\\Jobs\\\\EnviarComunicacao\\\":2:{s:13:\\\"comunicacaoId\\\";i:54;s:8:\\\"escolaId\\\";i:1;}\",\"batchId\":null},\"createdAt\":1795710048,\"delay\":null}',0,NULL,1795710048,1795710048);
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lancamento_linhas`
--

DROP TABLE IF EXISTS `lancamento_linhas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lancamento_linhas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lancamento_id` bigint unsigned NOT NULL,
  `conta_id` bigint unsigned NOT NULL,
  `debito` decimal(14,2) NOT NULL DEFAULT '0.00',
  `credito` decimal(14,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`id`),
  KEY `lancamento_linhas_lancamento_id_foreign` (`lancamento_id`),
  KEY `lancamento_linhas_conta_id_foreign` (`conta_id`),
  CONSTRAINT `lancamento_linhas_conta_id_foreign` FOREIGN KEY (`conta_id`) REFERENCES `contas_contabilisticas` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `lancamento_linhas_lancamento_id_foreign` FOREIGN KEY (`lancamento_id`) REFERENCES `lancamentos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=111 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lancamento_linhas`
--

LOCK TABLES `lancamento_linhas` WRITE;
/*!40000 ALTER TABLE `lancamento_linhas` DISABLE KEYS */;
INSERT INTO `lancamento_linhas` VALUES (1,1,2,250000.00,0.00),(2,1,15,0.00,250000.00),(3,2,1,1000.00,0.00),(4,2,13,0.00,1000.00),(5,3,2,1500.00,0.00),(6,3,13,0.00,1500.00),(7,4,2,1500.00,0.00),(8,4,13,0.00,1500.00),(9,5,1,1500.00,0.00),(10,5,13,0.00,1500.00),(11,6,1,1500.00,0.00),(12,6,13,0.00,1500.00),(13,7,2,1500.00,0.00),(14,7,13,0.00,1500.00),(15,8,2,1500.00,0.00),(16,8,13,0.00,1500.00),(17,9,1,1000.00,0.00),(18,9,13,0.00,1000.00),(19,10,1,1500.00,0.00),(20,10,13,0.00,1500.00),(21,11,2,1500.00,0.00),(22,11,13,0.00,1500.00),(23,12,2,1000.00,0.00),(24,12,13,0.00,1000.00),(25,13,1,1500.00,0.00),(26,13,13,0.00,1500.00),(27,14,1,1500.00,0.00),(28,14,13,0.00,1500.00),(29,15,2,1500.00,0.00),(30,15,13,0.00,1500.00),(31,16,2,1500.00,0.00),(32,16,13,0.00,1500.00),(33,17,1,1500.00,0.00),(34,17,13,0.00,1500.00),(35,18,1,1500.00,0.00),(36,18,13,0.00,1500.00),(37,19,2,1000.00,0.00),(38,19,13,0.00,1000.00),(39,20,2,1500.00,0.00),(40,20,13,0.00,1500.00),(41,21,1,1500.00,0.00),(42,21,13,0.00,1500.00),(43,22,1,1000.00,0.00),(44,22,13,0.00,1000.00),(45,23,2,1500.00,0.00),(46,23,13,0.00,1500.00),(47,24,2,1500.00,0.00),(48,24,13,0.00,1500.00),(49,25,1,1500.00,0.00),(50,25,13,0.00,1500.00),(51,26,1,1500.00,0.00),(52,26,13,0.00,1500.00),(53,27,2,1500.00,0.00),(54,27,13,0.00,1500.00),(55,28,2,1500.00,0.00),(56,28,13,0.00,1500.00),(57,29,1,1000.00,0.00),(58,29,13,0.00,1000.00),(59,30,1,1500.00,0.00),(60,30,13,0.00,1500.00),(61,31,2,1500.00,0.00),(62,31,13,0.00,1500.00),(63,32,2,1000.00,0.00),(64,32,13,0.00,1000.00),(65,33,1,1500.00,0.00),(66,33,13,0.00,1500.00),(67,34,1,1500.00,0.00),(68,34,13,0.00,1500.00),(69,35,2,1500.00,0.00),(70,35,13,0.00,1500.00),(71,36,2,1500.00,0.00),(72,36,13,0.00,1500.00),(73,37,1,1500.00,0.00),(74,37,13,0.00,1500.00),(75,38,1,1500.00,0.00),(76,38,13,0.00,1500.00),(77,39,2,1000.00,0.00),(78,39,13,0.00,1000.00),(79,40,2,1500.00,0.00),(80,40,13,0.00,1500.00),(81,41,1,1500.00,0.00),(82,41,13,0.00,1500.00),(83,42,1,1000.00,0.00),(84,42,13,0.00,1000.00),(85,43,2,1500.00,0.00),(86,43,13,0.00,1500.00),(87,44,2,1500.00,0.00),(88,44,13,0.00,1500.00),(89,45,1,1500.00,0.00),(90,45,13,0.00,1500.00),(91,46,1,1500.00,0.00),(92,46,13,0.00,1500.00),(93,47,2,1500.00,0.00),(94,47,13,0.00,1500.00),(95,48,2,1500.00,0.00),(96,48,13,0.00,1500.00),(97,49,1,1000.00,0.00),(98,49,13,0.00,1000.00),(99,50,1,1500.00,0.00),(100,50,13,0.00,1500.00),(101,51,2,1500.00,0.00),(102,51,13,0.00,1500.00),(103,52,2,1000.00,0.00),(104,52,13,0.00,1000.00),(105,53,1,1500.00,0.00),(106,53,13,0.00,1500.00),(107,54,1,1500.00,0.00),(108,54,13,0.00,1500.00),(109,55,2,1500.00,0.00),(110,55,13,0.00,1500.00);
/*!40000 ALTER TABLE `lancamento_linhas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lancamentos`
--

DROP TABLE IF EXISTS `lancamentos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lancamentos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `numero` int unsigned NOT NULL,
  `data` date NOT NULL,
  `descricao` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `origem_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `origem_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lancamentos_escola_id_numero_unique` (`escola_id`,`numero`),
  KEY `lancamentos_origem_type_origem_id_index` (`origem_type`,`origem_id`),
  KEY `lancamentos_user_id_foreign` (`user_id`),
  CONSTRAINT `lancamentos_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `lancamentos_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=56 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lancamentos`
--

LOCK TABLES `lancamentos` WRITE;
/*!40000 ALTER TABLE `lancamentos` DISABLE KEYS */;
INSERT INTO `lancamentos` VALUES (1,1,1,'2026-11-01','Apoio directo às escolas (ADE)','movimento_caixa',1,NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(2,1,2,'2026-11-06','Recibo R2026/00001: Propina mensal (2026-10)','movimento_caixa',2,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(3,1,3,'2026-11-06','Recibo R2026/00002: Propina mensal (2026-10)','movimento_caixa',3,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(4,1,4,'2026-11-06','Recibo R2026/00003: Propina mensal (2026-10)','movimento_caixa',4,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(5,1,5,'2026-11-06','Recibo R2026/00004: Propina mensal (2026-10)','movimento_caixa',5,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(6,1,6,'2026-11-06','Recibo R2026/00005: Propina mensal (2026-10)','movimento_caixa',6,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(7,1,7,'2026-11-06','Recibo R2026/00006: Propina mensal (2026-10)','movimento_caixa',7,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(8,1,8,'2026-11-06','Recibo R2026/00007: Propina mensal (2026-10)','movimento_caixa',8,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(9,1,9,'2026-11-06','Recibo R2026/00008: Propina mensal (2026-10)','movimento_caixa',9,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(10,1,10,'2026-11-06','Recibo R2026/00009: Propina mensal (2026-10)','movimento_caixa',10,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(11,1,11,'2026-11-06','Recibo R2026/00010: Propina mensal (2026-10)','movimento_caixa',11,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(12,1,12,'2026-11-06','Recibo R2026/00011: Propina mensal (2026-10)','movimento_caixa',12,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(13,1,13,'2026-11-06','Recibo R2026/00012: Propina mensal (2026-10)','movimento_caixa',13,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(14,1,14,'2026-11-06','Recibo R2026/00013: Propina mensal (2026-10)','movimento_caixa',14,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(15,1,15,'2026-11-06','Recibo R2026/00014: Propina mensal (2026-10)','movimento_caixa',15,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(16,1,16,'2026-11-06','Recibo R2026/00015: Propina mensal (2026-10)','movimento_caixa',16,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(17,1,17,'2026-11-06','Recibo R2026/00016: Propina mensal (2026-10)','movimento_caixa',17,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(18,1,18,'2026-11-06','Recibo R2026/00017: Propina mensal (2026-10)','movimento_caixa',18,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(19,1,19,'2026-11-06','Recibo R2026/00018: Propina mensal (2026-10)','movimento_caixa',19,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(20,1,20,'2026-11-06','Recibo R2026/00019: Propina mensal (2026-10)','movimento_caixa',20,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(21,1,21,'2026-11-06','Recibo R2026/00020: Propina mensal (2026-10)','movimento_caixa',21,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(22,1,22,'2026-11-06','Recibo R2026/00021: Propina mensal (2026-10)','movimento_caixa',22,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(23,1,23,'2026-11-06','Recibo R2026/00022: Propina mensal (2026-10)','movimento_caixa',23,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(24,1,24,'2026-11-06','Recibo R2026/00023: Propina mensal (2026-10)','movimento_caixa',24,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(25,1,25,'2026-11-06','Recibo R2026/00024: Propina mensal (2026-10)','movimento_caixa',25,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(26,1,26,'2026-11-06','Recibo R2026/00025: Propina mensal (2026-10)','movimento_caixa',26,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(27,1,27,'2026-11-06','Recibo R2026/00026: Propina mensal (2026-10)','movimento_caixa',27,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(28,1,28,'2026-11-06','Recibo R2026/00027: Propina mensal (2026-10)','movimento_caixa',28,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(29,1,29,'2026-11-06','Recibo R2026/00028: Propina mensal (2026-10)','movimento_caixa',29,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(30,1,30,'2026-11-06','Recibo R2026/00029: Propina mensal (2026-10)','movimento_caixa',30,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(31,1,31,'2026-11-06','Recibo R2026/00030: Propina mensal (2026-10)','movimento_caixa',31,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(32,1,32,'2026-11-06','Recibo R2026/00031: Propina mensal (2026-10)','movimento_caixa',32,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(33,1,33,'2026-11-06','Recibo R2026/00032: Propina mensal (2026-10)','movimento_caixa',33,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(34,1,34,'2026-11-06','Recibo R2026/00033: Propina mensal (2026-10)','movimento_caixa',34,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(35,1,35,'2026-11-06','Recibo R2026/00034: Propina mensal (2026-10)','movimento_caixa',35,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(36,1,36,'2026-11-06','Recibo R2026/00035: Propina mensal (2026-10)','movimento_caixa',36,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(37,1,37,'2026-11-06','Recibo R2026/00036: Propina mensal (2026-10)','movimento_caixa',37,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(38,1,38,'2026-11-06','Recibo R2026/00037: Propina mensal (2026-10)','movimento_caixa',38,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(39,1,39,'2026-11-06','Recibo R2026/00038: Propina mensal (2026-10)','movimento_caixa',39,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(40,1,40,'2026-11-06','Recibo R2026/00039: Propina mensal (2026-10)','movimento_caixa',40,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(41,1,41,'2026-11-06','Recibo R2026/00040: Propina mensal (2026-10)','movimento_caixa',41,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(42,1,42,'2026-11-06','Recibo R2026/00041: Propina mensal (2026-10)','movimento_caixa',42,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(43,1,43,'2026-11-06','Recibo R2026/00042: Propina mensal (2026-10)','movimento_caixa',43,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(44,1,44,'2026-11-06','Recibo R2026/00043: Propina mensal (2026-10)','movimento_caixa',44,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(45,1,45,'2026-11-06','Recibo R2026/00044: Propina mensal (2026-10)','movimento_caixa',45,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(46,1,46,'2026-11-06','Recibo R2026/00045: Propina mensal (2026-10)','movimento_caixa',46,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(47,1,47,'2026-11-06','Recibo R2026/00046: Propina mensal (2026-10)','movimento_caixa',47,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(48,1,48,'2026-11-06','Recibo R2026/00047: Propina mensal (2026-10)','movimento_caixa',48,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(49,1,49,'2026-11-06','Recibo R2026/00048: Propina mensal (2026-10)','movimento_caixa',49,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(50,1,50,'2026-11-06','Recibo R2026/00049: Propina mensal (2026-10)','movimento_caixa',50,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(51,1,51,'2026-11-06','Recibo R2026/00050: Propina mensal (2026-10)','movimento_caixa',51,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(52,1,52,'2026-11-06','Recibo R2026/00051: Propina mensal (2026-10)','movimento_caixa',52,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(53,1,53,'2026-11-06','Recibo R2026/00052: Propina mensal (2026-10)','movimento_caixa',53,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(54,1,54,'2026-11-06','Recibo R2026/00053: Propina mensal (2026-10)','movimento_caixa',54,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(55,1,55,'2026-11-06','Recibo R2026/00054: Propina mensal (2026-10)','movimento_caixa',55,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48');
/*!40000 ALTER TABLE `lancamentos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `livros`
--

DROP TABLE IF EXISTS `livros`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `livros` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `autor` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `isbn` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `editora` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ano` smallint unsigned DEFAULT NULL,
  `categoria` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `exemplares` smallint unsigned NOT NULL DEFAULT '1',
  `localizacao` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `livros_escola_id_foreign` (`escola_id`),
  CONSTRAINT `livros_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `livros`
--

LOCK TABLES `livros` WRITE;
/*!40000 ALTER TABLE `livros` DISABLE KEYS */;
INSERT INTO `livros` VALUES (1,1,'Os Lusíadas','Luís de Camões',NULL,NULL,NULL,'Literatura',3,'Estante L','2026-11-26 14:20:48','2026-11-26 14:20:48'),(2,1,'Terra Sonâmbula','Mia Couto',NULL,NULL,NULL,'Literatura',2,'Estante L','2026-11-26 14:20:48','2026-11-26 14:20:48'),(3,1,'Biologia 11.ª Classe','Plural Editores',NULL,NULL,NULL,'Manuais',5,'Estante M','2026-11-26 14:20:48','2026-11-26 14:20:48'),(4,1,'Matemática 12.ª Classe','Texto Editores',NULL,NULL,NULL,'Manuais',4,'Estante M','2026-11-26 14:20:48','2026-11-26 14:20:48'),(5,1,'Ualalapi','Ungulani Ba Ka Khosa',NULL,NULL,NULL,'Literatura',2,'Estante L','2026-11-26 14:20:48','2026-11-26 14:20:48');
/*!40000 ALTER TABLE `livros` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `materiais`
--

DROP TABLE IF EXISTS `materiais`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `materiais` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `aula_id` bigint unsigned NOT NULL,
  `titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ficheiro` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nome_original` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tamanho` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `materiais_aula_id_foreign` (`aula_id`),
  CONSTRAINT `materiais_aula_id_foreign` FOREIGN KEY (`aula_id`) REFERENCES `aulas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `materiais`
--

LOCK TABLES `materiais` WRITE;
/*!40000 ALTER TABLE `materiais` DISABLE KEYS */;
/*!40000 ALTER TABLE `materiais` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `matriculas`
--

DROP TABLE IF EXISTS `matriculas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `matriculas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `aluno_id` bigint unsigned NOT NULL,
  `turma_id` bigint unsigned NOT NULL,
  `ano_lectivo_id` bigint unsigned NOT NULL,
  `data_matricula` date NOT NULL,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'activa',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `matriculas_aluno_id_ano_lectivo_id_unique` (`aluno_id`,`ano_lectivo_id`),
  KEY `matriculas_turma_id_foreign` (`turma_id`),
  KEY `matriculas_ano_lectivo_id_foreign` (`ano_lectivo_id`),
  CONSTRAINT `matriculas_aluno_id_foreign` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `matriculas_ano_lectivo_id_foreign` FOREIGN KEY (`ano_lectivo_id`) REFERENCES `anos_lectivos` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `matriculas_turma_id_foreign` FOREIGN KEY (`turma_id`) REFERENCES `turmas` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=81 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `matriculas`
--

LOCK TABLES `matriculas` WRITE;
/*!40000 ALTER TABLE `matriculas` DISABLE KEYS */;
INSERT INTO `matriculas` VALUES (1,1,1,1,'2026-01-20','activa','2026-11-26 14:20:27','2026-11-26 14:20:27'),(2,2,1,1,'2026-01-20','activa','2026-11-26 14:20:27','2026-11-26 14:20:27'),(3,3,1,1,'2026-01-20','activa','2026-11-26 14:20:27','2026-11-26 14:20:27'),(4,4,1,1,'2026-01-20','activa','2026-11-26 14:20:27','2026-11-26 14:20:27'),(5,5,1,1,'2026-01-20','activa','2026-11-26 14:20:27','2026-11-26 14:20:27'),(6,6,1,1,'2026-01-20','activa','2026-11-26 14:20:27','2026-11-26 14:20:27'),(7,7,1,1,'2026-01-20','activa','2026-11-26 14:20:27','2026-11-26 14:20:27'),(8,8,1,1,'2026-01-20','activa','2026-11-26 14:20:27','2026-11-26 14:20:27'),(9,9,1,1,'2026-01-20','activa','2026-11-26 14:20:28','2026-11-26 14:20:28'),(10,10,1,1,'2026-01-20','activa','2026-11-26 14:20:28','2026-11-26 14:20:28'),(11,11,1,1,'2026-01-20','activa','2026-11-26 14:20:28','2026-11-26 14:20:28'),(12,12,1,1,'2026-01-20','activa','2026-11-26 14:20:28','2026-11-26 14:20:28'),(13,13,1,1,'2026-01-20','activa','2026-11-26 14:20:28','2026-11-26 14:20:28'),(14,14,1,1,'2026-01-20','activa','2026-11-26 14:20:28','2026-11-26 14:20:28'),(15,15,1,1,'2026-01-20','activa','2026-11-26 14:20:28','2026-11-26 14:20:28'),(16,16,1,1,'2026-01-20','activa','2026-11-26 14:20:28','2026-11-26 14:20:28'),(17,17,1,1,'2026-01-20','activa','2026-11-26 14:20:28','2026-11-26 14:20:28'),(18,18,1,1,'2026-01-20','activa','2026-11-26 14:20:28','2026-11-26 14:20:28'),(19,19,1,1,'2026-01-20','activa','2026-11-26 14:20:28','2026-11-26 14:20:28'),(20,20,1,1,'2026-01-20','activa','2026-11-26 14:20:28','2026-11-26 14:20:28'),(21,21,2,1,'2026-01-20','activa','2026-11-26 14:20:30','2026-11-26 14:20:30'),(22,22,2,1,'2026-01-20','activa','2026-11-26 14:20:30','2026-11-26 14:20:30'),(23,23,2,1,'2026-01-20','activa','2026-11-26 14:20:30','2026-11-26 14:20:30'),(24,24,2,1,'2026-01-20','activa','2026-11-26 14:20:30','2026-11-26 14:20:30'),(25,25,2,1,'2026-01-20','activa','2026-11-26 14:20:30','2026-11-26 14:20:30'),(26,26,2,1,'2026-01-20','activa','2026-11-26 14:20:30','2026-11-26 14:20:30'),(27,27,2,1,'2026-01-20','activa','2026-11-26 14:20:31','2026-11-26 14:20:31'),(28,28,2,1,'2026-01-20','activa','2026-11-26 14:20:31','2026-11-26 14:20:31'),(29,29,2,1,'2026-01-20','activa','2026-11-26 14:20:31','2026-11-26 14:20:31'),(30,30,2,1,'2026-01-20','activa','2026-11-26 14:20:31','2026-11-26 14:20:31'),(31,31,2,1,'2026-01-20','activa','2026-11-26 14:20:31','2026-11-26 14:20:31'),(32,32,2,1,'2026-01-20','activa','2026-11-26 14:20:31','2026-11-26 14:20:31'),(33,33,2,1,'2026-01-20','activa','2026-11-26 14:20:31','2026-11-26 14:20:31'),(34,34,2,1,'2026-01-20','activa','2026-11-26 14:20:31','2026-11-26 14:20:31'),(35,35,2,1,'2026-01-20','activa','2026-11-26 14:20:31','2026-11-26 14:20:31'),(36,36,2,1,'2026-01-20','activa','2026-11-26 14:20:31','2026-11-26 14:20:31'),(37,37,2,1,'2026-01-20','activa','2026-11-26 14:20:31','2026-11-26 14:20:31'),(38,38,2,1,'2026-01-20','activa','2026-11-26 14:20:31','2026-11-26 14:20:31'),(39,39,2,1,'2026-01-20','activa','2026-11-26 14:20:31','2026-11-26 14:20:31'),(40,40,2,1,'2026-01-20','activa','2026-11-26 14:20:31','2026-11-26 14:20:31'),(41,41,3,1,'2026-01-20','activa','2026-11-26 14:20:33','2026-11-26 14:20:33'),(42,42,3,1,'2026-01-20','activa','2026-11-26 14:20:34','2026-11-26 14:20:34'),(43,43,3,1,'2026-01-20','activa','2026-11-26 14:20:34','2026-11-26 14:20:34'),(44,44,3,1,'2026-01-20','activa','2026-11-26 14:20:34','2026-11-26 14:20:34'),(45,45,3,1,'2026-01-20','activa','2026-11-26 14:20:34','2026-11-26 14:20:34'),(46,46,3,1,'2026-01-20','activa','2026-11-26 14:20:34','2026-11-26 14:20:34'),(47,47,3,1,'2026-01-20','activa','2026-11-26 14:20:34','2026-11-26 14:20:34'),(48,48,3,1,'2026-01-20','activa','2026-11-26 14:20:34','2026-11-26 14:20:34'),(49,49,3,1,'2026-01-20','activa','2026-11-26 14:20:34','2026-11-26 14:20:34'),(50,50,3,1,'2026-01-20','activa','2026-11-26 14:20:34','2026-11-26 14:20:34'),(51,51,3,1,'2026-01-20','activa','2026-11-26 14:20:34','2026-11-26 14:20:34'),(52,52,3,1,'2026-01-20','activa','2026-11-26 14:20:34','2026-11-26 14:20:34'),(53,53,3,1,'2026-01-20','activa','2026-11-26 14:20:34','2026-11-26 14:20:34'),(54,54,3,1,'2026-01-20','activa','2026-11-26 14:20:34','2026-11-26 14:20:34'),(55,55,3,1,'2026-01-20','activa','2026-11-26 14:20:34','2026-11-26 14:20:34'),(56,56,3,1,'2026-01-20','activa','2026-11-26 14:20:34','2026-11-26 14:20:34'),(57,57,3,1,'2026-01-20','activa','2026-11-26 14:20:34','2026-11-26 14:20:34'),(58,58,3,1,'2026-01-20','activa','2026-11-26 14:20:34','2026-11-26 14:20:34'),(59,59,3,1,'2026-01-20','activa','2026-11-26 14:20:34','2026-11-26 14:20:34'),(60,60,3,1,'2026-01-20','activa','2026-11-26 14:20:34','2026-11-26 14:20:34'),(61,61,4,1,'2026-01-20','activa','2026-11-26 14:20:37','2026-11-26 14:20:37'),(62,62,4,1,'2026-01-20','activa','2026-11-26 14:20:37','2026-11-26 14:20:37'),(63,63,4,1,'2026-01-20','activa','2026-11-26 14:20:37','2026-11-26 14:20:37'),(64,64,4,1,'2026-01-20','activa','2026-11-26 14:20:37','2026-11-26 14:20:37'),(65,65,4,1,'2026-01-20','activa','2026-11-26 14:20:37','2026-11-26 14:20:37'),(66,66,4,1,'2026-01-20','activa','2026-11-26 14:20:37','2026-11-26 14:20:37'),(67,67,4,1,'2026-01-20','activa','2026-11-26 14:20:37','2026-11-26 14:20:37'),(68,68,4,1,'2026-01-20','activa','2026-11-26 14:20:37','2026-11-26 14:20:37'),(69,69,4,1,'2026-01-20','activa','2026-11-26 14:20:37','2026-11-26 14:20:37'),(70,70,4,1,'2026-01-20','activa','2026-11-26 14:20:37','2026-11-26 14:20:37'),(71,71,4,1,'2026-01-20','activa','2026-11-26 14:20:37','2026-11-26 14:20:37'),(72,72,4,1,'2026-01-20','activa','2026-11-26 14:20:37','2026-11-26 14:20:37'),(73,73,4,1,'2026-01-20','activa','2026-11-26 14:20:37','2026-11-26 14:20:37'),(74,74,4,1,'2026-01-20','activa','2026-11-26 14:20:37','2026-11-26 14:20:37'),(75,75,4,1,'2026-01-20','activa','2026-11-26 14:20:37','2026-11-26 14:20:37'),(76,76,4,1,'2026-01-20','activa','2026-11-26 14:20:37','2026-11-26 14:20:37'),(77,77,4,1,'2026-01-20','activa','2026-11-26 14:20:37','2026-11-26 14:20:37'),(78,78,4,1,'2026-01-20','activa','2026-11-26 14:20:37','2026-11-26 14:20:37'),(79,79,4,1,'2026-01-20','activa','2026-11-26 14:20:37','2026-11-26 14:20:37'),(80,80,4,1,'2026-01-20','activa','2026-11-26 14:20:37','2026-11-26 14:20:37');
/*!40000 ALTER TABLE `matriculas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mensagens_ia`
--

DROP TABLE IF EXISTS `mensagens_ia`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `mensagens_ia` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `conversa_ia_id` bigint unsigned NOT NULL,
  `papel` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `conteudo` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `modelo` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tokens_entrada` int unsigned NOT NULL DEFAULT '0',
  `tokens_saida` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `mensagens_ia_conversa_ia_id_foreign` (`conversa_ia_id`),
  CONSTRAINT `mensagens_ia_conversa_ia_id_foreign` FOREIGN KEY (`conversa_ia_id`) REFERENCES `conversas_ia` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mensagens_ia`
--

LOCK TABLES `mensagens_ia` WRITE;
/*!40000 ALTER TABLE `mensagens_ia` DISABLE KEYS */;
/*!40000 ALTER TABLE `mensagens_ia` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=73 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_11_25_161314_create_personal_access_tokens_table',1),(5,'2026_11_25_200001_add_role_to_users_table',1),(6,'2026_11_25_200002_create_anos_lectivos_table',1),(7,'2026_11_25_200003_create_alunos_table',1),(8,'2026_11_25_200004_create_professores_table',1),(9,'2026_11_25_200005_create_turmas_table',1),(10,'2026_11_25_200006_create_disciplinas_table',1),(11,'2026_11_25_200007_create_turma_disciplinas_table',1),(12,'2026_11_25_200008_create_matriculas_table',1),(13,'2026_11_25_200009_create_aulas_table',1),(14,'2026_11_25_200010_create_conteudos_aula_table',1),(15,'2026_11_25_200011_create_materiais_table',1),(16,'2026_11_25_200012_create_tarefas_table',1),(17,'2026_11_25_200013_create_submissoes_table',1),(18,'2026_11_25_200014_create_notas_table',1),(19,'2026_11_25_200015_create_presencas_table',1),(20,'2026_11_25_200016_create_configuracoes_table',1),(21,'2026_11_25_210001_create_tempos_lectivos_table',1),(22,'2026_11_25_210002_add_carga_horaria_to_turma_disciplinas_table',1),(23,'2026_11_25_210003_create_horarios_table',1),(24,'2026_11_25_220001_create_encarregados_table',1),(25,'2026_11_25_220002_create_aluno_encarregado_table',1),(26,'2026_11_25_230001_create_entidades_table',1),(27,'2026_11_25_230002_create_perfis_e_permissoes_tables',1),(28,'2026_11_25_230003_create_registos_auditoria_table',1),(29,'2026_11_25_230004_add_escola_id_to_dados_escolares',1),(30,'2026_11_25_230005_converter_roles_em_perfis',1),(31,'2026_11_26_055229_simplificar_estrutura_organizacional',1),(32,'2026_11_26_055230_add_sistema_to_permissoes_table',1),(33,'2026_11_26_061623_usar_aliases_nas_relacoes_polimorficas',1),(34,'2026_11_26_064417_create_identidades_visuais_table',1),(35,'2026_11_26_064418_add_foto_e_telefone_to_users_table',1),(36,'2026_11_26_070737_create_integracoes_table',1),(37,'2026_11_26_070944_create_conversas_ia_tables',1),(38,'2026_11_26_080000_create_inventory_tables',1),(39,'2026_11_26_080001_create_movements_stock_tables',1),(40,'2026_11_26_080002_create_movements_cash_tables',1),(41,'2026_11_26_080003_create_movements_correspondence_tables',1),(42,'2026_11_26_080004_create_movements_gatehouse_tables',1),(43,'2026_11_26_080005_create_accounting_tables',1),(44,'2026_11_26_080006_create_finance_tables',1),(45,'2026_11_26_080007_create_human_resources_tables',1),(46,'2026_11_26_080008_create_library_tables',1),(47,'2026_11_26_080009_create_examinations_tables',1),(48,'2026_11_26_080010_create_documents_tables',1),(49,'2026_11_26_080011_create_communication_tables',1),(50,'2026_11_26_080012_create_calendar_tables',1),(51,'2026_11_26_090000_create_transport_tables',1),(52,'2026_11_26_090001_create_periodos_calendario_table',1),(53,'2026_11_26_090002_create_gallery_tables',1),(54,'2026_11_26_090003_create_tasks_tables',1),(55,'2026_11_26_090004_create_activities_tables',1),(56,'2026_11_26_090005_create_cafeteria_tables',1),(57,'2026_11_26_100000_create_documentos_oficiais_tables',1),(58,'2026_11_26_100001_create_pagamentos_online_table',1),(59,'2026_11_26_100002_create_pre_inscricoes_tables',1),(60,'2026_11_26_100003_create_ocorrencias_disciplinares_table',1),(61,'2026_11_26_100004_create_saude_escolar_tables',1),(62,'2026_11_26_100005_create_avaliacao_online_tables',1),(63,'2026_11_26_112655_add_lembrete_em_to_cobrancas_table',1),(64,'2026_11_26_112806_conceder_permissoes_digitalizacao_aos_perfis',1),(65,'2026_11_26_153639_actualizar_perfis_orgaos_da_escola',1),(66,'2026_11_26_160000_create_internato_tables',1),(67,'2026_11_26_160001_create_caa_tables',1),(68,'2026_11_26_160002_create_avaliacoes_desempenho_table',1),(69,'2026_11_26_160003_create_transferencias_table',1),(70,'2026_11_26_160004_add_notas_lancadas_to_questionarios_table',1),(71,'2026_11_26_160005_alunos_unicos_por_escola',1),(72,'2026_11_26_180502_create_tipos_ensino_tables',2);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `modelos_documento`
--

DROP TABLE IF EXISTS `modelos_documento`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `modelos_documento` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `tipo` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `corpo` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `rodape` text COLLATE utf8mb4_unicode_ci,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `modelos_documento_escola_id_tipo_unique` (`escola_id`,`tipo`),
  CONSTRAINT `modelos_documento_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `modelos_documento`
--

LOCK TABLES `modelos_documento` WRITE;
/*!40000 ALTER TABLE `modelos_documento` DISABLE KEYS */;
/*!40000 ALTER TABLE `modelos_documento` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `modulos_caa`
--

DROP TABLE IF EXISTS `modulos_caa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `modulos_caa` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `disciplina_id` bigint unsigned NOT NULL,
  `classe` tinyint unsigned NOT NULL,
  `numero` smallint unsigned NOT NULL DEFAULT '1',
  `titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `documento_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `modulos_caa_escola_id_foreign` (`escola_id`),
  KEY `modulos_caa_disciplina_id_foreign` (`disciplina_id`),
  KEY `modulos_caa_documento_id_foreign` (`documento_id`),
  CONSTRAINT `modulos_caa_disciplina_id_foreign` FOREIGN KEY (`disciplina_id`) REFERENCES `disciplinas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `modulos_caa_documento_id_foreign` FOREIGN KEY (`documento_id`) REFERENCES `documentos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `modulos_caa_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `modulos_caa`
--

LOCK TABLES `modulos_caa` WRITE;
/*!40000 ALTER TABLE `modulos_caa` DISABLE KEYS */;
/*!40000 ALTER TABLE `modulos_caa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `movimentos_caixa`
--

DROP TABLE IF EXISTS `movimentos_caixa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `movimentos_caixa` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `tipo` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `categoria` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `valor` decimal(14,2) NOT NULL,
  `data` date NOT NULL,
  `metodo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'numerario',
  `conta` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'caixa',
  `documento` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `origem_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `origem_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `movimentos_caixa_escola_id_foreign` (`escola_id`),
  KEY `movimentos_caixa_origem_type_origem_id_index` (`origem_type`,`origem_id`),
  KEY `movimentos_caixa_user_id_foreign` (`user_id`),
  CONSTRAINT `movimentos_caixa_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `movimentos_caixa_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=56 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `movimentos_caixa`
--

LOCK TABLES `movimentos_caixa` WRITE;
/*!40000 ALTER TABLE `movimentos_caixa` DISABLE KEYS */;
INSERT INTO `movimentos_caixa` VALUES (1,1,'entrada','subsidios','Apoio directo às escolas (ADE)',250000.00,'2026-11-01','transferencia','banco',NULL,NULL,NULL,NULL,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(2,1,'entrada','propinas','Recibo R2026/00001: Propina mensal (2026-10)',1000.00,'2026-11-06','numerario','caixa','R2026/00001','pagamento',1,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(3,1,'entrada','propinas','Recibo R2026/00002: Propina mensal (2026-10)',1500.00,'2026-11-06','mpesa','banco','R2026/00002','pagamento',2,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(4,1,'entrada','propinas','Recibo R2026/00003: Propina mensal (2026-10)',1500.00,'2026-11-06','mpesa','banco','R2026/00003','pagamento',3,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(5,1,'entrada','propinas','Recibo R2026/00004: Propina mensal (2026-10)',1500.00,'2026-11-06','numerario','caixa','R2026/00004','pagamento',4,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(6,1,'entrada','propinas','Recibo R2026/00005: Propina mensal (2026-10)',1500.00,'2026-11-06','numerario','caixa','R2026/00005','pagamento',5,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(7,1,'entrada','propinas','Recibo R2026/00006: Propina mensal (2026-10)',1500.00,'2026-11-06','mpesa','banco','R2026/00006','pagamento',6,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(8,1,'entrada','propinas','Recibo R2026/00007: Propina mensal (2026-10)',1500.00,'2026-11-06','mpesa','banco','R2026/00007','pagamento',7,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(9,1,'entrada','propinas','Recibo R2026/00008: Propina mensal (2026-10)',1000.00,'2026-11-06','numerario','caixa','R2026/00008','pagamento',8,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(10,1,'entrada','propinas','Recibo R2026/00009: Propina mensal (2026-10)',1500.00,'2026-11-06','numerario','caixa','R2026/00009','pagamento',9,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(11,1,'entrada','propinas','Recibo R2026/00010: Propina mensal (2026-10)',1500.00,'2026-11-06','mpesa','banco','R2026/00010','pagamento',10,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(12,1,'entrada','propinas','Recibo R2026/00011: Propina mensal (2026-10)',1000.00,'2026-11-06','mpesa','banco','R2026/00011','pagamento',11,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(13,1,'entrada','propinas','Recibo R2026/00012: Propina mensal (2026-10)',1500.00,'2026-11-06','numerario','caixa','R2026/00012','pagamento',12,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(14,1,'entrada','propinas','Recibo R2026/00013: Propina mensal (2026-10)',1500.00,'2026-11-06','numerario','caixa','R2026/00013','pagamento',13,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(15,1,'entrada','propinas','Recibo R2026/00014: Propina mensal (2026-10)',1500.00,'2026-11-06','mpesa','banco','R2026/00014','pagamento',14,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(16,1,'entrada','propinas','Recibo R2026/00015: Propina mensal (2026-10)',1500.00,'2026-11-06','mpesa','banco','R2026/00015','pagamento',15,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(17,1,'entrada','propinas','Recibo R2026/00016: Propina mensal (2026-10)',1500.00,'2026-11-06','numerario','caixa','R2026/00016','pagamento',16,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(18,1,'entrada','propinas','Recibo R2026/00017: Propina mensal (2026-10)',1500.00,'2026-11-06','numerario','caixa','R2026/00017','pagamento',17,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(19,1,'entrada','propinas','Recibo R2026/00018: Propina mensal (2026-10)',1000.00,'2026-11-06','mpesa','banco','R2026/00018','pagamento',18,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(20,1,'entrada','propinas','Recibo R2026/00019: Propina mensal (2026-10)',1500.00,'2026-11-06','mpesa','banco','R2026/00019','pagamento',19,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(21,1,'entrada','propinas','Recibo R2026/00020: Propina mensal (2026-10)',1500.00,'2026-11-06','numerario','caixa','R2026/00020','pagamento',20,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(22,1,'entrada','propinas','Recibo R2026/00021: Propina mensal (2026-10)',1000.00,'2026-11-06','numerario','caixa','R2026/00021','pagamento',21,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(23,1,'entrada','propinas','Recibo R2026/00022: Propina mensal (2026-10)',1500.00,'2026-11-06','mpesa','banco','R2026/00022','pagamento',22,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(24,1,'entrada','propinas','Recibo R2026/00023: Propina mensal (2026-10)',1500.00,'2026-11-06','mpesa','banco','R2026/00023','pagamento',23,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(25,1,'entrada','propinas','Recibo R2026/00024: Propina mensal (2026-10)',1500.00,'2026-11-06','numerario','caixa','R2026/00024','pagamento',24,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(26,1,'entrada','propinas','Recibo R2026/00025: Propina mensal (2026-10)',1500.00,'2026-11-06','numerario','caixa','R2026/00025','pagamento',25,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(27,1,'entrada','propinas','Recibo R2026/00026: Propina mensal (2026-10)',1500.00,'2026-11-06','mpesa','banco','R2026/00026','pagamento',26,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(28,1,'entrada','propinas','Recibo R2026/00027: Propina mensal (2026-10)',1500.00,'2026-11-06','mpesa','banco','R2026/00027','pagamento',27,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(29,1,'entrada','propinas','Recibo R2026/00028: Propina mensal (2026-10)',1000.00,'2026-11-06','numerario','caixa','R2026/00028','pagamento',28,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(30,1,'entrada','propinas','Recibo R2026/00029: Propina mensal (2026-10)',1500.00,'2026-11-06','numerario','caixa','R2026/00029','pagamento',29,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(31,1,'entrada','propinas','Recibo R2026/00030: Propina mensal (2026-10)',1500.00,'2026-11-06','mpesa','banco','R2026/00030','pagamento',30,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(32,1,'entrada','propinas','Recibo R2026/00031: Propina mensal (2026-10)',1000.00,'2026-11-06','mpesa','banco','R2026/00031','pagamento',31,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(33,1,'entrada','propinas','Recibo R2026/00032: Propina mensal (2026-10)',1500.00,'2026-11-06','numerario','caixa','R2026/00032','pagamento',32,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(34,1,'entrada','propinas','Recibo R2026/00033: Propina mensal (2026-10)',1500.00,'2026-11-06','numerario','caixa','R2026/00033','pagamento',33,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(35,1,'entrada','propinas','Recibo R2026/00034: Propina mensal (2026-10)',1500.00,'2026-11-06','mpesa','banco','R2026/00034','pagamento',34,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(36,1,'entrada','propinas','Recibo R2026/00035: Propina mensal (2026-10)',1500.00,'2026-11-06','mpesa','banco','R2026/00035','pagamento',35,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(37,1,'entrada','propinas','Recibo R2026/00036: Propina mensal (2026-10)',1500.00,'2026-11-06','numerario','caixa','R2026/00036','pagamento',36,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(38,1,'entrada','propinas','Recibo R2026/00037: Propina mensal (2026-10)',1500.00,'2026-11-06','numerario','caixa','R2026/00037','pagamento',37,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(39,1,'entrada','propinas','Recibo R2026/00038: Propina mensal (2026-10)',1000.00,'2026-11-06','mpesa','banco','R2026/00038','pagamento',38,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(40,1,'entrada','propinas','Recibo R2026/00039: Propina mensal (2026-10)',1500.00,'2026-11-06','mpesa','banco','R2026/00039','pagamento',39,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(41,1,'entrada','propinas','Recibo R2026/00040: Propina mensal (2026-10)',1500.00,'2026-11-06','numerario','caixa','R2026/00040','pagamento',40,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(42,1,'entrada','propinas','Recibo R2026/00041: Propina mensal (2026-10)',1000.00,'2026-11-06','numerario','caixa','R2026/00041','pagamento',41,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(43,1,'entrada','propinas','Recibo R2026/00042: Propina mensal (2026-10)',1500.00,'2026-11-06','mpesa','banco','R2026/00042','pagamento',42,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(44,1,'entrada','propinas','Recibo R2026/00043: Propina mensal (2026-10)',1500.00,'2026-11-06','mpesa','banco','R2026/00043','pagamento',43,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(45,1,'entrada','propinas','Recibo R2026/00044: Propina mensal (2026-10)',1500.00,'2026-11-06','numerario','caixa','R2026/00044','pagamento',44,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(46,1,'entrada','propinas','Recibo R2026/00045: Propina mensal (2026-10)',1500.00,'2026-11-06','numerario','caixa','R2026/00045','pagamento',45,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(47,1,'entrada','propinas','Recibo R2026/00046: Propina mensal (2026-10)',1500.00,'2026-11-06','mpesa','banco','R2026/00046','pagamento',46,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(48,1,'entrada','propinas','Recibo R2026/00047: Propina mensal (2026-10)',1500.00,'2026-11-06','mpesa','banco','R2026/00047','pagamento',47,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(49,1,'entrada','propinas','Recibo R2026/00048: Propina mensal (2026-10)',1000.00,'2026-11-06','numerario','caixa','R2026/00048','pagamento',48,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(50,1,'entrada','propinas','Recibo R2026/00049: Propina mensal (2026-10)',1500.00,'2026-11-06','numerario','caixa','R2026/00049','pagamento',49,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(51,1,'entrada','propinas','Recibo R2026/00050: Propina mensal (2026-10)',1500.00,'2026-11-06','mpesa','banco','R2026/00050','pagamento',50,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(52,1,'entrada','propinas','Recibo R2026/00051: Propina mensal (2026-10)',1000.00,'2026-11-06','mpesa','banco','R2026/00051','pagamento',51,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(53,1,'entrada','propinas','Recibo R2026/00052: Propina mensal (2026-10)',1500.00,'2026-11-06','numerario','caixa','R2026/00052','pagamento',52,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(54,1,'entrada','propinas','Recibo R2026/00053: Propina mensal (2026-10)',1500.00,'2026-11-06','numerario','caixa','R2026/00053','pagamento',53,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(55,1,'entrada','propinas','Recibo R2026/00054: Propina mensal (2026-10)',1500.00,'2026-11-06','mpesa','banco','R2026/00054','pagamento',54,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48');
/*!40000 ALTER TABLE `movimentos_caixa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `movimentos_stock`
--

DROP TABLE IF EXISTS `movimentos_stock`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `movimentos_stock` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `artigo_id` bigint unsigned NOT NULL,
  `tipo` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `motivo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantidade` decimal(12,2) NOT NULL,
  `custo_unitario` decimal(14,2) DEFAULT NULL,
  `data` date NOT NULL,
  `documento` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `terceiro` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `movimentos_stock_escola_id_foreign` (`escola_id`),
  KEY `movimentos_stock_artigo_id_foreign` (`artigo_id`),
  KEY `movimentos_stock_user_id_foreign` (`user_id`),
  CONSTRAINT `movimentos_stock_artigo_id_foreign` FOREIGN KEY (`artigo_id`) REFERENCES `artigos` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `movimentos_stock_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `movimentos_stock_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `movimentos_stock`
--

LOCK TABLES `movimentos_stock` WRITE;
/*!40000 ALTER TABLE `movimentos_stock` DISABLE KEYS */;
INSERT INTO `movimentos_stock` VALUES (1,1,1,'entrada','compra',40.00,NULL,'2026-10-27',NULL,'Papelaria Central',NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(2,1,1,'saida','requisicao',12.00,NULL,'2026-11-21',NULL,'Secretaria',NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(3,1,2,'entrada','compra',30.00,NULL,'2026-10-27',NULL,'Papelaria Central',NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(4,1,2,'saida','requisicao',26.00,NULL,'2026-11-21',NULL,'Secretaria',NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(5,1,3,'entrada','compra',12.00,NULL,'2026-10-27',NULL,'Papelaria Central',NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(6,1,3,'saida','requisicao',9.00,NULL,'2026-11-21',NULL,'Secretaria',NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(7,1,4,'entrada','compra',24.00,NULL,'2026-10-27',NULL,'Papelaria Central',NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(8,1,4,'saida','requisicao',12.00,NULL,'2026-11-21',NULL,'Secretaria',NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48');
/*!40000 ALTER TABLE `movimentos_stock` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notas`
--

DROP TABLE IF EXISTS `notas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `aluno_id` bigint unsigned NOT NULL,
  `turma_disciplina_id` bigint unsigned NOT NULL,
  `trimestre` tinyint unsigned NOT NULL,
  `tipo` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL,
  `numero` tinyint unsigned NOT NULL DEFAULT '1',
  `valor` decimal(4,1) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notas_unicas` (`aluno_id`,`turma_disciplina_id`,`trimestre`,`tipo`,`numero`),
  KEY `notas_turma_disciplina_id_foreign` (`turma_disciplina_id`),
  CONSTRAINT `notas_aluno_id_foreign` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notas_turma_disciplina_id_foreign` FOREIGN KEY (`turma_disciplina_id`) REFERENCES `turma_disciplinas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=721 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notas`
--

LOCK TABLES `notas` WRITE;
/*!40000 ALTER TABLE `notas` DISABLE KEYS */;
INSERT INTO `notas` VALUES (1,1,1,1,'ACS',1,12.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(2,1,1,1,'ACS',2,14.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(3,1,1,1,'AT',1,16.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(4,2,1,1,'ACS',1,13.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(5,2,1,1,'ACS',2,14.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(6,2,1,1,'AT',1,17.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(7,3,1,1,'ACS',1,13.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(8,3,1,1,'ACS',2,16.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(9,3,1,1,'AT',1,17.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(10,4,1,1,'ACS',1,12.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(11,4,1,1,'ACS',2,10.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(12,4,1,1,'AT',1,16.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(13,5,1,1,'ACS',1,9.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(14,5,1,1,'ACS',2,8.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(15,5,1,1,'AT',1,6.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(16,6,1,1,'ACS',1,6.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(17,6,1,1,'ACS',2,6.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(18,6,1,1,'AT',1,8.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(19,7,1,1,'ACS',1,11.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(20,7,1,1,'ACS',2,12.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(21,7,1,1,'AT',1,16.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(22,8,1,1,'ACS',1,13.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(23,8,1,1,'ACS',2,9.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(24,8,1,1,'AT',1,11.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(25,9,1,1,'ACS',1,14.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(26,9,1,1,'ACS',2,16.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(27,9,1,1,'AT',1,15.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(28,10,1,1,'ACS',1,6.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(29,10,1,1,'ACS',2,6.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(30,10,1,1,'AT',1,10.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(31,11,1,1,'ACS',1,14.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(32,11,1,1,'ACS',2,16.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(33,11,1,1,'AT',1,15.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(34,12,1,1,'ACS',1,14.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(35,12,1,1,'ACS',2,13.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(36,12,1,1,'AT',1,11.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(37,13,1,1,'ACS',1,9.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(38,13,1,1,'ACS',2,9.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(39,13,1,1,'AT',1,13.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(40,14,1,1,'ACS',1,16.0,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(41,14,1,1,'ACS',2,13.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(42,14,1,1,'AT',1,14.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(43,15,1,1,'ACS',1,15.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(44,15,1,1,'ACS',2,18.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(45,15,1,1,'AT',1,18.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(46,16,1,1,'ACS',1,11.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(47,16,1,1,'ACS',2,9.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(48,16,1,1,'AT',1,12.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(49,17,1,1,'ACS',1,6.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(50,17,1,1,'ACS',2,9.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(51,17,1,1,'AT',1,8.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(52,18,1,1,'ACS',1,11.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(53,18,1,1,'ACS',2,11.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(54,18,1,1,'AT',1,13.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(55,19,1,1,'ACS',1,14.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(56,19,1,1,'ACS',2,19.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(57,19,1,1,'AT',1,17.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(58,20,1,1,'ACS',1,7.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(59,20,1,1,'ACS',2,12.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(60,20,1,1,'AT',1,12.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(61,1,3,1,'ACS',1,15.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(62,1,3,1,'ACS',2,17.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(63,1,3,1,'AT',1,17.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(64,2,3,1,'ACS',1,18.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(65,2,3,1,'ACS',2,14.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(66,2,3,1,'AT',1,17.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(67,3,3,1,'ACS',1,15.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(68,3,3,1,'ACS',2,14.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(69,3,3,1,'AT',1,16.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(70,4,3,1,'ACS',1,6.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(71,4,3,1,'ACS',2,7.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(72,4,3,1,'AT',1,4.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(73,5,3,1,'ACS',1,19.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(74,5,3,1,'ACS',2,18.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(75,5,3,1,'AT',1,16.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(76,6,3,1,'ACS',1,10.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(77,6,3,1,'ACS',2,6.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(78,6,3,1,'AT',1,11.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(79,7,3,1,'ACS',1,14.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(80,7,3,1,'ACS',2,17.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(81,7,3,1,'AT',1,11.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(82,8,3,1,'ACS',1,10.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(83,8,3,1,'ACS',2,7.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(84,8,3,1,'AT',1,7.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(85,9,3,1,'ACS',1,15.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(86,9,3,1,'ACS',2,13.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(87,9,3,1,'AT',1,14.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(88,10,3,1,'ACS',1,14.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(89,10,3,1,'ACS',2,13.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(90,10,3,1,'AT',1,15.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(91,11,3,1,'ACS',1,12.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(92,11,3,1,'ACS',2,17.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(93,11,3,1,'AT',1,14.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(94,12,3,1,'ACS',1,8.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(95,12,3,1,'ACS',2,13.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(96,12,3,1,'AT',1,11.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(97,13,3,1,'ACS',1,11.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(98,13,3,1,'ACS',2,13.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(99,13,3,1,'AT',1,13.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(100,14,3,1,'ACS',1,17.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(101,14,3,1,'ACS',2,20.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(102,14,3,1,'AT',1,20.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(103,15,3,1,'ACS',1,11.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(104,15,3,1,'ACS',2,13.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(105,15,3,1,'AT',1,10.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(106,16,3,1,'ACS',1,16.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(107,16,3,1,'ACS',2,18.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(108,16,3,1,'AT',1,17.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(109,17,3,1,'ACS',1,5.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(110,17,3,1,'ACS',2,7.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(111,17,3,1,'AT',1,4.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(112,18,3,1,'ACS',1,9.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(113,18,3,1,'ACS',2,10.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(114,18,3,1,'AT',1,13.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(115,19,3,1,'ACS',1,16.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(116,19,3,1,'ACS',2,16.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(117,19,3,1,'AT',1,17.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(118,20,3,1,'ACS',1,10.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(119,20,3,1,'ACS',2,7.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(120,20,3,1,'AT',1,11.0,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(121,1,6,1,'ACS',1,19.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(122,1,6,1,'ACS',2,14.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(123,1,6,1,'AT',1,16.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(124,2,6,1,'ACS',1,8.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(125,2,6,1,'ACS',2,13.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(126,2,6,1,'AT',1,11.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(127,3,6,1,'ACS',1,14.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(128,3,6,1,'ACS',2,15.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(129,3,6,1,'AT',1,10.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(130,4,6,1,'ACS',1,19.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(131,4,6,1,'ACS',2,13.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(132,4,6,1,'AT',1,16.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(133,5,6,1,'ACS',1,12.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(134,5,6,1,'ACS',2,9.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(135,5,6,1,'AT',1,9.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(136,6,6,1,'ACS',1,15.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(137,6,6,1,'ACS',2,14.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(138,6,6,1,'AT',1,18.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(139,7,6,1,'ACS',1,10.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(140,7,6,1,'ACS',2,12.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(141,7,6,1,'AT',1,12.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(142,8,6,1,'ACS',1,13.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(143,8,6,1,'ACS',2,12.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(144,8,6,1,'AT',1,16.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(145,9,6,1,'ACS',1,12.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(146,9,6,1,'ACS',2,11.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(147,9,6,1,'AT',1,14.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(148,10,6,1,'ACS',1,18.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(149,10,6,1,'ACS',2,17.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(150,10,6,1,'AT',1,19.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(151,11,6,1,'ACS',1,12.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(152,11,6,1,'ACS',2,12.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(153,11,6,1,'AT',1,18.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(154,12,6,1,'ACS',1,18.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(155,12,6,1,'ACS',2,14.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(156,12,6,1,'AT',1,13.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(157,13,6,1,'ACS',1,11.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(158,13,6,1,'ACS',2,17.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(159,13,6,1,'AT',1,17.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(160,14,6,1,'ACS',1,13.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(161,14,6,1,'ACS',2,9.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(162,14,6,1,'AT',1,8.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(163,15,6,1,'ACS',1,8.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(164,15,6,1,'ACS',2,10.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(165,15,6,1,'AT',1,12.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(166,16,6,1,'ACS',1,6.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(167,16,6,1,'ACS',2,9.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(168,16,6,1,'AT',1,9.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(169,17,6,1,'ACS',1,17.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(170,17,6,1,'ACS',2,19.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(171,17,6,1,'AT',1,16.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(172,18,6,1,'ACS',1,8.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(173,18,6,1,'ACS',2,10.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(174,18,6,1,'AT',1,8.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(175,19,6,1,'ACS',1,9.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(176,19,6,1,'ACS',2,9.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(177,19,6,1,'AT',1,9.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(178,20,6,1,'ACS',1,18.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(179,20,6,1,'ACS',2,17.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(180,20,6,1,'AT',1,13.0,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(181,21,13,1,'ACS',1,8.0,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(182,21,13,1,'ACS',2,8.0,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(183,21,13,1,'AT',1,9.0,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(184,22,13,1,'ACS',1,14.0,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(185,22,13,1,'ACS',2,17.0,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(186,22,13,1,'AT',1,12.0,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(187,23,13,1,'ACS',1,14.0,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(188,23,13,1,'ACS',2,15.0,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(189,23,13,1,'AT',1,14.0,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(190,24,13,1,'ACS',1,14.0,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(191,24,13,1,'ACS',2,16.0,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(192,24,13,1,'AT',1,14.0,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(193,25,13,1,'ACS',1,13.0,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(194,25,13,1,'ACS',2,8.0,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(195,25,13,1,'AT',1,9.0,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(196,26,13,1,'ACS',1,13.0,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(197,26,13,1,'ACS',2,15.0,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(198,26,13,1,'AT',1,11.0,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(199,27,13,1,'ACS',1,17.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(200,27,13,1,'ACS',2,16.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(201,27,13,1,'AT',1,14.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(202,28,13,1,'ACS',1,7.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(203,28,13,1,'ACS',2,12.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(204,28,13,1,'AT',1,6.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(205,29,13,1,'ACS',1,8.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(206,29,13,1,'ACS',2,5.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(207,29,13,1,'AT',1,7.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(208,30,13,1,'ACS',1,12.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(209,30,13,1,'ACS',2,14.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(210,30,13,1,'AT',1,14.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(211,31,13,1,'ACS',1,10.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(212,31,13,1,'ACS',2,13.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(213,31,13,1,'AT',1,11.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(214,32,13,1,'ACS',1,12.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(215,32,13,1,'ACS',2,8.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(216,32,13,1,'AT',1,11.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(217,33,13,1,'ACS',1,6.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(218,33,13,1,'ACS',2,10.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(219,33,13,1,'AT',1,6.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(220,34,13,1,'ACS',1,19.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(221,34,13,1,'ACS',2,20.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(222,34,13,1,'AT',1,16.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(223,35,13,1,'ACS',1,8.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(224,35,13,1,'ACS',2,7.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(225,35,13,1,'AT',1,8.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(226,36,13,1,'ACS',1,13.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(227,36,13,1,'ACS',2,11.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(228,36,13,1,'AT',1,11.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(229,37,13,1,'ACS',1,14.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(230,37,13,1,'ACS',2,18.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(231,37,13,1,'AT',1,16.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(232,38,13,1,'ACS',1,5.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(233,38,13,1,'ACS',2,8.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(234,38,13,1,'AT',1,9.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(235,39,13,1,'ACS',1,14.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(236,39,13,1,'ACS',2,15.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(237,39,13,1,'AT',1,10.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(238,40,13,1,'ACS',1,12.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(239,40,13,1,'ACS',2,12.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(240,40,13,1,'AT',1,17.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(241,21,15,1,'ACS',1,10.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(242,21,15,1,'ACS',2,6.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(243,21,15,1,'AT',1,11.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(244,22,15,1,'ACS',1,9.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(245,22,15,1,'ACS',2,13.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(246,22,15,1,'AT',1,12.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(247,23,15,1,'ACS',1,11.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(248,23,15,1,'ACS',2,12.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(249,23,15,1,'AT',1,9.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(250,24,15,1,'ACS',1,18.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(251,24,15,1,'ACS',2,13.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(252,24,15,1,'AT',1,14.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(253,25,15,1,'ACS',1,18.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(254,25,15,1,'ACS',2,14.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(255,25,15,1,'AT',1,14.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(256,26,15,1,'ACS',1,18.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(257,26,15,1,'ACS',2,15.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(258,26,15,1,'AT',1,14.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(259,27,15,1,'ACS',1,14.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(260,27,15,1,'ACS',2,10.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(261,27,15,1,'AT',1,15.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(262,28,15,1,'ACS',1,17.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(263,28,15,1,'ACS',2,16.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(264,28,15,1,'AT',1,18.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(265,29,15,1,'ACS',1,17.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(266,29,15,1,'ACS',2,15.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(267,29,15,1,'AT',1,14.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(268,30,15,1,'ACS',1,7.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(269,30,15,1,'ACS',2,7.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(270,30,15,1,'AT',1,13.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(271,31,15,1,'ACS',1,16.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(272,31,15,1,'ACS',2,16.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(273,31,15,1,'AT',1,14.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(274,32,15,1,'ACS',1,12.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(275,32,15,1,'ACS',2,13.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(276,32,15,1,'AT',1,13.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(277,33,15,1,'ACS',1,13.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(278,33,15,1,'ACS',2,12.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(279,33,15,1,'AT',1,11.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(280,34,15,1,'ACS',1,8.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(281,34,15,1,'ACS',2,8.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(282,34,15,1,'AT',1,5.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(283,35,15,1,'ACS',1,13.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(284,35,15,1,'ACS',2,16.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(285,35,15,1,'AT',1,15.0,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(286,36,15,1,'ACS',1,14.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(287,36,15,1,'ACS',2,17.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(288,36,15,1,'AT',1,16.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(289,37,15,1,'ACS',1,10.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(290,37,15,1,'ACS',2,9.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(291,37,15,1,'AT',1,11.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(292,38,15,1,'ACS',1,15.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(293,38,15,1,'ACS',2,15.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(294,38,15,1,'AT',1,15.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(295,39,15,1,'ACS',1,10.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(296,39,15,1,'ACS',2,10.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(297,39,15,1,'AT',1,10.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(298,40,15,1,'ACS',1,18.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(299,40,15,1,'ACS',2,18.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(300,40,15,1,'AT',1,17.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(301,21,18,1,'ACS',1,15.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(302,21,18,1,'ACS',2,15.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(303,21,18,1,'AT',1,15.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(304,22,18,1,'ACS',1,12.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(305,22,18,1,'ACS',2,14.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(306,22,18,1,'AT',1,11.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(307,23,18,1,'ACS',1,11.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(308,23,18,1,'ACS',2,6.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(309,23,18,1,'AT',1,8.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(310,24,18,1,'ACS',1,10.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(311,24,18,1,'ACS',2,11.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(312,24,18,1,'AT',1,6.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(313,25,18,1,'ACS',1,11.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(314,25,18,1,'ACS',2,13.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(315,25,18,1,'AT',1,14.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(316,26,18,1,'ACS',1,4.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(317,26,18,1,'ACS',2,9.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(318,26,18,1,'AT',1,8.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(319,27,18,1,'ACS',1,5.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(320,27,18,1,'ACS',2,4.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(321,27,18,1,'AT',1,9.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(322,28,18,1,'ACS',1,15.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(323,28,18,1,'ACS',2,9.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(324,28,18,1,'AT',1,10.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(325,29,18,1,'ACS',1,14.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(326,29,18,1,'ACS',2,18.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(327,29,18,1,'AT',1,14.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(328,30,18,1,'ACS',1,13.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(329,30,18,1,'ACS',2,9.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(330,30,18,1,'AT',1,10.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(331,31,18,1,'ACS',1,17.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(332,31,18,1,'ACS',2,14.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(333,31,18,1,'AT',1,13.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(334,32,18,1,'ACS',1,15.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(335,32,18,1,'ACS',2,17.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(336,32,18,1,'AT',1,17.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(337,33,18,1,'ACS',1,6.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(338,33,18,1,'ACS',2,6.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(339,33,18,1,'AT',1,5.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(340,34,18,1,'ACS',1,12.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(341,34,18,1,'ACS',2,13.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(342,34,18,1,'AT',1,11.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(343,35,18,1,'ACS',1,12.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(344,35,18,1,'ACS',2,14.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(345,35,18,1,'AT',1,17.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(346,36,18,1,'ACS',1,12.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(347,36,18,1,'ACS',2,8.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(348,36,18,1,'AT',1,12.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(349,37,18,1,'ACS',1,10.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(350,37,18,1,'ACS',2,10.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(351,37,18,1,'AT',1,9.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(352,38,18,1,'ACS',1,20.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(353,38,18,1,'ACS',2,16.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(354,38,18,1,'AT',1,14.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(355,39,18,1,'ACS',1,14.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(356,39,18,1,'ACS',2,16.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(357,39,18,1,'AT',1,17.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(358,40,18,1,'ACS',1,17.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(359,40,18,1,'ACS',2,14.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(360,40,18,1,'AT',1,17.0,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(361,41,25,1,'ACS',1,7.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(362,41,25,1,'ACS',2,9.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(363,41,25,1,'AT',1,11.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(364,42,25,1,'ACS',1,13.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(365,42,25,1,'ACS',2,12.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(366,42,25,1,'AT',1,15.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(367,43,25,1,'ACS',1,11.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(368,43,25,1,'ACS',2,7.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(369,43,25,1,'AT',1,5.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(370,44,25,1,'ACS',1,15.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(371,44,25,1,'ACS',2,14.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(372,44,25,1,'AT',1,12.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(373,45,25,1,'ACS',1,14.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(374,45,25,1,'ACS',2,11.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(375,45,25,1,'AT',1,15.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(376,46,25,1,'ACS',1,8.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(377,46,25,1,'ACS',2,13.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(378,46,25,1,'AT',1,12.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(379,47,25,1,'ACS',1,11.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(380,47,25,1,'ACS',2,15.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(381,47,25,1,'AT',1,13.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(382,48,25,1,'ACS',1,11.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(383,48,25,1,'ACS',2,10.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(384,48,25,1,'AT',1,10.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(385,49,25,1,'ACS',1,11.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(386,49,25,1,'ACS',2,8.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(387,49,25,1,'AT',1,9.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(388,50,25,1,'ACS',1,16.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(389,50,25,1,'ACS',2,13.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(390,50,25,1,'AT',1,14.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(391,51,25,1,'ACS',1,13.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(392,51,25,1,'ACS',2,9.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(393,51,25,1,'AT',1,14.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(394,52,25,1,'ACS',1,12.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(395,52,25,1,'ACS',2,13.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(396,52,25,1,'AT',1,11.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(397,53,25,1,'ACS',1,10.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(398,53,25,1,'ACS',2,13.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(399,53,25,1,'AT',1,14.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(400,54,25,1,'ACS',1,8.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(401,54,25,1,'ACS',2,6.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(402,54,25,1,'AT',1,11.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(403,55,25,1,'ACS',1,12.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(404,55,25,1,'ACS',2,13.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(405,55,25,1,'AT',1,11.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(406,56,25,1,'ACS',1,15.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(407,56,25,1,'ACS',2,13.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(408,56,25,1,'AT',1,17.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(409,57,25,1,'ACS',1,13.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(410,57,25,1,'ACS',2,12.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(411,57,25,1,'AT',1,10.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(412,58,25,1,'ACS',1,11.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(413,58,25,1,'ACS',2,7.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(414,58,25,1,'AT',1,6.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(415,59,25,1,'ACS',1,15.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(416,59,25,1,'ACS',2,15.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(417,59,25,1,'AT',1,11.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(418,60,25,1,'ACS',1,13.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(419,60,25,1,'ACS',2,11.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(420,60,25,1,'AT',1,12.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(421,41,27,1,'ACS',1,15.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(422,41,27,1,'ACS',2,16.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(423,41,27,1,'AT',1,16.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(424,42,27,1,'ACS',1,18.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(425,42,27,1,'ACS',2,16.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(426,42,27,1,'AT',1,18.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(427,43,27,1,'ACS',1,17.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(428,43,27,1,'ACS',2,11.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(429,43,27,1,'AT',1,12.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(430,44,27,1,'ACS',1,8.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(431,44,27,1,'ACS',2,11.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(432,44,27,1,'AT',1,7.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(433,45,27,1,'ACS',1,15.0,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(434,45,27,1,'ACS',2,12.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(435,45,27,1,'AT',1,15.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(436,46,27,1,'ACS',1,8.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(437,46,27,1,'ACS',2,7.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(438,46,27,1,'AT',1,11.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(439,47,27,1,'ACS',1,10.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(440,47,27,1,'ACS',2,16.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(441,47,27,1,'AT',1,15.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(442,48,27,1,'ACS',1,10.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(443,48,27,1,'ACS',2,7.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(444,48,27,1,'AT',1,7.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(445,49,27,1,'ACS',1,10.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(446,49,27,1,'ACS',2,6.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(447,49,27,1,'AT',1,4.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(448,50,27,1,'ACS',1,10.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(449,50,27,1,'ACS',2,10.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(450,50,27,1,'AT',1,10.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(451,51,27,1,'ACS',1,15.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(452,51,27,1,'ACS',2,20.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(453,51,27,1,'AT',1,20.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(454,52,27,1,'ACS',1,15.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(455,52,27,1,'ACS',2,19.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(456,52,27,1,'AT',1,19.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(457,53,27,1,'ACS',1,14.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(458,53,27,1,'ACS',2,15.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(459,53,27,1,'AT',1,14.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(460,54,27,1,'ACS',1,9.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(461,54,27,1,'ACS',2,7.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(462,54,27,1,'AT',1,12.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(463,55,27,1,'ACS',1,9.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(464,55,27,1,'ACS',2,5.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(465,55,27,1,'AT',1,4.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(466,56,27,1,'ACS',1,8.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(467,56,27,1,'ACS',2,10.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(468,56,27,1,'AT',1,12.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(469,57,27,1,'ACS',1,16.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(470,57,27,1,'ACS',2,13.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(471,57,27,1,'AT',1,15.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(472,58,27,1,'ACS',1,14.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(473,58,27,1,'ACS',2,13.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(474,58,27,1,'AT',1,13.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(475,59,27,1,'ACS',1,15.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(476,59,27,1,'ACS',2,20.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(477,59,27,1,'AT',1,17.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(478,60,27,1,'ACS',1,11.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(479,60,27,1,'ACS',2,8.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(480,60,27,1,'AT',1,10.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(481,41,30,1,'ACS',1,14.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(482,41,30,1,'ACS',2,18.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(483,41,30,1,'AT',1,16.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(484,42,30,1,'ACS',1,10.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(485,42,30,1,'ACS',2,9.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(486,42,30,1,'AT',1,14.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(487,43,30,1,'ACS',1,12.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(488,43,30,1,'ACS',2,15.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(489,43,30,1,'AT',1,9.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(490,44,30,1,'ACS',1,11.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(491,44,30,1,'ACS',2,9.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(492,44,30,1,'AT',1,12.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(493,45,30,1,'ACS',1,18.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(494,45,30,1,'ACS',2,12.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(495,45,30,1,'AT',1,13.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(496,46,30,1,'ACS',1,13.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(497,46,30,1,'ACS',2,11.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(498,46,30,1,'AT',1,8.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(499,47,30,1,'ACS',1,16.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(500,47,30,1,'ACS',2,20.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(501,47,30,1,'AT',1,18.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(502,48,30,1,'ACS',1,14.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(503,48,30,1,'ACS',2,13.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(504,48,30,1,'AT',1,16.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(505,49,30,1,'ACS',1,16.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(506,49,30,1,'ACS',2,16.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(507,49,30,1,'AT',1,10.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(508,50,30,1,'ACS',1,16.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(509,50,30,1,'ACS',2,12.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(510,50,30,1,'AT',1,18.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(511,51,30,1,'ACS',1,7.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(512,51,30,1,'ACS',2,13.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(513,51,30,1,'AT',1,10.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(514,52,30,1,'ACS',1,14.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(515,52,30,1,'ACS',2,15.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(516,52,30,1,'AT',1,17.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(517,53,30,1,'ACS',1,19.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(518,53,30,1,'ACS',2,14.0,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(519,53,30,1,'AT',1,18.0,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(520,54,30,1,'ACS',1,12.0,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(521,54,30,1,'ACS',2,14.0,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(522,54,30,1,'AT',1,10.0,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(523,55,30,1,'ACS',1,10.0,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(524,55,30,1,'ACS',2,11.0,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(525,55,30,1,'AT',1,11.0,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(526,56,30,1,'ACS',1,19.0,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(527,56,30,1,'ACS',2,19.0,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(528,56,30,1,'AT',1,18.0,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(529,57,30,1,'ACS',1,18.0,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(530,57,30,1,'ACS',2,16.0,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(531,57,30,1,'AT',1,19.0,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(532,58,30,1,'ACS',1,12.0,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(533,58,30,1,'ACS',2,11.0,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(534,58,30,1,'AT',1,13.0,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(535,59,30,1,'ACS',1,15.0,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(536,59,30,1,'ACS',2,18.0,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(537,59,30,1,'AT',1,16.0,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(538,60,30,1,'ACS',1,14.0,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(539,60,30,1,'ACS',2,15.0,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(540,60,30,1,'AT',1,12.0,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(541,61,37,1,'ACS',1,13.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(542,61,37,1,'ACS',2,10.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(543,61,37,1,'AT',1,10.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(544,62,37,1,'ACS',1,16.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(545,62,37,1,'ACS',2,13.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(546,62,37,1,'AT',1,12.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(547,63,37,1,'ACS',1,14.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(548,63,37,1,'ACS',2,14.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(549,63,37,1,'AT',1,15.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(550,64,37,1,'ACS',1,20.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(551,64,37,1,'ACS',2,15.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(552,64,37,1,'AT',1,15.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(553,65,37,1,'ACS',1,13.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(554,65,37,1,'ACS',2,14.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(555,65,37,1,'AT',1,12.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(556,66,37,1,'ACS',1,6.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(557,66,37,1,'ACS',2,8.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(558,66,37,1,'AT',1,6.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(559,67,37,1,'ACS',1,8.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(560,67,37,1,'ACS',2,6.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(561,67,37,1,'AT',1,8.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(562,68,37,1,'ACS',1,8.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(563,68,37,1,'ACS',2,9.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(564,68,37,1,'AT',1,8.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(565,69,37,1,'ACS',1,7.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(566,69,37,1,'ACS',2,6.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(567,69,37,1,'AT',1,10.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(568,70,37,1,'ACS',1,17.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(569,70,37,1,'ACS',2,17.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(570,70,37,1,'AT',1,12.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(571,71,37,1,'ACS',1,10.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(572,71,37,1,'ACS',2,9.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(573,71,37,1,'AT',1,15.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(574,72,37,1,'ACS',1,13.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(575,72,37,1,'ACS',2,12.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(576,72,37,1,'AT',1,18.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(577,73,37,1,'ACS',1,7.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(578,73,37,1,'ACS',2,7.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(579,73,37,1,'AT',1,11.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(580,74,37,1,'ACS',1,15.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(581,74,37,1,'ACS',2,10.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(582,74,37,1,'AT',1,15.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(583,75,37,1,'ACS',1,14.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(584,75,37,1,'ACS',2,16.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(585,75,37,1,'AT',1,18.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(586,76,37,1,'ACS',1,10.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(587,76,37,1,'ACS',2,8.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(588,76,37,1,'AT',1,10.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(589,77,37,1,'ACS',1,4.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(590,77,37,1,'ACS',2,8.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(591,77,37,1,'AT',1,6.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(592,78,37,1,'ACS',1,7.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(593,78,37,1,'ACS',2,9.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(594,78,37,1,'AT',1,10.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(595,79,37,1,'ACS',1,17.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(596,79,37,1,'ACS',2,19.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(597,79,37,1,'AT',1,14.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(598,80,37,1,'ACS',1,13.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(599,80,37,1,'ACS',2,11.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(600,80,37,1,'AT',1,17.0,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(601,61,39,1,'ACS',1,9.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(602,61,39,1,'ACS',2,11.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(603,61,39,1,'AT',1,5.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(604,62,39,1,'ACS',1,16.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(605,62,39,1,'ACS',2,15.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(606,62,39,1,'AT',1,12.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(607,63,39,1,'ACS',1,5.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(608,63,39,1,'ACS',2,9.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(609,63,39,1,'AT',1,8.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(610,64,39,1,'ACS',1,8.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(611,64,39,1,'ACS',2,9.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(612,64,39,1,'AT',1,8.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(613,65,39,1,'ACS',1,11.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(614,65,39,1,'ACS',2,8.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(615,65,39,1,'AT',1,8.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(616,66,39,1,'ACS',1,10.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(617,66,39,1,'ACS',2,9.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(618,66,39,1,'AT',1,9.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(619,67,39,1,'ACS',1,16.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(620,67,39,1,'ACS',2,15.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(621,67,39,1,'AT',1,13.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(622,68,39,1,'ACS',1,8.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(623,68,39,1,'ACS',2,9.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(624,68,39,1,'AT',1,7.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(625,69,39,1,'ACS',1,12.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(626,69,39,1,'ACS',2,12.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(627,69,39,1,'AT',1,10.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(628,70,39,1,'ACS',1,11.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(629,70,39,1,'ACS',2,15.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(630,70,39,1,'AT',1,16.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(631,71,39,1,'ACS',1,13.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(632,71,39,1,'ACS',2,7.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(633,71,39,1,'AT',1,8.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(634,72,39,1,'ACS',1,9.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(635,72,39,1,'ACS',2,9.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(636,72,39,1,'AT',1,13.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(637,73,39,1,'ACS',1,12.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(638,73,39,1,'ACS',2,15.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(639,73,39,1,'AT',1,13.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(640,74,39,1,'ACS',1,11.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(641,74,39,1,'ACS',2,7.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(642,74,39,1,'AT',1,11.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(643,75,39,1,'ACS',1,7.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(644,75,39,1,'ACS',2,8.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(645,75,39,1,'AT',1,11.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(646,76,39,1,'ACS',1,11.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(647,76,39,1,'ACS',2,12.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(648,76,39,1,'AT',1,10.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(649,77,39,1,'ACS',1,15.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(650,77,39,1,'ACS',2,13.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(651,77,39,1,'AT',1,14.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(652,78,39,1,'ACS',1,8.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(653,78,39,1,'ACS',2,7.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(654,78,39,1,'AT',1,4.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(655,79,39,1,'ACS',1,15.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(656,79,39,1,'ACS',2,14.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(657,79,39,1,'AT',1,14.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(658,80,39,1,'ACS',1,10.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(659,80,39,1,'ACS',2,13.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(660,80,39,1,'AT',1,14.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(661,61,42,1,'ACS',1,19.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(662,61,42,1,'ACS',2,13.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(663,61,42,1,'AT',1,13.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(664,62,42,1,'ACS',1,19.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(665,62,42,1,'ACS',2,16.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(666,62,42,1,'AT',1,20.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(667,63,42,1,'ACS',1,5.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(668,63,42,1,'ACS',2,9.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(669,63,42,1,'AT',1,5.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(670,64,42,1,'ACS',1,10.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(671,64,42,1,'ACS',2,15.0,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(672,64,42,1,'AT',1,10.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(673,65,42,1,'ACS',1,5.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(674,65,42,1,'ACS',2,8.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(675,65,42,1,'AT',1,10.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(676,66,42,1,'ACS',1,14.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(677,66,42,1,'ACS',2,16.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(678,66,42,1,'AT',1,14.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(679,67,42,1,'ACS',1,15.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(680,67,42,1,'ACS',2,15.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(681,67,42,1,'AT',1,16.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(682,68,42,1,'ACS',1,7.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(683,68,42,1,'ACS',2,6.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(684,68,42,1,'AT',1,7.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(685,69,42,1,'ACS',1,16.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(686,69,42,1,'ACS',2,15.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(687,69,42,1,'AT',1,20.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(688,70,42,1,'ACS',1,14.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(689,70,42,1,'ACS',2,18.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(690,70,42,1,'AT',1,16.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(691,71,42,1,'ACS',1,15.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(692,71,42,1,'ACS',2,16.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(693,71,42,1,'AT',1,15.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(694,72,42,1,'ACS',1,17.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(695,72,42,1,'ACS',2,15.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(696,72,42,1,'AT',1,18.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(697,73,42,1,'ACS',1,14.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(698,73,42,1,'ACS',2,15.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(699,73,42,1,'AT',1,15.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(700,74,42,1,'ACS',1,15.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(701,74,42,1,'ACS',2,13.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(702,74,42,1,'AT',1,15.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(703,75,42,1,'ACS',1,10.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(704,75,42,1,'ACS',2,12.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(705,75,42,1,'AT',1,15.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(706,76,42,1,'ACS',1,8.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(707,76,42,1,'ACS',2,10.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(708,76,42,1,'AT',1,8.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(709,77,42,1,'ACS',1,8.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(710,77,42,1,'ACS',2,14.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(711,77,42,1,'AT',1,14.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(712,78,42,1,'ACS',1,7.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(713,78,42,1,'ACS',2,12.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(714,78,42,1,'AT',1,9.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(715,79,42,1,'ACS',1,8.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(716,79,42,1,'ACS',2,10.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(717,79,42,1,'AT',1,8.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(718,80,42,1,'ACS',1,14.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(719,80,42,1,'ACS',2,20.0,'2026-11-26 14:20:40','2026-11-26 14:20:40'),(720,80,42,1,'AT',1,18.0,'2026-11-26 14:20:40','2026-11-26 14:20:40');
/*!40000 ALTER TABLE `notas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ocorrencias_bens`
--

DROP TABLE IF EXISTS `ocorrencias_bens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ocorrencias_bens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `bem_id` bigint unsigned NOT NULL,
  `tipo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `data` date NOT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `custo` decimal(14,2) DEFAULT NULL,
  `localizacao_nova` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ocorrencias_bens_bem_id_foreign` (`bem_id`),
  KEY `ocorrencias_bens_user_id_foreign` (`user_id`),
  CONSTRAINT `ocorrencias_bens_bem_id_foreign` FOREIGN KEY (`bem_id`) REFERENCES `bens` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ocorrencias_bens_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ocorrencias_bens`
--

LOCK TABLES `ocorrencias_bens` WRITE;
/*!40000 ALTER TABLE `ocorrencias_bens` DISABLE KEYS */;
/*!40000 ALTER TABLE `ocorrencias_bens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ocorrencias_disciplinares`
--

DROP TABLE IF EXISTS `ocorrencias_disciplinares`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ocorrencias_disciplinares` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `aluno_id` bigint unsigned NOT NULL,
  `data` date NOT NULL,
  `tipo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gravidade` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `local` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `medida` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `medida_descricao` text COLLATE utf8mb4_unicode_ci,
  `medida_inicio` date DEFAULT NULL,
  `medida_fim` date DEFAULT NULL,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aberta',
  `encarregado_notificado_em` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ocorrencias_disciplinares_escola_id_foreign` (`escola_id`),
  KEY `ocorrencias_disciplinares_aluno_id_foreign` (`aluno_id`),
  KEY `ocorrencias_disciplinares_user_id_foreign` (`user_id`),
  CONSTRAINT `ocorrencias_disciplinares_aluno_id_foreign` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ocorrencias_disciplinares_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `ocorrencias_disciplinares_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ocorrencias_disciplinares`
--

LOCK TABLES `ocorrencias_disciplinares` WRITE;
/*!40000 ALTER TABLE `ocorrencias_disciplinares` DISABLE KEYS */;
INSERT INTO `ocorrencias_disciplinares` VALUES (1,1,1,'2026-11-26','infraccao','leve','Chegou atrasado e sem o material.',NULL,8,NULL,NULL,NULL,NULL,'aberta',NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48');
/*!40000 ALTER TABLE `ocorrencias_disciplinares` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pagamentos`
--

DROP TABLE IF EXISTS `pagamentos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pagamentos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `cobranca_id` bigint unsigned NOT NULL,
  `recibo` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `valor` decimal(14,2) NOT NULL,
  `data` date NOT NULL,
  `metodo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `referencia` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pagamentos_escola_id_recibo_unique` (`escola_id`,`recibo`),
  KEY `pagamentos_cobranca_id_foreign` (`cobranca_id`),
  KEY `pagamentos_user_id_foreign` (`user_id`),
  CONSTRAINT `pagamentos_cobranca_id_foreign` FOREIGN KEY (`cobranca_id`) REFERENCES `cobrancas` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pagamentos_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pagamentos_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=55 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pagamentos`
--

LOCK TABLES `pagamentos` WRITE;
/*!40000 ALTER TABLE `pagamentos` DISABLE KEYS */;
INSERT INTO `pagamentos` VALUES (1,1,1,'R2026/00001',1000.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(2,1,2,'R2026/00002',1500.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(3,1,4,'R2026/00003',1500.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(4,1,5,'R2026/00004',1500.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(5,1,7,'R2026/00005',1500.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(6,1,8,'R2026/00006',1500.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(7,1,10,'R2026/00007',1500.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(8,1,11,'R2026/00008',1000.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:44','2026-11-26 14:20:44'),(9,1,13,'R2026/00009',1500.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(10,1,14,'R2026/00010',1500.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(11,1,16,'R2026/00011',1000.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(12,1,17,'R2026/00012',1500.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(13,1,19,'R2026/00013',1500.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(14,1,20,'R2026/00014',1500.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(15,1,22,'R2026/00015',1500.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(16,1,23,'R2026/00016',1500.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(17,1,25,'R2026/00017',1500.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(18,1,26,'R2026/00018',1000.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(19,1,28,'R2026/00019',1500.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(20,1,29,'R2026/00020',1500.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(21,1,31,'R2026/00021',1000.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(22,1,32,'R2026/00022',1500.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(23,1,34,'R2026/00023',1500.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:45','2026-11-26 14:20:45'),(24,1,35,'R2026/00024',1500.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(25,1,37,'R2026/00025',1500.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(26,1,38,'R2026/00026',1500.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(27,1,40,'R2026/00027',1500.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(28,1,41,'R2026/00028',1000.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(29,1,43,'R2026/00029',1500.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(30,1,44,'R2026/00030',1500.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(31,1,46,'R2026/00031',1000.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(32,1,47,'R2026/00032',1500.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(33,1,49,'R2026/00033',1500.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(34,1,50,'R2026/00034',1500.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(35,1,52,'R2026/00035',1500.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:46','2026-11-26 14:20:46'),(36,1,53,'R2026/00036',1500.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(37,1,55,'R2026/00037',1500.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(38,1,56,'R2026/00038',1000.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(39,1,58,'R2026/00039',1500.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(40,1,59,'R2026/00040',1500.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(41,1,61,'R2026/00041',1000.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(42,1,62,'R2026/00042',1500.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(43,1,64,'R2026/00043',1500.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(44,1,65,'R2026/00044',1500.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(45,1,67,'R2026/00045',1500.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(46,1,68,'R2026/00046',1500.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(47,1,70,'R2026/00047',1500.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:47','2026-11-26 14:20:47'),(48,1,71,'R2026/00048',1000.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(49,1,73,'R2026/00049',1500.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(50,1,74,'R2026/00050',1500.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(51,1,76,'R2026/00051',1000.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(52,1,77,'R2026/00052',1500.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(53,1,79,'R2026/00053',1500.00,'2026-11-06','numerario',NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(54,1,80,'R2026/00054',1500.00,'2026-11-06','mpesa',NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48');
/*!40000 ALTER TABLE `pagamentos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pagamentos_online`
--

DROP TABLE IF EXISTS `pagamentos_online`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pagamentos_online` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `cobranca_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `metodo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `valor` decimal(14,2) NOT NULL,
  `referencia` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_externo` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendente',
  `mensagem` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pagamento_id` bigint unsigned DEFAULT NULL,
  `confirmado_em` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pagamentos_online_referencia_unique` (`referencia`),
  KEY `pagamentos_online_escola_id_foreign` (`escola_id`),
  KEY `pagamentos_online_cobranca_id_foreign` (`cobranca_id`),
  KEY `pagamentos_online_user_id_foreign` (`user_id`),
  KEY `pagamentos_online_pagamento_id_foreign` (`pagamento_id`),
  CONSTRAINT `pagamentos_online_cobranca_id_foreign` FOREIGN KEY (`cobranca_id`) REFERENCES `cobrancas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pagamentos_online_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pagamentos_online_pagamento_id_foreign` FOREIGN KEY (`pagamento_id`) REFERENCES `pagamentos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pagamentos_online_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pagamentos_online`
--

LOCK TABLES `pagamentos_online` WRITE;
/*!40000 ALTER TABLE `pagamentos_online` DISABLE KEYS */;
/*!40000 ALTER TABLE `pagamentos_online` ENABLE KEYS */;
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
-- Table structure for table `pedidos_documento`
--

DROP TABLE IF EXISTS `pedidos_documento`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pedidos_documento` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `aluno_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `tipo` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `finalidade` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendente',
  `resposta` text COLLATE utf8mb4_unicode_ci,
  `tratado_por` bigint unsigned DEFAULT NULL,
  `documento_oficial_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pedidos_documento_escola_id_foreign` (`escola_id`),
  KEY `pedidos_documento_aluno_id_foreign` (`aluno_id`),
  KEY `pedidos_documento_user_id_foreign` (`user_id`),
  KEY `pedidos_documento_tratado_por_foreign` (`tratado_por`),
  KEY `pedidos_documento_documento_oficial_id_index` (`documento_oficial_id`),
  CONSTRAINT `pedidos_documento_aluno_id_foreign` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pedidos_documento_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pedidos_documento_tratado_por_foreign` FOREIGN KEY (`tratado_por`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pedidos_documento_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pedidos_documento`
--

LOCK TABLES `pedidos_documento` WRITE;
/*!40000 ALTER TABLE `pedidos_documento` DISABLE KEYS */;
/*!40000 ALTER TABLE `pedidos_documento` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `perfil_permissao`
--

DROP TABLE IF EXISTS `perfil_permissao`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `perfil_permissao` (
  `perfil_id` bigint unsigned NOT NULL,
  `permissao_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`perfil_id`,`permissao_id`),
  KEY `perfil_permissao_permissao_id_foreign` (`permissao_id`),
  CONSTRAINT `perfil_permissao_perfil_id_foreign` FOREIGN KEY (`perfil_id`) REFERENCES `perfis` (`id`) ON DELETE CASCADE,
  CONSTRAINT `perfil_permissao_permissao_id_foreign` FOREIGN KEY (`permissao_id`) REFERENCES `permissoes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `perfil_permissao`
--

LOCK TABLES `perfil_permissao` WRITE;
/*!40000 ALTER TABLE `perfil_permissao` DISABLE KEYS */;
INSERT INTO `perfil_permissao` VALUES (1,1),(1,2),(1,3),(1,4),(2,4),(4,4),(1,5),(2,5),(4,5),(1,6),(2,6),(4,6),(1,7),(3,7),(55,7),(1,8),(3,8),(1,9),(1,10),(2,10),(3,10),(4,10),(1,11),(2,11),(3,11),(4,11),(1,12),(2,12),(3,12),(4,12),(1,13),(2,13),(3,13),(4,13),(1,14),(2,14),(3,14),(4,14),(1,15),(1,16),(1,17),(2,17),(3,17),(4,17),(5,17),(30,17),(1,18),(2,18),(4,18),(1,19),(2,19),(3,19),(4,19),(1,20),(2,20),(3,20),(4,20),(1,21),(2,21),(3,21),(4,21),(6,21),(7,21),(8,21),(1,22),(2,22),(3,22),(4,22),(6,22),(7,22),(8,22),(13,22),(1,23),(2,23),(3,23),(4,23),(11,23),(1,24),(2,24),(3,24),(4,24),(1,25),(2,25),(3,25),(4,25),(13,25),(1,26),(3,26),(4,26),(5,26),(6,26),(7,26),(8,26),(9,26),(12,26),(13,26),(14,26),(15,26),(16,26),(19,26),(25,26),(26,26),(28,26),(41,26),(46,26),(47,26),(50,26),(51,26),(53,26),(55,26),(1,27),(4,27),(13,27),(14,27),(15,27),(1,28),(4,28),(13,28),(14,28),(1,29),(3,29),(4,29),(5,29),(6,29),(7,29),(8,29),(13,29),(14,29),(15,29),(55,29),(1,30),(4,30),(13,30),(14,30),(15,30),(1,31),(4,31),(5,31),(1,32),(4,32),(5,32),(13,32),(15,32),(1,33),(4,33),(13,33),(14,33),(1,34),(4,34),(5,34),(1,35),(4,35),(13,35),(14,35),(16,35),(1,36),(4,36),(5,36),(13,36),(1,37),(4,37),(13,37),(14,37),(16,37),(1,38),(3,38),(4,38),(5,38),(6,38),(7,38),(8,38),(11,38),(13,38),(17,38),(18,38),(19,38),(24,38),(25,38),(42,38),(50,38),(55,38),(1,39),(4,39),(13,39),(1,40),(4,40),(5,40),(9,40),(10,40),(11,40),(13,40),(14,40),(41,40),(49,40),(50,40),(1,41),(4,41),(13,41),(49,41),(1,42),(4,42),(5,42),(6,42),(7,42),(8,42),(18,42),(1,43),(4,43),(5,43),(1,44),(2,44),(3,44),(4,44),(5,44),(6,44),(7,44),(8,44),(9,44),(12,44),(13,44),(14,44),(15,44),(17,44),(18,44),(19,44),(22,44),(24,44),(25,44),(26,44),(27,44),(28,44),(30,44),(50,44),(51,44),(53,44),(55,44),(1,45),(2,45),(4,45),(6,45),(7,45),(8,45),(13,45),(1,46),(4,46),(6,46),(7,46),(8,46),(13,46),(1,47),(3,47),(4,47),(5,47),(6,47),(7,47),(8,47),(9,47),(13,47),(19,47),(25,47),(42,47),(50,47),(55,47),(1,48),(4,48),(6,48),(7,48),(8,48),(13,48),(1,49),(4,49),(5,49),(1,50),(4,50),(6,50),(7,50),(8,50),(17,50),(18,50),(20,50),(21,50),(22,50),(23,50),(25,50),(1,51),(4,51),(18,51),(20,51),(1,52),(4,52),(5,52),(6,52),(7,52),(8,52),(13,52),(17,52),(1,53),(3,53),(4,53),(6,53),(7,53),(8,53),(17,53),(18,53),(19,53),(22,53),(24,53),(25,53),(55,53),(20,54),(21,54),(20,55),(20,56),(1,57),(3,57),(4,57),(5,57),(6,57),(7,57),(8,57),(12,57),(13,57),(17,57),(18,57),(19,57),(22,57),(23,57),(24,57),(25,57),(26,57),(27,57),(28,57),(30,57),(55,57),(1,58),(4,58),(6,58),(7,58),(8,58),(30,58),(1,59),(4,59),(5,59),(30,59),(1,60),(4,60),(6,60),(7,60),(8,60),(18,60),(27,60),(1,61),(4,61),(6,61),(7,61),(8,61),(17,61),(18,61),(22,61),(24,61),(25,61),(26,61),(27,61),(1,62),(3,62),(4,62),(5,62),(6,62),(7,62),(8,62),(26,62),(27,62),(28,62),(29,62),(55,62),(1,63),(4,63),(6,63),(7,63),(8,63),(27,63),(28,63),(29,64),(1,65),(3,65),(4,65),(5,65),(6,65),(7,65),(8,65),(9,65),(13,65),(19,65),(24,65),(25,65),(55,65),(1,66),(4,66),(9,66),(19,66),(20,66),(46,66),(1,67),(4,67),(5,67),(6,67),(7,67),(8,67),(46,67),(9,68),(45,68),(1,69),(2,69),(3,69),(4,69),(5,69),(6,69),(7,69),(8,69),(10,69),(11,69),(12,69),(13,69),(37,69),(55,69),(1,70),(3,70),(4,70),(5,70),(6,70),(7,70),(8,70),(10,70),(12,70),(13,70),(17,70),(18,70),(19,70),(22,70),(24,70),(25,70),(26,70),(27,70),(30,70),(37,70),(40,70),(55,70),(1,71),(2,71),(3,71),(4,71),(5,71),(10,71),(11,71),(12,71),(13,71),(15,71),(37,71),(43,71),(48,71),(55,71),(1,72),(4,72),(5,72),(10,72),(47,72),(48,72),(1,73),(3,73),(4,73),(5,73),(6,73),(7,73),(8,73),(11,73),(13,73),(18,73),(24,73),(25,73),(27,73),(28,73),(37,73),(48,73),(55,73),(1,74),(3,74),(55,74),(1,75),(3,75),(4,75),(5,75),(6,75),(7,75),(8,75),(12,75),(19,75),(25,75),(26,75),(41,75),(50,75),(51,75),(53,75),(1,76),(4,76),(5,76),(6,76),(7,76),(8,76),(13,76),(19,76),(26,76),(47,76),(49,76),(51,76),(1,77),(4,77),(5,77),(6,77),(7,77),(8,77),(13,77),(19,77),(1,78),(2,78),(3,78),(4,78),(1,79),(4,79),(5,79),(6,79),(7,79),(8,79),(18,79),(19,79),(25,79),(37,79),(1,80),(4,80),(5,80),(9,80),(10,80),(12,80),(13,80),(22,80),(23,80),(32,80),(34,80),(35,80),(36,80),(37,80),(38,80),(39,80),(40,80),(1,81),(4,81),(5,81),(9,81),(10,81),(12,81),(13,81),(22,81),(37,81),(1,82),(4,82),(5,82),(10,82),(1,83),(4,83),(9,83),(11,83),(13,83),(14,83),(1,84),(4,84),(11,84),(13,84),(1,85),(4,85),(42,85),(1,86),(4,86),(13,86),(44,86),(1,87),(2,87),(3,87),(4,87),(1,88),(4,88),(5,88),(6,88),(7,88),(8,88),(9,88),(11,88),(12,88),(13,88),(14,88),(17,88),(18,88),(19,88),(20,88),(21,88),(24,88),(25,88),(26,88),(27,88),(28,88),(37,88),(41,88),(43,88),(46,88),(47,88),(48,88),(49,88),(50,88),(53,88),(1,89),(4,89),(6,89),(7,89),(8,89),(17,89),(18,89),(20,89),(21,89),(1,90),(3,90),(4,90),(5,90),(6,90),(7,90),(8,90),(17,90),(18,90),(19,90),(20,90),(24,90),(25,90),(27,90),(30,90),(1,91),(4,91),(5,91),(6,91),(7,91),(8,91),(9,91),(11,91),(12,91),(13,91),(17,91),(18,91),(19,91),(20,91),(24,91),(25,91),(26,91),(27,91),(31,92),(34,92),(1,93),(2,93),(4,93),(5,93),(6,93),(7,93),(8,93),(9,93),(10,93),(11,93),(12,93),(13,93),(14,93),(15,93),(16,93),(17,93),(18,93),(19,93),(20,93),(21,93),(22,93),(23,93),(24,93),(25,93),(26,93),(27,93),(28,93),(30,93),(31,93),(32,93),(33,93),(34,93),(35,93),(36,93),(37,93),(38,93),(39,93),(40,93),(41,93),(42,93),(43,93),(44,93),(45,93),(46,93),(47,93),(48,93),(49,93),(50,93),(51,93),(53,93),(1,94),(2,94),(4,94),(5,94),(13,94),(16,94),(26,94),(1,95),(3,95),(4,95),(5,95),(10,95),(11,95),(13,95),(37,95),(47,95),(48,95),(1,96),(4,96),(11,96),(47,96),(1,97),(4,97),(13,97),(14,97),(47,97),(1,98),(3,98),(4,98),(47,98),(1,99),(3,99),(4,99),(5,99),(11,99),(13,99),(47,99),(48,99),(1,100),(4,100),(48,100),(1,101),(4,101),(10,101),(49,101),(1,102),(4,102),(5,102),(11,102),(13,102),(14,102),(49,102),(1,103),(4,103),(49,103),(1,104),(2,104),(4,104),(5,104),(6,104),(7,104),(8,104),(9,104),(11,104),(12,104),(13,104),(14,104),(15,104),(16,104),(17,104),(18,104),(19,104),(20,104),(21,104),(24,104),(25,104),(26,104),(27,104),(28,104),(29,104),(30,104),(41,104),(42,104),(43,104),(44,104),(45,104),(46,104),(47,104),(48,104),(49,104),(50,104),(51,104),(52,104),(53,104),(54,104),(1,105),(4,105),(11,105),(43,105),(48,105),(1,106),(4,106),(41,106),(1,107),(2,107),(4,107),(5,107),(6,107),(7,107),(8,107),(9,107),(11,107),(12,107),(13,107),(14,107),(15,107),(16,107),(17,107),(18,107),(19,107),(20,107),(21,107),(24,107),(25,107),(26,107),(27,107),(28,107),(30,107),(31,107),(34,107),(41,107),(42,107),(43,107),(44,107),(45,107),(46,107),(47,107),(48,107),(49,107),(50,107),(51,107),(53,107),(1,108),(4,108),(13,108),(14,108),(16,108),(50,108),(1,109),(4,109),(5,109),(6,109),(7,109),(8,109),(11,109),(1,110),(4,110),(9,110),(11,110),(13,110),(14,110),(50,110),(54,110),(1,111),(4,111),(9,111),(11,111),(42,111),(43,111),(44,111),(1,112),(4,112),(11,112),(13,112),(47,112),(48,112),(1,113),(2,113),(4,113),(5,113),(6,113),(7,113),(8,113),(9,113),(10,113),(11,113),(12,113),(13,113),(14,113),(15,113),(16,113),(17,113),(18,113),(19,113),(20,113),(21,113),(22,113),(23,113),(24,113),(25,113),(26,113),(27,113),(28,113),(29,113),(30,113),(31,113),(32,113),(33,113),(34,113),(35,113),(36,113),(37,113),(38,113),(39,113),(40,113),(41,113),(42,113),(43,113),(44,113),(45,113),(46,113),(47,113),(48,113),(49,113),(50,113),(51,113),(52,113),(53,113),(54,113),(1,114),(4,114),(5,114),(6,114),(7,114),(8,114),(9,114),(17,114),(25,114),(26,114),(27,114),(53,114),(1,115),(2,115),(4,115),(5,115),(6,115),(7,115),(8,115),(9,115),(10,115),(11,115),(12,115),(13,115),(14,115),(15,115),(16,115),(17,115),(18,115),(19,115),(20,115),(21,115),(22,115),(23,115),(24,115),(25,115),(26,115),(27,115),(28,115),(29,115),(30,115),(31,115),(32,115),(33,115),(34,115),(35,115),(36,115),(37,115),(38,115),(39,115),(40,115),(41,115),(42,115),(43,115),(44,115),(45,115),(46,115),(47,115),(48,115),(49,115),(50,115),(51,115),(52,115),(53,115),(54,115),(1,116),(4,116),(5,116),(6,116),(7,116),(8,116),(1,117),(4,117),(5,117),(13,117),(51,117),(52,117),(54,117),(1,118),(4,118),(11,118),(51,118),(1,119),(2,119),(4,119),(5,119),(6,119),(7,119),(8,119),(9,119),(10,119),(11,119),(12,119),(13,119),(14,119),(15,119),(16,119),(17,119),(18,119),(19,119),(20,119),(21,119),(22,119),(23,119),(24,119),(25,119),(26,119),(27,119),(28,119),(29,119),(30,119),(31,119),(32,119),(33,119),(34,119),(35,119),(36,119),(37,119),(38,119),(39,119),(40,119),(41,119),(42,119),(43,119),(44,119),(45,119),(46,119),(47,119),(48,119),(49,119),(50,119),(51,119),(53,119),(54,119),(1,120),(4,120),(5,120),(13,120),(53,120),(1,121),(2,121),(4,121),(5,121),(6,121),(7,121),(8,121),(9,121),(11,121),(12,121),(13,121),(14,121),(15,121),(16,121),(17,121),(18,121),(19,121),(20,121),(21,121),(24,121),(25,121),(26,121),(27,121),(28,121),(30,121),(41,121),(42,121),(43,121),(44,121),(45,121),(46,121),(47,121),(48,121),(49,121),(50,121),(51,121),(52,121),(53,121),(1,122),(4,122),(5,122),(6,122),(7,122),(8,122),(9,122),(11,122),(13,122),(1,123),(2,123),(4,123),(5,123),(6,123),(7,123),(8,123),(9,123),(10,123),(11,123),(12,123),(13,123),(14,123),(15,123),(16,123),(17,123),(18,123),(19,123),(20,123),(21,123),(22,123),(23,123),(24,123),(25,123),(26,123),(27,123),(28,123),(29,123),(30,123),(31,123),(32,123),(33,123),(34,123),(35,123),(36,123),(37,123),(38,123),(39,123),(40,123),(41,123),(42,123),(43,123),(44,123),(45,123),(46,123),(47,123),(48,123),(49,123),(50,123),(51,123),(53,123),(54,123),(1,124),(4,124),(5,124),(6,124),(7,124),(8,124),(17,124),(19,124),(25,124),(53,124),(1,125),(2,125),(4,125),(5,125),(6,125),(7,125),(8,125),(9,125),(10,125),(11,125),(12,125),(13,125),(14,125),(15,125),(16,125),(17,125),(18,125),(19,125),(20,125),(21,125),(22,125),(23,125),(24,125),(25,125),(26,125),(27,125),(28,125),(29,125),(30,125),(31,125),(32,125),(33,125),(34,125),(35,125),(36,125),(37,125),(38,125),(39,125),(40,125),(41,125),(42,125),(43,125),(44,125),(45,125),(46,125),(47,125),(48,125),(49,125),(50,125),(51,125),(52,125),(53,125),(54,125),(1,126),(4,126),(11,126),(13,126),(44,126),(1,127),(4,127),(9,127),(1,128),(4,128),(26,128),(31,129),(34,130),(31,131),(1,132),(4,132),(31,132),(34,132),(32,133),(33,133);
/*!40000 ALTER TABLE `perfil_permissao` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `perfil_user`
--

DROP TABLE IF EXISTS `perfil_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `perfil_user` (
  `user_id` bigint unsigned NOT NULL,
  `perfil_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`user_id`,`perfil_id`),
  KEY `perfil_user_perfil_id_foreign` (`perfil_id`),
  CONSTRAINT `perfil_user_perfil_id_foreign` FOREIGN KEY (`perfil_id`) REFERENCES `perfis` (`id`) ON DELETE CASCADE,
  CONSTRAINT `perfil_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `perfil_user`
--

LOCK TABLES `perfil_user` WRITE;
/*!40000 ALTER TABLE `perfil_user` DISABLE KEYS */;
INSERT INTO `perfil_user` VALUES (1,1),(5,3),(2,4),(7,4),(3,5),(113,8),(4,13),(8,20),(9,20),(10,20),(11,20),(12,20),(13,20),(14,20),(15,20),(16,20),(17,20),(18,20),(19,20),(20,31),(21,31),(22,31),(23,31),(24,31),(25,31),(26,31),(27,31),(28,31),(29,31),(30,31),(31,31),(32,31),(33,31),(34,31),(35,31),(36,31),(37,31),(38,31),(39,31),(40,31),(41,31),(42,31),(43,31),(44,31),(45,31),(46,31),(47,31),(48,31),(49,31),(50,31),(51,31),(52,31),(53,31),(54,31),(55,31),(56,31),(57,31),(58,31),(59,31),(60,31),(61,31),(62,31),(63,31),(64,31),(65,31),(66,31),(67,31),(68,31),(69,31),(70,31),(71,31),(72,31),(73,31),(74,31),(75,31),(76,31),(77,31),(78,31),(79,31),(80,31),(81,31),(82,31),(83,31),(84,31),(85,31),(86,31),(87,31),(88,31),(89,31),(90,31),(91,31),(92,31),(93,31),(94,31),(95,31),(96,31),(97,31),(98,31),(99,31),(100,34),(113,38),(105,41),(110,44),(111,45),(112,46),(101,47),(102,48),(103,49),(106,50),(107,51),(108,52),(109,53),(104,54),(6,55);
/*!40000 ALTER TABLE `perfil_user` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `perfis`
--

DROP TABLE IF EXISTS `perfis`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `perfis` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `entidade_id` bigint unsigned DEFAULT NULL,
  `slug` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `grupo` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nivel` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `restricoes` text COLLATE utf8mb4_unicode_ci,
  `sistema` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `perfis_entidade_id_slug_unique` (`entidade_id`,`slug`),
  KEY `perfis_nivel_index` (`nivel`),
  CONSTRAINT `perfis_entidade_id_foreign` FOREIGN KEY (`entidade_id`) REFERENCES `entidades` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=56 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `perfis`
--

LOCK TABLES `perfis` WRITE;
/*!40000 ALTER TABLE `perfis` DISABLE KEYS */;
INSERT INTO `perfis` VALUES (1,NULL,'admin','Administrador','Administração e segurança do sistema','plataforma','Administração geral: regista e configura as escolas e as redes de escolas, gere os tipos de utilizador, as permissões e as contas de administração.','Não altera notas, faltas ou processos académicos de uma escola sem autorização excepcional e auditada.',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(2,NULL,'admin_ti','Administrador de TI da Escola','Administração e segurança do sistema','escola','Gere as contas, os perfis, as configurações técnicas, as integrações e as cópias de segurança da escola.','Não aprova resultados académicos, não altera classificações nem toma decisões pedagógicas.',1,'2026-11-26 14:20:19','2026-11-26 14:20:19'),(3,NULL,'rede_admin','Administrador da Rede de Escolas','Administração de escolas e redes','rede','Regista e configura as escolas da rede e gere os respectivos utilizadores.',NULL,1,'2026-11-26 14:20:19','2026-11-26 14:20:19'),(4,NULL,'escola_admin','Administrador da Escola','Administração de escolas e redes','escola','Gestão completa da escola: configurações próprias, utilizadores, perfis e dados escolares.',NULL,1,'2026-11-26 14:20:19','2026-11-26 14:20:19'),(5,NULL,'director_escola','Director da Escola','Direcção da Escola','escola','Assegura a implementação dos programas de ensino; zela pela organização, direcção e controlo da escola; dirige o Colectivo de Direcção e o Conselho Pedagógico; representa a escola e estabelece parcerias; garante a gestão racional dos recursos humanos, materiais e financeiros; promove um ambiente democrático, participativo e seguro e a premiação dos melhores alunos e funcionários.',NULL,1,'2026-11-26 14:20:20','2026-11-26 14:20:20'),(6,NULL,'director_adjunto_pedagogico','Director Adjunto Pedagógico','Direcção da Escola','escola','Coadjuva o Director na direcção das actividades pedagógicas: garante a implementação dos currículos, orienta e controla a formação de turmas e os horários, distribui professores e tutores, monitora o processo de ensino-aprendizagem, avalia o desempenho dos professores e promove jornadas pedagógicas e olimpíadas internas.',NULL,1,'2026-11-26 14:20:20','2026-11-26 14:20:20'),(7,NULL,'director_adjunto_pedagogico_1ciclo','Director Adjunto Pedagógico do I Ciclo','Direcção da Escola','escola','Coadjuva o Director na direcção das actividades pedagógicas: garante a implementação dos currículos, orienta e controla a formação de turmas e os horários, distribui professores e tutores, monitora o processo de ensino-aprendizagem, avalia o desempenho dos professores e promove jornadas pedagógicas e olimpíadas internas. Responde pelas classes do I Ciclo.',NULL,1,'2026-11-26 14:20:20','2026-11-26 14:20:20'),(8,NULL,'director_adjunto_pedagogico_2ciclo','Director Adjunto Pedagógico do II Ciclo','Direcção da Escola','escola','Coadjuva o Director na direcção das actividades pedagógicas: garante a implementação dos currículos, orienta e controla a formação de turmas e os horários, distribui professores e tutores, monitora o processo de ensino-aprendizagem, avalia o desempenho dos professores e promove jornadas pedagógicas e olimpíadas internas. Responde pelas classes do II Ciclo.',NULL,1,'2026-11-26 14:20:20','2026-11-26 14:20:20'),(9,NULL,'director_adjunto_internato','Director Adjunto de Internato','Direcção da Escola','escola','Dirige e controla o funcionamento do internato: assegura o cumprimento do horário de actividades e da produção escolar, garante os kits de primeiros socorros e de higiene, controla as entradas e saídas dos alunos, supervisiona diariamente as instalações e planifica e controla as tarefas dos funcionários do internato.','Acede à saúde dos alunos internos para os primeiros socorros; não altera notas nem processos académicos.',1,'2026-11-26 14:20:21','2026-11-26 14:20:21'),(10,NULL,'membro_colectivo_direccao','Membro do Colectivo de Direcção','Direcção da Escola','escola','Órgão que analisa e aprova as matérias da direcção da escola (Director, Directores Adjuntos Pedagógicos, Director Adjunto de Internato e Chefe da Secretaria): promove a melhoria das condições de aprendizagem e de trabalho, aprecia e aprova o plano anual de actividades e o orçamento, propõe a admissão de pessoal e assegura o cumprimento das tarefas de cada órgão.','Atribuído em acumulação com o perfil próprio de cada membro.',1,'2026-11-26 14:20:21','2026-11-26 14:20:21'),(11,NULL,'director_adjunto_administrativo','Director Adjunto Administrativo','Direcção da Escola','escola','Gere os recursos materiais e financeiros: instalações, património, armazém, tesouraria, transporte e refeitório.',NULL,1,'2026-11-26 14:20:21','2026-11-26 14:20:21'),(12,NULL,'director_adjunto','Director Adjunto (cargo adicional de Direcção)','Direcção da Escola','escola','Apoia a direcção nas áreas que lhe forem delegadas, com acesso de consulta às informações académicas e administrativas.',NULL,1,'2026-11-26 14:20:21','2026-11-26 14:20:21'),(13,NULL,'chefe_secretaria','Chefe da Secretaria','Secretaria','escola','Assegura a organização dos processos dos alunos e dos funcionários; gere a conta bancária da escola; prepara e executa o projecto de orçamento; orienta o funcionamento da cantina; zela pela manutenção das instalações; tem à sua guarda o carimbo e o selo da escola; garante a aquisição de materiais para os alunos com Necessidades Educativas Especiais.',NULL,1,'2026-11-26 14:20:21','2026-11-26 14:20:21'),(14,NULL,'funcionario_secretaria','Funcionário da Secretaria','Secretaria','escola','Apoio técnico-administrativo da Secretaria da Escola: organiza e conserva os registos e arquivos, atende a comunidade escolar, recebe e envia a correspondência, regista a assiduidade dos funcionários e zela pela segurança e limpeza das instalações.','A aprovação final de documentos fica reservada ao Chefe da Secretaria ou à Direcção.',1,'2026-11-26 14:20:21','2026-11-26 14:20:21'),(15,NULL,'responsavel_matriculas','Responsável pelas Matrículas e Admissões','Secretaria','escola','Conduz os processos de admissão e de matrícula dos alunos.',NULL,1,'2026-11-26 14:20:21','2026-11-26 14:20:21'),(16,NULL,'responsavel_arquivo','Responsável pelo Arquivo','Secretaria','escola','Organiza o arquivo corrente e histórico e os documentos da escola.',NULL,1,'2026-11-26 14:20:22','2026-11-26 14:20:22'),(17,NULL,'coordenador_pedagogico','Coordenador Pedagógico','Área Pedagógica','escola','Acompanha o trabalho pedagógico das turmas e dos professores, as planificações e as medidas de recuperação.',NULL,1,'2026-11-26 14:20:22','2026-11-26 14:20:22'),(18,NULL,'delegado_disciplina','Delegado de Disciplina','Área Pedagógica','escola','Professor que dirige o Grupo de Disciplina: dirige os professores da disciplina, coordena os planos analíticos e a planificação das aulas, assiste e garante a assistência mútua às aulas, coordena a elaboração e a realização das avaliações e avalia trimestralmente o desempenho dos professores do grupo.',NULL,1,'2026-11-26 14:20:22','2026-11-26 14:20:22'),(19,NULL,'director_classe','Director de Turma','Área Pedagógica','escola','Professor designado pelo Director da Escola, sob proposta do Director Adjunto Pedagógico: transmite e faz aplicar as orientações superiores, estrutura a turma, realiza reuniões de turma semanais, acompanha o comportamento e o desempenho dos alunos, comunica os casos disciplinares, promove actividades co-curriculares e distingue os alunos com aproveitamento exemplar.',NULL,1,'2026-11-26 14:20:22','2026-11-26 14:20:22'),(20,NULL,'professor','Professor','Área Pedagógica','escola','Docente que lecciona uma disciplina por turma: prepara e planifica as aulas, realiza e avalia rigorosamente as actividades lectivas (aulas, tarefas, testes, presenças e notas) e contribui para a formação integral do aluno, com apoio da IA na planificação.','Não lança notas em disciplinas que não lecciona, não vê turmas não atribuídas e não aprova os seus próprios resultados.',1,'2026-11-26 14:20:22','2026-11-26 14:20:22'),(21,NULL,'professor_substituto','Professor Substituto','Área Pedagógica','escola','Lecciona durante o período da substituição, com acesso às aulas e às planificações.','Acesso limitado ao período da substituição.',1,'2026-11-26 14:20:22','2026-11-26 14:20:22'),(22,NULL,'membro_conselho_pedagogico','Membro do Conselho Pedagógico','Área Pedagógica','escola','Órgão de apoio técnico, científico e metodológico da Direcção (Director, Director Adjunto Pedagógico, Delegados de Disciplina, Coordenadores de Classe e Gestor do CAA): organiza os conselhos de avaliação trimestrais, garante e controla a aplicação dos programas de ensino, promove estudos pedagógicos, coordena a produção e o uso de materiais didácticos e garante a formação em exercício dos professores.','Atribuído em acumulação com o perfil próprio de cada membro.',1,'2026-11-26 14:20:22','2026-11-26 14:20:22'),(23,NULL,'membro_grupo_disciplina','Membro do Grupo de Disciplina','Área Pedagógica','escola','Participa no grupo de disciplina e consulta as planificações e os resultados.',NULL,1,'2026-11-26 14:20:22','2026-11-26 14:20:22'),(24,NULL,'coordenador_ciclo','Coordenador de Ciclo','Área Pedagógica','escola','Acompanha as turmas do ciclo: aproveitamento, assiduidade e medidas pedagógicas.',NULL,1,'2026-11-26 14:20:22','2026-11-26 14:20:22'),(25,NULL,'coordenador_classe','Coordenador de Classe','Área Pedagógica','escola','Professor que apoia o Director Adjunto Pedagógico na organização de uma classe: planifica as actividades da classe, coordena os Directores de Turma (com quem reúne mensalmente), assiste às aulas das turmas da classe, toma medidas para elevar a qualidade do ensino e elabora relatórios trimestrais e anuais.',NULL,1,'2026-11-26 14:20:22','2026-11-26 14:20:22'),(26,NULL,'gestor_caa','Gestor do Centro de Apoio à Aprendizagem (CAA)','Área Pedagógica','escola','Gere o espaço de apoio ao Ensino à Distância: realiza encontros de orientação e distribui os módulos, coordena as acções de superação das dificuldades dos alunos, divulga os calendários de estudo e as tutorias, controla a realização das avaliações e entrega os resultados aos alunos.',NULL,1,'2026-11-26 14:20:23','2026-11-26 14:20:23'),(27,NULL,'responsavel_avaliacoes','Responsável pelas Avaliações','Avaliação e Exames','escola','Gere o calendário e o acompanhamento das avaliações e dos exames.',NULL,1,'2026-11-26 14:20:23','2026-11-26 14:20:23'),(28,NULL,'coordenador_exames','Coordenador de Exames','Avaliação e Exames','escola','Organiza os exames: calendário, salas, vigilantes, inscrições e lançamento das notas.',NULL,1,'2026-11-26 14:20:23','2026-11-26 14:20:23'),(29,NULL,'vigilante_exames','Vigilante de Exames','Avaliação e Exames','escola','Vigia os exames que lhe são atribuídos e regista as presenças e as ocorrências.','Não pode alterar notas.',1,'2026-11-26 14:20:23','2026-11-26 14:20:23'),(30,NULL,'validador_resultados','Validador de Resultados','Avaliação e Exames','escola','Verifica, valida e aprova os resultados e as pautas.',NULL,1,'2026-11-26 14:20:23','2026-11-26 14:20:23'),(31,NULL,'aluno','Aluno','Alunos e Representação da Turma','escola','Matriculado na escola: dedica-se ao estudo e acompanha as suas aulas, tarefas, testes, notas, faltas, horário, exames e propinas, com apoio da IA ao estudo; respeita os símbolos nacionais, conserva o mobiliário e as infra-estruturas, mantém boa conduta, usa correctamente o uniforme e apresenta-se pontualmente.','Apenas pode consultar os seus próprios dados.',1,'2026-11-26 14:20:23','2026-11-26 14:20:23'),(32,NULL,'chefe_turma','Chefe de Turma','Alunos e Representação da Turma','escola','Aluno eleito por voto secreto pelos colegas, com mandato de um ano lectivo: representa a turma, transmite o Regulamento Interno e as orientações superiores, leva as preocupações da turma à direcção, coordena actividades nos círculos de interesse e organiza a turma na ocupação dos tempos livres.','Não consulta notas privadas dos colegas, não edita faltas nem altera dados académicos.',1,'2026-11-26 14:20:23','2026-11-26 14:20:23'),(33,NULL,'chefe_grupo','Chefe de Grupo','Alunos e Representação da Turma','escola','Coordena o grupo de trabalho de alunos.',NULL,1,'2026-11-26 14:20:23','2026-11-26 14:20:23'),(34,NULL,'encarregado','Encarregado de Educação','Pais e Encarregados de Educação','escola','Pai, parente ou tutor responsável pela formação sócio-cultural do aluno: acompanha a vida escolar do educando (notas, faltas, tarefas, horário, exames, propinas e comunicações), participa nas reuniões da escola, encoraja a participação do educando, responde pelos seus actos e incentiva o uso da biblioteca escolar.','Apenas pode consultar os educandos sob sua responsabilidade.',1,'2026-11-26 14:20:23','2026-11-26 14:20:23'),(35,NULL,'representante_pais','Representante dos Pais/Encarregados','Pais e Encarregados de Educação','escola','Representa os pais e encarregados nas reuniões e órgãos da escola.','Não consulta notas, faltas ou processos individuais de outros alunos.',1,'2026-11-26 14:20:23','2026-11-26 14:20:23'),(36,NULL,'membro_comissao_pais','Membro da Comissão de Pais','Pais e Encarregados de Educação','escola','Participa na comissão de pais e encarregados.',NULL,1,'2026-11-26 14:20:23','2026-11-26 14:20:23'),(37,NULL,'presidente_conselho_escola','Presidente do Conselho da Escola','Conselho da Escola e Órgãos Consultivos','escola','Preside ao conselho da escola, convoca as reuniões e acompanha os resultados e as contas.',NULL,1,'2026-11-26 14:20:23','2026-11-26 14:20:23'),(38,NULL,'membro_conselho_escola','Membro do Conselho da Escola','Conselho da Escola e Órgãos Consultivos','escola','Participa nas reuniões e decisões do conselho da escola.',NULL,1,'2026-11-26 14:20:23','2026-11-26 14:20:23'),(39,NULL,'membro_assembleia_geral','Membro da Assembleia Geral','Conselho da Escola e Órgãos Consultivos','escola','Participa na assembleia geral da escola.',NULL,1,'2026-11-26 14:20:23','2026-11-26 14:20:23'),(40,NULL,'membro_assembleia_professores','Membro da Assembleia de Professores','Conselho da Escola e Órgãos Consultivos','escola','Participa na assembleia de professores.',NULL,1,'2026-11-26 14:20:23','2026-11-26 14:20:23'),(41,NULL,'bibliotecario','Bibliotecário / Responsável pela Biblioteca','Serviços Escolares','escola','Gere a biblioteca: catálogo, empréstimos, devoluções e reservas.',NULL,1,'2026-11-26 14:20:24','2026-11-26 14:20:24'),(42,NULL,'responsavel_laboratorio','Responsável pelo Laboratório','Serviços Escolares','escola','Gere o laboratório, os equipamentos e os materiais de consumo.',NULL,1,'2026-11-26 14:20:24','2026-11-26 14:20:24'),(43,NULL,'responsavel_patrimonio','Responsável pelo Património','Serviços Escolares','escola','Gere o inventário e o património da escola e o armazém de materiais.',NULL,1,'2026-11-26 14:20:24','2026-11-26 14:20:24'),(44,NULL,'responsavel_cantina','Responsável pela Cantina','Serviços Escolares','escola','Gere o refeitório: ementas, refeições servidas e produtos em armazém.',NULL,1,'2026-11-26 14:20:24','2026-11-26 14:20:24'),(45,NULL,'responsavel_saude','Responsável pela Saúde Escolar','Serviços Escolares','escola','Regista e acompanha as ocorrências de saúde dos alunos (informação confidencial).','As informações de saúde são confidenciais e nunca acessíveis de forma generalizada.',1,'2026-11-26 14:20:24','2026-11-26 14:20:24'),(46,NULL,'responsavel_disciplinar','Responsável Disciplinar','Serviços Escolares','escola','Acompanha o comportamento dos alunos e os processos disciplinares.',NULL,1,'2026-11-26 14:20:24','2026-11-26 14:20:24'),(47,NULL,'tesoureiro','Tesoureiro / Responsável Financeiro','Finanças e Recursos Humanos','escola','Gere as propinas, os pagamentos e os recibos, a caixa e o banco da escola.',NULL,1,'2026-11-26 14:20:24','2026-11-26 14:20:24'),(48,NULL,'contabilista','Contabilista','Finanças e Recursos Humanos','escola','Mantém a contabilidade da escola: plano de contas, lançamentos, balancete e resultados.',NULL,1,'2026-11-26 14:20:24','2026-11-26 14:20:24'),(49,NULL,'tecnico_rh','Técnico de Recursos Humanos','Finanças e Recursos Humanos','escola','Gere os funcionários: contratação, faltas, férias, dispensas, licenças e processamento dos salários.',NULL,1,'2026-11-26 14:20:24','2026-11-26 14:20:24'),(50,NULL,'recepcionista','Recepcionista','Secretaria','escola','Atende o público e os encarregados, regista visitas e correspondência e encaminha os pedidos.','Não altera dados académicos nem processos individuais dos alunos.',1,'2026-11-26 14:20:24','2026-11-26 14:20:24'),(51,NULL,'responsavel_transporte','Gestor de Transportes','Serviços Escolares','escola','Gere as viaturas, as rotas, os motoristas e os alunos inscritos no transporte escolar.',NULL,1,'2026-11-26 14:20:24','2026-11-26 14:20:24'),(52,NULL,'motorista','Motorista','Serviços Escolares','escola','Conduz a viatura da rota atribuída e consulta as rotas e os alunos transportados.',NULL,1,'2026-11-26 14:20:24','2026-11-26 14:20:24'),(53,NULL,'coordenador_actividades','Coordenador de Actividades Extracurriculares','Área Pedagógica','escola','Planeia e acompanha as actividades extracurriculares, os participantes e a galeria de fotografias.',NULL,1,'2026-11-26 14:20:24','2026-11-26 14:20:24'),(54,NULL,'porteiro','Porteiro / Segurança','Serviços Escolares','escola','Controla as entradas e saídas de pessoas na escola e regista os visitantes.',NULL,1,'2026-11-26 14:20:25','2026-11-26 14:20:25'),(55,NULL,'supervisor_rede','Supervisor Pedagógico da Rede','Supervisão da Rede','rede','Acompanha o funcionamento pedagógico das escolas da rede e regista as visitas de supervisão.','Consulta e orienta: não altera dados das escolas.',1,'2026-11-26 14:20:25','2026-11-26 14:20:25');
/*!40000 ALTER TABLE `perfis` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `periodos_calendario`
--

DROP TABLE IF EXISTS `periodos_calendario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `periodos_calendario` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `ano_lectivo_id` bigint unsigned NOT NULL,
  `tipo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `inicio` date NOT NULL,
  `fim` date NOT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `periodos_calendario_escola_id_foreign` (`escola_id`),
  KEY `periodos_calendario_ano_lectivo_id_foreign` (`ano_lectivo_id`),
  CONSTRAINT `periodos_calendario_ano_lectivo_id_foreign` FOREIGN KEY (`ano_lectivo_id`) REFERENCES `anos_lectivos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `periodos_calendario_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `periodos_calendario`
--

LOCK TABLES `periodos_calendario` WRITE;
/*!40000 ALTER TABLE `periodos_calendario` DISABLE KEYS */;
INSERT INTO `periodos_calendario` VALUES (1,1,1,'trimestre','1.º trimestre','2026-02-02','2026-05-08',NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(2,1,1,'interrupcao','Férias do 1.º trimestre','2026-05-11','2026-05-22',NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(3,1,1,'trimestre','2.º trimestre','2026-05-25','2026-08-07',NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(4,1,1,'interrupcao','Férias do 2.º trimestre','2026-08-10','2026-08-21',NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(5,1,1,'trimestre','3.º trimestre','2026-08-24','2026-11-06',NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(6,1,1,'exames','Exames finais','2026-11-09','2026-11-27',NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(7,1,1,'feriado','Dia dos Heróis Moçambicanos','2026-02-03','2026-02-03',NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(8,1,1,'feriado','Dia da Independência','2026-06-25','2026-06-25',NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48');
/*!40000 ALTER TABLE `periodos_calendario` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permissao_user`
--

DROP TABLE IF EXISTS `permissao_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `permissao_user` (
  `user_id` bigint unsigned NOT NULL,
  `permissao_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`user_id`,`permissao_id`),
  KEY `permissao_user_permissao_id_foreign` (`permissao_id`),
  CONSTRAINT `permissao_user_permissao_id_foreign` FOREIGN KEY (`permissao_id`) REFERENCES `permissoes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `permissao_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissao_user`
--

LOCK TABLES `permissao_user` WRITE;
/*!40000 ALTER TABLE `permissao_user` DISABLE KEYS */;
/*!40000 ALTER TABLE `permissao_user` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permissoes`
--

DROP TABLE IF EXISTS `permissoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `permissoes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `chave` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `modulo` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `niveis` json NOT NULL,
  `sistema` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissoes_chave_unique` (`chave`),
  KEY `permissoes_modulo_index` (`modulo`)
) ENGINE=InnoDB AUTO_INCREMENT=134 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissoes`
--

LOCK TABLES `permissoes` WRITE;
/*!40000 ALTER TABLE `permissoes` DISABLE KEYS */;
INSERT INTO `permissoes` VALUES (1,'plataforma.configurar','Gerir configurações globais e parâmetros do sistema',NULL,'plataforma','[\"plataforma\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(2,'plataforma.modulos','Gerir módulos e activar/desactivar funcionalidades',NULL,'plataforma','[\"plataforma\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(3,'plataforma.monitorar','Monitorar utilização, erros e estatísticas globais',NULL,'plataforma','[\"plataforma\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(4,'plataforma.backups','Gerir backups e recuperação',NULL,'plataforma','[\"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(5,'plataforma.integracoes','Gerir integrações e configurações técnicas',NULL,'plataforma','[\"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(6,'plataforma.notificacoes','Gerir configurações de email e notificações',NULL,'plataforma','[\"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(7,'estrutura.ver','Consultar as escolas e redes de escolas',NULL,'estrutura','[\"rede\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(8,'estrutura.gerir','Registar e editar escolas e redes, e os respectivos administradores',NULL,'estrutura','[\"rede\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(9,'estrutura.suspender','Suspender, reactivar e eliminar escolas e redes',NULL,'estrutura','[\"rede\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(10,'utilizadores.ver','Consultar utilizadores',NULL,'acessos','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(11,'utilizadores.gerir','Criar, editar, desactivar e reactivar utilizadores',NULL,'acessos','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(12,'utilizadores.redefinir_senha','Redefinir senhas e forçar a redefinição de credenciais',NULL,'acessos','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(13,'perfis.gerir','Criar tipos de utilizador (perfis) e gerir as permissões autorizadas',NULL,'acessos','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(14,'perfis.atribuir','Atribuir perfis e permissões aos utilizadores',NULL,'acessos','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(15,'perfis.sistema','Editar os tipos de utilizador do sistema e criar perfis globais',NULL,'acessos','[\"plataforma\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(16,'permissoes.gerir','Criar e editar permissões do catálogo',NULL,'acessos','[\"plataforma\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(17,'auditoria.ver','Consultar logs de auditoria',NULL,'acessos','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(18,'sessoes.gerir','Monitorar e bloquear sessões activas',NULL,'acessos','[\"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(19,'identidade.configurar','Personalizar a identidade visual: nome, logótipo, favicon, cores e contactos',NULL,'configuracao','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(20,'escola.configurar','Configurar dados institucionais e parâmetros da escola',NULL,'configuracao','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(21,'anos_lectivos.gerir','Configurar anos e períodos lectivos',NULL,'configuracao','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(22,'disciplinas.gerir','Configurar disciplinas',NULL,'configuracao','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(23,'salas.gerir','Configurar salas',NULL,'configuracao','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(24,'tempos_lectivos.gerir','Configurar os tempos lectivos (horários do sistema)',NULL,'configuracao','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(25,'dados.importar_exportar','Importar e exportar dados',NULL,'configuracao','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(26,'alunos.ver','Consultar alunos e processos individuais',NULL,'secretaria','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(27,'alunos.gerir','Registar novos alunos e editar os seus dados',NULL,'secretaria','[\"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(28,'encarregados.gerir','Registar encarregados e associá-los aos alunos',NULL,'secretaria','[\"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(29,'matriculas.ver','Consultar matrículas',NULL,'secretaria','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(30,'matriculas.gerir','Criar e editar matrículas',NULL,'secretaria','[\"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(31,'matriculas.aprovar','Aprovar matrículas e anulações de matrícula',NULL,'secretaria','[\"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(32,'admissoes.gerir','Gerir candidatos e processos de admissão',NULL,'secretaria','[\"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(33,'transferencias.gerir','Registar e gerir transferências',NULL,'secretaria','[\"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(34,'transferencias.aprovar','Aprovar transferências',NULL,'secretaria','[\"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(35,'documentos.emitir','Preparar e emitir declarações, certificados, guias e comprovativos',NULL,'secretaria','[\"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(36,'documentos.aprovar','Aprovar e autorizar a emissão de documentos',NULL,'secretaria','[\"escola\"]',1,'2026-11-26 14:20:17','2026-11-26 14:20:17'),(37,'arquivo.gerir','Gerir o arquivo corrente e histórico',NULL,'secretaria','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(38,'professores.ver','Consultar professores',NULL,'pessoal','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(39,'professores.gerir','Registar e editar professores',NULL,'pessoal','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(40,'funcionarios.ver','Consultar funcionários',NULL,'pessoal','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(41,'funcionarios.gerir','Gerir funcionários e atribuir tarefas',NULL,'pessoal','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(42,'desempenho.avaliar','Avaliar o desempenho dos professores e funcionários',NULL,'pessoal','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(43,'desempenho.homologar','Homologar as avaliações de desempenho e atribuir prémios',NULL,'pessoal','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(44,'turmas.ver','Consultar ciclos, classes, turmas e disciplinas',NULL,'pedagogico','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(45,'turmas.gerir','Gerir ciclos, classes e turmas',NULL,'pedagogico','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(46,'atribuicoes.gerir','Associar professores às turmas e disciplinas; gerir directores de classe e delegados',NULL,'pedagogico','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(47,'horarios.ver','Consultar horários',NULL,'pedagogico','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(48,'horarios.gerir','Criar e editar horários',NULL,'pedagogico','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(49,'horarios.aprovar','Aprovar horários',NULL,'pedagogico','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(50,'planificacoes.ver','Consultar programas e planificações',NULL,'pedagogico','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(51,'planificacoes.gerir','Gerir planificações e planos de disciplina',NULL,'pedagogico','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(52,'pedagogico.supervisionar','Acompanhar todas as turmas: aulas, lançamentos e avaliações',NULL,'pedagogico','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(53,'pedagogico.orientar','Registar observações, orientações e medidas de recuperação',NULL,'pedagogico','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(54,'aulas.leccionar','Registar aulas, conteúdos, materiais e faltas nas turmas atribuídas',NULL,'avaliacao','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(55,'avaliacoes.criar','Criar avaliações, testes e trabalhos nas turmas atribuídas',NULL,'avaliacao','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(56,'notas.lancar','Registar notas nas disciplinas que lecciona',NULL,'avaliacao','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(57,'pautas.ver','Consultar notas, pautas e resultados',NULL,'avaliacao','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(58,'pautas.validar','Verificar, validar, devolver e bloquear resultados',NULL,'avaliacao','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(59,'pautas.aprovar','Aprovar pautas',NULL,'avaliacao','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(60,'avaliacoes.calendario','Gerir o calendário, períodos e tipos de avaliação',NULL,'avaliacao','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(61,'avaliacoes.monitorar','Monitorar avaliações e pendências de notas',NULL,'avaliacao','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(62,'exames.ver','Consultar exames',NULL,'exames','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(63,'exames.gerir','Gerir calendário, salas e listas de exame',NULL,'exames','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(64,'exames.vigiar','Registar presenças e ocorrências nos exames atribuídos',NULL,'exames','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(65,'faltas.ver','Consultar faltas e assiduidade',NULL,'assiduidade','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(66,'comportamento.registar','Registar observações, comportamento e ocorrências',NULL,'assiduidade','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(67,'disciplina.gerir','Gerir processos disciplinares e medidas educativas',NULL,'assiduidade','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(68,'saude.gerir','Registar e consultar ocorrências de saúde (confidencial)',NULL,'assiduidade','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(69,'estatisticas.ver','Consultar o painel e as estatísticas do seu âmbito',NULL,'relatorios','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(70,'relatorios.pedagogicos','Consultar relatórios pedagógicos e de aproveitamento',NULL,'relatorios','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(71,'relatorios.administrativos','Consultar relatórios administrativos',NULL,'relatorios','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(72,'relatorios.financeiros','Consultar relatórios financeiros',NULL,'relatorios','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(73,'relatorios.exportar','Exportar relatórios e dados autorizados',NULL,'relatorios','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(74,'supervisao.registar','Registar visitas de supervisão, observações e recomendações',NULL,'relatorios','[\"rede\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(75,'comunicados.enviar','Criar avisos e enviar comunicados por email e na plataforma',NULL,'comunicacao','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(76,'comunicacao.sms','Enviar comunicados por SMS',NULL,'comunicacao','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(77,'comunicacao.whatsapp','Enviar comunicados por WhatsApp',NULL,'comunicacao','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(78,'comunicacao.configurar','Configurar os provedores de SMS e WhatsApp',NULL,'comunicacao','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(79,'reunioes.gerir','Convocar reuniões e registar actas',NULL,'comunicacao','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(80,'reunioes.participar','Participar em reuniões, consultar actas e registar propostas',NULL,'comunicacao','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(81,'decisoes.registar','Registar e acompanhar decisões',NULL,'comunicacao','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(82,'planos.aprovar','Aprovar planos escolares e calendários',NULL,'comunicacao','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(83,'instalacoes.gerir','Gerir instalações e a sua conservação',NULL,'administrativo','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(84,'materiais.pedidos','Gerir e aprovar pedidos de materiais',NULL,'administrativo','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(85,'laboratorio.gerir','Gerir o laboratório: equipamentos e utilização',NULL,'administrativo','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(86,'cantina.gerir','Gerir a cantina: produtos e stock',NULL,'administrativo','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(87,'ia.configurar','Configurar o provedor de IA e activar as funcionalidades na escola',NULL,'ia','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(88,'ia.redigir','Usar a IA para redigir comunicados, ofícios, actas e mensagens',NULL,'ia','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(89,'ia.planificar','Usar a IA para planificar aulas',NULL,'ia','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(90,'ia.analisar','Usar a IA para analisar o aproveitamento e consultar alertas de risco',NULL,'ia','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(91,'ia.perguntar','Conversar com o assistente de IA sobre os dados a que tem acesso',NULL,'ia','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(92,'ia.aprender','Acompanhamento da aprendizagem pela IA (aluno e encarregado)',NULL,'ia','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(93,'documentos_partilhados.usar','Consultar, carregar e partilhar documentos',NULL,'documentos_partilhados','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(94,'documentos_partilhados.gerir','Gerir todos os documentos partilhados da escola',NULL,'documentos_partilhados','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(95,'financas.ver','Consultar propinas, pagamentos, despesas e orçamento',NULL,'financas','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(96,'financas.gerir','Gerir rubricas e emitir cobranças (propinas, taxas)',NULL,'financas','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(97,'financas.receber','Registar pagamentos e emitir recibos',NULL,'financas','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(98,'financas.configurar','Configurar os pagamentos electrónicos (M-Pesa, e-Mola) e os lembretes de dívida',NULL,'financas','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(99,'contabilidade.ver','Consultar o plano de contas, lançamentos, balancete e resultados',NULL,'contabilidade','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(100,'contabilidade.gerir','Gerir o plano de contas e registar lançamentos',NULL,'contabilidade','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(101,'rh.recrutamento','Gerir vagas, candidaturas e contratações',NULL,'rh','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(102,'rh.assiduidade','Registar faltas e aprovar férias, dispensas e licenças dos funcionários',NULL,'rh','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(103,'rh.salarios','Processar salários e emitir recibos de vencimento',NULL,'rh','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(104,'rh.pedidos','Pedir férias e dispensas e consultar os próprios recibos',NULL,'rh','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(105,'inventario.gerir','Gerir bens, património e inventário',NULL,'inventario','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(106,'biblioteca.gerir','Gerir a biblioteca: livros, empréstimos e reservas',NULL,'biblioteca','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(107,'biblioteca.consultar','Consultar o catálogo, reservar livros e ver os próprios empréstimos',NULL,'biblioteca','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(108,'correspondencia.gerir','Registar a entrada e a saída de correspondência e expediente',NULL,'entradas_saidas','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(109,'correspondencia.despachar','Despachar e encaminhar a correspondência recebida',NULL,'entradas_saidas','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(110,'portaria.gerir','Registar entradas e saídas de pessoas na portaria',NULL,'entradas_saidas','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(111,'stock.gerir','Registar entradas e saídas de materiais do armazém',NULL,'entradas_saidas','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(112,'tesouraria.gerir','Registar entradas e saídas de dinheiro (caixa e banco)',NULL,'entradas_saidas','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(113,'agenda.ver','Consultar a agenda escolar (eventos, reuniões, actividades)',NULL,'agenda','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(114,'agenda.gerir','Gerir eventos, reuniões e actas da agenda escolar',NULL,'agenda','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(115,'calendario.ver','Consultar o calendário escolar (trimestres, interrupções, feriados, épocas de exames)',NULL,'agenda','[\"rede\", \"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(116,'calendario.gerir','Definir o calendário escolar do ano lectivo',NULL,'agenda','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(117,'transporte.ver','Consultar viaturas, rotas e alunos transportados',NULL,'transporte','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(118,'transporte.gerir','Gerir viaturas, rotas, motoristas e inscrições no transporte',NULL,'transporte','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(119,'galeria.ver','Ver os álbuns de fotografias publicados',NULL,'galeria','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(120,'galeria.gerir','Criar álbuns, carregar e publicar fotografias',NULL,'galeria','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(121,'tarefas_internas.usar','Consultar e actualizar as tarefas atribuídas a si',NULL,'tarefas_internas','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(122,'tarefas_internas.gerir','Atribuir tarefas à equipa e acompanhar todas as tarefas',NULL,'tarefas_internas','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(123,'actividades.ver','Consultar as actividades escolares',NULL,'actividades','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(124,'actividades.gerir','Planear e gerir actividades escolares, participantes e relatórios',NULL,'actividades','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(125,'refeitorio.ver','Consultar a ementa do refeitório',NULL,'refeitorio','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(126,'refeitorio.gerir','Gerir a ementa e registar as refeições servidas',NULL,'refeitorio','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(127,'internato.gerir','Dirigir o internato: alunos internos, horário de actividades, entradas e saídas e tarefas dos funcionários do internato',NULL,'internato','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(128,'caa.gerir','Gerir o Centro de Apoio à Aprendizagem: módulos, tutorias, calendários de estudo e avaliações do ensino à distância',NULL,'caa','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(129,'portal.aluno','Consultar os próprios dados escolares (notas, faltas, horário, tarefas)',NULL,'portal','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(130,'portal.encarregado','Consultar os dados dos educandos sob sua responsabilidade',NULL,'portal','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(131,'tarefas.submeter','Submeter trabalhos',NULL,'portal','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(132,'documentos.solicitar','Solicitar documentos e enviar pedidos à secretaria',NULL,'portal','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18'),(133,'turma.representar','Representar a turma ou o grupo e registar questões colectivas',NULL,'portal','[\"escola\"]',1,'2026-11-26 14:20:18','2026-11-26 14:20:18');
/*!40000 ALTER TABLE `permissoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `personal_access_tokens`
--

DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenable_id` bigint unsigned NOT NULL,
  `name` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` text COLLATE utf8mb4_unicode_ci,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `personal_access_tokens`
--

LOCK TABLES `personal_access_tokens` WRITE;
/*!40000 ALTER TABLE `personal_access_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `personal_access_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pre_inscricoes`
--

DROP TABLE IF EXISTS `pre_inscricoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pre_inscricoes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `numero` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `codigo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `data_nascimento` date NOT NULL,
  `sexo` varchar(1) COLLATE utf8mb4_unicode_ci NOT NULL,
  `bi` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `naturalidade` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `morada` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `classe` tinyint unsigned NOT NULL,
  `turno` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `escola_anterior` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `encarregado_nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `encarregado_contacto` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `encarregado_email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'submetida',
  `notas_internas` text COLLATE utf8mb4_unicode_ci,
  `aluno_id` bigint unsigned DEFAULT NULL,
  `decidido_por` bigint unsigned DEFAULT NULL,
  `decidido_em` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pre_inscricoes_escola_id_numero_unique` (`escola_id`,`numero`),
  UNIQUE KEY `pre_inscricoes_codigo_unique` (`codigo`),
  KEY `pre_inscricoes_aluno_id_foreign` (`aluno_id`),
  KEY `pre_inscricoes_decidido_por_foreign` (`decidido_por`),
  CONSTRAINT `pre_inscricoes_aluno_id_foreign` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pre_inscricoes_decidido_por_foreign` FOREIGN KEY (`decidido_por`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pre_inscricoes_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pre_inscricoes`
--

LOCK TABLES `pre_inscricoes` WRITE;
/*!40000 ALTER TABLE `pre_inscricoes` DISABLE KEYS */;
INSERT INTO `pre_inscricoes` VALUES (1,1,'C2026/8426','URYU2345YRCI','Joana Mucavele','2012-05-10','F',NULL,NULL,NULL,8,NULL,NULL,'Luísa Mucavele','+258844046638',NULL,NULL,'submetida',NULL,NULL,NULL,NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48');
/*!40000 ALTER TABLE `pre_inscricoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `presencas`
--

DROP TABLE IF EXISTS `presencas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `presencas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `aluno_id` bigint unsigned NOT NULL,
  `aula_id` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `observacao` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `presencas_aluno_id_aula_id_unique` (`aluno_id`,`aula_id`),
  KEY `presencas_aula_id_foreign` (`aula_id`),
  CONSTRAINT `presencas_aluno_id_foreign` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `presencas_aula_id_foreign` FOREIGN KEY (`aula_id`) REFERENCES `aulas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=721 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `presencas`
--

LOCK TABLES `presencas` WRITE;
/*!40000 ALTER TABLE `presencas` DISABLE KEYS */;
INSERT INTO `presencas` VALUES (1,1,1,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(2,2,1,'atraso',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(3,3,1,'falta',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(4,4,1,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(5,5,1,'falta',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(6,6,1,'atraso',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(7,7,1,'falta',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(8,8,1,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(9,9,1,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(10,10,1,'falta',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(11,11,1,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(12,12,1,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(13,13,1,'falta',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(14,14,1,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(15,15,1,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(16,16,1,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(17,17,1,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(18,18,1,'atraso',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(19,19,1,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(20,20,1,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(21,1,2,'falta',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(22,2,2,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(23,3,2,'atraso',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(24,4,2,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(25,5,2,'atraso',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(26,6,2,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(27,7,2,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(28,8,2,'falta',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(29,9,2,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(30,10,2,'falta',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(31,11,2,'falta',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(32,12,2,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(33,13,2,'falta',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(34,14,2,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(35,15,2,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(36,16,2,'atraso',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(37,17,2,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(38,18,2,'atraso',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(39,19,2,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(40,20,2,'falta',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(41,1,3,'falta',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(42,2,3,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(43,3,3,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(44,4,3,'falta',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(45,5,3,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(46,6,3,'atraso',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(47,7,3,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(48,8,3,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(49,9,3,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(50,10,3,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(51,11,3,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(52,12,3,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(53,13,3,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(54,14,3,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(55,15,3,'falta',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(56,16,3,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(57,17,3,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(58,18,3,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(59,19,3,'presente',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(60,20,3,'atraso',NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(61,1,5,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(62,2,5,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(63,3,5,'falta',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(64,4,5,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(65,5,5,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(66,6,5,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(67,7,5,'falta',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(68,8,5,'atraso',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(69,9,5,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(70,10,5,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(71,11,5,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(72,12,5,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(73,13,5,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(74,14,5,'atraso',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(75,15,5,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(76,16,5,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(77,17,5,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(78,18,5,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(79,19,5,'falta',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(80,20,5,'atraso',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(81,1,6,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(82,2,6,'atraso',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(83,3,6,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(84,4,6,'atraso',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(85,5,6,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(86,6,6,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(87,7,6,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(88,8,6,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(89,9,6,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(90,10,6,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(91,11,6,'falta',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(92,12,6,'falta',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(93,13,6,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(94,14,6,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(95,15,6,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(96,16,6,'falta',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(97,17,6,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(98,18,6,'atraso',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(99,19,6,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(100,20,6,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(101,1,7,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(102,2,7,'falta',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(103,3,7,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(104,4,7,'falta',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(105,5,7,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(106,6,7,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(107,7,7,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(108,8,7,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(109,9,7,'atraso',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(110,10,7,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(111,11,7,'atraso',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(112,12,7,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(113,13,7,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(114,14,7,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(115,15,7,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(116,16,7,'atraso',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(117,17,7,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(118,18,7,'falta',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(119,19,7,'falta',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(120,20,7,'atraso',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(121,1,9,'falta',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(122,2,9,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(123,3,9,'falta',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(124,4,9,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(125,5,9,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(126,6,9,'atraso',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(127,7,9,'falta',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(128,8,9,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(129,9,9,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(130,10,9,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(131,11,9,'atraso',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(132,12,9,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(133,13,9,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(134,14,9,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(135,15,9,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(136,16,9,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(137,17,9,'presente',NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(138,18,9,'atraso',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(139,19,9,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(140,20,9,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(141,1,10,'falta',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(142,2,10,'falta',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(143,3,10,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(144,4,10,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(145,5,10,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(146,6,10,'atraso',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(147,7,10,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(148,8,10,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(149,9,10,'falta',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(150,10,10,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(151,11,10,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(152,12,10,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(153,13,10,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(154,14,10,'atraso',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(155,15,10,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(156,16,10,'falta',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(157,17,10,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(158,18,10,'atraso',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(159,19,10,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(160,20,10,'falta',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(161,1,11,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(162,2,11,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(163,3,11,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(164,4,11,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(165,5,11,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(166,6,11,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(167,7,11,'falta',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(168,8,11,'falta',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(169,9,11,'falta',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(170,10,11,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(171,11,11,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(172,12,11,'atraso',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(173,13,11,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(174,14,11,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(175,15,11,'falta',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(176,16,11,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(177,17,11,'presente',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(178,18,11,'atraso',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(179,19,11,'atraso',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(180,20,11,'atraso',NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(181,21,13,'atraso',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(182,22,13,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(183,23,13,'atraso',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(184,24,13,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(185,25,13,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(186,26,13,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(187,27,13,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(188,28,13,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(189,29,13,'atraso',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(190,30,13,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(191,31,13,'atraso',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(192,32,13,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(193,33,13,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(194,34,13,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(195,35,13,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(196,36,13,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(197,37,13,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(198,38,13,'atraso',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(199,39,13,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(200,40,13,'atraso',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(201,21,14,'atraso',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(202,22,14,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(203,23,14,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(204,24,14,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(205,25,14,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(206,26,14,'falta',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(207,27,14,'atraso',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(208,28,14,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(209,29,14,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(210,30,14,'atraso',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(211,31,14,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(212,32,14,'falta',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(213,33,14,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(214,34,14,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(215,35,14,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(216,36,14,'atraso',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(217,37,14,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(218,38,14,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(219,39,14,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(220,40,14,'atraso',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(221,21,15,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(222,22,15,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(223,23,15,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(224,24,15,'falta',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(225,25,15,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(226,26,15,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(227,27,15,'atraso',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(228,28,15,'falta',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(229,29,15,'falta',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(230,30,15,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(231,31,15,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(232,32,15,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(233,33,15,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(234,34,15,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(235,35,15,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(236,36,15,'atraso',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(237,37,15,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(238,38,15,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(239,39,15,'presente',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(240,40,15,'atraso',NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(241,21,17,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(242,22,17,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(243,23,17,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(244,24,17,'atraso',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(245,25,17,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(246,26,17,'atraso',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(247,27,17,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(248,28,17,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(249,29,17,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(250,30,17,'atraso',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(251,31,17,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(252,32,17,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(253,33,17,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(254,34,17,'falta',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(255,35,17,'atraso',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(256,36,17,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(257,37,17,'falta',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(258,38,17,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(259,39,17,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(260,40,17,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(261,21,18,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(262,22,18,'falta',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(263,23,18,'atraso',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(264,24,18,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(265,25,18,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(266,26,18,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(267,27,18,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(268,28,18,'atraso',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(269,29,18,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(270,30,18,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(271,31,18,'falta',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(272,32,18,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(273,33,18,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(274,34,18,'atraso',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(275,35,18,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(276,36,18,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(277,37,18,'falta',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(278,38,18,'atraso',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(279,39,18,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(280,40,18,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(281,21,19,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(282,22,19,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(283,23,19,'atraso',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(284,24,19,'atraso',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(285,25,19,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(286,26,19,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(287,27,19,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(288,28,19,'atraso',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(289,29,19,'atraso',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(290,30,19,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(291,31,19,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(292,32,19,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(293,33,19,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(294,34,19,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(295,35,19,'falta',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(296,36,19,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(297,37,19,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(298,38,19,'falta',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(299,39,19,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(300,40,19,'presente',NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(301,21,21,'atraso',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(302,22,21,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(303,23,21,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(304,24,21,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(305,25,21,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(306,26,21,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(307,27,21,'falta',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(308,28,21,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(309,29,21,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(310,30,21,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(311,31,21,'falta',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(312,32,21,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(313,33,21,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(314,34,21,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(315,35,21,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(316,36,21,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(317,37,21,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(318,38,21,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(319,39,21,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(320,40,21,'atraso',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(321,21,22,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(322,22,22,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(323,23,22,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(324,24,22,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(325,25,22,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(326,26,22,'atraso',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(327,27,22,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(328,28,22,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(329,29,22,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(330,30,22,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(331,31,22,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(332,32,22,'falta',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(333,33,22,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(334,34,22,'falta',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(335,35,22,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(336,36,22,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(337,37,22,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(338,38,22,'falta',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(339,39,22,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(340,40,22,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(341,21,23,'atraso',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(342,22,23,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(343,23,23,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(344,24,23,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(345,25,23,'atraso',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(346,26,23,'atraso',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(347,27,23,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(348,28,23,'falta',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(349,29,23,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(350,30,23,'falta',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(351,31,23,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(352,32,23,'atraso',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(353,33,23,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(354,34,23,'atraso',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(355,35,23,'falta',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(356,36,23,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(357,37,23,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(358,38,23,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(359,39,23,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(360,40,23,'presente',NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(361,41,25,'falta',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(362,42,25,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(363,43,25,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(364,44,25,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(365,45,25,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(366,46,25,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(367,47,25,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(368,48,25,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(369,49,25,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(370,50,25,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(371,51,25,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(372,52,25,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(373,53,25,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(374,54,25,'atraso',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(375,55,25,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(376,56,25,'atraso',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(377,57,25,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(378,58,25,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(379,59,25,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(380,60,25,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(381,41,26,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(382,42,26,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(383,43,26,'atraso',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(384,44,26,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(385,45,26,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(386,46,26,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(387,47,26,'falta',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(388,48,26,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(389,49,26,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(390,50,26,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(391,51,26,'atraso',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(392,52,26,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(393,53,26,'falta',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(394,54,26,'falta',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(395,55,26,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(396,56,26,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(397,57,26,'falta',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(398,58,26,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(399,59,26,'falta',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(400,60,26,'atraso',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(401,41,27,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(402,42,27,'falta',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(403,43,27,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(404,44,27,'atraso',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(405,45,27,'atraso',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(406,46,27,'atraso',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(407,47,27,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(408,48,27,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(409,49,27,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(410,50,27,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(411,51,27,'atraso',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(412,52,27,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(413,53,27,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(414,54,27,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(415,55,27,'presente',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(416,56,27,'atraso',NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(417,57,27,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(418,58,27,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(419,59,27,'falta',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(420,60,27,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(421,41,29,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(422,42,29,'falta',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(423,43,29,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(424,44,29,'falta',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(425,45,29,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(426,46,29,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(427,47,29,'falta',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(428,48,29,'falta',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(429,49,29,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(430,50,29,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(431,51,29,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(432,52,29,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(433,53,29,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(434,54,29,'falta',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(435,55,29,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(436,56,29,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(437,57,29,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(438,58,29,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(439,59,29,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(440,60,29,'falta',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(441,41,30,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(442,42,30,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(443,43,30,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(444,44,30,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(445,45,30,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(446,46,30,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(447,47,30,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(448,48,30,'atraso',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(449,49,30,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(450,50,30,'atraso',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(451,51,30,'falta',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(452,52,30,'atraso',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(453,53,30,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(454,54,30,'falta',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(455,55,30,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(456,56,30,'falta',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(457,57,30,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(458,58,30,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(459,59,30,'falta',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(460,60,30,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(461,41,31,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(462,42,31,'atraso',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(463,43,31,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(464,44,31,'falta',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(465,45,31,'atraso',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(466,46,31,'falta',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(467,47,31,'atraso',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(468,48,31,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(469,49,31,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(470,50,31,'falta',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(471,51,31,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(472,52,31,'falta',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(473,53,31,'falta',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(474,54,31,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(475,55,31,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(476,56,31,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(477,57,31,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(478,58,31,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(479,59,31,'atraso',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(480,60,31,'presente',NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(481,41,33,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(482,42,33,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(483,43,33,'atraso',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(484,44,33,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(485,45,33,'atraso',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(486,46,33,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(487,47,33,'atraso',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(488,48,33,'atraso',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(489,49,33,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(490,50,33,'falta',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(491,51,33,'falta',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(492,52,33,'atraso',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(493,53,33,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(494,54,33,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(495,55,33,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(496,56,33,'atraso',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(497,57,33,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(498,58,33,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(499,59,33,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(500,60,33,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(501,41,34,'atraso',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(502,42,34,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(503,43,34,'falta',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(504,44,34,'atraso',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(505,45,34,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(506,46,34,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(507,47,34,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(508,48,34,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(509,49,34,'falta',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(510,50,34,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(511,51,34,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(512,52,34,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(513,53,34,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(514,54,34,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(515,55,34,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(516,56,34,'atraso',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(517,57,34,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(518,58,34,'atraso',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(519,59,34,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(520,60,34,'falta',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(521,41,35,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(522,42,35,'atraso',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(523,43,35,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(524,44,35,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(525,45,35,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(526,46,35,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(527,47,35,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(528,48,35,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(529,49,35,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(530,50,35,'atraso',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(531,51,35,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(532,52,35,'atraso',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(533,53,35,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(534,54,35,'falta',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(535,55,35,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(536,56,35,'falta',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(537,57,35,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(538,58,35,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(539,59,35,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(540,60,35,'presente',NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(541,61,37,'atraso',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(542,62,37,'falta',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(543,63,37,'atraso',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(544,64,37,'atraso',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(545,65,37,'presente',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(546,66,37,'presente',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(547,67,37,'presente',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(548,68,37,'falta',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(549,69,37,'atraso',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(550,70,37,'falta',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(551,71,37,'atraso',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(552,72,37,'presente',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(553,73,37,'atraso',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(554,74,37,'presente',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(555,75,37,'atraso',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(556,76,37,'presente',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(557,77,37,'presente',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(558,78,37,'presente',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(559,79,37,'atraso',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(560,80,37,'falta',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(561,61,38,'presente',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(562,62,38,'presente',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(563,63,38,'presente',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(564,64,38,'falta',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(565,65,38,'presente',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(566,66,38,'presente',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(567,67,38,'presente',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(568,68,38,'falta',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(569,69,38,'presente',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(570,70,38,'presente',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(571,71,38,'presente',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(572,72,38,'presente',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(573,73,38,'atraso',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(574,74,38,'presente',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(575,75,38,'presente',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(576,76,38,'falta',NULL,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(577,77,38,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(578,78,38,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(579,79,38,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(580,80,38,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(581,61,39,'atraso',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(582,62,39,'falta',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(583,63,39,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(584,64,39,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(585,65,39,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(586,66,39,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(587,67,39,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(588,68,39,'falta',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(589,69,39,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(590,70,39,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(591,71,39,'falta',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(592,72,39,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(593,73,39,'atraso',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(594,74,39,'atraso',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(595,75,39,'atraso',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(596,76,39,'atraso',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(597,77,39,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(598,78,39,'atraso',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(599,79,39,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(600,80,39,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(601,61,41,'atraso',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(602,62,41,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(603,63,41,'falta',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(604,64,41,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(605,65,41,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(606,66,41,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(607,67,41,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(608,68,41,'atraso',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(609,69,41,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(610,70,41,'atraso',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(611,71,41,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(612,72,41,'atraso',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(613,73,41,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(614,74,41,'falta',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(615,75,41,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(616,76,41,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(617,77,41,'falta',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(618,78,41,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(619,79,41,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(620,80,41,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(621,61,42,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(622,62,42,'atraso',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(623,63,42,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(624,64,42,'falta',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(625,65,42,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(626,66,42,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(627,67,42,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(628,68,42,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(629,69,42,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(630,70,42,'atraso',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(631,71,42,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(632,72,42,'atraso',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(633,73,42,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(634,74,42,'atraso',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(635,75,42,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(636,76,42,'atraso',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(637,77,42,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(638,78,42,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(639,79,42,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(640,80,42,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(641,61,43,'atraso',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(642,62,43,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(643,63,43,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(644,64,43,'falta',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(645,65,43,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(646,66,43,'falta',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(647,67,43,'presente',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(648,68,43,'atraso',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(649,69,43,'falta',NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(650,70,43,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(651,71,43,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(652,72,43,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(653,73,43,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(654,74,43,'atraso',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(655,75,43,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(656,76,43,'falta',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(657,77,43,'falta',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(658,78,43,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(659,79,43,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(660,80,43,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(661,61,45,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(662,62,45,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(663,63,45,'falta',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(664,64,45,'falta',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(665,65,45,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(666,66,45,'atraso',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(667,67,45,'falta',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(668,68,45,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(669,69,45,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(670,70,45,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(671,71,45,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(672,72,45,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(673,73,45,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(674,74,45,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(675,75,45,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(676,76,45,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(677,77,45,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(678,78,45,'falta',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(679,79,45,'atraso',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(680,80,45,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(681,61,46,'atraso',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(682,62,46,'falta',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(683,63,46,'falta',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(684,64,46,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(685,65,46,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(686,66,46,'falta',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(687,67,46,'atraso',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(688,68,46,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(689,69,46,'atraso',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(690,70,46,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(691,71,46,'falta',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(692,72,46,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(693,73,46,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(694,74,46,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(695,75,46,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(696,76,46,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(697,77,46,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(698,78,46,'atraso',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(699,79,46,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(700,80,46,'atraso',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(701,61,47,'falta',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(702,62,47,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(703,63,47,'atraso',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(704,64,47,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(705,65,47,'falta',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(706,66,47,'falta',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(707,67,47,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(708,68,47,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(709,69,47,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(710,70,47,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(711,71,47,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(712,72,47,'atraso',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(713,73,47,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(714,74,47,'atraso',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(715,75,47,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(716,76,47,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(717,77,47,'falta',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(718,78,47,'atraso',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(719,79,47,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(720,80,47,'presente',NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39');
/*!40000 ALTER TABLE `presencas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `processamentos_salariais`
--

DROP TABLE IF EXISTS `processamentos_salariais`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `processamentos_salariais` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `referencia` varchar(7) COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'rascunho',
  `total_bruto` decimal(14,2) NOT NULL DEFAULT '0.00',
  `total_descontos` decimal(14,2) NOT NULL DEFAULT '0.00',
  `total_liquido` decimal(14,2) NOT NULL DEFAULT '0.00',
  `fechado_em` datetime DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `processamentos_salariais_escola_id_referencia_unique` (`escola_id`,`referencia`),
  KEY `processamentos_salariais_user_id_foreign` (`user_id`),
  CONSTRAINT `processamentos_salariais_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `processamentos_salariais_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `processamentos_salariais`
--

LOCK TABLES `processamentos_salariais` WRITE;
/*!40000 ALTER TABLE `processamentos_salariais` DISABLE KEYS */;
/*!40000 ALTER TABLE `processamentos_salariais` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `professores`
--

DROP TABLE IF EXISTS `professores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `professores` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `especialidade` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contacto` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `professores_user_id_unique` (`user_id`),
  KEY `professores_escola_id_foreign` (`escola_id`),
  CONSTRAINT `professores_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `professores_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `professores`
--

LOCK TABLES `professores` WRITE;
/*!40000 ALTER TABLE `professores` DISABLE KEYS */;
INSERT INTO `professores` VALUES (1,1,8,'Português','845835727','2026-11-26 14:20:27','2026-11-26 14:20:27'),(2,1,9,'Inglês','842656847','2026-11-26 14:20:27','2026-11-26 14:20:27'),(3,1,10,'Matemática','843120671','2026-11-26 14:20:27','2026-11-26 14:20:27'),(4,1,11,'Física','845143371','2026-11-26 14:20:27','2026-11-26 14:20:27'),(5,1,12,'Química','849858468','2026-11-26 14:20:27','2026-11-26 14:20:27'),(6,1,13,'Biologia','842275294','2026-11-26 14:20:27','2026-11-26 14:20:27'),(7,1,14,'Geografia','840300997','2026-11-26 14:20:27','2026-11-26 14:20:27'),(8,1,15,'História','846548475','2026-11-26 14:20:27','2026-11-26 14:20:27'),(9,1,16,'Filosofia','842788321','2026-11-26 14:20:27','2026-11-26 14:20:27'),(10,1,17,'Educação Física','840787452','2026-11-26 14:20:27','2026-11-26 14:20:27'),(11,1,18,'Desenho e Geometria Descritiva','849337681','2026-11-26 14:20:27','2026-11-26 14:20:27'),(12,1,19,'Tecnologias de Informação e Comunicação','848362505','2026-11-26 14:20:27','2026-11-26 14:20:27');
/*!40000 ALTER TABLE `professores` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quartos_internato`
--

DROP TABLE IF EXISTS `quartos_internato`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quartos_internato` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `nome` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `bloco` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `capacidade` smallint unsigned NOT NULL,
  `sexo` varchar(1) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `observacoes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `quartos_internato_escola_id_nome_unique` (`escola_id`,`nome`),
  CONSTRAINT `quartos_internato_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quartos_internato`
--

LOCK TABLES `quartos_internato` WRITE;
/*!40000 ALTER TABLE `quartos_internato` DISABLE KEYS */;
/*!40000 ALTER TABLE `quartos_internato` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `questionario_questao`
--

DROP TABLE IF EXISTS `questionario_questao`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `questionario_questao` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `questionario_id` bigint unsigned NOT NULL,
  `questao_id` bigint unsigned NOT NULL,
  `ordem` smallint unsigned NOT NULL DEFAULT '0',
  `cotacao` decimal(5,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `questionario_questao_questionario_id_questao_id_unique` (`questionario_id`,`questao_id`),
  KEY `questionario_questao_questao_id_foreign` (`questao_id`),
  CONSTRAINT `questionario_questao_questao_id_foreign` FOREIGN KEY (`questao_id`) REFERENCES `questoes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `questionario_questao_questionario_id_foreign` FOREIGN KEY (`questionario_id`) REFERENCES `questionarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `questionario_questao`
--

LOCK TABLES `questionario_questao` WRITE;
/*!40000 ALTER TABLE `questionario_questao` DISABLE KEYS */;
INSERT INTO `questionario_questao` VALUES (1,1,1,1,NULL),(2,1,2,2,NULL),(3,1,3,3,NULL),(4,1,4,4,NULL);
/*!40000 ALTER TABLE `questionario_questao` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `questionarios`
--

DROP TABLE IF EXISTS `questionarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `questionarios` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `turma_disciplina_id` bigint unsigned NOT NULL,
  `titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `instrucoes` text COLLATE utf8mb4_unicode_ci,
  `inicio` datetime NOT NULL,
  `fim` datetime NOT NULL,
  `duracao_minutos` smallint unsigned DEFAULT NULL,
  `baralhar` tinyint(1) NOT NULL DEFAULT '0',
  `mostrar_resultado` tinyint(1) NOT NULL DEFAULT '1',
  `publicado` tinyint(1) NOT NULL DEFAULT '0',
  `lancamento_pauta` json DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `questionarios_escola_id_foreign` (`escola_id`),
  KEY `questionarios_turma_disciplina_id_foreign` (`turma_disciplina_id`),
  KEY `questionarios_user_id_foreign` (`user_id`),
  CONSTRAINT `questionarios_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `questionarios_turma_disciplina_id_foreign` FOREIGN KEY (`turma_disciplina_id`) REFERENCES `turma_disciplinas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `questionarios_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `questionarios`
--

LOCK TABLES `questionarios` WRITE;
/*!40000 ALTER TABLE `questionarios` DISABLE KEYS */;
INSERT INTO `questionarios` VALUES (1,1,1,'Teste de diagnóstico',NULL,'2026-11-25 16:20:49','2026-12-10 16:20:49',30,1,1,1,NULL,8,'2026-11-26 14:20:49','2026-11-26 14:20:49');
/*!40000 ALTER TABLE `questionarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `questoes`
--

DROP TABLE IF EXISTS `questoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `questoes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `disciplina_id` bigint unsigned NOT NULL,
  `classe` tinyint unsigned DEFAULT NULL,
  `tipo` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `enunciado` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `opcoes` json DEFAULT NULL,
  `resposta` text COLLATE utf8mb4_unicode_ci,
  `cotacao` decimal(5,2) NOT NULL DEFAULT '1.00',
  `tema` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dificuldade` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `partilhada` tinyint(1) NOT NULL DEFAULT '0',
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `questoes_escola_id_foreign` (`escola_id`),
  KEY `questoes_disciplina_id_foreign` (`disciplina_id`),
  KEY `questoes_user_id_foreign` (`user_id`),
  CONSTRAINT `questoes_disciplina_id_foreign` FOREIGN KEY (`disciplina_id`) REFERENCES `disciplinas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `questoes_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `questoes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `questoes`
--

LOCK TABLES `questoes` WRITE;
/*!40000 ALTER TABLE `questoes` DISABLE KEYS */;
INSERT INTO `questoes` VALUES (1,1,1,NULL,'escolha_unica','Qual é a capital de Moçambique?','[{\"texto\": \"Beira\", \"correcta\": false}, {\"texto\": \"Maputo\", \"correcta\": true}, {\"texto\": \"Nampula\", \"correcta\": false}]',NULL,2.00,NULL,NULL,1,8,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(2,1,1,NULL,'verdadeiro_falso','O rio Zambeze atravessa Moçambique.',NULL,'true',2.00,NULL,NULL,1,8,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(3,1,1,NULL,'resposta_curta','Quanto é 7 × 8?',NULL,'56|cinquenta e seis',2.00,NULL,NULL,1,8,'2026-11-26 14:20:48','2026-11-26 14:20:48'),(4,1,1,NULL,'resposta_aberta','Explique por palavras suas o ciclo da água.',NULL,NULL,4.00,NULL,NULL,1,8,'2026-11-26 14:20:48','2026-11-26 14:20:48');
/*!40000 ALTER TABLE `questoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `recibos_salario`
--

DROP TABLE IF EXISTS `recibos_salario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `recibos_salario` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `processamento_salarial_id` bigint unsigned NOT NULL,
  `funcionario_id` bigint unsigned NOT NULL,
  `salario_base` decimal(14,2) NOT NULL,
  `subsidios` decimal(14,2) NOT NULL DEFAULT '0.00',
  `dias_falta` decimal(4,1) NOT NULL DEFAULT '0.0',
  `desconto_faltas` decimal(14,2) NOT NULL DEFAULT '0.00',
  `inss` decimal(14,2) NOT NULL DEFAULT '0.00',
  `irps` decimal(14,2) NOT NULL DEFAULT '0.00',
  `outros_descontos` decimal(14,2) NOT NULL DEFAULT '0.00',
  `liquido` decimal(14,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `recibos_salario_processamento_salarial_id_funcionario_id_unique` (`processamento_salarial_id`,`funcionario_id`),
  KEY `recibos_salario_funcionario_id_foreign` (`funcionario_id`),
  CONSTRAINT `recibos_salario_funcionario_id_foreign` FOREIGN KEY (`funcionario_id`) REFERENCES `funcionarios` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `recibos_salario_processamento_salarial_id_foreign` FOREIGN KEY (`processamento_salarial_id`) REFERENCES `processamentos_salariais` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `recibos_salario`
--

LOCK TABLES `recibos_salario` WRITE;
/*!40000 ALTER TABLE `recibos_salario` DISABLE KEYS */;
/*!40000 ALTER TABLE `recibos_salario` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `refeicoes_servidas`
--

DROP TABLE IF EXISTS `refeicoes_servidas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `refeicoes_servidas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ementa_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `pago` tinyint(1) NOT NULL DEFAULT '0',
  `registado_por` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `refeicoes_servidas_ementa_id_user_id_unique` (`ementa_id`,`user_id`),
  KEY `refeicoes_servidas_user_id_foreign` (`user_id`),
  KEY `refeicoes_servidas_registado_por_foreign` (`registado_por`),
  CONSTRAINT `refeicoes_servidas_ementa_id_foreign` FOREIGN KEY (`ementa_id`) REFERENCES `ementas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `refeicoes_servidas_registado_por_foreign` FOREIGN KEY (`registado_por`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `refeicoes_servidas_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `refeicoes_servidas`
--

LOCK TABLES `refeicoes_servidas` WRITE;
/*!40000 ALTER TABLE `refeicoes_servidas` DISABLE KEYS */;
/*!40000 ALTER TABLE `refeicoes_servidas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `registos_auditoria`
--

DROP TABLE IF EXISTS `registos_auditoria`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `registos_auditoria` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `entidade_id` bigint unsigned DEFAULT NULL,
  `accao` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alvo_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alvo_id` bigint unsigned DEFAULT NULL,
  `dados` json DEFAULT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `registos_auditoria_user_id_foreign` (`user_id`),
  KEY `registos_auditoria_entidade_id_foreign` (`entidade_id`),
  KEY `registos_auditoria_alvo_type_alvo_id_index` (`alvo_type`,`alvo_id`),
  KEY `registos_auditoria_accao_index` (`accao`),
  KEY `registos_auditoria_created_at_index` (`created_at`),
  CONSTRAINT `registos_auditoria_entidade_id_foreign` FOREIGN KEY (`entidade_id`) REFERENCES `entidades` (`id`) ON DELETE SET NULL,
  CONSTRAINT `registos_auditoria_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=131 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `registos_auditoria`
--

LOCK TABLES `registos_auditoria` WRITE;
/*!40000 ALTER TABLE `registos_auditoria` DISABLE KEYS */;
INSERT INTO `registos_auditoria` VALUES (1,NULL,1,'entidade.criada','Escola criada: Escola Secundária de Demonstração','entidade',1,'{\"nivel\": \"escola\", \"codigo\": \"ESG-NMC-001\"}','127.0.0.1','2026-11-26 14:20:25'),(2,NULL,1,'utilizador.criado','Conta criada para Administrador da Escola (Administrador da Escola)','user',2,'{\"email\": \"admin.escola@siga.test\", \"perfis\": [\"escola_admin\"]}','127.0.0.1','2026-11-26 14:20:26'),(3,NULL,1,'utilizador.criado','Conta criada para Directora da Escola (Director da Escola)','user',3,'{\"email\": \"director@siga.test\", \"perfis\": [\"director_escola\"]}','127.0.0.1','2026-11-26 14:20:26'),(4,NULL,2,'entidade.criada','Rede de escolas criada: Rede de Escolas Comunitárias','entidade',2,'{\"nivel\": \"rede\", \"codigo\": \"REDE-01\"}','127.0.0.1','2026-11-26 14:20:26'),(5,NULL,2,'utilizador.criado','Conta criada para Administrador da Rede (Administrador da Rede de Escolas)','user',5,'{\"email\": \"rede@siga.test\", \"perfis\": [\"rede_admin\"]}','127.0.0.1','2026-11-26 14:20:26'),(6,NULL,3,'entidade.criada','Escola criada: Escola Secundária Comunitária de Boane','entidade',3,'{\"nivel\": \"escola\", \"codigo\": \"ESG-BOA-001\", \"rede_id\": 2}','127.0.0.1','2026-11-26 14:20:26'),(7,NULL,3,'utilizador.criado','Conta criada para Administrador da Escola de Boane (Administrador da Escola)','user',7,'{\"email\": \"admin.boane@siga.test\", \"perfis\": [\"escola_admin\"]}','127.0.0.1','2026-11-26 14:20:27'),(8,NULL,NULL,'tesouraria.entrada','Entrada de 250 000,00 MT: Apoio directo às escolas (ADE)','movimento_caixa',1,'{\"conta\": \"banco\", \"categoria\": \"subsidios\"}','127.0.0.1','2026-11-26 14:20:43'),(9,NULL,NULL,'tesouraria.entrada','Entrada de 1 000,00 MT: Recibo R2026/00001: Propina mensal (2026-10)','movimento_caixa',2,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:44'),(10,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 2 destinatários','comunicacao',1,NULL,'127.0.0.1','2026-11-26 14:20:44'),(11,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00002: Propina mensal (2026-10)','movimento_caixa',3,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:44'),(12,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',2,NULL,'127.0.0.1','2026-11-26 14:20:44'),(13,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00003: Propina mensal (2026-10)','movimento_caixa',4,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:44'),(14,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',3,NULL,'127.0.0.1','2026-11-26 14:20:44'),(15,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00004: Propina mensal (2026-10)','movimento_caixa',5,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:44'),(16,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',4,NULL,'127.0.0.1','2026-11-26 14:20:44'),(17,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00005: Propina mensal (2026-10)','movimento_caixa',6,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:44'),(18,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',5,NULL,'127.0.0.1','2026-11-26 14:20:44'),(19,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00006: Propina mensal (2026-10)','movimento_caixa',7,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:44'),(20,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',6,NULL,'127.0.0.1','2026-11-26 14:20:44'),(21,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00007: Propina mensal (2026-10)','movimento_caixa',8,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:44'),(22,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',7,NULL,'127.0.0.1','2026-11-26 14:20:44'),(23,NULL,NULL,'tesouraria.entrada','Entrada de 1 000,00 MT: Recibo R2026/00008: Propina mensal (2026-10)','movimento_caixa',9,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:45'),(24,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',8,NULL,'127.0.0.1','2026-11-26 14:20:45'),(25,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00009: Propina mensal (2026-10)','movimento_caixa',10,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:45'),(26,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',9,NULL,'127.0.0.1','2026-11-26 14:20:45'),(27,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00010: Propina mensal (2026-10)','movimento_caixa',11,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:45'),(28,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',10,NULL,'127.0.0.1','2026-11-26 14:20:45'),(29,NULL,NULL,'tesouraria.entrada','Entrada de 1 000,00 MT: Recibo R2026/00011: Propina mensal (2026-10)','movimento_caixa',12,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:45'),(30,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',11,NULL,'127.0.0.1','2026-11-26 14:20:45'),(31,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00012: Propina mensal (2026-10)','movimento_caixa',13,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:45'),(32,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',12,NULL,'127.0.0.1','2026-11-26 14:20:45'),(33,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00013: Propina mensal (2026-10)','movimento_caixa',14,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:45'),(34,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',13,NULL,'127.0.0.1','2026-11-26 14:20:45'),(35,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00014: Propina mensal (2026-10)','movimento_caixa',15,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:45'),(36,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',14,NULL,'127.0.0.1','2026-11-26 14:20:45'),(37,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00015: Propina mensal (2026-10)','movimento_caixa',16,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:45'),(38,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',15,NULL,'127.0.0.1','2026-11-26 14:20:45'),(39,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00016: Propina mensal (2026-10)','movimento_caixa',17,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:45'),(40,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',16,NULL,'127.0.0.1','2026-11-26 14:20:45'),(41,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00017: Propina mensal (2026-10)','movimento_caixa',18,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:45'),(42,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',17,NULL,'127.0.0.1','2026-11-26 14:20:45'),(43,NULL,NULL,'tesouraria.entrada','Entrada de 1 000,00 MT: Recibo R2026/00018: Propina mensal (2026-10)','movimento_caixa',19,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:45'),(44,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',18,NULL,'127.0.0.1','2026-11-26 14:20:45'),(45,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00019: Propina mensal (2026-10)','movimento_caixa',20,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:45'),(46,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',19,NULL,'127.0.0.1','2026-11-26 14:20:45'),(47,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00020: Propina mensal (2026-10)','movimento_caixa',21,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:45'),(48,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',20,NULL,'127.0.0.1','2026-11-26 14:20:45'),(49,NULL,NULL,'tesouraria.entrada','Entrada de 1 000,00 MT: Recibo R2026/00021: Propina mensal (2026-10)','movimento_caixa',22,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:45'),(50,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',21,NULL,'127.0.0.1','2026-11-26 14:20:45'),(51,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00022: Propina mensal (2026-10)','movimento_caixa',23,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:45'),(52,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',22,NULL,'127.0.0.1','2026-11-26 14:20:45'),(53,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00023: Propina mensal (2026-10)','movimento_caixa',24,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:46'),(54,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',23,NULL,'127.0.0.1','2026-11-26 14:20:46'),(55,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00024: Propina mensal (2026-10)','movimento_caixa',25,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:46'),(56,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',24,NULL,'127.0.0.1','2026-11-26 14:20:46'),(57,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00025: Propina mensal (2026-10)','movimento_caixa',26,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:46'),(58,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',25,NULL,'127.0.0.1','2026-11-26 14:20:46'),(59,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00026: Propina mensal (2026-10)','movimento_caixa',27,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:46'),(60,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',26,NULL,'127.0.0.1','2026-11-26 14:20:46'),(61,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00027: Propina mensal (2026-10)','movimento_caixa',28,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:46'),(62,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',27,NULL,'127.0.0.1','2026-11-26 14:20:46'),(63,NULL,NULL,'tesouraria.entrada','Entrada de 1 000,00 MT: Recibo R2026/00028: Propina mensal (2026-10)','movimento_caixa',29,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:46'),(64,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 2 destinatários','comunicacao',28,NULL,'127.0.0.1','2026-11-26 14:20:46'),(65,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00029: Propina mensal (2026-10)','movimento_caixa',30,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:46'),(66,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',29,NULL,'127.0.0.1','2026-11-26 14:20:46'),(67,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00030: Propina mensal (2026-10)','movimento_caixa',31,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:46'),(68,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',30,NULL,'127.0.0.1','2026-11-26 14:20:46'),(69,NULL,NULL,'tesouraria.entrada','Entrada de 1 000,00 MT: Recibo R2026/00031: Propina mensal (2026-10)','movimento_caixa',32,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:46'),(70,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',31,NULL,'127.0.0.1','2026-11-26 14:20:46'),(71,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00032: Propina mensal (2026-10)','movimento_caixa',33,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:46'),(72,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',32,NULL,'127.0.0.1','2026-11-26 14:20:46'),(73,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00033: Propina mensal (2026-10)','movimento_caixa',34,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:46'),(74,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',33,NULL,'127.0.0.1','2026-11-26 14:20:46'),(75,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00034: Propina mensal (2026-10)','movimento_caixa',35,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:46'),(76,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',34,NULL,'127.0.0.1','2026-11-26 14:20:46'),(77,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00035: Propina mensal (2026-10)','movimento_caixa',36,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:47'),(78,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',35,NULL,'127.0.0.1','2026-11-26 14:20:47'),(79,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00036: Propina mensal (2026-10)','movimento_caixa',37,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:47'),(80,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',36,NULL,'127.0.0.1','2026-11-26 14:20:47'),(81,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00037: Propina mensal (2026-10)','movimento_caixa',38,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:47'),(82,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',37,NULL,'127.0.0.1','2026-11-26 14:20:47'),(83,NULL,NULL,'tesouraria.entrada','Entrada de 1 000,00 MT: Recibo R2026/00038: Propina mensal (2026-10)','movimento_caixa',39,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:47'),(84,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',38,NULL,'127.0.0.1','2026-11-26 14:20:47'),(85,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00039: Propina mensal (2026-10)','movimento_caixa',40,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:47'),(86,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',39,NULL,'127.0.0.1','2026-11-26 14:20:47'),(87,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00040: Propina mensal (2026-10)','movimento_caixa',41,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:47'),(88,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',40,NULL,'127.0.0.1','2026-11-26 14:20:47'),(89,NULL,NULL,'tesouraria.entrada','Entrada de 1 000,00 MT: Recibo R2026/00041: Propina mensal (2026-10)','movimento_caixa',42,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:47'),(90,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',41,NULL,'127.0.0.1','2026-11-26 14:20:47'),(91,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00042: Propina mensal (2026-10)','movimento_caixa',43,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:47'),(92,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',42,NULL,'127.0.0.1','2026-11-26 14:20:47'),(93,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00043: Propina mensal (2026-10)','movimento_caixa',44,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:47'),(94,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',43,NULL,'127.0.0.1','2026-11-26 14:20:47'),(95,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00044: Propina mensal (2026-10)','movimento_caixa',45,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:47'),(96,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',44,NULL,'127.0.0.1','2026-11-26 14:20:47'),(97,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00045: Propina mensal (2026-10)','movimento_caixa',46,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:47'),(98,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',45,NULL,'127.0.0.1','2026-11-26 14:20:47'),(99,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00046: Propina mensal (2026-10)','movimento_caixa',47,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:47'),(100,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',46,NULL,'127.0.0.1','2026-11-26 14:20:47'),(101,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00047: Propina mensal (2026-10)','movimento_caixa',48,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:47'),(102,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',47,NULL,'127.0.0.1','2026-11-26 14:20:48'),(103,NULL,NULL,'tesouraria.entrada','Entrada de 1 000,00 MT: Recibo R2026/00048: Propina mensal (2026-10)','movimento_caixa',49,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:48'),(104,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',48,NULL,'127.0.0.1','2026-11-26 14:20:48'),(105,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00049: Propina mensal (2026-10)','movimento_caixa',50,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:48'),(106,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',49,NULL,'127.0.0.1','2026-11-26 14:20:48'),(107,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00050: Propina mensal (2026-10)','movimento_caixa',51,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:48'),(108,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',50,NULL,'127.0.0.1','2026-11-26 14:20:48'),(109,NULL,NULL,'tesouraria.entrada','Entrada de 1 000,00 MT: Recibo R2026/00051: Propina mensal (2026-10)','movimento_caixa',52,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:48'),(110,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',51,NULL,'127.0.0.1','2026-11-26 14:20:48'),(111,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00052: Propina mensal (2026-10)','movimento_caixa',53,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:48'),(112,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',52,NULL,'127.0.0.1','2026-11-26 14:20:48'),(113,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00053: Propina mensal (2026-10)','movimento_caixa',54,'{\"conta\": \"caixa\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:48'),(114,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',53,NULL,'127.0.0.1','2026-11-26 14:20:48'),(115,NULL,NULL,'tesouraria.entrada','Entrada de 1 500,00 MT: Recibo R2026/00054: Propina mensal (2026-10)','movimento_caixa',55,'{\"conta\": \"banco\", \"categoria\": \"propinas\"}','127.0.0.1','2026-11-26 14:20:48'),(116,NULL,NULL,'comunicacao.criada','Comunicação por plataforma para 1 destinatários','comunicacao',54,NULL,'127.0.0.1','2026-11-26 14:20:48'),(117,NULL,NULL,'stock.entrada','Entrada de 40 resma de Resma de papel A4','movimento_stock',1,'{\"motivo\": \"compra\"}','127.0.0.1','2026-11-26 14:20:48'),(118,NULL,NULL,'stock.saida','Saída de 12 resma de Resma de papel A4','movimento_stock',2,'{\"motivo\": \"requisicao\"}','127.0.0.1','2026-11-26 14:20:48'),(119,NULL,NULL,'stock.entrada','Entrada de 30 caixa de Giz branco (caixa)','movimento_stock',3,'{\"motivo\": \"compra\"}','127.0.0.1','2026-11-26 14:20:48'),(120,NULL,NULL,'stock.saida','Saída de 26 caixa de Giz branco (caixa)','movimento_stock',4,'{\"motivo\": \"requisicao\"}','127.0.0.1','2026-11-26 14:20:48'),(121,NULL,NULL,'stock.entrada','Entrada de 12 litro de Detergente','movimento_stock',5,'{\"motivo\": \"compra\"}','127.0.0.1','2026-11-26 14:20:48'),(122,NULL,NULL,'stock.saida','Saída de 9 litro de Detergente','movimento_stock',6,'{\"motivo\": \"requisicao\"}','127.0.0.1','2026-11-26 14:20:48'),(123,NULL,NULL,'stock.entrada','Entrada de 24 un de Marcador para quadro','movimento_stock',7,'{\"motivo\": \"compra\"}','127.0.0.1','2026-11-26 14:20:48'),(124,NULL,NULL,'stock.saida','Saída de 12 un de Marcador para quadro','movimento_stock',8,'{\"motivo\": \"requisicao\"}','127.0.0.1','2026-11-26 14:20:48'),(125,1,NULL,'identidade.actualizada','Identidade visual actualizada: Plataforma','identidade_visual',1,'{\"nome\": null, \"email\": null, \"sigla\": null, \"rodape\": \"WSystems & TDR\", \"slogan\": null, \"website\": null, \"telefone\": null, \"cor_primaria\": null, \"cor_secundaria\": null}','127.0.0.1','2026-11-26 14:23:21'),(126,1,NULL,'identidade.actualizada','Identidade visual actualizada: Plataforma','identidade_visual',1,'{\"nome\": null, \"email\": null, \"sigla\": null, \"rodape\": \"WSystems & TDR\", \"slogan\": null, \"website\": null, \"telefone\": null, \"cor_primaria\": null, \"cor_secundaria\": \"#33d17a\"}','127.0.0.1','2026-11-26 14:23:37'),(127,1,NULL,'identidade.actualizada','Identidade visual actualizada: Plataforma','identidade_visual',1,'{\"nome\": null, \"email\": null, \"sigla\": null, \"rodape\": \"WSystems & TDR\", \"slogan\": null, \"website\": null, \"telefone\": null, \"cor_primaria\": null, \"cor_secundaria\": \"#62a0ea\"}','127.0.0.1','2026-11-26 14:23:49'),(128,1,NULL,'identidade.actualizada','Identidade visual actualizada: Plataforma','identidade_visual',1,'{\"nome\": null, \"email\": null, \"sigla\": null, \"rodape\": \"WSystems & TDR\", \"slogan\": null, \"website\": null, \"telefone\": null, \"cor_primaria\": null, \"cor_secundaria\": \"#142a5c\"}','127.0.0.1','2026-11-26 14:24:00'),(129,1,3,'utilizador.criado','Conta criada para Biriathy Injaua','user',113,'{\"email\": \"injaua@gmail.com\", \"perfis\": [\"director_adjunto_pedagogico_2ciclo\", \"membro_conselho_escola\"], \"permissoes\": []}','127.0.0.1','2026-11-26 14:35:17'),(130,2,1,'integracao.actualizada','Integração mpesa configurada em Escola Secundária de Demonstração','integracao',3,'{\"activo\": false, \"driver\": \"simulado\"}','127.0.0.1','2026-11-26 16:55:50');
/*!40000 ALTER TABLE `registos_auditoria` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `registos_portaria`
--

DROP TABLE IF EXISTS `registos_portaria`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `registos_portaria` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `tipo_pessoa` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `documento` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `aluno_id` bigint unsigned DEFAULT NULL,
  `motivo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pessoa_visitada` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `entrada_em` datetime NOT NULL,
  `saida_em` datetime DEFAULT NULL,
  `viatura` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `autorizado_por` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `registos_portaria_escola_id_foreign` (`escola_id`),
  KEY `registos_portaria_aluno_id_foreign` (`aluno_id`),
  KEY `registos_portaria_user_id_foreign` (`user_id`),
  CONSTRAINT `registos_portaria_aluno_id_foreign` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `registos_portaria_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `registos_portaria_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `registos_portaria`
--

LOCK TABLES `registos_portaria` WRITE;
/*!40000 ALTER TABLE `registos_portaria` DISABLE KEYS */;
/*!40000 ALTER TABLE `registos_portaria` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reservas_livros`
--

DROP TABLE IF EXISTS `reservas_livros`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reservas_livros` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `livro_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'activa',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reservas_livros_escola_id_foreign` (`escola_id`),
  KEY `reservas_livros_livro_id_foreign` (`livro_id`),
  KEY `reservas_livros_user_id_foreign` (`user_id`),
  CONSTRAINT `reservas_livros_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `reservas_livros_livro_id_foreign` FOREIGN KEY (`livro_id`) REFERENCES `livros` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reservas_livros_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reservas_livros`
--

LOCK TABLES `reservas_livros` WRITE;
/*!40000 ALTER TABLE `reservas_livros` DISABLE KEYS */;
/*!40000 ALTER TABLE `reservas_livros` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rotas_transporte`
--

DROP TABLE IF EXISTS `rotas_transporte`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `rotas_transporte` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `viatura_id` bigint unsigned DEFAULT NULL,
  `motorista_id` bigint unsigned DEFAULT NULL,
  `turno` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hora_partida` time DEFAULT NULL,
  `hora_regresso` time DEFAULT NULL,
  `paragens` text COLLATE utf8mb4_unicode_ci,
  `valor_mensal` decimal(14,2) NOT NULL DEFAULT '0.00',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `rotas_transporte_escola_id_foreign` (`escola_id`),
  KEY `rotas_transporte_viatura_id_foreign` (`viatura_id`),
  KEY `rotas_transporte_motorista_id_foreign` (`motorista_id`),
  CONSTRAINT `rotas_transporte_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `rotas_transporte_motorista_id_foreign` FOREIGN KEY (`motorista_id`) REFERENCES `funcionarios` (`id`) ON DELETE SET NULL,
  CONSTRAINT `rotas_transporte_viatura_id_foreign` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rotas_transporte`
--

LOCK TABLES `rotas_transporte` WRITE;
/*!40000 ALTER TABLE `rotas_transporte` DISABLE KEYS */;
INSERT INTO `rotas_transporte` VALUES (1,1,'Rota Mafuiane – Escola',1,18,'Manhã','06:15:00','12:45:00','Mafuiane\nMercado da Vila\nHospital',900.00,1,'2026-11-26 14:20:48','2026-11-26 14:20:48');
/*!40000 ALTER TABLE `rotas_transporte` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rubricas`
--

DROP TABLE IF EXISTS `rubricas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `rubricas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'propina',
  `valor` decimal(14,2) NOT NULL,
  `periodicidade` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'mensal',
  `classe` tinyint unsigned DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `rubricas_escola_id_foreign` (`escola_id`),
  CONSTRAINT `rubricas_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rubricas`
--

LOCK TABLES `rubricas` WRITE;
/*!40000 ALTER TABLE `rubricas` DISABLE KEYS */;
INSERT INTO `rubricas` VALUES (1,1,'Propina mensal','propina',1500.00,'mensal',NULL,1,'2026-11-26 14:20:43','2026-11-26 14:20:43'),(2,1,'Taxa de exame','exame',500.00,'unica',12,1,'2026-11-26 14:20:43','2026-11-26 14:20:43');
/*!40000 ALTER TABLE `rubricas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saidas_internato`
--

DROP TABLE IF EXISTS `saidas_internato`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `saidas_internato` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `aluno_id` bigint unsigned NOT NULL,
  `saida_em` datetime NOT NULL,
  `regresso_previsto` datetime DEFAULT NULL,
  `regresso_em` datetime DEFAULT NULL,
  `motivo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `autorizado_por` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `acompanhante` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `saidas_internato_escola_id_foreign` (`escola_id`),
  KEY `saidas_internato_aluno_id_foreign` (`aluno_id`),
  KEY `saidas_internato_user_id_foreign` (`user_id`),
  CONSTRAINT `saidas_internato_aluno_id_foreign` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `saidas_internato_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `saidas_internato_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saidas_internato`
--

LOCK TABLES `saidas_internato` WRITE;
/*!40000 ALTER TABLE `saidas_internato` DISABLE KEYS */;
/*!40000 ALTER TABLE `saidas_internato` ENABLE KEYS */;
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
INSERT INTO `sessions` VALUES ('eCLJdyLWOWY74utYevP2Do5BwDOAv4d6SxpftJdq',13,'127.0.0.1','Mozilla/5.0 (X11; Ubuntu; Linux x86_64; rv:158.0) Gecko/20100101 Firefox/158.0','eyJfdG9rZW4iOiI4MHVNWUtQYWR6RTBlTFFhd3pmR3ZjWEZJYkxyalNVaGllVExYTFZjIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvbG9jYWxob3N0OjgwMDBcL3NhbmN0dW1cL2NzcmYtY29va2llIiwicm91dGUiOiJzYW5jdHVtLmNzcmYtY29va2llIn0sImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjoxMywicGFzc3dvcmRfaGFzaF93ZWIiOiI1ZmRjYjk1ZTc3YmMzZDNhZGEzMTI1YTJlNzc2OGVkZWE0ODhkYjdjYjcyMzNkYmRjOGVhYzc1NGNlNWFjMDY5In0=',1795721734);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `submissoes`
--

DROP TABLE IF EXISTS `submissoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `submissoes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tarefa_id` bigint unsigned NOT NULL,
  `aluno_id` bigint unsigned NOT NULL,
  `resposta` text COLLATE utf8mb4_unicode_ci,
  `ficheiro` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nome_original` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nota` decimal(4,1) DEFAULT NULL,
  `feedback` text COLLATE utf8mb4_unicode_ci,
  `avaliado_em` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `submissoes_tarefa_id_aluno_id_unique` (`tarefa_id`,`aluno_id`),
  KEY `submissoes_aluno_id_foreign` (`aluno_id`),
  CONSTRAINT `submissoes_aluno_id_foreign` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `submissoes_tarefa_id_foreign` FOREIGN KEY (`tarefa_id`) REFERENCES `tarefas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=193 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `submissoes`
--

LOCK TABLES `submissoes` WRITE;
/*!40000 ALTER TABLE `submissoes` DISABLE KEYS */;
INSERT INTO `submissoes` VALUES (1,1,1,'Vel aut optio omnis enim voluptate sint enim dolore. Aut provident eos exercitationem. Fugit quidem illum eos recusandae et.',NULL,NULL,14.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:28','2026-11-26 14:20:28','2026-11-26 14:20:28'),(2,1,2,'Voluptate fugit explicabo laboriosam voluptas et quos. Quis sunt ab repudiandae eum. Deleniti sit sed deleniti odit cum ad explicabo exercitationem.',NULL,NULL,13.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:28','2026-11-26 14:20:28','2026-11-26 14:20:28'),(3,1,3,'Quasi eum est autem quo. Suscipit quia quidem impedit magnam placeat. Nesciunt sint fugiat voluptate corrupti quia voluptatum impedit praesentium. Veritatis id voluptas facilis quae a praesentium.',NULL,NULL,11.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:28','2026-11-26 14:20:28','2026-11-26 14:20:28'),(4,1,4,'Voluptatem dolorem eos laboriosam. Dignissimos nostrum labore neque soluta sit voluptatem sit. Mollitia mollitia totam eos veniam omnis est odit.',NULL,NULL,19.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:28','2026-11-26 14:20:28','2026-11-26 14:20:28'),(5,1,5,'Assumenda vitae modi sit. Numquam exercitationem maxime illum temporibus adipisci voluptatem. Ut dolorum impedit accusamus vitae. Nihil sit aliquid rerum iste et quidem nihil explicabo.',NULL,NULL,13.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:28','2026-11-26 14:20:28','2026-11-26 14:20:28'),(6,1,6,'Ut sit quae et odio repudiandae dolores dolore. Et similique soluta veniam et facere sint aliquid. Sint maiores dolores voluptatem quia accusantium aperiam. Eos quia sequi architecto.',NULL,NULL,10.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:28','2026-11-26 14:20:28','2026-11-26 14:20:28'),(7,1,7,'Fugiat quos accusantium ut porro assumenda. Veniam nulla vitae autem et sed non. Omnis et et porro.',NULL,NULL,8.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:28','2026-11-26 14:20:28','2026-11-26 14:20:28'),(8,1,8,'Consectetur magni veniam laborum autem vitae. Adipisci officiis incidunt neque in ad aut harum et.',NULL,NULL,14.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:28','2026-11-26 14:20:28','2026-11-26 14:20:28'),(9,1,9,'Voluptates et itaque odio quia. Voluptatum nulla autem maiores laboriosam in excepturi exercitationem. Placeat aut quia eaque est velit.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(10,1,10,'Esse quidem molestiae ipsa facere. Ut voluptate amet aut laudantium placeat dolorum culpa. Quae quisquam nisi assumenda veniam voluptatem rerum. Quibusdam accusantium facere qui aliquid.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(11,1,11,'Rem non eos sed dolorum. Quasi at voluptatibus quo architecto tenetur non. Iste nihil fuga veritatis non consequatur eligendi.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(12,1,12,'Sint delectus ut id sequi consequatur. Nihil perspiciatis natus totam minus molestiae. Aliquam sit cupiditate quam.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(13,2,2,'Enim ducimus in sunt id hic facere ratione. Ad et atque nihil est similique. Ad deserunt est ipsa et soluta aut laborum.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(14,2,3,'Ipsa voluptate dolor fugit sunt et animi. Expedita soluta nemo qui eligendi ipsum. Fugit unde aut corporis et sed. Beatae ratione iure pariatur cumque iste sunt.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(15,2,4,'Asperiores et quaerat temporibus accusantium sit non. Minima dolorum enim dolorem sed est ut. Sunt ipsa vel amet voluptatem suscipit nihil temporibus. Reiciendis molestiae est delectus qui velit. Corporis magni deserunt earum blanditiis pariatur aut.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(16,2,5,'Nostrum quam ipsa non earum quasi sed. Eum cupiditate sunt rerum doloribus esse ut asperiores. Accusantium sequi ut sunt cumque dignissimos itaque. Doloremque soluta et non et tempore enim odit facere.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:28','2026-11-26 14:20:28'),(17,3,1,'Voluptatem in laborum error iure modi animi quo. Laboriosam quae reprehenderit consequuntur dolor sint totam tempore. Possimus reprehenderit eos adipisci sed autem. Et non labore praesentium.',NULL,NULL,15.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:29','2026-11-26 14:20:29','2026-11-26 14:20:29'),(18,3,2,'Id suscipit culpa cumque dolores architecto perferendis. At accusantium ab aliquam. Nemo magni quo ut debitis ea et. Vel porro eius ut minus.',NULL,NULL,16.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:29','2026-11-26 14:20:29','2026-11-26 14:20:29'),(19,3,3,'Nemo sunt id dolores harum nesciunt architecto. Voluptatem qui mollitia corporis quia sint aliquid eum. Ipsa ut et numquam ad mollitia. Nulla recusandae ratione quaerat officiis ullam labore sit.',NULL,NULL,14.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:29','2026-11-26 14:20:29','2026-11-26 14:20:29'),(20,3,4,'Hic ipsa possimus voluptas nihil. Culpa odit ipsa tempora aspernatur deleniti expedita et. Est similique officia non et.',NULL,NULL,9.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:29','2026-11-26 14:20:29','2026-11-26 14:20:29'),(21,3,5,'Magni libero odit cumque odit architecto sit aut. Eveniet veniam maxime vero. Et voluptatibus maxime maxime quos non. Recusandae rerum eveniet labore voluptatem. Nulla qui occaecati cum dolorem aut quae corrupti.',NULL,NULL,15.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:29','2026-11-26 14:20:29','2026-11-26 14:20:29'),(22,3,6,'Vel accusantium culpa est ab. Quos consectetur vel vero vero deleniti. Veritatis laboriosam et et ipsa aut dolor odio. Pariatur odit mollitia ducimus nesciunt. Est cupiditate nihil modi et qui placeat quos soluta.',NULL,NULL,10.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:29','2026-11-26 14:20:29','2026-11-26 14:20:29'),(23,3,7,'Error corrupti atque error alias. Deserunt eum eligendi error illo ut. Doloribus ut fugiat nihil et tenetur sunt.',NULL,NULL,14.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:29','2026-11-26 14:20:29','2026-11-26 14:20:29'),(24,3,8,'Quam tenetur est sed consequatur sint rerum. Sequi dolores eos reiciendis rerum et similique ipsa. Autem molestiae repellendus rerum ad aut qui expedita. Et earum repudiandae et aut reprehenderit magni.',NULL,NULL,13.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:29','2026-11-26 14:20:29','2026-11-26 14:20:29'),(25,3,9,'Aut fugiat culpa provident accusamus et laboriosam earum nostrum. Nostrum aut in aperiam veniam magni pariatur cumque. Hic unde sed adipisci quis iste error aut ea.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(26,3,10,'Labore vel aliquid modi fugit. Qui optio aut aut voluptatem doloribus veniam. Sequi libero et omnis eveniet. Et sunt commodi neque pariatur aut.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(27,3,11,'Vitae esse et inventore in quibusdam sint qui. Et tempora itaque aut. Maxime ut quis soluta. Sed eligendi ut unde et laborum praesentium.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(28,3,12,'Maxime consequatur nostrum veniam dolorem. Illum repellendus ab quaerat id assumenda aperiam. Doloremque ut aut exercitationem.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(29,4,2,'Enim quia dolorem quod optio totam dolor autem. Quo rerum occaecati minima totam aspernatur. Quibusdam non dicta veritatis voluptatem vitae.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(30,4,3,'Explicabo voluptatibus enim aliquam unde blanditiis. Excepturi id nemo id ratione. Distinctio blanditiis unde et labore aspernatur. Enim officiis voluptate et molestiae qui repudiandae.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(31,4,4,'Doloremque repellat itaque consequuntur omnis illo et ut. Qui magni enim nisi recusandae laborum earum labore enim. Deleniti possimus at necessitatibus ut dignissimos laborum est. Porro eveniet placeat doloremque et deserunt quis dolore.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(32,4,5,'Fuga dolorem iusto perferendis et earum et dolorem. Labore et ea eveniet deserunt. Temporibus tempora officiis sapiente ratione laborum illo nulla possimus. Temporibus quaerat rem nam fuga ipsum ipsum aspernatur temporibus.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:29','2026-11-26 14:20:29'),(33,5,1,'A repellendus velit optio asperiores omnis provident maiores. Vel aut ad possimus modi asperiores porro eaque. Quasi exercitationem quaerat sit. Nam repellendus voluptatem amet nihil vero quia corrupti.',NULL,NULL,10.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:30','2026-11-26 14:20:30','2026-11-26 14:20:30'),(34,5,2,'Sed pariatur repellat delectus vel ut reiciendis officiis facilis. Aspernatur harum eos a. Laboriosam ratione et quam ut beatae fugiat. At nisi iure optio occaecati. Necessitatibus ad recusandae at quis temporibus voluptas tenetur.',NULL,NULL,8.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:30','2026-11-26 14:20:30','2026-11-26 14:20:30'),(35,5,3,'Fuga dolorem quia ut et nisi in quae ut. Magnam quia sed quidem in dolor. Ipsa perspiciatis sapiente et voluptatem.',NULL,NULL,16.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:30','2026-11-26 14:20:30','2026-11-26 14:20:30'),(36,5,4,'Consequatur id quibusdam aspernatur velit impedit ipsam. Quia aut itaque cum sit quia repellat. Minus eius sapiente odit quia est et vero.',NULL,NULL,8.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:30','2026-11-26 14:20:30','2026-11-26 14:20:30'),(37,5,5,'Placeat atque qui qui et. Quam dolore provident dolor voluptates nam ex ducimus labore.',NULL,NULL,16.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:30','2026-11-26 14:20:30','2026-11-26 14:20:30'),(38,5,6,'Consequuntur tempora assumenda asperiores. Ea accusantium laboriosam tempore eveniet. Et nobis animi nihil repudiandae sunt autem aut.',NULL,NULL,12.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:30','2026-11-26 14:20:30','2026-11-26 14:20:30'),(39,5,7,'Molestiae soluta id qui. Aut optio quis quia rerum sit et.',NULL,NULL,19.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:30','2026-11-26 14:20:30','2026-11-26 14:20:30'),(40,5,8,'Pariatur vitae iusto dolorem rerum ducimus. Rerum ea quam sint cumque at officia esse. Similique voluptas quaerat iste. Quasi quia dolorem libero eos quo voluptas quas maxime.',NULL,NULL,16.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:30','2026-11-26 14:20:30','2026-11-26 14:20:30'),(41,5,9,'Illum amet quae reprehenderit enim velit provident quo temporibus. Molestias aspernatur aut omnis cumque iusto. Est nihil quibusdam aut libero.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(42,5,10,'Qui a quam voluptate dolores commodi enim adipisci. Incidunt perspiciatis sit id qui beatae tempore facilis nesciunt. Voluptatum adipisci architecto eum distinctio tempore. Voluptatem necessitatibus voluptatem aut necessitatibus sunt dicta ea expedita. Velit facilis quos ea iusto architecto cupiditate.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(43,5,11,'Consequuntur ut earum eum in voluptas. Repudiandae ipsum neque et perspiciatis. Ut quidem sunt et maxime cumque et. Eum tempore eos ea distinctio omnis quo quo.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(44,5,12,'Aut repudiandae fugiat nobis ab minus. Inventore aliquid sint debitis reiciendis tempora. Ut illum aperiam quo doloremque alias eos. Quod quo voluptas numquam.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(45,6,2,'Quaerat cumque ea quod omnis. Officiis quos assumenda qui magnam. Ex dignissimos alias est sit eum.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(46,6,3,'Reprehenderit voluptate quod deserunt facere quia dolorem nihil. Nisi rem nisi dolores nemo id corrupti. Sequi mollitia quia aut aperiam maiores corporis est. Quasi omnis enim nostrum voluptatem nulla ut. Consequatur doloremque fugit veniam voluptatibus est et voluptatem.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(47,6,4,'Aut magni qui aut in. Delectus et velit totam rem.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(48,6,5,'Sed est saepe vel nam. Blanditiis ipsa deserunt optio ex non fugiat adipisci. Possimus corrupti fugit eos. Voluptatem dolor dignissimos illo eum delectus.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(49,7,21,'Explicabo id corporis numquam sunt. Quisquam architecto assumenda rerum fuga laboriosam eos totam. Sed sint ex et quia ipsam. Atque quae architecto quis odit provident numquam sapiente.',NULL,NULL,17.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:31','2026-11-26 14:20:31','2026-11-26 14:20:31'),(50,7,22,'Cum dolor optio et adipisci qui ut. Non et odit sapiente libero quaerat earum. Ab dolorum consequuntur voluptates pariatur. Amet ut alias omnis eaque sed cupiditate.',NULL,NULL,16.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:31','2026-11-26 14:20:31','2026-11-26 14:20:31'),(51,7,23,'Ut officia voluptas reiciendis deleniti autem rerum. Quasi voluptas non exercitationem error magni quasi. Ipsa pariatur consequuntur voluptatem soluta exercitationem inventore.',NULL,NULL,17.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:31','2026-11-26 14:20:31','2026-11-26 14:20:31'),(52,7,24,'Quas accusamus praesentium perspiciatis dolor a. Voluptatem maiores impedit dolor voluptates voluptatem et alias.',NULL,NULL,12.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:31','2026-11-26 14:20:31','2026-11-26 14:20:31'),(53,7,25,'Beatae rerum nihil eos repudiandae aut et eveniet. Possimus aut adipisci esse harum dolores. Quis qui sit excepturi dolores aut neque inventore illum. Nobis sint ut eos sapiente deserunt. Quaerat praesentium et culpa qui.',NULL,NULL,8.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:31','2026-11-26 14:20:31','2026-11-26 14:20:31'),(54,7,26,'Quia sit est illo. Ut ipsum qui id sit recusandae eligendi consequatur. Sit deserunt deserunt dignissimos rem autem tenetur deleniti.',NULL,NULL,17.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:31','2026-11-26 14:20:31','2026-11-26 14:20:31'),(55,7,27,'Consequuntur consequatur culpa qui officia laboriosam. Qui dolore dolor tempora sed nostrum nesciunt enim ut. Vero esse voluptatem velit non.',NULL,NULL,10.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:31','2026-11-26 14:20:31','2026-11-26 14:20:31'),(56,7,28,'Vel libero voluptatem iusto eius ut dignissimos. Eius vel sed ipsum est omnis quaerat consequuntur.',NULL,NULL,11.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:31','2026-11-26 14:20:31','2026-11-26 14:20:31'),(57,7,29,'Consequatur et maiores atque soluta ullam sed. Dolorum libero et delectus iure quae. Asperiores dicta sunt aliquid sunt ut aliquam. Odio quaerat veniam quia fugit. Earum consequatur quo recusandae nihil.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(58,7,30,'Vitae exercitationem beatae repudiandae modi accusamus. Quod cupiditate officiis dolores quas quia omnis. Recusandae excepturi voluptas ab amet incidunt quis. Eum quaerat non impedit ipsam consequatur. Hic occaecati animi blanditiis perferendis.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(59,7,31,'Minus perferendis libero nisi voluptates. Facere commodi ut quas. Repudiandae consequuntur beatae molestiae id modi sunt. Non alias ratione ut id.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(60,7,32,'At est ad maxime pariatur expedita ipsum dolorem. Esse est aliquam ut. Dolore facere neque ut dolorem. Est est modi vel perspiciatis.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(61,8,22,'Quidem fugiat aliquam est. Quia ratione sed provident cumque eum. In debitis perferendis harum porro doloribus dolorem. Facere itaque exercitationem facilis placeat.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(62,8,23,'Iusto cupiditate fugit eum commodi dolor minima. Ipsum consequatur non ea recusandae tenetur ducimus deleniti. Nostrum ut quo repudiandae necessitatibus et reprehenderit consequuntur.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(63,8,24,'Voluptates alias cupiditate et eum nulla. Necessitatibus repellat a quaerat quia. Eaque est molestiae aut ipsam est voluptatem. Facere doloribus iure inventore ut. Quibusdam molestias nam ut assumenda voluptates sunt natus.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(64,8,25,'Rem dolores sunt aliquid molestiae accusamus quidem nemo ex. Asperiores ut et eligendi vero et. Sit dolore delectus qui eius tenetur molestiae. Doloribus unde voluptatem sit omnis fuga. Est molestiae magni ex aut ullam.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:31','2026-11-26 14:20:31'),(65,9,21,'Praesentium deserunt deserunt dignissimos omnis facilis saepe qui est. Atque dolores illum nesciunt minima. Consequatur minus quibusdam illum facilis aut quasi. Dignissimos illo excepturi quos autem minima.',NULL,NULL,15.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:32','2026-11-26 14:20:32','2026-11-26 14:20:32'),(66,9,22,'Quo deleniti molestias incidunt et vel ut. Beatae soluta incidunt nam error esse sint. Doloribus voluptates voluptas necessitatibus ea. Suscipit ut id dicta similique ad distinctio placeat. Quo eos excepturi non saepe voluptas.',NULL,NULL,8.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:32','2026-11-26 14:20:32','2026-11-26 14:20:32'),(67,9,23,'Architecto fugiat quia voluptatibus quasi quibusdam. Ex necessitatibus et dolorem et distinctio ut vero. Unde optio recusandae magnam sequi amet. Beatae voluptatibus ut perspiciatis quos dolores.',NULL,NULL,18.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:32','2026-11-26 14:20:32','2026-11-26 14:20:32'),(68,9,24,'Dolorum perferendis ipsum sed vero at soluta modi. Et hic autem et labore est. Ut sint saepe cumque dolore. Et sed eaque aperiam minima. Veritatis est consequatur et ut inventore.',NULL,NULL,16.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:32','2026-11-26 14:20:32','2026-11-26 14:20:32'),(69,9,25,'Rerum perferendis aperiam fugit consequatur sed accusamus magnam. Distinctio numquam at nesciunt quia et. Optio sint non nihil quo tenetur velit. Aut sed optio et maxime. Ea dolorem dolorem ab iure soluta accusamus molestias.',NULL,NULL,11.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:32','2026-11-26 14:20:32','2026-11-26 14:20:32'),(70,9,26,'Sit tenetur temporibus rerum enim. Voluptas fugiat et vero sit nostrum rem nam. Provident rem modi qui molestiae magni in. Doloremque totam esse maiores voluptatem unde facilis.',NULL,NULL,11.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:32','2026-11-26 14:20:32','2026-11-26 14:20:32'),(71,9,27,'Non fuga ab vel sit modi dolor laudantium alias. Tenetur repudiandae aut ut nulla. Esse voluptatem impedit amet odit odit suscipit. Ex amet totam cumque eos id cupiditate sint ipsam.',NULL,NULL,8.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:32','2026-11-26 14:20:32','2026-11-26 14:20:32'),(72,9,28,'Labore aut nisi nesciunt doloribus unde officiis. Consequuntur ab maiores voluptas quae et qui aut consequuntur. Omnis quia qui error neque laborum dolorum nisi. Cum minus est exercitationem est.',NULL,NULL,11.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:32','2026-11-26 14:20:32','2026-11-26 14:20:32'),(73,9,29,'Praesentium quia enim quia totam. Sint et cum quo a non maxime omnis. Qui omnis quae delectus dolorem.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(74,9,30,'Ut nostrum tenetur eum sint. Qui voluptas dicta accusantium autem dolores beatae est. Pariatur repellendus nam fugit aut hic. Sint qui facere cum.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(75,9,31,'Provident modi expedita veritatis. Adipisci in inventore pariatur sapiente. Corrupti consequatur vel reprehenderit dolores laborum.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(76,9,32,'Modi culpa architecto facilis fuga aliquam sit ipsum mollitia. Sed totam consequuntur repellat rerum optio ullam. Rem et asperiores eum ipsum ducimus ullam impedit.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(77,10,22,'Dolorem quam et impedit exercitationem totam. Est quidem nisi nemo sed eius. Optio aliquam ipsa sit eveniet velit porro. Officia optio occaecati rem doloribus.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(78,10,23,'Qui quia sit et earum laboriosam eaque. Ex nostrum dolore cumque id laboriosam. Velit ut est commodi.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(79,10,24,'Quos ab voluptatibus provident amet in sit enim et. Numquam cum laudantium sapiente sit voluptas quo voluptas.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(80,10,25,'Quae itaque numquam illum non corrupti. At sint odio quaerat magnam.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:32','2026-11-26 14:20:32'),(81,11,21,'Magni non aut exercitationem. Aliquid voluptatem ut voluptatem magnam soluta nihil id. Rerum ullam vel accusamus fugit dignissimos est. Et quia dolor ex.',NULL,NULL,8.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:33','2026-11-26 14:20:33','2026-11-26 14:20:33'),(82,11,22,'Consectetur est omnis ipsam fugiat tempore nobis. Culpa nesciunt rem cum ducimus minima. Vero quod eaque aliquam qui enim est aliquam. Nihil ipsa eum eveniet qui quis qui.',NULL,NULL,13.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:33','2026-11-26 14:20:33','2026-11-26 14:20:33'),(83,11,23,'Quis sit odio vero quos. Repudiandae voluptas perspiciatis consectetur accusamus voluptas atque aspernatur. Cupiditate et magni aut occaecati quia aut. Soluta in quia vel autem labore aut. Quibusdam ut dolor et illum molestias.',NULL,NULL,16.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:33','2026-11-26 14:20:33','2026-11-26 14:20:33'),(84,11,24,'Et repudiandae id totam itaque cum eligendi similique. Architecto doloribus praesentium rerum et excepturi consequatur dolorum voluptatem. Asperiores sed et sit quia id est voluptas.',NULL,NULL,9.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:33','2026-11-26 14:20:33','2026-11-26 14:20:33'),(85,11,25,'Nam quis inventore quam id rem. Qui nihil sed sequi aut qui et veniam consequatur. Eum animi assumenda sed. Eos dolorem sunt ut commodi est ea ea.',NULL,NULL,9.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:33','2026-11-26 14:20:33','2026-11-26 14:20:33'),(86,11,26,'Consequatur voluptate nesciunt dicta quam at et sed. Aut sapiente nam dolorem qui laboriosam. Nemo voluptatum aliquid hic voluptatum hic sunt.',NULL,NULL,19.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:33','2026-11-26 14:20:33','2026-11-26 14:20:33'),(87,11,27,'Error dolorum ducimus natus qui velit debitis. Voluptatum accusamus omnis dignissimos sequi eaque porro. Sed beatae omnis eum nihil voluptatibus. Accusantium ut sed vitae.',NULL,NULL,14.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:33','2026-11-26 14:20:33','2026-11-26 14:20:33'),(88,11,28,'Nam qui labore impedit possimus earum. Aliquam molestiae doloremque nihil voluptatum. Aut vel ducimus aperiam. Odit impedit reprehenderit repellat.',NULL,NULL,8.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:33','2026-11-26 14:20:33','2026-11-26 14:20:33'),(89,11,29,'Officiis voluptatem enim animi recusandae quam. Omnis ducimus error sed saepe. Vero non quia cum et aut quod nam.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(90,11,30,'Voluptates modi aut tempore accusantium deserunt est. Consectetur cupiditate dolores incidunt ut. Facilis atque quia distinctio beatae corrupti vel.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(91,11,31,'Nisi consequatur nihil quibusdam molestias consectetur. Quis ea dicta ut non. Qui ad esse quod corrupti. Est laudantium enim debitis.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(92,11,32,'Et dolorum maxime tenetur. Quidem aut aliquid consequatur sed laborum officiis molestiae. Natus veritatis repellat cupiditate blanditiis.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(93,12,22,'Corporis ea nesciunt corporis maiores doloribus tenetur. Dolores et voluptas cumque iure aspernatur omnis voluptas. Et dolor harum sed nulla rem recusandae omnis ab.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(94,12,23,'Aperiam sit enim ea occaecati quo. Reprehenderit id iusto quis neque praesentium atque temporibus. Voluptatibus omnis sunt aut omnis repellendus temporibus. Qui enim autem autem architecto et quo.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(95,12,24,'Dolorem occaecati voluptatibus molestiae id voluptates ducimus animi et. Odit quo consequatur aut unde. Facilis aliquam beatae quia animi rerum ducimus ut.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(96,12,25,'Sit animi dolores at esse quibusdam nam voluptatem sed. Dolorum iure perferendis voluptatum qui modi.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(97,13,41,'Corporis voluptas at doloribus qui ut itaque. Dolor harum maxime sed voluptas. Nam et autem minima laboriosam qui asperiores doloremque consequatur. Eos ut qui et qui.',NULL,NULL,16.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:34','2026-11-26 14:20:34','2026-11-26 14:20:34'),(98,13,42,'In laborum excepturi dolores qui quia quo veritatis. Quasi eum est ducimus aut quis. Soluta pariatur odit molestiae rerum. Perferendis dicta et voluptatem qui deserunt autem possimus placeat. Vero non voluptas tenetur pariatur.',NULL,NULL,11.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:34','2026-11-26 14:20:34','2026-11-26 14:20:34'),(99,13,43,'Sed quas consequatur voluptas soluta totam. Eos quibusdam molestiae impedit provident nulla mollitia id. Error pariatur porro minima magnam aspernatur rerum cupiditate. Ut sint est earum qui unde est.',NULL,NULL,11.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:34','2026-11-26 14:20:34','2026-11-26 14:20:34'),(100,13,44,'Deserunt autem laboriosam repellat optio doloremque aut sit. Doloribus dolores quaerat dolores neque ad dolor. Ipsam dolorem et eum vitae eum et facilis. Est consequuntur deleniti itaque omnis consequatur occaecati consequuntur.',NULL,NULL,14.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:34','2026-11-26 14:20:34','2026-11-26 14:20:34'),(101,13,45,'Ad saepe error voluptas facilis dolore numquam. Dignissimos voluptatem rerum ut ea perspiciatis asperiores. Quam ut ea consequatur saepe. Ut nemo velit iusto ut. Ipsa nostrum et explicabo.',NULL,NULL,13.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:34','2026-11-26 14:20:34','2026-11-26 14:20:34'),(102,13,46,'Magnam voluptatem eos et eos. Blanditiis recusandae rerum blanditiis est dolorum molestias adipisci. Voluptatibus cupiditate dignissimos temporibus sint quia.',NULL,NULL,9.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:34','2026-11-26 14:20:34','2026-11-26 14:20:34'),(103,13,47,'Et quis qui ipsam reiciendis ducimus reiciendis ut. Ipsam et tempora dolorem. Voluptas fugit laborum ut unde asperiores impedit. Tempore et magnam harum sed blanditiis neque.',NULL,NULL,14.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:34','2026-11-26 14:20:34','2026-11-26 14:20:34'),(104,13,48,'Corporis temporibus magnam qui inventore. Ut aliquid quia corporis reiciendis aut ratione est. Eos eaque molestias a fugit dolor repellendus ipsam. Excepturi vel cupiditate magni iste et quo.',NULL,NULL,12.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:34','2026-11-26 14:20:34','2026-11-26 14:20:34'),(105,13,49,'Doloremque consequuntur dolorem cumque fugit corporis culpa debitis. Velit laudantium et reprehenderit sequi quasi aliquid nostrum cumque. Quia praesentium non sint alias.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(106,13,50,'Cum exercitationem id atque commodi et nam qui. Minus officiis in nesciunt et qui. Est voluptas soluta qui non molestiae animi. Eum dolor et facere facilis ut.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(107,13,51,'Iure ratione maxime a deserunt sequi qui magni. Impedit et consequatur quidem quibusdam. Aut voluptas accusantium at non dolores est.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(108,13,52,'Ab enim ipsa sunt maiores nemo sit. Ut possimus voluptatum qui ut rem. Asperiores id doloremque ex aspernatur sint eos voluptates qui.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:34','2026-11-26 14:20:34'),(109,14,42,'Laboriosam ullam provident labore blanditiis illo. Vel itaque est numquam velit dolores non.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(110,14,43,'Quasi modi quia omnis numquam. Ut minima eaque quia in omnis. Nisi sit minus quo amet ea suscipit hic voluptates. Quisquam necessitatibus non minima nemo ut magni.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(111,14,44,'Libero tempora deserunt magni non voluptate ducimus totam. Sit corrupti sunt ut totam quis libero quo. Dolores ducimus et iste eum et rerum ducimus. Ut occaecati quibusdam beatae neque ipsum.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(112,14,45,'Enim debitis voluptates dolorum ea deserunt officiis eligendi doloribus. Quas similique omnis qui quas. Porro possimus unde incidunt reprehenderit. Quidem et totam eligendi. Iure et doloremque optio quod eos consequatur.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(113,15,41,'Vel qui quia alias accusamus. Neque similique excepturi dignissimos dolores. Dolor omnis magni nihil aut qui sunt ipsa.',NULL,NULL,11.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:35','2026-11-26 14:20:35','2026-11-26 14:20:35'),(114,15,42,'Provident deleniti maiores vel incidunt saepe nemo. Doloribus saepe molestiae animi quibusdam maxime sunt. Aut quia id nobis ut nam eum. Quia officiis ipsam itaque ut eum. Non velit reprehenderit fugiat consequatur quia non sequi corrupti.',NULL,NULL,11.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:35','2026-11-26 14:20:35','2026-11-26 14:20:35'),(115,15,43,'Dolorem quae ut laborum qui nulla totam commodi in. Omnis facilis natus illo. Non mollitia voluptatem odio voluptatibus.',NULL,NULL,18.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:35','2026-11-26 14:20:35','2026-11-26 14:20:35'),(116,15,44,'Provident asperiores non neque repellendus totam aspernatur. Corporis ad nihil ducimus reiciendis distinctio. Omnis alias qui quas eveniet excepturi dolor. Cumque dolor odio quam.',NULL,NULL,17.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:35','2026-11-26 14:20:35','2026-11-26 14:20:35'),(117,15,45,'Unde ab adipisci odit iure. Impedit impedit libero quod sit. Occaecati nesciunt facilis quia harum quia sint.',NULL,NULL,17.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:35','2026-11-26 14:20:35','2026-11-26 14:20:35'),(118,15,46,'Ut ab aut voluptatem nobis velit. Nobis dolorem reprehenderit sint sint quia velit. Eveniet et adipisci culpa qui odio perferendis autem.',NULL,NULL,11.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:35','2026-11-26 14:20:35','2026-11-26 14:20:35'),(119,15,47,'Ab sapiente quibusdam voluptatem dolorum. Aut atque quia maxime et occaecati praesentium. Ut excepturi eveniet et ipsum ea.',NULL,NULL,10.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:35','2026-11-26 14:20:35','2026-11-26 14:20:35'),(120,15,48,'In autem rem possimus magni sequi soluta magni pariatur. Assumenda ut praesentium eum et. Voluptate enim voluptates doloribus tempore.',NULL,NULL,14.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:35','2026-11-26 14:20:35','2026-11-26 14:20:35'),(121,15,49,'Qui et necessitatibus consequatur rerum quasi aut nihil. Animi eius et ipsam aut ullam saepe quam. Accusamus et eos facere ad est blanditiis deleniti. Cumque magnam sint pariatur sit earum. Eos consectetur officiis et et et accusamus earum.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(122,15,50,'Doloribus ex placeat et ut reprehenderit blanditiis. Animi deleniti impedit et ex est voluptatum. Ut molestiae quod omnis sapiente. Reiciendis est dolores sed nihil.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(123,15,51,'Consequatur voluptas vitae quod at excepturi ut ab. Neque ea delectus voluptas laudantium eos.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(124,15,52,'Quod possimus deserunt eum aut at enim consectetur quia. Eveniet voluptatibus aut deleniti dolor id. Et repellat qui cumque distinctio eveniet soluta laboriosam suscipit. Qui est provident iusto repellat.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(125,16,42,'Ab aspernatur labore libero pariatur omnis consequatur. Est assumenda quos qui itaque iusto. Alias illo qui eos hic explicabo. Atque iusto quia quo molestias eum.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(126,16,43,'Molestias voluptatem mollitia eos quia ratione et possimus. Sapiente deserunt et ad cumque non eaque.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(127,16,44,'Rerum aperiam doloremque sed quae numquam molestias. Fugit reiciendis praesentium sint temporibus omnis quia a. Et sequi nulla est quisquam quaerat ut. A quod rem deserunt iusto rerum possimus.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(128,16,45,'Molestias aut aut soluta atque. Qui totam laudantium delectus ut officia delectus. Velit sint porro necessitatibus dolor. Quisquam libero voluptatem sit praesentium ex vel laboriosam voluptas.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:35','2026-11-26 14:20:35'),(129,17,41,'Nostrum numquam aperiam dolor explicabo. Et qui veniam quasi ratione similique deserunt sint. Repellendus et quae beatae sed assumenda nam accusamus.',NULL,NULL,19.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:36','2026-11-26 14:20:36','2026-11-26 14:20:36'),(130,17,42,'Nihil dignissimos omnis odit fuga minima voluptatem necessitatibus. Itaque dolorum delectus illum et. Quod molestiae voluptatem aut consectetur.',NULL,NULL,19.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:36','2026-11-26 14:20:36','2026-11-26 14:20:36'),(131,17,43,'Repudiandae et repellendus aspernatur officia ea rerum dolorem. Qui accusamus sit rerum. Eos eos adipisci et veniam sed ipsam veniam id. Sunt unde consequuntur consequatur.',NULL,NULL,14.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:36','2026-11-26 14:20:36','2026-11-26 14:20:36'),(132,17,44,'Quos sint minus explicabo est earum id ut. Illo voluptas harum fuga nostrum quo soluta repudiandae. Omnis numquam neque excepturi libero iure animi aut veniam. Amet perferendis dolorem officiis sit et.',NULL,NULL,19.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:36','2026-11-26 14:20:36','2026-11-26 14:20:36'),(133,17,45,'Iusto nihil rerum reiciendis autem cumque omnis ut. Consequatur exercitationem optio dolores adipisci dolores nam a corrupti. Adipisci fugiat dolorem laborum ut ea eum debitis. Consequuntur deleniti ea incidunt provident.',NULL,NULL,19.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:36','2026-11-26 14:20:36','2026-11-26 14:20:36'),(134,17,46,'Voluptas quia enim at eveniet dolorem. Optio soluta accusamus eveniet tenetur exercitationem et et exercitationem. Nemo tenetur odit nihil a enim.',NULL,NULL,13.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:36','2026-11-26 14:20:36','2026-11-26 14:20:36'),(135,17,47,'Nihil voluptates temporibus aut. Quidem ratione quo autem consequatur quidem ipsa. Amet aut consequuntur ea sed. Fugit esse error ducimus non enim.',NULL,NULL,13.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:36','2026-11-26 14:20:36','2026-11-26 14:20:36'),(136,17,48,'Voluptatem tempore alias dolor voluptatem omnis. Odit nesciunt sed modi consequatur illum quia ea. Dolor ut beatae voluptates dolor porro inventore sequi.',NULL,NULL,10.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:36','2026-11-26 14:20:36','2026-11-26 14:20:36'),(137,17,49,'Aut fugiat aut qui praesentium quasi aut non. Consequatur natus dolor officia fuga in veniam porro sed. Quidem voluptates numquam vitae maiores debitis nihil.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(138,17,50,'Mollitia rem rem consequatur blanditiis adipisci voluptatem corrupti. Est minima soluta non. In est ullam numquam amet veniam ipsa.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(139,17,51,'Temporibus illum qui explicabo. Cumque quo voluptate voluptatem et non laudantium. Cumque quod suscipit provident ipsam eos eveniet.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(140,17,52,'Nobis et dolores dolore nisi. Iusto pariatur quas incidunt nostrum magnam accusamus quo. Quo quam ut voluptate voluptas. Ut eum fuga autem nobis in ducimus.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(141,18,42,'Accusantium id laboriosam in unde cum. Illo aut et minima assumenda omnis voluptatem iusto quasi. Voluptatem non id sapiente molestiae culpa ab quo.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(142,18,43,'Natus eos qui ipsa voluptas quos. Numquam voluptatem voluptatum libero corporis eius. Numquam provident est neque omnis.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(143,18,44,'Et qui harum recusandae. Eum dolorem quos ducimus ad aut id similique. Quo laudantium minus nobis.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(144,18,45,'Harum delectus nemo ut velit ut impedit tempora. Rerum dolorem corporis sequi tempore.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:36','2026-11-26 14:20:36'),(145,19,61,'Omnis corporis labore ut quia maxime ut. Officia eos eum quis porro quae eos aut. Dicta aspernatur quibusdam laboriosam quis rerum eveniet reprehenderit.',NULL,NULL,8.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:38','2026-11-26 14:20:38','2026-11-26 14:20:38'),(146,19,62,'Est labore consequatur veniam sint omnis sunt. Ut praesentium amet occaecati est laboriosam et. Consequuntur dolorem repellat qui qui id voluptas et. Provident tempore qui et et magni.',NULL,NULL,17.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:38','2026-11-26 14:20:38','2026-11-26 14:20:38'),(147,19,63,'Incidunt tempore aut laudantium magnam dignissimos in veritatis. Est deserunt mollitia non voluptate magnam. Qui dolores quae eius autem voluptatem. Harum eum rerum illum vel ut necessitatibus odit.',NULL,NULL,8.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:38','2026-11-26 14:20:38','2026-11-26 14:20:38'),(148,19,64,'Odit reprehenderit sunt hic ut dolorem omnis voluptas qui. Nobis cumque ex esse atque et qui rerum labore. Modi deleniti et amet praesentium.',NULL,NULL,9.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:38','2026-11-26 14:20:38','2026-11-26 14:20:38'),(149,19,65,'Laborum quis animi dolorem quidem cumque beatae reprehenderit debitis. Et dolores molestiae aliquid amet reprehenderit quidem ea et. Aut quidem harum nihil tempore itaque dolorem. Harum ipsam a quia ea. Accusamus cumque sequi amet totam voluptas nihil.',NULL,NULL,11.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:38','2026-11-26 14:20:38','2026-11-26 14:20:38'),(150,19,66,'Voluptatem sequi quas doloribus ipsum. Quis sunt dignissimos et perspiciatis. Non qui est nemo nisi repellat id soluta.',NULL,NULL,19.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:38','2026-11-26 14:20:38','2026-11-26 14:20:38'),(151,19,67,'Architecto ea labore tempora. Reprehenderit est non qui unde expedita nisi amet. Autem aut commodi culpa excepturi quasi nobis numquam et. Ut aperiam voluptate at qui.',NULL,NULL,12.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:38','2026-11-26 14:20:38','2026-11-26 14:20:38'),(152,19,68,'Labore enim velit quia dicta. Qui libero iste voluptatibus ut iure autem fugit. Ex qui mollitia id doloremque voluptatum facilis voluptatem.',NULL,NULL,14.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:38','2026-11-26 14:20:38','2026-11-26 14:20:38'),(153,19,69,'Est ea sint modi est. Eum eum earum vitae nisi sapiente dolorem quia. Voluptates dolor esse porro repellendus. Vero deleniti et impedit et labore velit.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(154,19,70,'Unde voluptatum eius ullam. Explicabo dolorum totam qui vel ea repudiandae. Nulla dolorem omnis aperiam possimus praesentium magni.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(155,19,71,'Debitis non laborum perferendis adipisci. Voluptatem et quam dolor in quisquam expedita quas. Sit deleniti excepturi corporis aperiam sit reprehenderit voluptatibus. Cum provident reiciendis in eos dolore tempore omnis.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(156,19,72,'Maxime et esse sit voluptatibus. Similique suscipit nihil et ut eum rem quae. Illum minus tempore quibusdam minus. Voluptates quibusdam nesciunt vitae et.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(157,20,62,'Possimus distinctio illo odit quod libero. Ducimus et soluta quasi non nihil id qui.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(158,20,63,'Omnis optio qui cupiditate inventore cumque. Aut cum doloribus temporibus. Ut quasi quis rem commodi vitae dolore distinctio.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(159,20,64,'Dolorem libero voluptatibus natus cupiditate sequi excepturi dolorem. Qui saepe voluptas sed sint sint et. Voluptatem et non ut sit repellat earum dignissimos. Sit voluptas alias excepturi id earum.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(160,20,65,'Nostrum hic et dicta. Debitis expedita beatae voluptatem laudantium. Consequatur labore aut soluta et ut. Consequuntur adipisci nostrum fugit et.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(161,21,61,'Fuga et quae quasi minima nisi. Laborum cum non ipsum cumque dicta ea. Fugit aliquam occaecati nemo minima atque. Autem aut ducimus et laboriosam.',NULL,NULL,8.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:38','2026-11-26 14:20:38','2026-11-26 14:20:38'),(162,21,62,'Ut sit et sit totam voluptatem reprehenderit. Et aut molestias dolorem velit omnis occaecati. In libero est voluptatem adipisci nisi maiores. Enim vitae at omnis qui rerum eaque nisi.',NULL,NULL,12.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:38','2026-11-26 14:20:38','2026-11-26 14:20:38'),(163,21,63,'Autem et reiciendis dolore labore voluptatem soluta. Inventore aut dolor consectetur. Eius corrupti distinctio nisi nihil.',NULL,NULL,8.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:38','2026-11-26 14:20:38','2026-11-26 14:20:38'),(164,21,64,'Omnis vero ut quos voluptates asperiores. Non autem id voluptatibus quam. Similique placeat ipsam in incidunt sint quaerat officia.',NULL,NULL,16.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:38','2026-11-26 14:20:38','2026-11-26 14:20:38'),(165,21,65,'Perferendis tempora qui quos eveniet. Aut tempora natus expedita animi. Nihil dolor aliquam facere praesentium. Minima deserunt doloribus aut perferendis ut non autem. Cumque impedit voluptas incidunt quas commodi quis officia.',NULL,NULL,18.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:38','2026-11-26 14:20:38','2026-11-26 14:20:38'),(166,21,66,'Rerum sequi sit molestias omnis ut ut quia. Ut ratione et laboriosam. Quidem temporibus quibusdam rerum quos doloremque iste.',NULL,NULL,15.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:38','2026-11-26 14:20:38','2026-11-26 14:20:38'),(167,21,67,'Odit asperiores saepe aut. Itaque corrupti accusamus ullam sed aperiam quis. Sapiente magni deleniti rerum eos. Quia nisi explicabo et alias qui rerum quo exercitationem.',NULL,NULL,12.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:38','2026-11-26 14:20:38','2026-11-26 14:20:38'),(168,21,68,'Est reprehenderit tempora autem et ea. Quaerat placeat quo dolor tenetur. Reiciendis dolor ipsam modi magni. Impedit perferendis commodi dolor dignissimos.',NULL,NULL,14.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:38','2026-11-26 14:20:38','2026-11-26 14:20:38'),(169,21,69,'Rerum beatae tenetur dolorem quis. Rem voluptatum dolor ea quaerat distinctio. Vero nihil delectus et et.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(170,21,70,'Accusamus esse officia saepe dicta. Quas sit quam officia voluptatum ut facere ut.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(171,21,71,'Vel ad perspiciatis facere est ut velit. In quibusdam expedita et consectetur. Facere non sunt sed iure. Beatae harum quis dolores qui.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(172,21,72,'Dolores a alias dolorem labore quia. Ducimus necessitatibus enim dolorum eos natus eum. Commodi aut consectetur in molestiae nostrum explicabo. Itaque explicabo omnis et est labore.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:38','2026-11-26 14:20:38'),(173,22,62,'Rerum veniam dolores error sit. Natus non omnis odio vero.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(174,22,63,'Asperiores impedit veniam alias est. Natus omnis expedita veritatis iste voluptas blanditiis. Quos beatae atque ducimus aut esse. Est fugit temporibus cupiditate tempore consequatur in minima maxime.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(175,22,64,'Voluptatem pariatur sint quo voluptatem fugiat. Qui quos veritatis reiciendis nemo non. Et eligendi blanditiis vel. Fugit est amet fuga est rem.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(176,22,65,'Qui tenetur et aut omnis. Illo ut sunt laudantium qui magni harum nihil.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(177,23,61,'Vel iste animi ab quas quod et. Iure beatae placeat ea et dolores porro. Sed laudantium ipsam ex. In sed iste nisi perferendis voluptas temporibus sunt.',NULL,NULL,12.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:39','2026-11-26 14:20:39','2026-11-26 14:20:39'),(178,23,62,'Earum non dolorum et aut est nemo dolor. Fugiat accusantium qui suscipit enim non. Maiores vel reiciendis perspiciatis quibusdam consequatur facere.',NULL,NULL,15.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:39','2026-11-26 14:20:39','2026-11-26 14:20:39'),(179,23,63,'Ducimus laudantium voluptates ipsam incidunt maiores. Voluptatibus est expedita et eius iusto rem sed quia. Est repudiandae modi quae dolore. A aut eos non quis aut fuga.',NULL,NULL,14.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:39','2026-11-26 14:20:39','2026-11-26 14:20:39'),(180,23,64,'Tempore molestiae impedit non dolores molestiae laborum adipisci doloribus. Modi sit unde sapiente veritatis. Rem maiores unde voluptate. Error optio minus voluptate cum quae voluptate ipsam. Harum adipisci possimus at aut quis numquam.',NULL,NULL,15.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:39','2026-11-26 14:20:39','2026-11-26 14:20:39'),(181,23,65,'Consequatur tempora sequi nam voluptas molestias. Fugit quia hic doloremque aspernatur consequatur quibusdam reiciendis. Facilis officiis dicta non enim in dolor. Velit porro illo modi deleniti aliquam.',NULL,NULL,18.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:39','2026-11-26 14:20:39','2026-11-26 14:20:39'),(182,23,66,'Consequatur corporis quod doloribus exercitationem. Laboriosam molestiae est recusandae adipisci saepe qui. Laboriosam et expedita aut est earum.',NULL,NULL,15.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:39','2026-11-26 14:20:39','2026-11-26 14:20:39'),(183,23,67,'Quae asperiores magni sed eligendi. Nostrum deserunt nostrum sint non qui ea. Molestias ipsa quo rerum eum nostrum dignissimos ad.',NULL,NULL,8.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:39','2026-11-26 14:20:39','2026-11-26 14:20:39'),(184,23,68,'Itaque aspernatur repellat et voluptas quaerat accusantium dolorem. Unde inventore aut dolor qui. Minima sunt voluptatem repellat pariatur voluptate delectus fuga. Alias aut quam sequi non.',NULL,NULL,9.0,'Bom trabalho. Reveja os pontos assinalados.','2026-11-26 14:20:39','2026-11-26 14:20:39','2026-11-26 14:20:39'),(185,23,69,'Aut aliquid qui nisi. Architecto deserunt dignissimos repellendus officia nam aperiam. Quos excepturi iusto qui aliquid. Placeat dolorem et voluptatem quaerat itaque.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(186,23,70,'Deserunt maxime error cum rem. Et fugiat soluta facilis atque consequatur vitae qui. Eum nihil sit aut quam quibusdam. Qui blanditiis vitae quibusdam reiciendis ratione.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(187,23,71,'Nisi non omnis repudiandae ea. Voluptate illo hic voluptatem expedita. Sapiente nam eveniet cumque sapiente. Ratione id assumenda quod occaecati facere. Vel non nesciunt rerum qui eum.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(188,23,72,'Reprehenderit dicta quia eius quis earum sit. Quae quo itaque sed numquam. Voluptates aspernatur porro quidem culpa autem nam sequi esse.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(189,24,62,'Tempora nihil voluptatem in eius aut. Id nesciunt sint non saepe autem. Voluptatibus quo ut amet laboriosam autem. Sed cupiditate est qui quae hic et.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(190,24,63,'Ducimus impedit in libero in. Voluptas deserunt iusto sed commodi. Aut debitis corrupti rerum laboriosam. Error non id ut suscipit molestiae aut fuga.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(191,24,64,'Voluptatem qui et aliquid in non dolorem accusantium. Recusandae soluta et fuga deleniti sunt est velit. Earum consequuntur numquam vel perspiciatis. Amet cumque quae voluptas et qui.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39'),(192,24,65,'Aut libero et quo eum magni optio et. Quaerat aspernatur autem eos id. Sed autem mollitia recusandae aut. Ducimus aut laboriosam dolor eos eos asperiores a.',NULL,NULL,NULL,NULL,NULL,'2026-11-26 14:20:39','2026-11-26 14:20:39');
/*!40000 ALTER TABLE `submissoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `supervisoes_internato`
--

DROP TABLE IF EXISTS `supervisoes_internato`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `supervisoes_internato` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `data` date NOT NULL,
  `area` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'conforme',
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `supervisoes_internato_escola_id_foreign` (`escola_id`),
  KEY `supervisoes_internato_user_id_foreign` (`user_id`),
  CONSTRAINT `supervisoes_internato_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `supervisoes_internato_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `supervisoes_internato`
--

LOCK TABLES `supervisoes_internato` WRITE;
/*!40000 ALTER TABLE `supervisoes_internato` DISABLE KEYS */;
/*!40000 ALTER TABLE `supervisoes_internato` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tarefas`
--

DROP TABLE IF EXISTS `tarefas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tarefas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `aula_id` bigint unsigned NOT NULL,
  `titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `data_limite` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tarefas_aula_id_foreign` (`aula_id`),
  KEY `tarefas_data_limite_index` (`data_limite`),
  CONSTRAINT `tarefas_aula_id_foreign` FOREIGN KEY (`aula_id`) REFERENCES `aulas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tarefas`
--

LOCK TABLES `tarefas` WRITE;
/*!40000 ALTER TABLE `tarefas` DISABLE KEYS */;
INSERT INTO `tarefas` VALUES (1,2,'Trabalho para casa — Português 2','Resolva os exercícios propostos e submeta a sua resposta.','2026-11-19 23:59:00','2026-11-26 14:20:28','2026-11-26 14:20:28'),(2,4,'Trabalho para casa — Português 4','Resolva os exercícios propostos e submeta a sua resposta.','2026-12-05 23:59:00','2026-11-26 14:20:28','2026-11-26 14:20:28'),(3,6,'Trabalho para casa — Matemática 2','Resolva os exercícios propostos e submeta a sua resposta.','2026-11-19 23:59:00','2026-11-26 14:20:29','2026-11-26 14:20:29'),(4,8,'Trabalho para casa — Matemática 4','Resolva os exercícios propostos e submeta a sua resposta.','2026-12-05 23:59:00','2026-11-26 14:20:29','2026-11-26 14:20:29'),(5,10,'Trabalho para casa — Biologia 2','Resolva os exercícios propostos e submeta a sua resposta.','2026-11-19 23:59:00','2026-11-26 14:20:30','2026-11-26 14:20:30'),(6,12,'Trabalho para casa — Biologia 4','Resolva os exercícios propostos e submeta a sua resposta.','2026-12-05 23:59:00','2026-11-26 14:20:30','2026-11-26 14:20:30'),(7,14,'Trabalho para casa — Português 2','Resolva os exercícios propostos e submeta a sua resposta.','2026-11-19 23:59:00','2026-11-26 14:20:31','2026-11-26 14:20:31'),(8,16,'Trabalho para casa — Português 4','Resolva os exercícios propostos e submeta a sua resposta.','2026-12-05 23:59:00','2026-11-26 14:20:31','2026-11-26 14:20:31'),(9,18,'Trabalho para casa — Matemática 2','Resolva os exercícios propostos e submeta a sua resposta.','2026-11-19 23:59:00','2026-11-26 14:20:32','2026-11-26 14:20:32'),(10,20,'Trabalho para casa — Matemática 4','Resolva os exercícios propostos e submeta a sua resposta.','2026-12-05 23:59:00','2026-11-26 14:20:32','2026-11-26 14:20:32'),(11,22,'Trabalho para casa — Biologia 2','Resolva os exercícios propostos e submeta a sua resposta.','2026-11-19 23:59:00','2026-11-26 14:20:33','2026-11-26 14:20:33'),(12,24,'Trabalho para casa — Biologia 4','Resolva os exercícios propostos e submeta a sua resposta.','2026-12-05 23:59:00','2026-11-26 14:20:33','2026-11-26 14:20:33'),(13,26,'Trabalho para casa — Português 2','Resolva os exercícios propostos e submeta a sua resposta.','2026-11-19 23:59:00','2026-11-26 14:20:34','2026-11-26 14:20:34'),(14,28,'Trabalho para casa — Português 4','Resolva os exercícios propostos e submeta a sua resposta.','2026-12-05 23:59:00','2026-11-26 14:20:35','2026-11-26 14:20:35'),(15,30,'Trabalho para casa — Matemática 2','Resolva os exercícios propostos e submeta a sua resposta.','2026-11-19 23:59:00','2026-11-26 14:20:35','2026-11-26 14:20:35'),(16,32,'Trabalho para casa — Matemática 4','Resolva os exercícios propostos e submeta a sua resposta.','2026-12-05 23:59:00','2026-11-26 14:20:35','2026-11-26 14:20:35'),(17,34,'Trabalho para casa — Biologia 2','Resolva os exercícios propostos e submeta a sua resposta.','2026-11-19 23:59:00','2026-11-26 14:20:36','2026-11-26 14:20:36'),(18,36,'Trabalho para casa — Biologia 4','Resolva os exercícios propostos e submeta a sua resposta.','2026-12-05 23:59:00','2026-11-26 14:20:36','2026-11-26 14:20:36'),(19,38,'Trabalho para casa — Português 2','Resolva os exercícios propostos e submeta a sua resposta.','2026-11-19 23:59:00','2026-11-26 14:20:38','2026-11-26 14:20:38'),(20,40,'Trabalho para casa — Português 4','Resolva os exercícios propostos e submeta a sua resposta.','2026-12-05 23:59:00','2026-11-26 14:20:38','2026-11-26 14:20:38'),(21,42,'Trabalho para casa — Matemática 2','Resolva os exercícios propostos e submeta a sua resposta.','2026-11-19 23:59:00','2026-11-26 14:20:38','2026-11-26 14:20:38'),(22,44,'Trabalho para casa — Matemática 4','Resolva os exercícios propostos e submeta a sua resposta.','2026-12-05 23:59:00','2026-11-26 14:20:39','2026-11-26 14:20:39'),(23,46,'Trabalho para casa — Biologia 2','Resolva os exercícios propostos e submeta a sua resposta.','2026-11-19 23:59:00','2026-11-26 14:20:39','2026-11-26 14:20:39'),(24,48,'Trabalho para casa — Biologia 4','Resolva os exercícios propostos e submeta a sua resposta.','2026-12-05 23:59:00','2026-11-26 14:20:39','2026-11-26 14:20:39');
/*!40000 ALTER TABLE `tarefas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tarefas_internas`
--

DROP TABLE IF EXISTS `tarefas_internas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tarefas_internas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `responsavel_id` bigint unsigned NOT NULL,
  `criado_por` bigint unsigned DEFAULT NULL,
  `prioridade` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'normal',
  `prazo` date DEFAULT NULL,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendente',
  `concluida_em` datetime DEFAULT NULL,
  `notas` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tarefas_internas_escola_id_foreign` (`escola_id`),
  KEY `tarefas_internas_responsavel_id_foreign` (`responsavel_id`),
  KEY `tarefas_internas_criado_por_foreign` (`criado_por`),
  CONSTRAINT `tarefas_internas_criado_por_foreign` FOREIGN KEY (`criado_por`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tarefas_internas_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `tarefas_internas_responsavel_id_foreign` FOREIGN KEY (`responsavel_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tarefas_internas`
--

LOCK TABLES `tarefas_internas` WRITE;
/*!40000 ALTER TABLE `tarefas_internas` DISABLE KEYS */;
/*!40000 ALTER TABLE `tarefas_internas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tempos_lectivos`
--

DROP TABLE IF EXISTS `tempos_lectivos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tempos_lectivos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `turno` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `numero` tinyint unsigned NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fim` time NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tempos_lectivos_escola_id_turno_numero_unique` (`escola_id`,`turno`,`numero`),
  CONSTRAINT `tempos_lectivos_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tempos_lectivos`
--

LOCK TABLES `tempos_lectivos` WRITE;
/*!40000 ALTER TABLE `tempos_lectivos` DISABLE KEYS */;
INSERT INTO `tempos_lectivos` VALUES (1,1,'Manhã',1,'07:00:00','07:45:00','2026-11-26 14:20:27','2026-11-26 14:20:27'),(2,1,'Manhã',2,'07:50:00','08:35:00','2026-11-26 14:20:27','2026-11-26 14:20:27'),(3,1,'Manhã',3,'08:40:00','09:25:00','2026-11-26 14:20:27','2026-11-26 14:20:27'),(4,1,'Manhã',4,'09:45:00','10:30:00','2026-11-26 14:20:27','2026-11-26 14:20:27'),(5,1,'Manhã',5,'10:35:00','11:20:00','2026-11-26 14:20:27','2026-11-26 14:20:27'),(6,1,'Manhã',6,'11:25:00','12:10:00','2026-11-26 14:20:27','2026-11-26 14:20:27'),(7,1,'Manhã',7,'12:15:00','13:00:00','2026-11-26 14:20:27','2026-11-26 14:20:27'),(8,1,'Tarde',1,'12:30:00','13:15:00','2026-11-26 14:20:27','2026-11-26 14:20:27'),(9,1,'Tarde',2,'13:20:00','14:05:00','2026-11-26 14:20:27','2026-11-26 14:20:27'),(10,1,'Tarde',3,'14:10:00','14:55:00','2026-11-26 14:20:27','2026-11-26 14:20:27'),(11,1,'Tarde',4,'15:15:00','16:00:00','2026-11-26 14:20:27','2026-11-26 14:20:27'),(12,1,'Tarde',5,'16:05:00','16:50:00','2026-11-26 14:20:27','2026-11-26 14:20:27'),(13,1,'Tarde',6,'16:55:00','17:40:00','2026-11-26 14:20:27','2026-11-26 14:20:27'),(14,1,'Tarde',7,'17:45:00','18:30:00','2026-11-26 14:20:27','2026-11-26 14:20:27'),(15,1,'Noite',1,'17:45:00','18:30:00','2026-11-26 14:20:27','2026-11-26 14:20:27'),(16,1,'Noite',2,'18:35:00','19:20:00','2026-11-26 14:20:27','2026-11-26 14:20:27'),(17,1,'Noite',3,'19:40:00','20:25:00','2026-11-26 14:20:27','2026-11-26 14:20:27'),(18,1,'Noite',4,'20:30:00','21:15:00','2026-11-26 14:20:27','2026-11-26 14:20:27'),(19,1,'Noite',5,'21:20:00','22:05:00','2026-11-26 14:20:27','2026-11-26 14:20:27');
/*!40000 ALTER TABLE `tempos_lectivos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tentativas_questionario`
--

DROP TABLE IF EXISTS `tentativas_questionario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tentativas_questionario` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `questionario_id` bigint unsigned NOT NULL,
  `aluno_id` bigint unsigned NOT NULL,
  `iniciada_em` timestamp NOT NULL,
  `limite_em` timestamp NULL DEFAULT NULL,
  `submetida_em` timestamp NULL DEFAULT NULL,
  `ordem` json DEFAULT NULL,
  `respostas` json DEFAULT NULL,
  `correccoes` json DEFAULT NULL,
  `pontos` decimal(6,2) DEFAULT NULL,
  `total` decimal(6,2) DEFAULT NULL,
  `nota` decimal(4,1) DEFAULT NULL,
  `pendente_correcao` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tentativas_questionario_questionario_id_aluno_id_unique` (`questionario_id`,`aluno_id`),
  KEY `tentativas_questionario_escola_id_foreign` (`escola_id`),
  KEY `tentativas_questionario_aluno_id_foreign` (`aluno_id`),
  CONSTRAINT `tentativas_questionario_aluno_id_foreign` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tentativas_questionario_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `tentativas_questionario_questionario_id_foreign` FOREIGN KEY (`questionario_id`) REFERENCES `questionarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tentativas_questionario`
--

LOCK TABLES `tentativas_questionario` WRITE;
/*!40000 ALTER TABLE `tentativas_questionario` DISABLE KEYS */;
/*!40000 ALTER TABLE `tentativas_questionario` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tipos_ensino`
--

DROP TABLE IF EXISTS `tipos_ensino`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tipos_ensino` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `tipo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tipos_ensino_escola_id_tipo_unique` (`escola_id`,`tipo`),
  CONSTRAINT `tipos_ensino_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tipos_ensino`
--

LOCK TABLES `tipos_ensino` WRITE;
/*!40000 ALTER TABLE `tipos_ensino` DISABLE KEYS */;
INSERT INTO `tipos_ensino` VALUES (1,1,'secundario','2026-11-26 16:08:27','2026-11-26 16:08:27');
/*!40000 ALTER TABLE `tipos_ensino` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transferencias`
--

DROP TABLE IF EXISTS `transferencias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transferencias` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_origem_id` bigint unsigned NOT NULL,
  `escola_destino_id` bigint unsigned NOT NULL,
  `aluno_id` bigint unsigned NOT NULL,
  `matricula_id` bigint unsigned DEFAULT NULL,
  `motivo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pedida',
  `documento_oficial_id` bigint unsigned DEFAULT NULL,
  `pedido_por` bigint unsigned DEFAULT NULL,
  `decidido_por` bigint unsigned DEFAULT NULL,
  `decidido_em` timestamp NULL DEFAULT NULL,
  `resposta` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `aluno_destino_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `transferencias_escola_origem_id_foreign` (`escola_origem_id`),
  KEY `transferencias_escola_destino_id_foreign` (`escola_destino_id`),
  KEY `transferencias_aluno_id_foreign` (`aluno_id`),
  KEY `transferencias_matricula_id_foreign` (`matricula_id`),
  KEY `transferencias_documento_oficial_id_foreign` (`documento_oficial_id`),
  KEY `transferencias_pedido_por_foreign` (`pedido_por`),
  KEY `transferencias_decidido_por_foreign` (`decidido_por`),
  KEY `transferencias_aluno_destino_id_foreign` (`aluno_destino_id`),
  CONSTRAINT `transferencias_aluno_destino_id_foreign` FOREIGN KEY (`aluno_destino_id`) REFERENCES `alunos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transferencias_aluno_id_foreign` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `transferencias_decidido_por_foreign` FOREIGN KEY (`decidido_por`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transferencias_documento_oficial_id_foreign` FOREIGN KEY (`documento_oficial_id`) REFERENCES `documentos_oficiais` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transferencias_escola_destino_id_foreign` FOREIGN KEY (`escola_destino_id`) REFERENCES `entidades` (`id`) ON DELETE CASCADE,
  CONSTRAINT `transferencias_escola_origem_id_foreign` FOREIGN KEY (`escola_origem_id`) REFERENCES `entidades` (`id`) ON DELETE CASCADE,
  CONSTRAINT `transferencias_matricula_id_foreign` FOREIGN KEY (`matricula_id`) REFERENCES `matriculas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transferencias_pedido_por_foreign` FOREIGN KEY (`pedido_por`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transferencias`
--

LOCK TABLES `transferencias` WRITE;
/*!40000 ALTER TABLE `transferencias` DISABLE KEYS */;
/*!40000 ALTER TABLE `transferencias` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `turma_disciplinas`
--

DROP TABLE IF EXISTS `turma_disciplinas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `turma_disciplinas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `turma_id` bigint unsigned NOT NULL,
  `disciplina_id` bigint unsigned NOT NULL,
  `professor_id` bigint unsigned DEFAULT NULL,
  `carga_horaria` tinyint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `turma_disciplinas_turma_id_disciplina_id_unique` (`turma_id`,`disciplina_id`),
  KEY `turma_disciplinas_disciplina_id_foreign` (`disciplina_id`),
  KEY `turma_disciplinas_professor_id_foreign` (`professor_id`),
  CONSTRAINT `turma_disciplinas_disciplina_id_foreign` FOREIGN KEY (`disciplina_id`) REFERENCES `disciplinas` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `turma_disciplinas_professor_id_foreign` FOREIGN KEY (`professor_id`) REFERENCES `professores` (`id`) ON DELETE SET NULL,
  CONSTRAINT `turma_disciplinas_turma_id_foreign` FOREIGN KEY (`turma_id`) REFERENCES `turmas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `turma_disciplinas`
--

LOCK TABLES `turma_disciplinas` WRITE;
/*!40000 ALTER TABLE `turma_disciplinas` DISABLE KEYS */;
INSERT INTO `turma_disciplinas` VALUES (1,1,1,1,4,'2026-11-26 14:20:27','2026-11-26 14:20:27'),(2,1,2,2,3,'2026-11-26 14:20:27','2026-11-26 14:20:27'),(3,1,3,3,4,'2026-11-26 14:20:27','2026-11-26 14:20:27'),(4,1,4,4,3,'2026-11-26 14:20:27','2026-11-26 14:20:27'),(5,1,5,5,3,'2026-11-26 14:20:27','2026-11-26 14:20:27'),(6,1,6,6,3,'2026-11-26 14:20:27','2026-11-26 14:20:27'),(7,1,7,7,2,'2026-11-26 14:20:27','2026-11-26 14:20:27'),(8,1,8,8,2,'2026-11-26 14:20:27','2026-11-26 14:20:27'),(9,1,9,9,2,'2026-11-26 14:20:27','2026-11-26 14:20:27'),(10,1,10,10,2,'2026-11-26 14:20:27','2026-11-26 14:20:27'),(11,1,11,11,2,'2026-11-26 14:20:27','2026-11-26 14:20:27'),(12,1,12,12,2,'2026-11-26 14:20:27','2026-11-26 14:20:27'),(13,2,1,1,4,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(14,2,2,2,3,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(15,2,3,3,4,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(16,2,4,4,3,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(17,2,5,5,3,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(18,2,6,6,3,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(19,2,7,7,2,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(20,2,8,8,2,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(21,2,9,9,2,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(22,2,10,10,2,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(23,2,11,11,2,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(24,2,12,12,2,'2026-11-26 14:20:30','2026-11-26 14:20:30'),(25,3,1,1,4,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(26,3,2,2,3,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(27,3,3,3,4,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(28,3,4,4,3,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(29,3,5,5,3,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(30,3,6,6,3,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(31,3,7,7,2,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(32,3,8,8,2,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(33,3,9,9,2,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(34,3,10,10,2,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(35,3,11,11,2,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(36,3,12,12,2,'2026-11-26 14:20:33','2026-11-26 14:20:33'),(37,4,1,1,4,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(38,4,2,2,3,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(39,4,3,3,4,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(40,4,4,4,3,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(41,4,5,5,3,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(42,4,6,6,3,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(43,4,7,7,2,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(44,4,8,8,2,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(45,4,9,9,2,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(46,4,10,10,2,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(47,4,11,11,2,'2026-11-26 14:20:37','2026-11-26 14:20:37'),(48,4,12,12,2,'2026-11-26 14:20:37','2026-11-26 14:20:37');
/*!40000 ALTER TABLE `turma_disciplinas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `turmas`
--

DROP TABLE IF EXISTS `turmas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `turmas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `ano_lectivo_id` bigint unsigned NOT NULL,
  `nome` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `classe` tinyint unsigned NOT NULL,
  `turno` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sala` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `turmas_ano_lectivo_id_nome_unique` (`ano_lectivo_id`,`nome`),
  KEY `turmas_escola_id_foreign` (`escola_id`),
  CONSTRAINT `turmas_ano_lectivo_id_foreign` FOREIGN KEY (`ano_lectivo_id`) REFERENCES `anos_lectivos` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `turmas_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `turmas`
--

LOCK TABLES `turmas` WRITE;
/*!40000 ALTER TABLE `turmas` DISABLE KEYS */;
INSERT INTO `turmas` VALUES (1,1,1,'10ª A',10,'Manhã','Sala 1','2026-11-26 14:20:27','2026-11-26 14:20:27'),(2,1,1,'10ª B',10,'Tarde','Sala 2','2026-11-26 14:20:30','2026-11-26 14:20:30'),(3,1,1,'11ª A',11,'Manhã','Sala 3','2026-11-26 14:20:33','2026-11-26 14:20:33'),(4,1,1,'12ª A',12,'Tarde','Sala 4','2026-11-26 14:20:37','2026-11-26 14:20:37');
/*!40000 ALTER TABLE `turmas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tutorias_caa`
--

DROP TABLE IF EXISTS `tutorias_caa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tutorias_caa` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `disciplina_id` bigint unsigned DEFAULT NULL,
  `classe` tinyint unsigned DEFAULT NULL,
  `tipo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'tutoria',
  `tema` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `data` date NOT NULL,
  `hora_inicio` time DEFAULT NULL,
  `hora_fim` time DEFAULT NULL,
  `local` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tutor` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tutorias_caa_escola_id_foreign` (`escola_id`),
  KEY `tutorias_caa_disciplina_id_foreign` (`disciplina_id`),
  CONSTRAINT `tutorias_caa_disciplina_id_foreign` FOREIGN KEY (`disciplina_id`) REFERENCES `disciplinas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tutorias_caa_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tutorias_caa`
--

LOCK TABLES `tutorias_caa` WRITE;
/*!40000 ALTER TABLE `tutorias_caa` DISABLE KEYS */;
/*!40000 ALTER TABLE `tutorias_caa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `entidade_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `foto_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_entidade_id_foreign` (`entidade_id`),
  CONSTRAINT `users_entidade_id_foreign` FOREIGN KEY (`entidade_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=114 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,NULL,'Administrador','admin@siga.test',NULL,NULL,'2026-11-26 14:20:25','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'pnkW1Z4IqlWKRxCApecIt1WnVXZPgeohfImmFt89dFzRbSSTrzUu2dfEpzCM','2026-11-26 14:20:25','2026-11-26 14:20:25'),(2,1,'Administrador da Escola','admin.escola@siga.test',NULL,NULL,NULL,'$2y$12$JjM1CLDtQbf9lYqIkhllr.VUd1Vri3kItP1tnaxBV8HnSpSQyUPqy',1,'xgmjMXdPPSMq5votgnCqF076xSowburq86MKoHmgndza8wizsaHxX2GzREaJ','2026-11-26 14:20:26','2026-11-26 14:20:26'),(3,1,'Directora da Escola','director@siga.test',NULL,NULL,NULL,'$2y$12$2QHCQCbZ2VvT294YKs1DQu9KlMMJeQYBwGBVAmAtMo8kAsECjCpxC',1,'PWW8wtjOMeQUNK9aptUgV7olrjBXSMvKWMGYu6qmT35A6S8JUJNzTDPb5nFL','2026-11-26 14:20:26','2026-11-26 14:20:26'),(4,1,'Secretaria Académica','secretaria@siga.test',NULL,NULL,'2026-11-26 14:20:26','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'FtouJgpIKj','2026-11-26 14:20:26','2026-11-26 14:20:26'),(5,2,'Administrador da Rede','rede@siga.test',NULL,NULL,NULL,'$2y$12$w3q40smNOG3zyUld5WhdyOqH1otJmj/gbxRaT.p75WUdzflqMPyaS',1,NULL,'2026-11-26 14:20:26','2026-11-26 14:20:26'),(6,2,'Supervisor da Rede','supervisor@siga.test',NULL,NULL,'2026-11-26 14:20:26','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'NQMJOx3prD','2026-11-26 14:20:26','2026-11-26 14:20:26'),(7,3,'Administrador da Escola de Boane','admin.boane@siga.test',NULL,NULL,NULL,'$2y$12$0s.O2YFUVdrTiwAVUbIW2O43KO3olzZpK3UomfbRxUPdUjANkY/Je',1,NULL,'2026-11-26 14:20:27','2026-11-26 14:20:27'),(8,1,'Tomás Muianga','prof.1@siga.test',NULL,NULL,'2026-11-26 14:20:27','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'bfk7kp0sYj','2026-11-26 14:20:27','2026-11-26 14:20:27'),(9,1,'Beatriz Sitoe','prof.2@siga.test',NULL,NULL,'2026-11-26 14:20:27','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'wUDrrhs7Ri','2026-11-26 14:20:27','2026-11-26 14:20:27'),(10,1,'Samuel Macuácua','prof.3@siga.test',NULL,NULL,'2026-11-26 14:20:27','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'8ZnL4siQdW','2026-11-26 14:20:27','2026-11-26 14:20:27'),(11,1,'Hortência Uamusse','prof.4@siga.test',NULL,NULL,'2026-11-26 14:20:27','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'TLjsLosAYG','2026-11-26 14:20:27','2026-11-26 14:20:27'),(12,1,'Valter Tembe','prof.5@siga.test',NULL,NULL,'2026-11-26 14:20:27','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'uV5L1tIGbu','2026-11-26 14:20:27','2026-11-26 14:20:27'),(13,1,'Celeste Mucavele','professor@siga.test',NULL,NULL,'2026-11-26 14:20:27','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'exwMNehMtT7GHvOGTQU185guafsP4IbTHu1FxTZPlBzyIN4DBpGEmWSBwXQl','2026-11-26 14:20:27','2026-11-26 14:20:27'),(14,1,'Inácio Novela','prof.7@siga.test',NULL,NULL,'2026-11-26 14:20:27','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'PPocKrafUo','2026-11-26 14:20:27','2026-11-26 14:20:27'),(15,1,'Rosa Cossa','prof.8@siga.test',NULL,NULL,'2026-11-26 14:20:27','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'mO5kIRBMBW','2026-11-26 14:20:27','2026-11-26 14:20:27'),(16,1,'Carlos Tembe','prof.9@siga.test',NULL,NULL,'2026-11-26 14:20:27','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'Y3OC9nypu7','2026-11-26 14:20:27','2026-11-26 14:20:27'),(17,1,'Palmira Chissano','prof.10@siga.test',NULL,NULL,'2026-11-26 14:20:27','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'XC1yOcua1c','2026-11-26 14:20:27','2026-11-26 14:20:27'),(18,1,'Tomás Sitoe','prof.11@siga.test',NULL,NULL,'2026-11-26 14:20:27','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'WzVmPxO5Jm','2026-11-26 14:20:27','2026-11-26 14:20:27'),(19,1,'Telma Sitoe','prof.12@siga.test',NULL,NULL,'2026-11-26 14:20:27','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'jXvNBbHTvt','2026-11-26 14:20:27','2026-11-26 14:20:27'),(20,1,'Felismina Machava Matsinhe','aluno@siga.test',NULL,NULL,'2026-11-26 14:20:27','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'3kRTVoTVfb','2026-11-26 14:20:27','2026-11-26 14:20:27'),(21,1,'Hélder Machava Macuácua','aluno.20260002@siga.test',NULL,NULL,'2026-11-26 14:20:27','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'I5aCf19Nqv','2026-11-26 14:20:27','2026-11-26 14:20:27'),(22,1,'Graça Nhantumbo Macuácua','aluno.20260003@siga.test',NULL,NULL,'2026-11-26 14:20:27','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'OsxEwXo7rt','2026-11-26 14:20:27','2026-11-26 14:20:27'),(23,1,'Carlos Nhantumbo Cossa','aluno.20260004@siga.test',NULL,NULL,'2026-11-26 14:20:27','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'druJxCKjoM','2026-11-26 14:20:27','2026-11-26 14:20:27'),(24,1,'Celeste Sitoe Tembe','aluno.20260005@siga.test',NULL,NULL,'2026-11-26 14:20:27','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'lhDRZO3fAa','2026-11-26 14:20:27','2026-11-26 14:20:27'),(25,1,'Celso Mucavele Matsinhe','aluno.20260006@siga.test',NULL,NULL,'2026-11-26 14:20:27','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'fj6Lmqyhyt','2026-11-26 14:20:27','2026-11-26 14:20:27'),(26,1,'Sónia Muianga Cossa','aluno.20260007@siga.test',NULL,NULL,'2026-11-26 14:20:27','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'EbXLStnJyo','2026-11-26 14:20:27','2026-11-26 14:20:27'),(27,1,'Manuel Chissano Macuácua','aluno.20260008@siga.test',NULL,NULL,'2026-11-26 14:20:27','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'v2wDOkDnGj','2026-11-26 14:20:27','2026-11-26 14:20:27'),(28,1,'Marta Zimba Zimba','aluno.20260009@siga.test',NULL,NULL,'2026-11-26 14:20:27','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'v9nhTlE75W','2026-11-26 14:20:27','2026-11-26 14:20:27'),(29,1,'Edson Cossa Bila','aluno.20260010@siga.test',NULL,NULL,'2026-11-26 14:20:28','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'QDAYiEdeL2','2026-11-26 14:20:28','2026-11-26 14:20:28'),(30,1,'Palmira Matsinhe Novela','aluno.20260011@siga.test',NULL,NULL,'2026-11-26 14:20:28','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'fiBk7hRqeS','2026-11-26 14:20:28','2026-11-26 14:20:28'),(31,1,'Zacarias Chambal Zimba','aluno.20260012@siga.test',NULL,NULL,'2026-11-26 14:20:28','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'wvGsOpTrOW','2026-11-26 14:20:28','2026-11-26 14:20:28'),(32,1,'Isabel Tembe Machava','aluno.20260013@siga.test',NULL,NULL,'2026-11-26 14:20:28','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'Z8nCV16lgS','2026-11-26 14:20:28','2026-11-26 14:20:28'),(33,1,'Celso Mabunda Muianga','aluno.20260014@siga.test',NULL,NULL,'2026-11-26 14:20:28','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'gcG3hqyKJD','2026-11-26 14:20:28','2026-11-26 14:20:28'),(34,1,'Telma Mondlane Tembe','aluno.20260015@siga.test',NULL,NULL,'2026-11-26 14:20:28','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'8tDsV1ldS9','2026-11-26 14:20:28','2026-11-26 14:20:28'),(35,1,'Valter Mucavele Cossa','aluno.20260016@siga.test',NULL,NULL,'2026-11-26 14:20:28','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'TEwtUPDmUm','2026-11-26 14:20:28','2026-11-26 14:20:28'),(36,1,'Esperança Sitoe Mondlane','aluno.20260017@siga.test',NULL,NULL,'2026-11-26 14:20:28','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'RScZNHtH8P','2026-11-26 14:20:28','2026-11-26 14:20:28'),(37,1,'Edson Cumbe Cossa','aluno.20260018@siga.test',NULL,NULL,'2026-11-26 14:20:28','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'4onIgYgG5Q','2026-11-26 14:20:28','2026-11-26 14:20:28'),(38,1,'Sónia Cumbe Sitoe','aluno.20260019@siga.test',NULL,NULL,'2026-11-26 14:20:28','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'iCWCtYmddP','2026-11-26 14:20:28','2026-11-26 14:20:28'),(39,1,'Paulo Cumbe Uamusse','aluno.20260020@siga.test',NULL,NULL,'2026-11-26 14:20:28','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'e80CK3tCL8','2026-11-26 14:20:28','2026-11-26 14:20:28'),(40,1,'Isabel Mucavele Chissano','aluno.20260021@siga.test',NULL,NULL,'2026-11-26 14:20:30','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'798tMWuehu','2026-11-26 14:20:30','2026-11-26 14:20:30'),(41,1,'Paulo Mucavele Machava','aluno.20260022@siga.test',NULL,NULL,'2026-11-26 14:20:30','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'Tv7MMhvSCQ','2026-11-26 14:20:30','2026-11-26 14:20:30'),(42,1,'Isabel Chambal Bila','aluno.20260023@siga.test',NULL,NULL,'2026-11-26 14:20:30','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'tTLzo4uVEj','2026-11-26 14:20:30','2026-11-26 14:20:30'),(43,1,'Rui Cossa Muianga','aluno.20260024@siga.test',NULL,NULL,'2026-11-26 14:20:30','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'bOYTryoRIr','2026-11-26 14:20:30','2026-11-26 14:20:30'),(44,1,'Olga Machava Machava','aluno.20260025@siga.test',NULL,NULL,'2026-11-26 14:20:30','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'y11gpb6csN','2026-11-26 14:20:30','2026-11-26 14:20:30'),(45,1,'Zacarias Machava Chambal','aluno.20260026@siga.test',NULL,NULL,'2026-11-26 14:20:30','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'cm7fEOxAmK','2026-11-26 14:20:30','2026-11-26 14:20:30'),(46,1,'Hortência Bila Mabunda','aluno.20260027@siga.test',NULL,NULL,'2026-11-26 14:20:30','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'Dskr6Ua7Yl','2026-11-26 14:20:30','2026-11-26 14:20:30'),(47,1,'Inácio Nhantumbo Massinga','aluno.20260028@siga.test',NULL,NULL,'2026-11-26 14:20:31','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'8rjLqpKTBY','2026-11-26 14:20:31','2026-11-26 14:20:31'),(48,1,'Esperança Muianga Mucavele','aluno.20260029@siga.test',NULL,NULL,'2026-11-26 14:20:31','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'TDTumtQDGU','2026-11-26 14:20:31','2026-11-26 14:20:31'),(49,1,'Samuel Cumbe Mondlane','aluno.20260030@siga.test',NULL,NULL,'2026-11-26 14:20:31','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'KU4q8y99bZ','2026-11-26 14:20:31','2026-11-26 14:20:31'),(50,1,'Celeste Matsinhe Bila','aluno.20260031@siga.test',NULL,NULL,'2026-11-26 14:20:31','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'rwHf6hP3ZA','2026-11-26 14:20:31','2026-11-26 14:20:31'),(51,1,'Zacarias Muianga Uamusse','aluno.20260032@siga.test',NULL,NULL,'2026-11-26 14:20:31','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'yZz7WISOvK','2026-11-26 14:20:31','2026-11-26 14:20:31'),(52,1,'Isabel Muianga Muianga','aluno.20260033@siga.test',NULL,NULL,'2026-11-26 14:20:31','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'Rq4m1uQZdo','2026-11-26 14:20:31','2026-11-26 14:20:31'),(53,1,'Nelson Zimba Mabunda','aluno.20260034@siga.test',NULL,NULL,'2026-11-26 14:20:31','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'V2mTxtiiUT','2026-11-26 14:20:31','2026-11-26 14:20:31'),(54,1,'Palmira Cossa Langa','aluno.20260035@siga.test',NULL,NULL,'2026-11-26 14:20:31','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'NNstJRXTeH','2026-11-26 14:20:31','2026-11-26 14:20:31'),(55,1,'Edson Nhantumbo Langa','aluno.20260036@siga.test',NULL,NULL,'2026-11-26 14:20:31','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'XWr98SG4Op','2026-11-26 14:20:31','2026-11-26 14:20:31'),(56,1,'Felismina Mabunda Chambal','aluno.20260037@siga.test',NULL,NULL,'2026-11-26 14:20:31','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'J8C53tT5Ih','2026-11-26 14:20:31','2026-11-26 14:20:31'),(57,1,'Paulo Sitoe Macuácua','aluno.20260038@siga.test',NULL,NULL,'2026-11-26 14:20:31','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'AbLrXLkpFv','2026-11-26 14:20:31','2026-11-26 14:20:31'),(58,1,'Isabel Chissano Chissano','aluno.20260039@siga.test',NULL,NULL,'2026-11-26 14:20:31','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'tpcJ7Yh0Ih','2026-11-26 14:20:31','2026-11-26 14:20:31'),(59,1,'Zacarias Chambal Tembe','aluno.20260040@siga.test',NULL,NULL,'2026-11-26 14:20:31','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'cUW3DaUy9A','2026-11-26 14:20:31','2026-11-26 14:20:31'),(60,1,'Isabel Matsinhe Cumbe','aluno.20260041@siga.test',NULL,NULL,'2026-11-26 14:20:33','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'x9D28Ot5Oc','2026-11-26 14:20:33','2026-11-26 14:20:33'),(61,1,'Zacarias Novela Muianga','aluno.20260042@siga.test',NULL,NULL,'2026-11-26 14:20:34','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'wFo64S057R','2026-11-26 14:20:34','2026-11-26 14:20:34'),(62,1,'Sónia Matsinhe Massinga','aluno.20260043@siga.test',NULL,NULL,'2026-11-26 14:20:34','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'WBoYHB6hIP','2026-11-26 14:20:34','2026-11-26 14:20:34'),(63,1,'Celso Mabunda Mucavele','aluno.20260044@siga.test',NULL,NULL,'2026-11-26 14:20:34','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'qo1SpZOzgv','2026-11-26 14:20:34','2026-11-26 14:20:34'),(64,1,'Dércia Langa Langa','aluno.20260045@siga.test',NULL,NULL,'2026-11-26 14:20:34','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'SjJMras9Yc','2026-11-26 14:20:34','2026-11-26 14:20:34'),(65,1,'Carlos Langa Sitoe','aluno.20260046@siga.test',NULL,NULL,'2026-11-26 14:20:34','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'kbUOJxCPMJ','2026-11-26 14:20:34','2026-11-26 14:20:34'),(66,1,'Luísa Chambal Macuácua','aluno.20260047@siga.test',NULL,NULL,'2026-11-26 14:20:34','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'UpfDaSJb7u','2026-11-26 14:20:34','2026-11-26 14:20:34'),(67,1,'Edson Tembe Uamusse','aluno.20260048@siga.test',NULL,NULL,'2026-11-26 14:20:34','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'MjVrmlBAVj','2026-11-26 14:20:34','2026-11-26 14:20:34'),(68,1,'Luísa Nhantumbo Nhantumbo','aluno.20260049@siga.test',NULL,NULL,'2026-11-26 14:20:34','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'AQhynjuF5E','2026-11-26 14:20:34','2026-11-26 14:20:34'),(69,1,'Zacarias Mabunda Langa','aluno.20260050@siga.test',NULL,NULL,'2026-11-26 14:20:34','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'EqDq5xzf9V','2026-11-26 14:20:34','2026-11-26 14:20:34'),(70,1,'Olga Sitoe Uamusse','aluno.20260051@siga.test',NULL,NULL,'2026-11-26 14:20:34','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'cuQV74NWUC','2026-11-26 14:20:34','2026-11-26 14:20:34'),(71,1,'Samuel Cumbe Machava','aluno.20260052@siga.test',NULL,NULL,'2026-11-26 14:20:34','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'GVrXjXXuSX','2026-11-26 14:20:34','2026-11-26 14:20:34'),(72,1,'Celeste Zimba Langa','aluno.20260053@siga.test',NULL,NULL,'2026-11-26 14:20:34','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'nN5xe070ys','2026-11-26 14:20:34','2026-11-26 14:20:34'),(73,1,'Carlos Massinga Novela','aluno.20260054@siga.test',NULL,NULL,'2026-11-26 14:20:34','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'iyCiEhH16b','2026-11-26 14:20:34','2026-11-26 14:20:34'),(74,1,'Sónia Mucavele Sitoe','aluno.20260055@siga.test',NULL,NULL,'2026-11-26 14:20:34','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'U4KmKCFij5','2026-11-26 14:20:34','2026-11-26 14:20:34'),(75,1,'Edson Zimba Zimba','aluno.20260056@siga.test',NULL,NULL,'2026-11-26 14:20:34','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'NtnwGRE7OU','2026-11-26 14:20:34','2026-11-26 14:20:34'),(76,1,'Isabel Cumbe Cossa','aluno.20260057@siga.test',NULL,NULL,'2026-11-26 14:20:34','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'MTq46rQYJ4','2026-11-26 14:20:34','2026-11-26 14:20:34'),(77,1,'Manuel Chissano Mabunda','aluno.20260058@siga.test',NULL,NULL,'2026-11-26 14:20:34','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'MEYlDF7IXr','2026-11-26 14:20:34','2026-11-26 14:20:34'),(78,1,'Esperança Langa Macuácua','aluno.20260059@siga.test',NULL,NULL,'2026-11-26 14:20:34','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'eISzcWlOAN','2026-11-26 14:20:34','2026-11-26 14:20:34'),(79,1,'Gildo Muianga Mondlane','aluno.20260060@siga.test',NULL,NULL,'2026-11-26 14:20:34','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'SJ4vn0jpls','2026-11-26 14:20:34','2026-11-26 14:20:34'),(80,1,'Palmira Tembe Uamusse','aluno.20260061@siga.test',NULL,NULL,'2026-11-26 14:20:37','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'YOM4f1Iuoh','2026-11-26 14:20:37','2026-11-26 14:20:37'),(81,1,'Celso Chambal Cossa','aluno.20260062@siga.test',NULL,NULL,'2026-11-26 14:20:37','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'5YQUjEYVlF','2026-11-26 14:20:37','2026-11-26 14:20:37'),(82,1,'Hortência Cumbe Cumbe','aluno.20260063@siga.test',NULL,NULL,'2026-11-26 14:20:37','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'SqjGmCHC6U','2026-11-26 14:20:37','2026-11-26 14:20:37'),(83,1,'Nelson Matsinhe Zimba','aluno.20260064@siga.test',NULL,NULL,'2026-11-26 14:20:37','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'PkoP4vT5NF','2026-11-26 14:20:37','2026-11-26 14:20:37'),(84,1,'Sónia Langa Uamusse','aluno.20260065@siga.test',NULL,NULL,'2026-11-26 14:20:37','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'a1H2j1XLWo','2026-11-26 14:20:37','2026-11-26 14:20:37'),(85,1,'Carlos Mabunda Nhantumbo','aluno.20260066@siga.test',NULL,NULL,'2026-11-26 14:20:37','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'qAFnTZ7VI5','2026-11-26 14:20:37','2026-11-26 14:20:37'),(86,1,'Dércia Tembe Cossa','aluno.20260067@siga.test',NULL,NULL,'2026-11-26 14:20:37','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'01Cp59Gc3o','2026-11-26 14:20:37','2026-11-26 14:20:37'),(87,1,'Rui Chissano Tembe','aluno.20260068@siga.test',NULL,NULL,'2026-11-26 14:20:37','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'ymm1KntNmU','2026-11-26 14:20:37','2026-11-26 14:20:37'),(88,1,'Albertina Sitoe Mondlane','aluno.20260069@siga.test',NULL,NULL,'2026-11-26 14:20:37','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'0uUxAoCMoq','2026-11-26 14:20:37','2026-11-26 14:20:37'),(89,1,'Tomás Langa Machava','aluno.20260070@siga.test',NULL,NULL,'2026-11-26 14:20:37','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'xa6EWwcLeT','2026-11-26 14:20:37','2026-11-26 14:20:37'),(90,1,'Graça Cumbe Sitoe','aluno.20260071@siga.test',NULL,NULL,'2026-11-26 14:20:37','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'leYjMjy9KY','2026-11-26 14:20:37','2026-11-26 14:20:37'),(91,1,'Samuel Mondlane Nhantumbo','aluno.20260072@siga.test',NULL,NULL,'2026-11-26 14:20:37','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'XtiKEwrqdx','2026-11-26 14:20:37','2026-11-26 14:20:37'),(92,1,'Luísa Cossa Machava','aluno.20260073@siga.test',NULL,NULL,'2026-11-26 14:20:37','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'iHcmrm4iOA','2026-11-26 14:20:37','2026-11-26 14:20:37'),(93,1,'Valter Uamusse Langa','aluno.20260074@siga.test',NULL,NULL,'2026-11-26 14:20:37','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'TqtN1NkWUE','2026-11-26 14:20:37','2026-11-26 14:20:37'),(94,1,'Esperança Chambal Chambal','aluno.20260075@siga.test',NULL,NULL,'2026-11-26 14:20:37','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'3io0liV3Xb','2026-11-26 14:20:37','2026-11-26 14:20:37'),(95,1,'Jaime Chissano Mucavele','aluno.20260076@siga.test',NULL,NULL,'2026-11-26 14:20:37','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'rv5zdrt6ui','2026-11-26 14:20:37','2026-11-26 14:20:37'),(96,1,'Sónia Massinga Mabunda','aluno.20260077@siga.test',NULL,NULL,'2026-11-26 14:20:37','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'V00txrIP6g','2026-11-26 14:20:37','2026-11-26 14:20:37'),(97,1,'Valter Nhantumbo Langa','aluno.20260078@siga.test',NULL,NULL,'2026-11-26 14:20:37','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'PRLjuZsYi4','2026-11-26 14:20:37','2026-11-26 14:20:37'),(98,1,'Graça Langa Uamusse','aluno.20260079@siga.test',NULL,NULL,'2026-11-26 14:20:37','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'hOJH7fqD62','2026-11-26 14:20:37','2026-11-26 14:20:37'),(99,1,'Manuel Zimba Chambal','aluno.20260080@siga.test',NULL,NULL,'2026-11-26 14:20:37','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'diwaCwWptq','2026-11-26 14:20:37','2026-11-26 14:20:37'),(100,1,'Ernesto Macuácua','encarregado@siga.test',NULL,NULL,'2026-11-26 14:20:43','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'ytL7itg6wD','2026-11-26 14:20:43','2026-11-26 14:20:43'),(101,1,'Tesoureira da Escola','tesoureiro@siga.test',NULL,NULL,'2026-11-26 14:20:43','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'aLGSs0wIh7','2026-11-26 14:20:43','2026-11-26 14:20:43'),(102,1,'Contabilista','contabilista@siga.test',NULL,NULL,'2026-11-26 14:20:43','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'i4iBXuDHz5','2026-11-26 14:20:43','2026-11-26 14:20:43'),(103,1,'Técnico de Recursos Humanos','rh@siga.test',NULL,NULL,'2026-11-26 14:20:43','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'ApfgTwL7qA','2026-11-26 14:20:43','2026-11-26 14:20:43'),(104,1,'Porteiro','porteiro@siga.test',NULL,NULL,'2026-11-26 14:20:43','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'VdXcGNTtLM','2026-11-26 14:20:43','2026-11-26 14:20:43'),(105,1,'Bibliotecária','biblioteca@siga.test',NULL,NULL,'2026-11-26 14:20:43','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'qNJSQ1VLaG','2026-11-26 14:20:43','2026-11-26 14:20:43'),(106,1,'Recepcionista','recepcao@siga.test',NULL,NULL,'2026-11-26 14:20:43','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'tms2JpEpyr','2026-11-26 14:20:43','2026-11-26 14:20:43'),(107,1,'Gestor de Transportes','transporte@siga.test',NULL,NULL,'2026-11-26 14:20:43','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'XOekGMxejp','2026-11-26 14:20:43','2026-11-26 14:20:43'),(108,1,'Motorista','motorista@siga.test',NULL,NULL,'2026-11-26 14:20:43','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'Y7faVVRjXq','2026-11-26 14:20:43','2026-11-26 14:20:43'),(109,1,'Coordenadora de Actividades','actividades@siga.test',NULL,NULL,'2026-11-26 14:20:43','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'VJsnScsa2P','2026-11-26 14:20:43','2026-11-26 14:20:43'),(110,1,'Responsável pelo Refeitório','refeitorio@siga.test',NULL,NULL,'2026-11-26 14:20:43','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'sPrxVPaj6w','2026-11-26 14:20:43','2026-11-26 14:20:43'),(111,1,'Enfermeira Escolar','saude@siga.test',NULL,NULL,'2026-11-26 14:20:43','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'sazaoNNh1L','2026-11-26 14:20:43','2026-11-26 14:20:43'),(112,1,'Responsável Disciplinar','disciplina@siga.test',NULL,NULL,'2026-11-26 14:20:43','$2y$12$n/l9zXbAPi3s/1sPr6TEK.NheKOD1sEp45Xg/4qc0omYlcz0QsiDK',1,'NvFZe1wn5s','2026-11-26 14:20:43','2026-11-26 14:20:43'),(113,3,'Biriathy Injaua','injaua@gmail.com',NULL,NULL,NULL,'$2y$12$5oMVMC0/.CPQrOxpbD.P9uxw2kn5SB.u0etHNh67wSDXznqrTe6sC',1,'HnSeEqGztaXRc4KaOa88S0EYMRhI4m3kYI3kisHkN7XHQiTWDQviyhwZu52a','2026-11-26 14:35:17','2026-11-26 14:35:17');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vacinas_alunos`
--

DROP TABLE IF EXISTS `vacinas_alunos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vacinas_alunos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `aluno_id` bigint unsigned NOT NULL,
  `vacina` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dose` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data` date DEFAULT NULL,
  `observacoes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `vacinas_alunos_escola_id_foreign` (`escola_id`),
  KEY `vacinas_alunos_aluno_id_foreign` (`aluno_id`),
  CONSTRAINT `vacinas_alunos_aluno_id_foreign` FOREIGN KEY (`aluno_id`) REFERENCES `alunos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `vacinas_alunos_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vacinas_alunos`
--

LOCK TABLES `vacinas_alunos` WRITE;
/*!40000 ALTER TABLE `vacinas_alunos` DISABLE KEYS */;
/*!40000 ALTER TABLE `vacinas_alunos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vagas`
--

DROP TABLE IF EXISTS `vagas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vagas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cargo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `requisitos` text COLLATE utf8mb4_unicode_ci,
  `quantidade` smallint unsigned NOT NULL DEFAULT '1',
  `data_limite` date DEFAULT NULL,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aberta',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `vagas_escola_id_foreign` (`escola_id`),
  CONSTRAINT `vagas_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vagas`
--

LOCK TABLES `vagas` WRITE;
/*!40000 ALTER TABLE `vagas` DISABLE KEYS */;
INSERT INTO `vagas` VALUES (1,1,'Professor de Física (contratado)','Professor',NULL,NULL,1,'2026-12-16','aberta','2026-11-26 14:20:48','2026-11-26 14:20:48');
/*!40000 ALTER TABLE `vagas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `viaturas`
--

DROP TABLE IF EXISTS `viaturas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `viaturas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `escola_id` bigint unsigned NOT NULL,
  `matricula` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `marca` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `modelo` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lotacao` smallint unsigned NOT NULL,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'operacional',
  `seguro_valido_ate` date DEFAULT NULL,
  `inspeccao_valida_ate` date DEFAULT NULL,
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `viaturas_escola_id_matricula_unique` (`escola_id`,`matricula`),
  CONSTRAINT `viaturas_escola_id_foreign` FOREIGN KEY (`escola_id`) REFERENCES `entidades` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `viaturas`
--

LOCK TABLES `viaturas` WRITE;
/*!40000 ALTER TABLE `viaturas` DISABLE KEYS */;
INSERT INTO `viaturas` VALUES (1,1,'AAB-123-MP','Toyota','Coaster',28,'operacional','2026-12-16','2027-04-26',NULL,'2026-11-26 14:20:48','2026-11-26 14:20:48');
/*!40000 ALTER TABLE `viaturas` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-26 21:51:44
