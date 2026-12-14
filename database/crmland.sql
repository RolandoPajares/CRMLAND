-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: crmland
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
-- Current Database: `crmland`
--

/*!40000 DROP DATABASE IF EXISTS `crmland`*/;

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `crmland` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `crmland`;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `actor_user_id` bigint(20) unsigned DEFAULT NULL,
  `actor_name` varchar(160) DEFAULT NULL,
  `action` varchar(120) NOT NULL,
  `module` varchar(80) DEFAULT NULL,
  `entity_type` varchar(80) NOT NULL,
  `entity_id` bigint(20) unsigned DEFAULT NULL,
  `description` text NOT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `ip_address` varchar(64) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `request_id` varchar(64) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `audit_logs_actor_user_id_foreign` (`actor_user_id`),
  KEY `audit_logs_entity_type_entity_id_index` (`entity_type`,`entity_id`),
  KEY `audit_logs_action_index` (`action`),
  KEY `audit_logs_module_index` (`module`),
  KEY `audit_logs_request_id_index` (`request_id`),
  KEY `audit_logs_created_at_index` (`created_at`),
  CONSTRAINT `audit_logs_actor_user_id_foreign` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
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
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
INSERT INTO `cache` VALUES ('crmland-cache-72d916eafdaff0f60f46d3012b03e7a4','i:1;',1796004384),('crmland-cache-72d916eafdaff0f60f46d3012b03e7a4:timer','i:1796004384;',1796004384),('crmland-cache-971ffb02de1967c236549cd05d341e91','i:1;',1797141098),('crmland-cache-971ffb02de1967c236549cd05d341e91:timer','i:1797141098;',1797141098),('crmland-cache-aquiles|::1','i:1;',1797141087),('crmland-cache-aquiles|::1:timer','i:1797141087;',1797141087),('crmland-cache-da4b9237bacccdf19c0760cab7aec4a8359010b0','i:2;',1797141068),('crmland-cache-da4b9237bacccdf19c0760cab7aec4a8359010b0:timer','i:1797141068;',1797141068),('crmland-cache-ed576ff2ad96a5bb9d8c499fa16711dc','i:1;',1797141087),('crmland-cache-ed576ff2ad96a5bb9d8c499fa16711dc:timer','i:1797141087;',1797141087);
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
  `expiration` bigint(20) NOT NULL,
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
-- Table structure for table `commissions`
--

DROP TABLE IF EXISTS `commissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `commissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sale_id` bigint(20) unsigned NOT NULL,
  `advisor_user_id` bigint(20) unsigned DEFAULT NULL,
  `percentage` decimal(6,3) NOT NULL DEFAULT 0.000,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `currency` char(3) NOT NULL DEFAULT 'PEN',
  `status` varchar(30) NOT NULL DEFAULT 'PENDING',
  `approved_by_user_id` bigint(20) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `commissions_sale_id_unique` (`sale_id`),
  KEY `commissions_advisor_user_id_foreign` (`advisor_user_id`),
  KEY `commissions_approved_by_user_id_foreign` (`approved_by_user_id`),
  KEY `commissions_status_index` (`status`),
  CONSTRAINT `commissions_advisor_user_id_foreign` FOREIGN KEY (`advisor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `commissions_approved_by_user_id_foreign` FOREIGN KEY (`approved_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `commissions_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `commissions`
--

LOCK TABLES `commissions` WRITE;
/*!40000 ALTER TABLE `commissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `commissions` ENABLE KEYS */;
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
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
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
-- Table structure for table `follow_ups`
--

DROP TABLE IF EXISTS `follow_ups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `follow_ups` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `lead_id` bigint(20) unsigned NOT NULL,
  `assigned_user_id` bigint(20) unsigned DEFAULT NULL,
  `type` varchar(30) NOT NULL,
  `scheduled_at` datetime NOT NULL,
  `note` text DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'PENDING',
  `priority` varchar(30) NOT NULL DEFAULT 'NORMAL',
  `completed_at` datetime DEFAULT NULL,
  `completed_by_user_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `follow_ups_lead_id_foreign` (`lead_id`),
  KEY `follow_ups_completed_by_user_id_foreign` (`completed_by_user_id`),
  KEY `follow_ups_assigned_user_id_status_scheduled_at_index` (`assigned_user_id`,`status`,`scheduled_at`),
  KEY `follow_ups_scheduled_at_index` (`scheduled_at`),
  KEY `follow_ups_status_index` (`status`),
  KEY `follow_ups_priority_index` (`priority`),
  CONSTRAINT `follow_ups_assigned_user_id_foreign` FOREIGN KEY (`assigned_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `follow_ups_completed_by_user_id_foreign` FOREIGN KEY (`completed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `follow_ups_lead_id_foreign` FOREIGN KEY (`lead_id`) REFERENCES `leads` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `follow_ups`
--

LOCK TABLES `follow_ups` WRITE;
/*!40000 ALTER TABLE `follow_ups` DISABLE KEYS */;
/*!40000 ALTER TABLE `follow_ups` ENABLE KEYS */;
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
  `attempts` smallint(5) unsigned NOT NULL,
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
-- Table structure for table `lead_activities`
--

DROP TABLE IF EXISTS `lead_activities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lead_activities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `lead_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `type` varchar(80) NOT NULL,
  `title` varchar(180) NOT NULL,
  `description` text DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lead_activities_lead_id_foreign` (`lead_id`),
  KEY `lead_activities_user_id_foreign` (`user_id`),
  KEY `lead_activities_created_at_index` (`created_at`),
  KEY `lead_activities_type_index` (`type`),
  CONSTRAINT `lead_activities_lead_id_foreign` FOREIGN KEY (`lead_id`) REFERENCES `leads` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lead_activities_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lead_activities`
--

LOCK TABLES `lead_activities` WRITE;
/*!40000 ALTER TABLE `lead_activities` DISABLE KEYS */;
/*!40000 ALTER TABLE `lead_activities` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lead_notes`
--

DROP TABLE IF EXISTS `lead_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lead_notes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `lead_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `content` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lead_notes_lead_id_foreign` (`lead_id`),
  KEY `lead_notes_user_id_foreign` (`user_id`),
  KEY `lead_notes_created_at_index` (`created_at`),
  CONSTRAINT `lead_notes_lead_id_foreign` FOREIGN KEY (`lead_id`) REFERENCES `leads` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lead_notes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lead_notes`
--

LOCK TABLES `lead_notes` WRITE;
/*!40000 ALTER TABLE `lead_notes` DISABLE KEYS */;
/*!40000 ALTER TABLE `lead_notes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lead_properties`
--

DROP TABLE IF EXISTS `lead_properties`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lead_properties` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `lead_id` bigint(20) unsigned NOT NULL,
  `property_id` bigint(20) unsigned NOT NULL,
  `relation_type` varchar(30) NOT NULL DEFAULT 'INTERESTED',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lead_properties_lead_id_property_id_unique` (`lead_id`,`property_id`),
  KEY `lead_properties_property_id_foreign` (`property_id`),
  KEY `lead_properties_created_by_foreign` (`created_by`),
  KEY `lead_properties_relation_type_index` (`relation_type`),
  CONSTRAINT `lead_properties_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lead_properties_lead_id_foreign` FOREIGN KEY (`lead_id`) REFERENCES `leads` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lead_properties_property_id_foreign` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lead_properties`
--

LOCK TABLES `lead_properties` WRITE;
/*!40000 ALTER TABLE `lead_properties` DISABLE KEYS */;
/*!40000 ALTER TABLE `lead_properties` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lead_sources`
--

DROP TABLE IF EXISTS `lead_sources`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lead_sources` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `slug` varchar(80) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lead_sources_slug_unique` (`slug`),
  KEY `lead_sources_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lead_sources`
--

LOCK TABLES `lead_sources` WRITE;
/*!40000 ALTER TABLE `lead_sources` DISABLE KEYS */;
/*!40000 ALTER TABLE `lead_sources` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lead_statuses`
--

DROP TABLE IF EXISTS `lead_statuses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lead_statuses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `slug` varchar(80) NOT NULL,
  `color` varchar(20) DEFAULT NULL,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lead_statuses_slug_unique` (`slug`),
  KEY `lead_statuses_sort_order_index` (`sort_order`),
  KEY `lead_statuses_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lead_statuses`
--

LOCK TABLES `lead_statuses` WRITE;
/*!40000 ALTER TABLE `lead_statuses` DISABLE KEYS */;
/*!40000 ALTER TABLE `lead_statuses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `leads`
--

DROP TABLE IF EXISTS `leads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `leads` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `first_name` varchar(120) NOT NULL,
  `last_name` varchar(120) DEFAULT NULL,
  `full_name` varchar(255) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `source_id` bigint(20) unsigned NOT NULL,
  `status_id` bigint(20) unsigned NOT NULL,
  `assigned_user_id` bigint(20) unsigned DEFAULT NULL,
  `campaign_id` bigint(20) unsigned DEFAULT NULL,
  `district` varchar(120) DEFAULT NULL,
  `property_type` varchar(120) DEFAULT NULL,
  `budget_min` decimal(15,2) DEFAULT NULL,
  `budget_max` decimal(15,2) DEFAULT NULL,
  `budget_currency` char(3) DEFAULT 'PEN',
  `notes` text DEFAULT NULL,
  `entered_at` datetime NOT NULL,
  `last_contact_at` datetime DEFAULT NULL,
  `next_follow_up_at` datetime DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `leads_phone_unique` (`phone`),
  UNIQUE KEY `leads_email_unique` (`email`),
  KEY `leads_source_id_foreign` (`source_id`),
  KEY `leads_status_id_foreign` (`status_id`),
  KEY `leads_assigned_user_id_foreign` (`assigned_user_id`),
  KEY `leads_district_index` (`district`),
  KEY `leads_budget_currency_index` (`budget_currency`),
  KEY `leads_entered_at_index` (`entered_at`),
  KEY `leads_last_contact_at_index` (`last_contact_at`),
  KEY `leads_next_follow_up_at_index` (`next_follow_up_at`),
  KEY `leads_status_index` (`status`),
  CONSTRAINT `leads_assigned_user_id_foreign` FOREIGN KEY (`assigned_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `leads_source_id_foreign` FOREIGN KEY (`source_id`) REFERENCES `lead_sources` (`id`),
  CONSTRAINT `leads_status_id_foreign` FOREIGN KEY (`status_id`) REFERENCES `lead_statuses` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `leads`
--

LOCK TABLES `leads` WRITE;
/*!40000 ALTER TABLE `leads` DISABLE KEYS */;
/*!40000 ALTER TABLE `leads` ENABLE KEYS */;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `navigation_items`
--

DROP TABLE IF EXISTS `navigation_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `navigation_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(120) NOT NULL,
  `area` varchar(30) NOT NULL DEFAULT 'main',
  `type` varchar(20) NOT NULL,
  `parent_id` bigint(20) unsigned DEFAULT NULL,
  `label` varchar(140) NOT NULL,
  `icon` varchar(80) DEFAULT NULL,
  `route_name` varchar(140) DEFAULT NULL,
  `active_pattern` varchar(140) DEFAULT NULL,
  `permission` varchar(120) DEFAULT NULL,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `navigation_items_code_unique` (`code`),
  KEY `navigation_items_parent_id_foreign` (`parent_id`),
  KEY `navigation_items_area_index` (`area`),
  KEY `navigation_items_type_index` (`type`),
  KEY `navigation_items_permission_index` (`permission`),
  KEY `navigation_items_is_active_index` (`is_active`),
  CONSTRAINT `navigation_items_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `navigation_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `navigation_items`
--

LOCK TABLES `navigation_items` WRITE;
/*!40000 ALTER TABLE `navigation_items` DISABLE KEYS */;
INSERT INTO `navigation_items` VALUES (1,'comercial','main','group',NULL,'Comercial','bi-building-gear',NULL,NULL,NULL,10,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(2,'marketing','main','group',NULL,'Marketing','bi-megaphone',NULL,NULL,NULL,20,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(3,'operaciones','main','group',NULL,'Operaciones','bi-briefcase',NULL,NULL,NULL,30,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(4,'administracion','main','group',NULL,'Administración','bi-shield-lock',NULL,NULL,NULL,40,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(5,'gestion-equipo','main','group',NULL,'Gestión de equipo','bi-people',NULL,NULL,NULL,40,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(6,'mi-cuenta','account','group',NULL,'Mi cuenta','bi-person-circle',NULL,NULL,NULL,90,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(7,'captacion','main','section',1,'Captación y clientes','bi-people',NULL,NULL,NULL,10,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(8,'catalogo','main','section',1,'Catálogo inmobiliario','bi-buildings',NULL,NULL,NULL,20,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(9,'campanas','main','section',2,'Campañas, canales, importaciones y reportes','bi-megaphone',NULL,NULL,NULL,10,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(10,'operacion','main','section',3,'Reservas, ventas, contratos, pagos y comisiones','bi-receipt',NULL,NULL,NULL,10,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(11,'admin','main','section',4,'Organización, usuarios, roles, permisos y configuración','bi-shield-check',NULL,NULL,NULL,10,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(12,'equipo','main','section',5,'Usuarios y asignación de asesores','bi-person-gear',NULL,NULL,NULL,10,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(13,'cuenta','account','section',6,'Perfil, preferencias y seguridad','bi-person-circle',NULL,NULL,NULL,10,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(14,'dashboard','main','item',7,'Panel','bi-speedometer2','dashboard','dashboard','dashboard.view',10,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(15,'leads','main','item',7,'Leads / prospectos','bi-people','leads.index','leads.*','leads.view',20,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(16,'follow-ups','main','item',7,'Seguimientos','bi-clipboard-check','follow-ups.index','follow-ups.*','followups.view',30,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(17,'calendar','main','item',7,'Calendario','bi-calendar3','calendar.index','calendar.*','appointments.view',40,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(18,'properties','main','item',8,'Propiedades','bi-buildings','properties.index','properties.*','properties.view',10,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(19,'pipeline','main','item',8,'Pipeline comercial','bi-kanban','pipeline.index','pipeline.*','pipeline.view',20,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(20,'reports','main','item',9,'Reportes','bi-bar-chart','reports.index','reports.*','reports.view',10,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(21,'assistant','main','item',9,'Asistente IA','bi-stars','assistant','assistant','dashboard.view',20,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(22,'reservations','main','item',10,'Reservas','bi-bookmark-star','reservations.index','reservations.*','appointments.view',10,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(23,'sales','main','item',10,'Ventas','bi-cash-stack','sales.index','sales.*','sales.view',20,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(24,'commissions','main','item',10,'Comisiones','bi-wallet2','commissions.index','commissions.*','commissions.view',30,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(25,'users-admin','main','item',11,'Usuarios','bi-person-gear','users.index','users.*','users.create',10,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(26,'roles','main','item',11,'Roles','bi-key','roles.index','roles.*','roles.view',20,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(27,'permissions','main','item',11,'Permisos','bi-shield-check','permissions.index','permissions.*','permissions.view',30,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(28,'settings','main','item',11,'Configuración global','bi-gear','settings.index','settings.*','settings.view',40,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(29,'team-users','main','item',12,'Usuarios','bi-person-gear','users.index','users.*','users.view',10,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(30,'notifications','account','item',13,'Notificaciones','bi-bell','notifications.index','notifications.*','notifications.view',10,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(31,'profile','account','item',13,'Perfil','bi-person-circle','profile.edit','profile.*',NULL,20,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(32,'account-assistant','account','item',13,'Asistente IA','bi-stars','assistant','assistant','dashboard.view',30,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(33,'appearance','account','item',13,'Preferencias','bi-sliders','appearance.edit','appearance.*',NULL,40,1,'2026-11-27 04:58:50','2026-11-27 04:58:50'),(34,'security','account','item',13,'Seguridad','bi-shield-lock','security.edit','security.*',NULL,50,1,'2026-11-27 04:58:50','2026-11-27 04:58:50');
/*!40000 ALTER TABLE `navigation_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `lead_id` bigint(20) unsigned DEFAULT NULL,
  `type` varchar(60) NOT NULL,
  `title` varchar(190) NOT NULL,
  `body` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'UNREAD',
  `created_at` timestamp NULL DEFAULT NULL,
  `read_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_lead_id_foreign` (`lead_id`),
  KEY `notifications_user_id_status_created_at_index` (`user_id`,`status`,`created_at`),
  KEY `notifications_status_index` (`status`),
  CONSTRAINT `notifications_lead_id_foreign` FOREIGN KEY (`lead_id`) REFERENCES `leads` (`id`) ON DELETE SET NULL,
  CONSTRAINT `notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `passkeys`
--

DROP TABLE IF EXISTS `passkeys`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `passkeys` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `credential_id` varchar(255) NOT NULL,
  `credential` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`credential`)),
  `last_used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `passkeys_credential_id_unique` (`credential_id`),
  KEY `passkeys_user_id_index` (`user_id`),
  CONSTRAINT `passkeys_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `passkeys`
--

LOCK TABLES `passkeys` WRITE;
/*!40000 ALTER TABLE `passkeys` DISABLE KEYS */;
/*!40000 ALTER TABLE `passkeys` ENABLE KEYS */;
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
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(140) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `module` varchar(80) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_slug_unique` (`slug`),
  KEY `permissions_module_index` (`module`)
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissions`
--

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,'Ver dashboard','dashboard.view','Ver dashboard','Dashboard','2026-11-27 04:58:50','2026-11-27 04:58:50'),(2,'Ver usuarios','users.view','Ver usuarios','Usuarios','2026-11-27 04:58:50','2026-11-27 04:58:50'),(3,'Crear usuarios','users.create','Crear usuarios','Usuarios','2026-11-27 04:58:50','2026-11-27 04:58:50'),(4,'Editar usuarios','users.edit','Editar usuarios','Usuarios','2026-11-27 04:58:50','2026-11-27 04:58:50'),(5,'Desactivar usuarios','users.disable','Desactivar usuarios','Usuarios','2026-11-27 04:58:50','2026-11-27 04:58:50'),(6,'Reactivar usuarios','users.reactivate','Reactivar usuarios','Usuarios','2026-11-27 04:58:50','2026-11-27 04:58:50'),(7,'Cambiar contrasena de usuarios','users.reset_password','Cambiar contrasena de usuarios','Usuarios','2026-11-27 04:58:50','2026-11-27 04:58:50'),(8,'Asignar rol de usuario','users.assign_role','Asignar rol de usuario','Usuarios','2026-11-27 04:58:50','2026-11-27 04:58:50'),(9,'Ver roles','roles.view','Ver roles','Roles','2026-11-27 04:58:50','2026-11-27 04:58:50'),(10,'Crear roles','roles.create','Crear roles','Roles','2026-11-27 04:58:50','2026-11-27 04:58:50'),(11,'Editar roles','roles.edit','Editar roles','Roles','2026-11-27 04:58:50','2026-11-27 04:58:50'),(12,'Eliminar roles','roles.delete','Eliminar roles','Roles','2026-11-27 04:58:50','2026-11-27 04:58:50'),(13,'Ver permisos','permissions.view','Ver permisos','Permisos','2026-11-27 04:58:50','2026-11-27 04:58:50'),(14,'Ver leads','leads.view','Ver leads','Leads','2026-11-27 04:58:50','2026-11-27 04:58:50'),(15,'Crear leads','leads.create','Crear leads','Leads','2026-11-27 04:58:50','2026-11-27 04:58:50'),(16,'Editar leads','leads.edit','Editar leads','Leads','2026-11-27 04:58:50','2026-11-27 04:58:50'),(17,'Eliminar leads','leads.delete','Eliminar leads','Leads','2026-11-27 04:58:50','2026-11-27 04:58:50'),(18,'Asignar leads','leads.assign','Asignar leads','Leads','2026-11-27 04:58:50','2026-11-27 04:58:50'),(19,'Ver propiedades','properties.view','Ver propiedades','Propiedades','2026-11-27 04:58:50','2026-11-27 04:58:50'),(20,'Crear propiedades','properties.create','Crear propiedades','Propiedades','2026-11-27 04:58:50','2026-11-27 04:58:50'),(21,'Editar propiedades','properties.edit','Editar propiedades','Propiedades','2026-11-27 04:58:50','2026-11-27 04:58:50'),(22,'Desactivar propiedades','properties.disable','Desactivar propiedades','Propiedades','2026-11-27 04:58:50','2026-11-27 04:58:50'),(23,'Subir fotos de propiedades','properties.upload_images','Subir fotos de propiedades','Propiedades','2026-11-27 04:58:50','2026-11-27 04:58:50'),(24,'Eliminar fotos de propiedades','properties.delete_images','Eliminar fotos de propiedades','Propiedades','2026-11-27 04:58:50','2026-11-27 04:58:50'),(25,'Asociar propiedades con leads','properties.assign_lead','Asociar propiedades con leads','Propiedades','2026-11-27 04:58:50','2026-11-27 04:58:50'),(26,'Eliminar propiedades','properties.delete','Eliminar propiedades','Propiedades','2026-11-27 04:58:50','2026-11-27 04:58:50'),(27,'Ver pipeline','pipeline.view','Ver pipeline','Pipeline','2026-11-27 04:58:50','2026-11-27 04:58:50'),(28,'Editar pipeline','pipeline.edit','Editar pipeline','Pipeline','2026-11-27 04:58:50','2026-11-27 04:58:50'),(29,'Ver seguimientos','followups.view','Ver seguimientos','Seguimientos','2026-11-27 04:58:50','2026-11-27 04:58:50'),(30,'Crear seguimientos','followups.create','Crear seguimientos','Seguimientos','2026-11-27 04:58:50','2026-11-27 04:58:50'),(31,'Editar seguimientos','followups.edit','Editar seguimientos','Seguimientos','2026-11-27 04:58:50','2026-11-27 04:58:50'),(32,'Ver notas de leads','notes.view','Ver notas de leads','Notas','2026-11-27 04:58:50','2026-11-27 04:58:50'),(33,'Crear notas de leads','notes.create','Crear notas de leads','Notas','2026-11-27 04:58:50','2026-11-27 04:58:50'),(34,'Editar notas de leads','notes.edit','Editar notas de leads','Notas','2026-11-27 04:58:50','2026-11-27 04:58:50'),(35,'Eliminar notas de leads','notes.delete','Eliminar notas de leads','Notas','2026-11-27 04:58:50','2026-11-27 04:58:50'),(36,'Ver citas','appointments.view','Ver citas','Citas','2026-11-27 04:58:50','2026-11-27 04:58:50'),(37,'Crear citas','appointments.create','Crear citas','Citas','2026-11-27 04:58:50','2026-11-27 04:58:50'),(38,'Editar citas','appointments.edit','Editar citas','Citas','2026-11-27 04:58:50','2026-11-27 04:58:50'),(39,'Ver ventas','sales.view','Ver ventas','Ventas','2026-11-27 04:58:50','2026-11-27 04:58:50'),(40,'Crear ventas','sales.create','Crear ventas','Ventas','2026-11-27 04:58:50','2026-11-27 04:58:50'),(41,'Ver reportes','reports.view','Ver reportes','Reportes','2026-11-27 04:58:50','2026-11-27 04:58:50'),(42,'Ver automatizaciones','automations.view','Ver automatizaciones','Automatizaciones','2026-11-27 04:58:50','2026-11-27 04:58:50'),(43,'Editar automatizaciones','automations.edit','Editar automatizaciones','Automatizaciones','2026-11-27 04:58:50','2026-11-27 04:58:50'),(44,'Ver configuracion','settings.view','Ver configuracion','Configuracion','2026-11-27 04:58:50','2026-11-27 04:58:50'),(45,'Editar configuracion','settings.edit','Editar configuracion','Configuracion','2026-11-27 04:58:50','2026-11-27 04:58:50'),(46,'Ver notificaciones','notifications.view','Ver notificaciones','Notificaciones','2026-11-27 04:58:50','2026-11-27 04:58:50'),(47,'Ver comisiones','commissions.view','Ver comisiones','Comisiones','2026-11-27 04:58:50','2026-11-27 04:58:50'),(48,'Gestionar estados de comisiones','commissions.manage','Gestionar estados de comisiones','Comisiones','2026-11-27 04:58:50','2026-11-27 04:58:50');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pipeline_history`
--

DROP TABLE IF EXISTS `pipeline_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pipeline_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `lead_id` bigint(20) unsigned NOT NULL,
  `from_stage_id` bigint(20) unsigned DEFAULT NULL,
  `to_stage_id` bigint(20) unsigned NOT NULL,
  `changed_by_user_id` bigint(20) unsigned DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pipeline_history_lead_id_foreign` (`lead_id`),
  KEY `pipeline_history_from_stage_id_foreign` (`from_stage_id`),
  KEY `pipeline_history_to_stage_id_foreign` (`to_stage_id`),
  KEY `pipeline_history_changed_by_user_id_foreign` (`changed_by_user_id`),
  KEY `pipeline_history_created_at_index` (`created_at`),
  CONSTRAINT `pipeline_history_changed_by_user_id_foreign` FOREIGN KEY (`changed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pipeline_history_from_stage_id_foreign` FOREIGN KEY (`from_stage_id`) REFERENCES `lead_statuses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pipeline_history_lead_id_foreign` FOREIGN KEY (`lead_id`) REFERENCES `leads` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pipeline_history_to_stage_id_foreign` FOREIGN KEY (`to_stage_id`) REFERENCES `lead_statuses` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pipeline_history`
--

LOCK TABLES `pipeline_history` WRITE;
/*!40000 ALTER TABLE `pipeline_history` DISABLE KEYS */;
/*!40000 ALTER TABLE `pipeline_history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `properties`
--

DROP TABLE IF EXISTS `properties`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `properties` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `title` varchar(180) NOT NULL,
  `description` text DEFAULT NULL,
  `property_type_id` bigint(20) unsigned NOT NULL,
  `operation_type` varchar(20) NOT NULL DEFAULT 'SALE',
  `region` varchar(120) DEFAULT NULL,
  `province` varchar(120) DEFAULT NULL,
  `district` varchar(120) NOT NULL,
  `address` varchar(255) NOT NULL,
  `location_reference` varchar(255) DEFAULT NULL,
  `building_name` varchar(160) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `currency` char(3) NOT NULL DEFAULT 'PEN',
  `area_m2` decimal(10,2) NOT NULL DEFAULT 0.00,
  `built_area_m2` decimal(10,2) DEFAULT NULL,
  `bedrooms` int(10) unsigned DEFAULT NULL,
  `bathrooms` int(10) unsigned DEFAULT NULL,
  `parking_spaces` int(10) unsigned DEFAULT NULL,
  `floors` int(10) unsigned DEFAULT NULL,
  `floor_number` int(10) unsigned DEFAULT NULL,
  `year_built` smallint(5) unsigned DEFAULT NULL,
  `developer` varchar(180) DEFAULT NULL,
  `project_status` varchar(60) DEFAULT NULL,
  `project_type` varchar(60) DEFAULT NULL,
  `total_units` int(10) unsigned DEFAULT NULL,
  `minimum_area` decimal(10,2) DEFAULT NULL,
  `maximum_area` decimal(10,2) DEFAULT NULL,
  `price_from` decimal(15,2) DEFAULT NULL,
  `price_to` decimal(15,2) DEFAULT NULL,
  `project_currency` char(3) DEFAULT NULL,
  `construction_start` date DEFAULT NULL,
  `delivery_date` date DEFAULT NULL,
  `financing` varchar(120) DEFAULT NULL,
  `attributes_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`attributes_json`)),
  `status` varchar(30) NOT NULL DEFAULT 'AVAILABLE',
  `owner_name` varchar(160) DEFAULT NULL,
  `owner_phone` varchar(30) DEFAULT NULL,
  `assigned_user_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `properties_code_unique` (`code`),
  KEY `properties_property_type_id_foreign` (`property_type_id`),
  KEY `properties_assigned_user_id_foreign` (`assigned_user_id`),
  KEY `properties_created_by_foreign` (`created_by`),
  KEY `properties_created_at_index` (`created_at`),
  KEY `properties_operation_type_index` (`operation_type`),
  KEY `properties_district_index` (`district`),
  KEY `properties_price_index` (`price`),
  KEY `properties_project_status_index` (`project_status`),
  KEY `properties_status_index` (`status`),
  CONSTRAINT `properties_assigned_user_id_foreign` FOREIGN KEY (`assigned_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `properties_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `properties_property_type_id_foreign` FOREIGN KEY (`property_type_id`) REFERENCES `property_types` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `properties`
--

LOCK TABLES `properties` WRITE;
/*!40000 ALTER TABLE `properties` DISABLE KEYS */;
/*!40000 ALTER TABLE `properties` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `property_images`
--

DROP TABLE IF EXISTS `property_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `property_images` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `property_id` bigint(20) unsigned NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `storage_key` varchar(500) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `file_size` bigint(20) unsigned NOT NULL,
  `width` int(10) unsigned DEFAULT NULL,
  `height` int(10) unsigned DEFAULT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `property_images_storage_key_unique` (`storage_key`),
  KEY `property_images_property_id_is_primary_sort_order_index` (`property_id`,`is_primary`,`sort_order`),
  CONSTRAINT `property_images_property_id_foreign` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `property_images`
--

LOCK TABLES `property_images` WRITE;
/*!40000 ALTER TABLE `property_images` DISABLE KEYS */;
/*!40000 ALTER TABLE `property_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `property_types`
--

DROP TABLE IF EXISTS `property_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `property_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `slug` varchar(80) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `property_types_slug_unique` (`slug`),
  KEY `property_types_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `property_types`
--

LOCK TABLES `property_types` WRITE;
/*!40000 ALTER TABLE `property_types` DISABLE KEYS */;
/*!40000 ALTER TABLE `property_types` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `property_units`
--

DROP TABLE IF EXISTS `property_units`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `property_units` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `property_id` bigint(20) unsigned NOT NULL,
  `unit_number` varchar(80) NOT NULL,
  `unit_type` varchar(80) DEFAULT NULL,
  `tower` varchar(80) DEFAULT NULL,
  `floor` varchar(40) DEFAULT NULL,
  `area_m2` decimal(10,2) DEFAULT NULL,
  `built_area_m2` decimal(10,2) DEFAULT NULL,
  `bedrooms` int(10) unsigned DEFAULT NULL,
  `bathrooms` int(10) unsigned DEFAULT NULL,
  `parking_spaces` int(10) unsigned DEFAULT NULL,
  `price` decimal(15,2) DEFAULT NULL,
  `currency` char(3) NOT NULL DEFAULT 'PEN',
  `status` varchar(30) NOT NULL DEFAULT 'AVAILABLE',
  `attributes_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`attributes_json`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `property_units_property_id_unit_number_unique` (`property_id`,`unit_number`),
  KEY `property_units_property_id_status_index` (`property_id`,`status`),
  KEY `property_units_status_index` (`status`),
  CONSTRAINT `property_units_property_id_foreign` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `property_units`
--

LOCK TABLES `property_units` WRITE;
/*!40000 ALTER TABLE `property_units` DISABLE KEYS */;
/*!40000 ALTER TABLE `property_units` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reservations`
--

DROP TABLE IF EXISTS `reservations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reservations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) DEFAULT NULL,
  `lead_id` bigint(20) unsigned NOT NULL,
  `property_id` bigint(20) unsigned NOT NULL,
  `operation_type` varchar(20) DEFAULT NULL,
  `channel` varchar(60) DEFAULT NULL,
  `separation_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `currency` char(3) NOT NULL DEFAULT 'PEN',
  `user_id` bigint(20) unsigned NOT NULL,
  `supervisor_user_id` bigint(20) unsigned DEFAULT NULL,
  `branch` varchar(120) DEFAULT NULL,
  `priority` varchar(20) NOT NULL DEFAULT 'NORMAL',
  `requires_approval` tinyint(1) NOT NULL DEFAULT 1,
  `approval_status` varchar(20) NOT NULL DEFAULT 'PENDING',
  `approved_by_user_id` bigint(20) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `reservation_reason` text DEFAULT NULL,
  `payment_method` varchar(80) DEFAULT NULL,
  `payment_bank` varchar(120) DEFAULT NULL,
  `payment_operation` varchar(120) DEFAULT NULL,
  `payment_date` datetime DEFAULT NULL,
  `amount_paid` decimal(15,2) NOT NULL DEFAULT 0.00,
  `payment_status` varchar(20) NOT NULL DEFAULT 'PENDING',
  `payment_observation` text DEFAULT NULL,
  `documents_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`documents_json`)),
  `reserved_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'ACTIVE',
  `idempotency_key` varchar(190) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reservations_idempotency_key_unique` (`idempotency_key`),
  UNIQUE KEY `reservations_code_unique` (`code`),
  KEY `reservations_user_id_foreign` (`user_id`),
  KEY `reservations_property_id_status_index` (`property_id`,`status`),
  KEY `reservations_lead_id_status_index` (`lead_id`,`status`),
  KEY `reservations_expires_at_index` (`expires_at`),
  KEY `reservations_status_index` (`status`),
  KEY `reservations_supervisor_user_id_foreign` (`supervisor_user_id`),
  KEY `reservations_approved_by_user_id_foreign` (`approved_by_user_id`),
  CONSTRAINT `reservations_approved_by_user_id_foreign` FOREIGN KEY (`approved_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `reservations_lead_id_foreign` FOREIGN KEY (`lead_id`) REFERENCES `leads` (`id`),
  CONSTRAINT `reservations_property_id_foreign` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`),
  CONSTRAINT `reservations_supervisor_user_id_foreign` FOREIGN KEY (`supervisor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `reservations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reservations`
--

LOCK TABLES `reservations` WRITE;
/*!40000 ALTER TABLE `reservations` DISABLE KEYS */;
/*!40000 ALTER TABLE `reservations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `role_permissions`
--

DROP TABLE IF EXISTS `role_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role_permissions` (
  `role_id` bigint(20) unsigned NOT NULL,
  `permission_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `role_permissions_permission_id_foreign` (`permission_id`),
  CONSTRAINT `role_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `role_permissions`
--

LOCK TABLES `role_permissions` WRITE;
/*!40000 ALTER TABLE `role_permissions` DISABLE KEYS */;
INSERT INTO `role_permissions` VALUES (1,1,'2026-11-27 04:58:50'),(1,2,'2026-11-27 04:58:50'),(1,3,'2026-11-27 04:58:50'),(1,4,'2026-11-27 04:58:50'),(1,5,'2026-11-27 04:58:50'),(1,6,'2026-11-27 04:58:50'),(1,7,'2026-11-27 04:58:50'),(1,8,'2026-11-27 04:58:50'),(1,9,'2026-11-27 04:58:50'),(1,10,'2026-11-27 04:58:50'),(1,11,'2026-11-27 04:58:50'),(1,12,'2026-11-27 04:58:50'),(1,13,'2026-11-27 04:58:50'),(1,14,'2026-11-27 04:58:50'),(1,15,'2026-11-27 04:58:50'),(1,16,'2026-11-27 04:58:50'),(1,17,'2026-11-27 04:58:50'),(1,18,'2026-11-27 04:58:50'),(1,19,'2026-11-27 04:58:50'),(1,20,'2026-11-27 04:58:50'),(1,21,'2026-11-27 04:58:50'),(1,22,'2026-11-27 04:58:50'),(1,23,'2026-11-27 04:58:50'),(1,24,'2026-11-27 04:58:50'),(1,25,'2026-11-27 04:58:50'),(1,26,'2026-11-27 04:58:50'),(1,27,'2026-11-27 04:58:50'),(1,28,'2026-11-27 04:58:50'),(1,29,'2026-11-27 04:58:50'),(1,30,'2026-11-27 04:58:50'),(1,31,'2026-11-27 04:58:50'),(1,32,'2026-11-27 04:58:50'),(1,33,'2026-11-27 04:58:50'),(1,34,'2026-11-27 04:58:50'),(1,35,'2026-11-27 04:58:50'),(1,36,'2026-11-27 04:58:50'),(1,37,'2026-11-27 04:58:50'),(1,38,'2026-11-27 04:58:50'),(1,39,'2026-11-27 04:58:50'),(1,40,'2026-11-27 04:58:50'),(1,41,'2026-11-27 04:58:50'),(1,42,'2026-11-27 04:58:50'),(1,43,'2026-11-27 04:58:50'),(1,44,'2026-11-27 04:58:50'),(1,45,'2026-11-27 04:58:50'),(1,46,'2026-11-27 04:58:50'),(1,47,'2026-11-27 04:58:50'),(1,48,'2026-11-27 04:58:50');
/*!40000 ALTER TABLE `role_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `slug` varchar(80) NOT NULL,
  `description` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_slug_unique` (`slug`),
  KEY `roles_status_index` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'Administrador','admin','Acceso total a la administracion y configuracion del CRM.','active','2026-11-27 04:49:03','2026-11-27 04:58:50');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales`
--

DROP TABLE IF EXISTS `sales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sales` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `lead_id` bigint(20) unsigned NOT NULL,
  `property_id` bigint(20) unsigned DEFAULT NULL,
  `advisor_user_id` bigint(20) unsigned DEFAULT NULL,
  `source_id` bigint(20) unsigned DEFAULT NULL,
  `pipeline_history_id` bigint(20) unsigned DEFAULT NULL,
  `price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `currency` char(3) NOT NULL DEFAULT 'PEN',
  `sold_at` datetime NOT NULL,
  `origin` varchar(30) NOT NULL DEFAULT 'manual',
  `status` varchar(30) NOT NULL DEFAULT 'REGISTERED',
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sales_pipeline_history_id_unique` (`pipeline_history_id`),
  KEY `sales_property_id_foreign` (`property_id`),
  KEY `sales_advisor_user_id_foreign` (`advisor_user_id`),
  KEY `sales_source_id_foreign` (`source_id`),
  KEY `sales_created_by_foreign` (`created_by`),
  KEY `sales_lead_id_property_id_deleted_at_index` (`lead_id`,`property_id`,`deleted_at`),
  KEY `sales_sold_at_index` (`sold_at`),
  KEY `sales_status_index` (`status`),
  CONSTRAINT `sales_advisor_user_id_foreign` FOREIGN KEY (`advisor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_lead_id_foreign` FOREIGN KEY (`lead_id`) REFERENCES `leads` (`id`),
  CONSTRAINT `sales_pipeline_history_id_foreign` FOREIGN KEY (`pipeline_history_id`) REFERENCES `pipeline_history` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_property_id_foreign` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_source_id_foreign` FOREIGN KEY (`source_id`) REFERENCES `lead_sources` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales`
--

LOCK TABLES `sales` WRITE;
/*!40000 ALTER TABLE `sales` DISABLE KEYS */;
/*!40000 ALTER TABLE `sales` ENABLE KEYS */;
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
INSERT INTO `sessions` VALUES ('a6METeXo23enLzAbQkhVtgkiNxoJIRhUt92TuJr2',1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiI3cjlkVmZjbnR2bkZybFIyekg2VXExTFh1YWMzcnI4TGNHWGhUNGx1IiwidXJsIjpbXSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cL2xvY2FsaG9zdDoxODA4MFwvZHdhMlwvQ1JNTEFORFwvcHVibGljXC9sZWFkcyIsInJvdXRlIjoibGVhZHMuaW5kZXgifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI6MSwicGFzc3dvcmRfaGFzaF93ZWIiOiJmN2E2MDJmMjY3ZTMyZWQ2NmRhNDc1NGY3ZjIyMWQ3NTM1NWJmNWIxNjI0ZmNhMjE0NTdjNGJhNTE5NzViNDMzIn0=',1796005165),('Eur7RT6Oqq9PkwtJsbhZJzq3AhHLt0qf4A74WNru',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.150.0 Chrome/150.0.7871.250 Electron/43.8.13 Safari/537.36','eyJfdG9rZW4iOiJXZmZLeVBlZ1dEMjFmNUtZQmhvY3JWN2JyT3gzTEo1Qmw4YVgzbWtSIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvbG9jYWxob3N0OjE4MDgwXC9kd2EyXC9DUk1MQU5EXC9wdWJsaWNcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9fQ==',1797141027),('KD2kEz6uh6aIyLVGmflQxkSCKyBfrhQ6pnUkTC6v',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; es-ES) WindowsPowerShell/5.1.26100.10248','eyJfdG9rZW4iOiJMa3RDSXBYdk0wbm54RllDTjBnQXMyV2FoUGNDNGx0UTB4VjlYdHU1IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cL2xvY2FsaG9zdDoxODA4MFwvZHdhMlwvQ1JNTEFORFwvcHVibGljXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797140814),('v4DKB5ZvbA0BcXkG9NYWImA8sSDj6BkQyMqkY04T',1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJMRnhvdUVUR1loOWk4c1UyZU5RMUVDVXdtTThYbDJvZTd2MEdBOXU3IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cL2xvY2FsaG9zdDoxODA4MFwvZHdhMlwvQ1JNTEFORFwvcHVibGljXC9kYXNoYm9hcmQiLCJyb3V0ZSI6ImRhc2hib2FyZCJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX0sImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjoxLCJwYXNzd29yZF9oYXNoX3dlYiI6ImY3YTYwMmYyNjdlMzJlZDY2ZGE0NzU0ZjdmMjIxZDc1MzU1YmY1YjE2MjRmY2EyMTQ1N2M0YmE1MTk3NWI0MzMifQ==',1797141041);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `two_factor_secret` text DEFAULT NULL,
  `two_factor_recovery_codes` text DEFAULT NULL,
  `two_factor_confirmed_at` timestamp NULL DEFAULT NULL,
  `username` varchar(80) DEFAULT NULL,
  `role_id` bigint(20) unsigned DEFAULT NULL,
  `supervisor_user_id` bigint(20) unsigned DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `preferences` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`preferences`)),
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `session_version` int(10) unsigned NOT NULL DEFAULT 1,
  `last_login_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_username_unique` (`username`),
  KEY `users_role_id_foreign` (`role_id`),
  KEY `users_supervisor_user_id_foreign` (`supervisor_user_id`),
  KEY `users_status_index` (`status`),
  CONSTRAINT `users_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE SET NULL,
  CONSTRAINT `users_supervisor_user_id_foreign` FOREIGN KEY (`supervisor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Rolando','Rolando@gmail.com','2026-11-27 04:49:03','$argon2id$v=19$m=65536,t=4,p=1$dmd5d2pTQXljWmN0b1kycQ$3aVP+gVG4Hd6/GzucqsJUhIEnZnh6OdXy0CEKyF9WNo',NULL,'2026-11-27 04:49:03','2026-11-27 09:49:30',NULL,NULL,NULL,'Rolando',1,NULL,NULL,NULL,NULL,'active',1,NULL),(2,'Rolando','pajares@gmail.com',NULL,'$argon2id$v=19$m=65536,t=4,p=1$MFN2MXcwbWZ4aklyeGNZbQ$W+x2YWCID38ayXp6Q9RQ9GgPIn6xkrBRbIt+rs+tP/E',NULL,'2026-12-13 10:49:56','2026-12-13 10:49:56',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active',1,NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'crmland'
--

--
-- Dumping routines for database 'crmland'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-13 19:11:40
