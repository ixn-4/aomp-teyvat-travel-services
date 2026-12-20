-- MySQL dump 10.13  Distrib 8.0.19, for Win64 (x86_64)
--
-- Host: localhost    Database: teyvat_tours_db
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
-- Table structure for table `admins`
--

DROP TABLE IF EXISTS `admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admins` (
  `admin_id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `display_name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`admin_id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admins`
--

LOCK TABLES `admins` WRITE;
/*!40000 ALTER TABLE `admins` DISABLE KEYS */;
INSERT INTO `admins` VALUES (2,'zhongli','$2y$10$RD56zvI8HIQwwyG7x6gZq.DCiJmIHzOGSlM1UbMjpUho9n01q/l2S','Zhongli','2026-12-20 21:54:21'),(3,'tts_admin','$2y$10$g3FpNGHE.TkodqMX6UMLWOWia1MHm4hApM7GY4vcxxNTXUFOlPNwy','Ningguang','2026-12-20 22:11:07'),(4,'tts_coordinator','$2y$10$AVdizEMGrYKKyISAXPYkyOJeLQaalsGwoT678fpBL/LJvQW5Y9HMi','Keqing','2026-12-20 22:11:07');
/*!40000 ALTER TABLE `admins` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bookings`
--

DROP TABLE IF EXISTS `bookings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bookings` (
  `booking_id` int NOT NULL AUTO_INCREMENT,
  `package_inquiry_id` int NOT NULL,
  `admin_id` int DEFAULT NULL,
  `remaining_balance` decimal(10,2) NOT NULL,
  `payment_deadline` datetime DEFAULT NULL,
  `booking_status` enum('Pending Payment','Confirmed','Completed','Cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending Payment',
  `booking_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`booking_id`),
  UNIQUE KEY `package_inquiry_id` (`package_inquiry_id`),
  KEY `fk_bookings_admin` (`admin_id`),
  CONSTRAINT `fk_bookings_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`admin_id`),
  CONSTRAINT `fk_bookings_package_inquiry` FOREIGN KEY (`package_inquiry_id`) REFERENCES `package_inquiries` (`package_inquiry_id`)
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bookings`
--

LOCK TABLES `bookings` WRITE;
/*!40000 ALTER TABLE `bookings` DISABLE KEYS */;
INSERT INTO `bookings` VALUES (18,23,3,25000.00,'2027-01-05 23:59:59','Pending Payment','2026-12-02 11:00:00'),(19,24,4,31600.00,'2027-01-20 23:59:59','Pending Payment','2026-12-05 14:30:00'),(20,25,3,21000.00,'2027-02-05 23:59:59','Confirmed','2026-12-06 10:15:00'),(21,26,4,0.00,'2026-10-25 23:59:59','Completed','2026-10-05 16:00:00'),(22,27,3,0.00,NULL,'Cancelled','2026-11-20 13:20:00'),(23,30,3,0.00,'2027-01-20 23:59:59','Confirmed','2026-11-28 15:45:00'),(24,31,4,0.00,NULL,'Cancelled','2026-11-25 09:40:00'),(25,32,4,0.00,NULL,'Cancelled','2026-12-01 11:30:00'),(26,33,3,21000.00,'2027-01-10 23:59:59','Pending Payment','2026-12-18 16:10:00');
/*!40000 ALTER TABLE `bookings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `clients`
--

DROP TABLE IF EXISTS `clients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `clients` (
  `client_id` int NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `age` int NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`client_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clients`
--

LOCK TABLES `clients` WRITE;
/*!40000 ALTER TABLE `clients` DISABLE KEYS */;
INSERT INTO `clients` VALUES (18,'SlackingSky','random.email@email.com','$2y$10$QkvL8RNxEgO8BEYi/.NkIe7TRcxh8ZVrjGvvC/Z5Cd6WFJK6DXokS','09123456789',20,'2026-12-20 21:52:38'),(19,'Althea Reyes','althea.reyes@example.com','$2y$10$V9xGt0TxWUUhlLL1Owqu4.gZLinpGpvKiz80JonaBFG6e25iNaBUy','09171234561',24,'2026-12-20 22:11:07'),(20,'Miguel Santos','miguel.santos@example.com','$2y$10$zaW.CCnapoxFVjCLajIfTOsWPdsq/NjYzbU8FEZRT1WrqvBYgA0DG','09182345672',29,'2026-12-20 22:11:07'),(21,'Camille Navarro','camille.navarro@example.com','$2y$10$Bl41lG6sDXO/644LSadLIeYp92XcpuPUyeSH3NcRb5MpPlo5NqEue','09273456783',26,'2026-12-20 22:11:07'),(22,'Kenji Tan','kenji.tan@example.com','$2y$10$U8gaGpYCuC.RipweHeIc7uNpeIJnCpFnf3HcmkYJnVcsCv5j1gelq','09954567894',32,'2026-12-20 22:11:07');
/*!40000 ALTER TABLE `clients` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `destinations`
--

DROP TABLE IF EXISTS `destinations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `destinations` (
  `destination_id` int NOT NULL AUTO_INCREMENT,
  `nation_name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nation_title` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `banner_image` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`destination_id`),
  UNIQUE KEY `nation_name` (`nation_name`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `destinations`
--

LOCK TABLES `destinations` WRITE;
/*!40000 ALTER TABLE `destinations` DISABLE KEYS */;
INSERT INTO `destinations` VALUES (12,'Mondstadt','City of Freedom','Explore wind-swept plains, medieval stone walls, cider lakes, and bustling taverns in Teyvat\'s pastoral capital of freedom and song.','assets/images/mondstadt-destinations.svg'),(13,'Liyue','Harbor of Contracts','Discover towering karst peaks, golden lantern-lit piers, grand tea houses, and centuries-old mercantile heritage along the eastern coast.','assets/images/liyue-destinations.svg'),(14,'Inazuma','Nation of Eternity','Island-hop across violet-lit archipelagos adorned with drifting sakura blossoms, sacred shrines, volcanic peaks, and timeless craftsmanship.','assets/images/inazuma-destinations.svg'),(15,'Sumeru','Nation of Wisdom','Journey from lush canopy rainforests and scholar-filled Akademiya halls to sun-baked golden deserts hiding ancient pyramids and ruins.','assets/images/sumeru-destinations.svg'),(16,'Fontaine','Nation of Justice','Experience grand opera houses, clockwork boulevards, aquabus voyages, and shimmering underwater vistas in the radiant court of justice.','assets/images/fontaine-destination.svg'),(17,'Natlan','Nation of War','Traverse vivid canyons, geothermal springs, towering plateaus, and spirited tribal arenas steeped in music, murals, and blazing adventure.','assets/images/natlan-destinations.svg'),(18,'Snezhnaya','Land of Eternal Winter','Venture into snow-blanketed tundra, frost-carved palaces, shimmering auroras, and grand winter citadels at the northern frontier of Teyvat.','assets/images/snezhnaya-destination.svg');
/*!40000 ALTER TABLE `destinations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `general_inquiries`
--

DROP TABLE IF EXISTS `general_inquiries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `general_inquiries` (
  `general_inquiry_id` int NOT NULL AUTO_INCREMENT,
  `client_id` int NOT NULL,
  `admin_id` int DEFAULT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `admin_reply` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('Pending','Answered','Closed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`general_inquiry_id`),
  KEY `fk_general_inquiries_client` (`client_id`),
  KEY `fk_general_inquiries_admin` (`admin_id`),
  CONSTRAINT `fk_general_inquiries_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`admin_id`),
  CONSTRAINT `fk_general_inquiries_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`client_id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `general_inquiries`
--

LOCK TABLES `general_inquiries` WRITE;
/*!40000 ALTER TABLE `general_inquiries` DISABLE KEYS */;
INSERT INTO `general_inquiries` VALUES (11,19,NULL,'Hi! Do you offer student or senior citizen discounts for group bookings of 5 or more travelers?',NULL,'Pending','2026-12-18 10:30:00'),(12,19,3,'Can I pay a 50% down payment first via GCash and settle the rest closer to the departure date?','Yes! You can submit a Half Payment (at least 30% of the balance) via GCash, then pay the remaining Balance Payment before your payment deadline.','Answered','2026-11-28 14:15:00'),(13,20,4,'Are halal and vegetarian meals available for the Liyue Lantern Harbor Tour?','Confirmed with our partner restaurants — vegetarian and pork-free options are included upon request. Closing this ticket as resolved.','Closed','2026-11-15 09:05:00'),(14,21,NULL,'What is the turnaround time for refund processing after a cancelled booking?',NULL,'Pending','2026-12-19 18:40:00');
/*!40000 ALTER TABLE `general_inquiries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `itineraries`
--

DROP TABLE IF EXISTS `itineraries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `itineraries` (
  `itinerary_id` int NOT NULL AUTO_INCREMENT,
  `package_id` int NOT NULL,
  `location_title` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `activity_details` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `image_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`itinerary_id`),
  KEY `fk_itineraries_package` (`package_id`),
  CONSTRAINT `fk_itineraries_package` FOREIGN KEY (`package_id`) REFERENCES `packages` (`package_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `itineraries`
--

LOCK TABLES `itineraries` WRITE;
/*!40000 ALTER TABLE `itineraries` DISABLE KEYS */;
INSERT INTO `itineraries` VALUES (23,13,'Favonius Cathedral & Plaza','Guided morning walk around the square, bell tower viewpoint, and local pastry tasting.','assets/images/itin-mond-1.jpg'),(24,13,'Dawn Winery & Cider Lake','Scenic lakeside picnic followed by a cellar tour and sunset bonfire.','assets/images/itin-mond-2.jpg'),(25,14,'Yujing Terrace & Feiyun Slope','Morning tea tasting overlooking the harbor and afternoon heritage market walk.','assets/images/itin-liyue-1.jpg'),(26,14,'Wangshu Inn & Jueyun Karst','Panoramic elevator lookout, mountain ridge photos, and evening lantern release.','assets/images/itin-liyue-2.jpg'),(27,15,'Grand Narukami Shrine','Climb the torii path at sunrise for mountain views and a guided shrine visit.','assets/images/itin-inazuma-1.jpg'),(28,15,'Hanamizaka & Ritou Pier','Free afternoon for craft shopping, dango stalls, and harbor sunset photography.','assets/images/itin-inazuma-2.jpg'),(29,16,'Sumeru City & Akademiya','Treehouse promenade walk, Grand Bazaar spice sampling, and library overlook.','assets/images/itin-sumeru-1.jpg'),(30,16,'Aaru Village & Dunes','Guided 4x4 excursion to desert obelisks with stargazing back at camp.','assets/images/itin-sumeru-2.jpg'),(31,17,'Court of Fontaine & Aquabus','Full loop along the elevated canal network with cafe stops in the Vasari Passage.','assets/images/itin-fontaine-1.jpg'),(32,17,'Opera Epiclese & Fountain','Evening stage performance and illuminated fountain promenade walk.','assets/images/itin-fontaine-2.jpg'),(33,18,'People of the Springs','Morning soak in mineral pools followed by coastal paddleboarding.','assets/images/itin-natlan-1.jpg'),(34,18,'Stadium Canyon Overlook','Guided mural trail through the canyon rim with live evening percussion.','assets/images/itin-natlan-2.jpg'),(35,19,'Zapolyarny Promenade','Guided architectural tour through frost-stone arches and warm winter markets.','assets/images/itin-snezhnaya-1.jpg'),(36,19,'Northern Tundra Observatory','Late-night heated sled trip for peak aurora borealis viewing and hot cocoa.','assets/images/itin-snezhnaya-2.jpg');
/*!40000 ALTER TABLE `itineraries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `package_checklist`
--

DROP TABLE IF EXISTS `package_checklist`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `package_checklist` (
  `checklist_id` int NOT NULL AUTO_INCREMENT,
  `package_id` int NOT NULL,
  `item_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`checklist_id`),
  KEY `fk_package_checklist_package` (`package_id`),
  CONSTRAINT `fk_package_checklist_package` FOREIGN KEY (`package_id`) REFERENCES `packages` (`package_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `package_checklist`
--

LOCK TABLES `package_checklist` WRITE;
/*!40000 ALTER TABLE `package_checklist` DISABLE KEYS */;
INSERT INTO `package_checklist` VALUES (32,13,'Light windbreaker jacket'),(33,13,'Comfortable walking shoes'),(34,13,'Valid government-issued ID'),(35,14,'SPF 50 sunscreen and cap'),(36,14,'Small cash bills for night market'),(37,14,'Portable phone power bank'),(38,15,'Compact folding umbrella'),(39,15,'Travel permit copy'),(40,15,'Slip-on shoes for shrine visits'),(41,16,'Insect repellent spray'),(42,16,'Breathable desert scarf'),(43,16,'Insulated water tumbler'),(44,17,'Smart-casual evening outfit'),(45,17,'Camera or extra storage card'),(46,17,'Crossbody day bag'),(47,18,'Swimwear and quick-dry towel'),(48,18,'Grip-sole trail sneakers'),(49,18,'Electrolyte hydration packets'),(50,19,'Thermal wool base layers'),(51,19,'Waterproof insulated snow boots'),(52,19,'Heavy windproof gloves & beanie');
/*!40000 ALTER TABLE `package_checklist` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `package_inclusions`
--

DROP TABLE IF EXISTS `package_inclusions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `package_inclusions` (
  `inclusion_id` int NOT NULL AUTO_INCREMENT,
  `package_id` int NOT NULL,
  `item_type` enum('inclusion','exclusion') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`inclusion_id`),
  KEY `fk_package_inclusions_package` (`package_id`),
  CONSTRAINT `fk_package_inclusions_package` FOREIGN KEY (`package_id`) REFERENCES `packages` (`package_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=71 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `package_inclusions`
--

LOCK TABLES `package_inclusions` WRITE;
/*!40000 ALTER TABLE `package_inclusions` DISABLE KEYS */;
INSERT INTO `package_inclusions` VALUES (46,13,'inclusion','Roundtrip carriage transfer'),(47,13,'inclusion','Boutique inn with breakfast'),(48,13,'inclusion','Guided Old Mondstadt walking tour'),(49,13,'exclusion','Personal tavern drinks'),(50,13,'exclusion','Glider rental fees'),(51,14,'inclusion','Harbor ferry & private transfers'),(52,14,'inclusion','3-night harbor view hotel'),(53,14,'inclusion','Tea ceremony & dim sum lunch'),(54,14,'exclusion','Lantern workshop souvenirs'),(55,15,'inclusion','Inter-island boat passes'),(56,15,'inclusion','3-night ryokan stay'),(57,15,'exclusion','Travel permit processing'),(58,16,'inclusion','Forest & desert 4x4 transport'),(59,16,'inclusion','4-night eco-lodge accommodation'),(60,16,'exclusion','Akademiya archive entrance fee'),(61,17,'inclusion','Unlimited aquabus line pass'),(62,17,'inclusion','3-night central hotel stay'),(63,17,'inclusion','Opera Epiclese evening ticket'),(64,17,'exclusion','Underwater diving gear rental'),(65,18,'inclusion','Canyon shuttle & guide service'),(66,18,'inclusion','2-night resort with hot springs'),(67,18,'exclusion','Arena spectator upgrades'),(68,19,'inclusion','Heated sled & rail transfers'),(69,19,'inclusion','4-night northern lodge & meals'),(70,19,'exclusion','Thermal expedition coat rental');
/*!40000 ALTER TABLE `package_inclusions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `package_inquiries`
--

DROP TABLE IF EXISTS `package_inquiries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `package_inquiries` (
  `package_inquiry_id` int NOT NULL AUTO_INCREMENT,
  `client_id` int NOT NULL,
  `package_id` int NOT NULL,
  `schedule_id` int NOT NULL,
  `admin_id` int DEFAULT NULL,
  `num_travelers` int NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `admin_remarks` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('Pending','Accepted','Declined') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`package_inquiry_id`),
  KEY `fk_package_inquiries_client` (`client_id`),
  KEY `fk_package_inquiries_package` (`package_id`),
  KEY `fk_package_inquiries_schedule` (`schedule_id`),
  KEY `fk_package_inquiries_admin` (`admin_id`),
  CONSTRAINT `fk_package_inquiries_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`admin_id`),
  CONSTRAINT `fk_package_inquiries_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`client_id`),
  CONSTRAINT `fk_package_inquiries_package` FOREIGN KEY (`package_id`) REFERENCES `packages` (`package_id`),
  CONSTRAINT `fk_package_inquiries_schedule` FOREIGN KEY (`schedule_id`) REFERENCES `package_schedules` (`schedule_id`)
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `package_inquiries`
--

LOCK TABLES `package_inquiries` WRITE;
/*!40000 ALTER TABLE `package_inquiries` DISABLE KEYS */;
INSERT INTO `package_inquiries` VALUES (23,19,13,20,3,2,25000.00,'Hoping to request adjoining rooms if available.','Slots reserved! Please settle at least 30% before Jan 5, 2027.','Accepted','2026-12-01 09:15:00'),(24,19,14,22,4,2,31600.00,'Vegetarian breakfast option please.','Accepted and noted vegetarian preference.','Accepted','2026-12-04 10:15:00'),(25,19,17,28,3,2,42000.00,'Preferred balcony seats for Opera Epiclese.','Confirmed! Opera seats are tentatively assigned to Row B.','Accepted','2026-12-05 08:45:00'),(26,19,15,24,4,1,18500.00,'Solo traveler joining the group tour.','Approved and travel permit instructions emailed.','Accepted','2026-10-03 11:30:00'),(27,19,16,26,3,2,33800.00,'Early booking for our spring break trip.','Initially confirmed; later cancelled at client request with full refund.','Accepted','2026-11-18 14:00:00'),(28,19,18,30,NULL,3,51600.00,'Checking availability for 3 adults.',NULL,'Pending','2026-12-17 16:25:00'),(29,19,19,32,4,2,49000.00,'Can we shorten the expedition to 3 days?','Unable to split the lodge charter on this date. Please consider the April 16 schedule for the full itinerary.','Declined','2026-12-10 12:10:00'),(30,20,14,22,3,4,63200.00,'Family group of four; please include pork-free meal options.','Approved for 4 slots. Full schedule is now at capacity.','Accepted','2026-11-26 09:00:00'),(31,21,18,30,4,2,34400.00,'Anniversary getaway — sunrise hot spring slot preferred.','Booking cancelled per client request; partial refund processed.','Accepted','2026-11-23 13:15:00'),(32,22,13,20,4,1,12500.00,'Solo weekend trip.','Cancelled after client shifted travel dates.','Accepted','2026-11-29 10:50:00'),(33,22,17,28,3,1,21000.00,'Rebooking from earlier Mondstadt inquiry.','Approved — awaiting payment proof submission.','Accepted','2026-12-16 15:05:00');
/*!40000 ALTER TABLE `package_inquiries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `package_schedules`
--

DROP TABLE IF EXISTS `package_schedules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `package_schedules` (
  `schedule_id` int NOT NULL AUTO_INCREMENT,
  `package_id` int NOT NULL,
  `start_date` date NOT NULL,
  `max_slots` int NOT NULL,
  `booked_slots` int NOT NULL DEFAULT '0',
  `status` enum('Open','Full') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Open',
  PRIMARY KEY (`schedule_id`),
  KEY `fk_package_schedules_package` (`package_id`),
  CONSTRAINT `fk_package_schedules_package` FOREIGN KEY (`package_id`) REFERENCES `packages` (`package_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `package_schedules`
--

LOCK TABLES `package_schedules` WRITE;
/*!40000 ALTER TABLE `package_schedules` DISABLE KEYS */;
INSERT INTO `package_schedules` VALUES (20,13,'2027-01-15',10,2,'Open'),(21,13,'2027-02-22',8,0,'Open'),(22,14,'2027-02-05',6,6,'Full'),(23,14,'2027-03-18',10,0,'Open'),(24,15,'2026-11-10',8,1,'Open'),(25,15,'2027-03-08',8,0,'Open'),(26,16,'2027-03-04',10,0,'Open'),(27,16,'2027-04-02',10,0,'Open'),(28,17,'2027-02-18',8,3,'Open'),(29,17,'2027-03-25',8,0,'Open'),(30,18,'2027-03-12',10,0,'Open'),(31,18,'2027-04-10',10,0,'Open'),(32,19,'2027-03-20',6,0,'Open'),(33,19,'2027-04-16',6,0,'Open');
/*!40000 ALTER TABLE `package_schedules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `packages`
--

DROP TABLE IF EXISTS `packages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `packages` (
  `package_id` int NOT NULL AUTO_INCREMENT,
  `destination_id` int NOT NULL,
  `package_title` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `num_days` int NOT NULL,
  `num_nights` int NOT NULL,
  `vibe_description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `essential_description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `image_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('active','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`package_id`),
  KEY `fk_packages_destination` (`destination_id`),
  CONSTRAINT `fk_packages_destination` FOREIGN KEY (`destination_id`) REFERENCES `destinations` (`destination_id`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `packages`
--

LOCK TABLES `packages` WRITE;
/*!40000 ALTER TABLE `packages` DISABLE KEYS */;
INSERT INTO `packages` VALUES (13,12,'Mondstadt Windblume Escape','A relaxed 3-day getaway through Mondstadt\'s windmills, cathedral plaza, and lakeside vineyards.',12500.00,3,2,'Breezy, scenic, and laid-back with golden afternoons and live tavern music.','Pack light layers, comfortable walking shoes, and a valid travel ID.','assets/images/mondstadt-pkg.jpg',1,'active','2026-12-20 22:11:07'),(14,13,'Liyue Lantern Harbor Tour','Four days exploring Liyue Harbor piers, tea houses, and the misty karst peaks of Jueyun Karst.',15800.00,4,3,'Warm, cultural, and lively with evening harbor lights and classic culinary stops.','Bring sun protection, breathable walking attire, and cash for street stalls.','assets/images/liyue-pkg.jpg',1,'active','2026-12-20 22:11:07'),(15,14,'Inazuma Sakura Archipelago','Island-hop across Narukami Shrine, Ritou harbor, and peaceful cedar trails lined with sakura.',18500.00,4,3,'Serene and atmospheric with shrine bells, coastal ferries, and artisan workshops.','Bring a compact umbrella, ferry-ready daypack, and modest attire for shrines.','assets/images/inazuma-pkg.jpg',0,'active','2026-12-20 22:11:07'),(16,15,'Sumeru Rainforest & Sands','Split five days between lush rainforest canopy paths in Sumeru City and desert ruins at sunset.',16900.00,5,4,'Curious and adventurous, blending botanical trails with sweeping golden dunes.','Pack insect repellent for rainforest walks plus a scarf and hat for desert days.','assets/images/sumeru-pkg.jpg',0,'active','2026-12-20 22:11:07'),(17,16,'Fontaine Opera & Aquabus','Glide along Fontaine\'s aquabus lines, attend an Opera Epiclese matinee, and stroll grand promenades.',21000.00,4,3,'Refined, theatrical, and photogenic with waterfront cafes and clockwork landmarks.','Smart-casual attire recommended for the evening performance at Opera Epiclese.','assets/images/fontaine-pkg.jpg',1,'active','2026-12-20 22:11:07'),(18,17,'Natlan Canyon & Springs','Three action-packed days visiting painted canyons, geothermal hot springs, and tribal plazas.',17200.00,3,2,'Vibrant, warm, and energetic with open-air murals, music, and volcanic vistas.','Bring swimwear for the springs, sturdy trail shoes, and a refillable water bottle.','assets/images/natlan-pkg.jpg',0,'active','2026-12-20 22:11:07'),(19,18,'Snezhnaya Aurora Expedition','Five nights of winter lodges, frost-carved architecture, and guided northern aurora viewing.',24500.00,5,4,'Crisp, dramatic, and cozy by hearthside fires after starry sub-zero excursions.','Thermal base layers, insulated gloves, and waterproof snow boots are required.','assets/images/snezhnaya-pkg.jpg',0,'active','2026-12-20 22:11:07'),(20,12,'Mondstadt Winter Cider Special','Seasonal two-day tasting tour archived after the autumn harvest window closed.',11200.00,2,1,'Cozy vineyard evenings and fireplace tastings.','Archived seasonal offering.','assets/images/mondstadt-winter.jpg',0,'archived','2026-12-20 22:11:07');
/*!40000 ALTER TABLE `packages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `payments` (
  `payment_id` int NOT NULL AUTO_INCREMENT,
  `booking_id` int NOT NULL,
  `verified_by` int DEFAULT NULL,
  `payment_type` enum('Full Payment','Half Payment','Balance Payment') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_option` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amount_paid` decimal(10,2) NOT NULL,
  `reference_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `proof_image_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_status` enum('Pending Payment','Confirming','Received','Cancelled','Partially Refunded','Refunded') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending Payment',
  `submitted_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `verified_at` datetime DEFAULT NULL,
  `refund_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `refund_reference` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `refund_reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `refunded_by` int DEFAULT NULL,
  `refunded_at` datetime DEFAULT NULL,
  PRIMARY KEY (`payment_id`),
  KEY `fk_payments_verified_by` (`verified_by`),
  KEY `fk_payments_booking` (`booking_id`),
  KEY `fk_payments_refunded_by` (`refunded_by`),
  CONSTRAINT `fk_payments_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_payments_refunded_by` FOREIGN KEY (`refunded_by`) REFERENCES `admins` (`admin_id`),
  CONSTRAINT `fk_payments_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `admins` (`admin_id`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` VALUES (16,19,NULL,'Half Payment','GCash',15800.00,'GC-20261207-1001','uploads/payments/sample-liyue-half.png','Confirming','2026-12-07 09:20:00',NULL,0.00,NULL,NULL,NULL,NULL),(17,20,3,'Half Payment','BDO',21000.00,'BDO-20261207-2044','uploads/payments/sample-fontaine-half.png','Received','2026-12-07 15:10:00','2026-12-08 10:00:00',0.00,NULL,NULL,NULL,NULL),(18,21,4,'Full Payment','PayMaya',18500.00,'MY-20261008-5519','uploads/payments/sample-inazuma-full.png','Received','2026-10-08 13:00:00','2026-10-08 17:45:00',0.00,NULL,NULL,NULL,NULL),(19,22,4,'Full Payment','BPI',33800.00,'BPI-20261122-3390','uploads/payments/sample-sumeru-full.png','Refunded','2026-11-22 10:05:00','2026-11-22 15:20:00',33800.00,'REF-BPI-20261214-01','Full refund approved due to early cancellation notice',3,'2026-12-14 11:15:00'),(20,23,3,'Half Payment','Metrobank',31600.00,'MB-20261130-7712','uploads/payments/sample-miguel-half.png','Received','2026-11-30 11:20:00','2026-12-01 09:10:00',0.00,NULL,NULL,NULL,NULL),(21,23,3,'Balance Payment','Visa',31600.00,'VS-20261212-8840','uploads/payments/sample-miguel-balance.png','Received','2026-12-12 14:40:00','2026-12-13 10:05:00',0.00,NULL,NULL,NULL,NULL),(22,24,3,'Half Payment','GCash',17200.00,'GC-20261127-6120','uploads/payments/sample-camille-half.png','Partially Refunded','2026-11-27 16:30:00','2026-11-28 09:50:00',12040.00,'REF-GC-20261216-01','Client cancelled within 90 days; 30% cancellation fee applied',3,'2026-12-16 14:30:00'),(23,25,NULL,'Full Payment','Mastercard',12500.00,'MC-20261203-0411',NULL,'Cancelled','2026-12-03 08:50:00',NULL,0.00,NULL,NULL,NULL,NULL),(24,26,NULL,'Half Payment','GCash',10500.00,'GC-20261219-9902',NULL,'Pending Payment','2026-12-19 10:00:00',NULL,0.00,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'teyvat_tours_db'
--

--
-- Dumping routines for database 'teyvat_tours_db'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-20 22:21:18
