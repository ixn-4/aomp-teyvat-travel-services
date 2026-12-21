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
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bookings`
--

LOCK TABLES `bookings` WRITE;
/*!40000 ALTER TABLE `bookings` DISABLE KEYS */;
INSERT INTO `bookings` VALUES (18,23,3,25000.00,'2027-01-05 23:59:59','Pending Payment','2026-12-02 11:00:00'),(19,24,4,31600.00,'2027-01-20 23:59:59','Pending Payment','2026-12-05 14:30:00'),(20,25,3,21000.00,'2027-02-05 23:59:59','Confirmed','2026-12-06 10:15:00'),(21,26,4,0.00,'2026-10-25 23:59:59','Completed','2026-10-05 16:00:00'),(22,27,3,0.00,NULL,'Cancelled','2026-11-20 13:20:00'),(23,30,3,0.00,'2027-01-20 23:59:59','Confirmed','2026-11-28 15:45:00'),(24,31,4,0.00,NULL,'Cancelled','2026-11-25 09:40:00'),(25,32,4,0.00,NULL,'Cancelled','2026-12-01 11:30:00'),(26,33,3,21000.00,'2027-01-10 23:59:59','Pending Payment','2026-12-18 16:10:00'),(27,34,2,47400.00,'2026-12-28 23:59:59','Pending Payment','2026-12-21 18:55:46');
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
INSERT INTO `destinations` VALUES (12,'Mondstadt','The City of Freedom','Where the winds tell stories and the skies are within reach.','assets/images/mondstadt-destinations.svg'),(13,'Liyue','The Harbor  of Stone and Commerce','Where ancient stone tells stories and commerce flows like the tide.','assets/images/liyue-destinations.svg'),(14,'Inazuma','The Realm of Eternal Thunder','Where thunder echoes across the islands of eternity.','assets/images/inazuma-destinations.svg'),(15,'Sumeru','The City of Wisdom & Rainforest Retreat','Where knowledge blooms and the rainforest whispers ancient secrets.','assets/images/sumeru-destinations.svg'),(16,'Fontaine','The Capital of Justice, Steam, and Aquanics','Where justice flows with the waves and impartiality embraces the sea.','assets/images/fontaine-destination.svg'),(17,'Natlan','The Land of Ash, Hot Springs, and Valor','Where warriors rise and the land burns with ancient fire.','assets/images/natlan-destinations.svg'),(18,'Snezhnaya','The Eternal White Tundra','Where snow blankets the earth and the Tsaritsa\'s throne stands eternal.','assets/images/snezhnaya-destination.svg');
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
INSERT INTO `general_inquiries` VALUES (11,19,NULL,'Hi! Do you offer student or senior citizen discounts for group bookings of 5 or more travelers?',NULL,'Pending','2026-12-18 10:30:00'),(12,19,3,'Can I pay a 50% down payment first via GCash and settle the rest closer to the departure date?','Yes! You can submit a Half Payment (at least 30% of the balance) via GCash, then pay the remaining Balance Payment before your payment deadline.','Answered','2026-11-28 14:15:00'),(13,20,4,'Are halal and vegetarian meals available for the Liyue Lantern Harbor Tour?','Confirmed with our partner restaurants — vegetarian and pork-free options are included upon request. Closing this ticket as resolved.','Closed','2026-11-15 09:05:00'),(14,21,2,'What is the turnaround time for refund processing after a cancelled booking?','8 am','Answered','2026-12-19 18:40:00');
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
) ENGINE=InnoDB AUTO_INCREMENT=99 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `itineraries`
--

LOCK TABLES `itineraries` WRITE;
/*!40000 ALTER TABLE `itineraries` DISABLE KEYS */;
INSERT INTO `itineraries` VALUES (23,13,'Cider Lake','A pristine freshwater lake with a vast, crystal-clear surface that has remained unchanged for countless years. Its waters are so clear that the lakebed can be seen beneath the surface, while its cool and refreshing taste provides the perfect source for Mondstadt\'s renowned ciders and wines. Today, Cider Lake stands as one of the most recognizable symbols of Mondstadt.','../assets/images/uploads/itin_6c9c5c1032c2813b51e225f6.png'),(24,13,'Windrise','Windrise is a scenic destination in the Galesong Hill area of Mondstadt, known for its peaceful surroundings and magnificent oak tree. According to local legends, the site is closely associated with Vennessa, a celebrated figure in Mondstadt\'s history who is believed to have ascended to Celestia. Today, the towering oak tree and its surrounding landscape make Windrise a memorable destination, offering travelers a peaceful retreat surrounded by nature.','../assets/images/uploads/itin_6a37c05df642d95e698d6b71.png'),(25,14,'Liyue Harbor','Discover the trade power and street delicacies nestled within Liyue Harbor, where merchant ships, lantern-lit streets, and centuries of commerce meet.','../assets/images/uploads/itin_5f74114d4e1620391cc3cde0.png'),(26,14,'Dihua Marsh','Wander through the silver reeds and tranquil waters of Dihua Marsh, a quiet wetland stop that balances the bustle of the harbor.','../assets/images/uploads/itin_633278933b2f5878ce5e8d63.png'),(40,13,'Cathedral of Mondstadt','The Favonius Cathedral, also known as the Mondstadt Cathedral, is a prominent landmark located in the heart of Mondstadt City. It is maintained by the Church of Favonius and serves as a place of worship dedicated to Barbatos, the Anemo Archon and God of Freedom. With its grand architecture and peaceful surroundings, the cathedral is an important part of Mondstadt\'s cultural and spiritual heritage. Visitors can admire its impressive structure while experiencing a quieter side of the lively City of Freedom.','../assets/images/uploads/itin_5a603d44e61850fd8f1c658b.png'),(41,14,'The Chasm','Finish with an escorted descent toward the rugged, mineral-veined depths and luminescent cliffs of The Chasm, one of Liyue\'s most dramatic mining landscapes.','../assets/images/uploads/itin_79b1e7b568a47e3f6bc87485.png'),(42,20,'Starfell Lake','A quiet, legend-filled lake where a star is said to have fallen to the earth. Its clear waters and surrounding greenery make it a peaceful first stop for travelers seeking the origins of Mondstadt\'s oldest stories.','../assets/images/uploads/itin_dfb355546726f8cbf5d6b59a.png'),(43,20,'Windrise','Windrise is a scenic destination in the Galesong Hill area of Mondstadt, known for its peaceful surroundings and magnificent oak tree. According to local legends, the site is closely associated with Vennessa, a celebrated figure in Mondstadt\'s history who is believed to have ascended to Celestia. Today, the towering oak tree and its surrounding landscape make Windrise a memorable destination, offering travelers a peaceful retreat surrounded by nature.','../assets/images/uploads/itin_d9bff439c13a440b7e424205.png'),(44,20,'Dornman Port','A lively northern harbor gateway where trade ships dock and sea breezes carry the smell of salt and cargo. Travelers can explore the docks, watch maritime traffic, and enjoy the port\'s brisk coastal atmosphere before returning to Mondstadt City.','../assets/images/uploads/itin_43017cf8c18d4630e4dd4bc3.png'),(45,24,'Dragonspine','A frozen mountain range where ancient ruins, snowbound paths, and the remains of Durin lie buried beneath ice. Travelers should prepare for cold winds and rugged terrain while exploring one of Mondstadt\'s most dramatic landscapes.','../assets/images/uploads/itin_dab98acae68d8b7ae2eaba9a.png'),(46,24,'Decarabian Tower','The ruins of the Tower of Decarabian in Old Mondstadt, once the seat of the ancient god who ruled over the storm-walled city. Today, its wind-carved stones and broken arches stand as a reminder of Mondstadt\'s oldest history.','../assets/images/uploads/itin_256cb438aa6565226cf72f1e.png'),(47,24,'Windrest Peak','A high peak offering sweeping views of Mondstadt\'s plains, distant coast, and surrounding highlands. It is a rewarding final stop for travelers who want panoramic scenery after the colder, more rugged earlier legs of the journey.','../assets/images/uploads/itin_7892f5b04cb1d52ba0765dda.png'),(48,25,'Liyue Harbor','Immerse yourself in the bustling docks, glowing street lanterns, and rich history of Liyue Harbor before heading into the mountains.','../assets/images/uploads/itin_ff676b0363c34a16a79527f6.png'),(49,25,'Mt. Aocang','Journey into the clouds to visit Cloud Retainer\'s tranquil mountaintop retreat at Mt. Aocang, surrounded by still waters and high mountain air.','../assets/images/uploads/itin_2514c7a9801ca185d781aeb2.png'),(50,25,'Chenyu Vale','Traverse the misty, tea-scented hills of Chenyu Vale, where quiet paths and green terraces offer a slower pace than the harbor.','../assets/images/uploads/itin_9e7f33ae58116a2eefe0b893.png'),(51,26,'Liyue Harbor','Begin along the bustling pavilion wharves of Liyue Harbor, where trade, food, and lantern light set the tone for the journey.','../assets/images/uploads/itin_df7e240f99185c5574acab23.png'),(52,26,'Dragon-Queller','Venture into Nantianmen to behold the towering grandeur of the Dragon-Queller tree, a landmark tied to Liyue\'s oldest legends.','../assets/images/uploads/itin_cc03d298edfb44a6c1d7a309.png'),(53,26,'Carp\'s Rest','Complete the spiritual circuit within the sacred, ethereal waters and cascading falls of Carp\'s Rest, a quiet close to a long journey.','../assets/images/uploads/itin_216bd1721d8f1cfd6ba65b41.png'),(54,15,'Narukami Island Grand Shrine','Receive sacred fortune slips at Narukami Island Grand Shrine, surrounded by sakura trees and quiet mountain paths.','../assets/images/uploads/itin_faf8ab6cbd059c269a6f9071.png'),(55,15,'Chinju Forest','Step into the magical, blue-lit gloom of Chinju Forest alongside playful bake-danuki and old stone lanterns.','../assets/images/uploads/itin_71a59c8a62be876cba1720dc.png'),(56,15,'Nazuchi Beach','Emerge onto the expansive, wave-washed tides of Nazuchi Beach, framed by ancient shipwrecks and blooming dendrobiums.','../assets/images/uploads/itin_0ec8083dd0fdb2d4c7c1eee9.png'),(57,27,'Narukami Island Grand Shrine','Ascend the winding stone stairs under falling sakura blossoms toward Narukami Island\'s Grand Shrine.','../assets/images/uploads/itin_7a98f9ae516703280756772b.png'),(58,27,'Ritou Trading Port','Explore the vibrant international merchant lanes of Ritou Trading Port, where goods and travelers from across Teyvat arrive.','../assets/images/uploads/itin_4f0262a6f0a7a9463573f8cb.png'),(59,27,'Tenshukaku','Witness the imposing, thunder-crested sovereignty of Tenshukaku, the seat of the Shogun and the symbolic heart of Inazuma.','../assets/images/uploads/itin_02f40c8563ec4c71e86b1df0.png'),(60,28,'Seirai Island','Explore the storm-torn remnants and floating relics scattered across the crackling expanse of Seirai Island.','../assets/images/uploads/itin_d84d7941bae8fae9dc4418b1.png'),(61,28,'Sangonomiya Shrine','Reach the radiant, pastel pearl architecture of Watatsumi\'s Sangonomiya Shrine, a calm counterpoint to the stormlit isle.','../assets/images/uploads/itin_632752577818c71b66bb5a2e.png'),(62,28,'Konda Village','Journey past the historic, shrine-tended lanes of Konda Village, where daily life and old customs still sit side by side.','../assets/images/uploads/itin_add40365e8e75119a6fd7446.png'),(63,16,'Sumeru City','Navigate the sweeping botanical terraces, lively bazaars, and intellectual halls of Sumeru City, where knowledge and greenery grow together.','../assets/images/uploads/itin_8bd14044d67df15f6ff82297.png'),(64,16,'Gandharva Ville','Wander beneath the colossal leaves and tranquil treehouses of Gandharva Ville, a quieter forest settlement on the edge of the city.','../assets/images/uploads/itin_1cc877dbea7e10f67df5e42c.png'),(65,16,'Caravan Ribat','Arrive at the sturdy desert gateway of Caravan Ribat, where forest roads meet the edge of the desert.','../assets/images/uploads/itin_27ab3e24582c62c35995f9b0.png'),(66,29,'Sumeru City','Admire the vibrant urban foliage of Sumeru City before heading toward the city\'s higher, quieter spaces.','../assets/images/uploads/itin_3117eb3999dde5e0aee23d23.png'),(67,29,'Sanctuary of Surasthana','Ascend to the tranquil, domed heights of the Sanctuary of Surasthana, a calm and elevated stop above the city.','../assets/images/uploads/itin_ce91f92a2af943fe2a88dd1d.png'),(68,29,'Apam Woods','Venture deep beneath the mist-laden, glowing tree canopies of Apam Woods, where ancient rain mechanisms hum with life.','../assets/images/uploads/itin_b3255ffeaaee79570b2ad4a2.png'),(69,30,'Sumeru City','Discover the cosmopolitan splendor of Sumeru City, where bazaars, terraces, and scholarly halls set the stage for the journey.','../assets/images/uploads/itin_bdd67129053dad63915ce050.png'),(70,30,'Pardis Dhyai','Find quiet contemplation amid the ornate glasshouses and gardens of Pardis Dhyai, a calm green retreat before the desert.','../assets/images/uploads/itin_7ce46d754922b3d0a70cf909.png'),(71,30,'Eternal Oasis','Journey beyond the shifting golden desert dunes to behold the suspended, crystal-water marvel of the Eternal Oasis.','../assets/images/uploads/itin_9ab806b6e1aff4a907b4d77c.png'),(72,17,'Annapausis','Dive into the submerged, dream-like corridors and fairy-tale remnants of Annapausis, a quiet and otherworldly start to the journey.','../assets/images/uploads/itin_2f8b67513445c1eab8ef56a2.png'),(73,17,'Caesareum Palace','Unearth the buried imperial legacy and marble colonnades of Caesareum Palace, a monument to Fontaine\'s older, submerged history.','../assets/images/uploads/itin_38b9291fe2a345fbe1f6a63f.png'),(74,17,'Erinnyes Forest','Roam the mist-draped shores and weeping willows of Erinnyes Forest, where quiet paths and old legends surround the waters.','../assets/images/uploads/itin_9f62f5794e566779ea1d20a4.png'),(75,31,'Geode Mine Shaft','Explore the glowing, cavernous depths and raw industrial wonder of the Geode Mine Shaft, where light and machinery meet underground.','../assets/images/uploads/itin_de03e40d4d0eb4d485e84d07.png'),(76,31,'Opera Epiclese','Dress for an evening of unmatched drama, melody, and judgment at the Opera Epiclese, the grand stage at the heart of Fontaine\'s legal and artistic life.','../assets/images/uploads/itin_a9207fb65d1ec14866bf3816.png'),(77,31,'Real Annapausis','Visit the ethereal sunlit waters of the Real Annapausis, a quieter counterpoint to the submerged ruins that share its name.','../assets/images/uploads/itin_9c962b214c07edc31ef1eb95.png'),(78,32,'Genesis of a Certain Micro-Universe','Witness the cosmic, reality-bending marvels sealed within the Genesis of a Certain Micro-Universe, one of Fontaine\'s most surreal sites.','../assets/images/uploads/itin_6b74f3249cc67ccc4801e11c.png'),(79,32,'Merusea Village','Meet gentle Melusines inside the pastel-hued, subterranean haven of Merusea Village and see a softer side of Fontaine\'s underwater world.','../assets/images/uploads/itin_04204019ab985af6f5edde59.png'),(80,32,'Elynas Skull','Gaze upon the colossal, fossilized horn-peaks of the Elynas Skull, a landmark that reminds travelers of the scale of Fontaine\'s oldest mysteries.','../assets/images/uploads/itin_eed4010d928a7d9c120fd74c.png'),(81,18,'Tepeacac Stadium','Feel the pulse of primal combat, cheers, and sacred braziers at the grand Tepeacac Stadium, the heart of Natlan\'s arena culture.','../assets/images/uploads/itin_6a29bcede314c74eec94964d.png'),(82,18,'Children of the Echoes Canyon','Trek through the towering, gem-streaked ravines of Children of the Echoes Canyon, where the landscape echoes with old stories.','../assets/images/uploads/itin_eedeb1c2f92bb659e9ba9451.png'),(83,18,'People of the Springs Basin','Relax in the soothing, vaporous waters of the People of the Springs basin after a day of canyon trekking.','../assets/images/uploads/itin_b61a2decb65faf9ebc5f3a9f.png'),(84,33,'Ameyalco Waters','Soak in the bubbling, restorative leisure pools across the vibrant Ameyalco Waters, a bright and relaxing first stop.','../assets/images/uploads/itin_3dd7fba363b88da609889a3d.png'),(85,33,'Coatepec Mountain','Take in breathtaking highland panoramas across the cliffs of Coatepec Mountain, where open views stretch across Natlan.','../assets/images/uploads/itin_fbfdf412571827e515024223.png'),(86,33,'Tezcatepetonco Range','Traverse the rugged, canyon-carved trails of the Tezcatepetonco Range, a dramatic finish for travelers who enjoy highland terrain.','../assets/images/uploads/itin_b55483624499e6538c982c53.png'),(87,34,'Land of Myriad Megaliths','Traverse the towering volcanic pillars and forgotten earthen statues across the Land of Myriad Megaliths, a landscape built on ancient stone.','../assets/images/uploads/itin_aed957b4df5ae49c8106575f.png'),(88,34,'Pyro Archon Temple','Pay homage to ancestral legends at the sacred Pyro Archon Temple, a solemn stop tied to Natlan\'s oldest traditions.','../assets/images/uploads/itin_4fd7f2e61b075386f5789ce9.png'),(89,34,'Ancient Sacred Mountain','Ascend the cloud-capped, ceremonial heights of the Ancient Sacred Mountain for a dramatic final view over Natlan.','../assets/images/uploads/itin_e663ce220981bf854f294d6e.png'),(90,19,'Zapolyarny Palace Outskirts','Behold the silver spires and solemn authority lining the outskirts of the majestic Zapolyarny Palace.','../assets/images/uploads/itin_e73dc16b39f126c9ece6d0a0.png'),(91,19,'Frost-bound Valleys','Brave the winds whistling through pristine Frost-bound Valleys, where snow and silence define the landscape.','../assets/images/uploads/itin_d62b115e4c84a7006fc85401.png'),(92,19,'Glacial Outposts','Meet hardened sentries stationed within rugged Glacial Outposts, a stark and remote final stop.','../assets/images/uploads/itin_2205425392dc682aae738d42.png'),(93,35,'Volkodlak Tundra','Traverse the trackless, wolf-haunted wilderness across the windswept Volkodlak Tundra, a raw and open landscape.','../assets/images/uploads/itin_3eca93d66b42d408f234ad7f.png'),(94,35,'Pale Crown Palace','Stand before the austere grandeur of the Pale Crown Palace, a cold and imposing architectural landmark.','../assets/images/uploads/itin_dc55cda0d8c01c9b4e1db026.png'),(95,35,'Korolevskiy Theater','Enjoy an evening of opera and ballet at the prestigious Korolevskiy Theater, a warm cultural close to a cold journey.','../assets/images/uploads/itin_2a93c40142c64e817160b844.png'),(96,36,'Flamefeather Valley','Marvel at the geothermal geysers and fiery mineral rifts running through Flamefeather Valley, a rare warm pocket in the cold.','../assets/images/uploads/itin_fed1925c7544b00431b86c84.png'),(97,36,'Tidesong Cavern','Listen to echoing, crystalline ocean winds deep inside Tidesong Cavern, where water and stone shape the sound.','../assets/images/uploads/itin_927581b83dbd4f094f21842f.png'),(98,36,'Cloudborne Altar','Scale the snowbound peak of Cloudborne Altar for a high, cold, and dramatic final view.','../assets/images/uploads/itin_4bcaa8e5691cd16e02342bab.png');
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
) ENGINE=InnoDB AUTO_INCREMENT=219 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `package_checklist`
--

LOCK TABLES `package_checklist` WRITE;
/*!40000 ALTER TABLE `package_checklist` DISABLE KEYS */;
INSERT INTO `package_checklist` VALUES (35,14,'Water bottle'),(36,14,'Sun protection'),(37,14,'Camera'),(54,13,'Water bottle'),(55,13,'Personal medications'),(56,13,'Light layers'),(57,13,'Windbreaker'),(58,13,'Walking shoes'),(59,13,'Picnic blanket'),(60,13,'Foods and Beverages'),(61,13,'Wind Glider license'),(62,14,'Cash for markets'),(63,14,'Walking shoes'),(64,14,'Light jacket'),(65,14,'Personal medications'),(66,14,'Reusable bag'),(67,20,'Water bottle'),(68,20,'Walking shoes'),(69,20,'Personal medications'),(70,20,'Light layers'),(71,20,'Windbreaker'),(72,20,'Sun hat'),(73,20,'Camera'),(74,20,'Reusable water bottle'),(75,24,'Thermal layers'),(76,24,'Insulated jacket'),(77,24,'Gloves'),(78,24,'Snow boots'),(79,24,'Hand warmers'),(80,24,'Water bottle'),(81,24,'Personal medications'),(82,24,'High-energy snacks'),(83,25,'Water bottle'),(84,25,'Walking shoes'),(85,25,'Warm layer'),(86,25,'Rain jacket'),(87,25,'Camera'),(88,25,'Personal medications'),(89,25,'Sun protection'),(90,25,'Reusable bag'),(91,26,'Water bottle'),(92,26,'Walking shoes'),(93,26,'Light layers'),(94,26,'Rain jacket'),(95,26,'Camera'),(96,26,'Personal medications'),(97,26,'Sun protection'),(98,26,'Reusable bag'),(99,15,'Water bottle'),(100,15,'Walking shoes'),(101,15,'Light layers'),(102,15,'Sun protection'),(103,15,'Camera'),(104,15,'Personal medications'),(105,15,'Rain jacket'),(106,15,'Reusable bag'),(107,27,'Water bottle'),(108,27,'Walking shoes'),(109,27,'Light layers'),(110,27,'Rain jacket'),(111,27,'Camera'),(112,27,'Personal medications'),(113,27,'Sun protection'),(114,27,'Reusable bag'),(115,28,'Water bottle'),(116,28,'Sturdy shoes'),(117,28,'Rain jacket'),(118,28,'Light layers'),(119,28,'Camera'),(120,28,'Personal medications'),(121,28,'Sun protection'),(122,28,'Reusable bag'),(123,16,'Water bottle'),(124,16,'Walking shoes'),(125,16,'Light layers'),(126,16,'Sun protection'),(127,16,'Camera'),(128,16,'Personal medications'),(129,16,'Rain jacket'),(130,16,'Reusable bag'),(131,29,'Water bottle'),(132,29,'Walking shoes'),(133,29,'Light layers'),(134,29,'Rain jacket'),(135,29,'Camera'),(136,29,'Personal medications'),(137,29,'Insect repellent'),(138,29,'Reusable bag'),(139,30,'Water bottle'),(140,30,'Sturdy shoes'),(141,30,'Sun protection'),(142,30,'Scarf'),(143,30,'Warm layer'),(144,30,'Camera'),(145,30,'Personal medications'),(146,30,'Reusable bag'),(147,17,'Swimsuit'),(148,17,'Waterproof outerwear'),(149,17,'Walking shoes'),(150,17,'Light jacket'),(151,17,'Camera'),(152,17,'Personal medications'),(153,17,'Water bottle'),(154,17,'Reusable bag'),(155,31,'Evening outfit'),(156,31,'Warm layers'),(157,31,'Comfortable shoes'),(158,31,'Camera'),(159,31,'Water bottle'),(160,31,'Personal medications'),(161,31,'Light jacket'),(162,31,'Reusable bag'),(163,32,'Swimsuit'),(164,32,'Waterproof outerwear'),(165,32,'Comfortable shoes'),(166,32,'Camera'),(167,32,'Water bottle'),(168,32,'Personal medications'),(169,32,'Light layers'),(170,32,'Reusable bag'),(171,18,'Water bottle'),(172,18,'Sturdy shoes'),(173,18,'Swimwear'),(174,18,'Sun protection'),(175,18,'Light jacket'),(176,18,'Camera'),(177,18,'Personal medications'),(178,18,'Reusable bag'),(179,33,'Water bottle'),(180,33,'Hiking shoes'),(181,33,'Swimwear'),(182,33,'Sun protection'),(183,33,'Warm layer'),(184,33,'Camera'),(185,33,'Personal medications'),(186,33,'Reusable bag'),(187,34,'Water bottle'),(188,34,'Hiking shoes'),(189,34,'Sun protection'),(190,34,'Warm layer'),(191,34,'Camera'),(192,34,'Personal medications'),(193,34,'Light jacket'),(194,34,'Reusable bag'),(195,19,'Thermal layers'),(196,19,'Insulated coat'),(197,19,'Gloves'),(198,19,'Snow boots'),(199,19,'Hand warmers'),(200,19,'Scarf'),(201,19,'Water bottle'),(202,19,'Personal medications'),(203,35,'Thermal layers'),(204,35,'Warm coat'),(205,35,'Snow boots'),(206,35,'Gloves'),(207,35,'Smart outfit'),(208,35,'Hand warmers'),(209,35,'Water bottle'),(210,35,'Personal medications'),(211,36,'Thermal layers'),(212,36,'Waterproof shell'),(213,36,'Snow boots'),(214,36,'Gloves'),(215,36,'Warm hat'),(216,36,'Hand warmers'),(217,36,'Camera'),(218,36,'Personal medications');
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
  `description` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`inclusion_id`),
  KEY `fk_package_inclusions_package` (`package_id`),
  CONSTRAINT `fk_package_inclusions_package` FOREIGN KEY (`package_id`) REFERENCES `packages` (`package_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=236 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `package_inclusions`
--

LOCK TABLES `package_inclusions` WRITE;
/*!40000 ALTER TABLE `package_inclusions` DISABLE KEYS */;
INSERT INTO `package_inclusions` VALUES (46,13,'inclusion','3 Days and 2 Nights Hotel Accommodation'),(47,13,'inclusion','Daily Hotel Breakfasts'),(48,13,'inclusion','Round Trip Airport Transfer'),(49,13,'exclusion','Round Trip Airfare'),(50,13,'exclusion','Other meals and personal expenses'),(51,14,'inclusion','3 Days and 2 Nights Hotel Accommodation at Wangshu Inn'),(52,14,'inclusion','Daily Hotel Breakfasts'),(53,14,'inclusion','Round Trip Airport Transfer'),(54,14,'exclusion','Round Trip Airfare'),(77,13,'exclusion','Hotel security deposits'),(78,13,'exclusion','Optional tours'),(79,13,'exclusion','Other expenses not listed in inclusions'),(80,14,'exclusion','Other meals and personal expenses'),(81,14,'exclusion','Hotel security deposits'),(82,14,'exclusion','Optional tours'),(83,14,'exclusion','Other expenses not listed in inclusions'),(84,20,'inclusion','5 Days and 4 Nights Hotel Accommodation'),(85,20,'inclusion','Daily Hotel Breakfasts'),(86,20,'inclusion','Round Trip Airport Transfer'),(87,20,'exclusion','Round Trip Airfare'),(88,20,'exclusion','Other meals and personal expenses'),(89,20,'exclusion','Hotel security deposits'),(90,20,'exclusion','Optional tours'),(91,20,'exclusion','Other expenses not listed in inclusions'),(92,24,'inclusion','7 Days and 6 Nights Hotel Accommodation'),(93,24,'inclusion','Daily Hotel Breakfasts'),(94,24,'inclusion','Round Trip Airport Transfer'),(95,24,'exclusion','Round Trip Airfare'),(96,24,'exclusion','Other meals and personal expenses'),(97,24,'exclusion','Hotel security deposits'),(98,24,'exclusion','Optional tours'),(99,24,'exclusion','Other expenses not listed in inclusions'),(100,25,'inclusion','5 Days and 4 Nights Hotel Accommodation'),(101,25,'inclusion','Daily Hotel Breakfasts'),(102,25,'inclusion','Round Trip Airport Transfer'),(103,25,'exclusion','Round Trip Airfare'),(104,25,'exclusion','Other meals and personal expenses'),(105,25,'exclusion','Hotel security deposits'),(106,25,'exclusion','Optional tours'),(107,25,'exclusion','Other expenses not listed in inclusions'),(108,26,'inclusion','7 Days and 6 Nights Hotel Accommodation'),(109,26,'inclusion','Daily Hotel Breakfasts'),(110,26,'inclusion','Round Trip Airport Transfer'),(111,26,'exclusion','Round Trip Airfare'),(112,26,'exclusion','Other meals and personal expenses'),(113,26,'exclusion','Hotel security deposits'),(114,26,'exclusion','Optional tours'),(115,26,'exclusion','Other expenses not listed in inclusions'),(116,15,'inclusion','3 Days and 2 Nights Hotel Accommodation'),(117,15,'inclusion','Daily Hotel Breakfasts'),(118,15,'inclusion','Round Trip Airport Transfer'),(119,15,'exclusion','Round Trip Airfare'),(120,15,'exclusion','Other meals and personal expenses'),(121,15,'exclusion','Hotel security deposits'),(122,15,'exclusion','Optional tours'),(123,15,'exclusion','Other expenses not listed in inclusions'),(124,27,'inclusion','5 Days and 4 Nights Hotel Accommodation'),(125,27,'inclusion','Daily Hotel Breakfasts'),(126,27,'inclusion','Round Trip Airport Transfer'),(127,27,'exclusion','Round Trip Airfare'),(128,27,'exclusion','Other meals and personal expenses'),(129,27,'exclusion','Hotel security deposits'),(130,27,'exclusion','Optional tours'),(131,27,'exclusion','Other expenses not listed in inclusions'),(132,28,'inclusion','7 Days and 6 Nights Hotel Accommodation'),(133,28,'inclusion','Daily Hotel Breakfasts'),(134,28,'inclusion','Round Trip Airport Transfer'),(135,28,'exclusion','Round Trip Airfare'),(136,28,'exclusion','Other meals and personal expenses'),(137,28,'exclusion','Hotel security deposits'),(138,28,'exclusion','Optional tours'),(139,28,'exclusion','Other expenses not listed in inclusions'),(140,16,'inclusion','3 Days and 2 Nights Hotel Accommodation'),(141,16,'inclusion','Daily Hotel Breakfasts'),(142,16,'inclusion','Round Trip Airport Transfer'),(143,16,'exclusion','Round Trip Airfare'),(144,16,'exclusion','Other meals and personal expenses'),(145,16,'exclusion','Hotel security deposits'),(146,16,'exclusion','Optional tours'),(147,16,'exclusion','Other expenses not listed in inclusions'),(148,29,'inclusion','5 Days and 4 Nights Hotel Accommodation'),(149,29,'inclusion','Daily Hotel Breakfasts'),(150,29,'inclusion','Round Trip Airport Transfer'),(151,29,'exclusion','Round Trip Airfare'),(152,29,'exclusion','Other meals and personal expenses'),(153,29,'exclusion','Hotel security deposits'),(154,29,'exclusion','Optional tours'),(155,29,'exclusion','Other expenses not listed in inclusions'),(156,30,'inclusion','7 Days and 6 Nights Hotel Accommodation'),(157,30,'inclusion','Daily Hotel Breakfasts'),(158,30,'inclusion','Round Trip Airport Transfer'),(159,30,'exclusion','Round Trip Airfare'),(160,30,'exclusion','Other meals and personal expenses'),(161,30,'exclusion','Hotel security deposits'),(162,30,'exclusion','Optional tours'),(163,30,'exclusion','Other expenses not listed in inclusions'),(164,17,'inclusion','3 Days and 2 Nights Hotel Accommodation'),(165,17,'inclusion','Daily Hotel Breakfasts'),(166,17,'inclusion','Round Trip Airport Transfer'),(167,17,'exclusion','Round Trip Airfare'),(168,17,'exclusion','Other meals and personal expenses'),(169,17,'exclusion','Hotel security deposits'),(170,17,'exclusion','Optional tours'),(171,17,'exclusion','Other expenses not listed in inclusions'),(172,31,'inclusion','5 Days and 4 Nights Hotel Accommodation'),(173,31,'inclusion','Daily Hotel Breakfasts'),(174,31,'inclusion','Round Trip Airport Transfer'),(175,31,'exclusion','Round Trip Airfare'),(176,31,'exclusion','Other meals and personal expenses'),(177,31,'exclusion','Hotel security deposits'),(178,31,'exclusion','Optional tours'),(179,31,'exclusion','Other expenses not listed in inclusions'),(180,32,'inclusion','7 Days and 6 Nights Hotel Accommodation'),(181,32,'inclusion','Daily Hotel Breakfasts'),(182,32,'inclusion','Round Trip Airport Transfer'),(183,32,'exclusion','Round Trip Airfare'),(184,32,'exclusion','Other meals and personal expenses'),(185,32,'exclusion','Hotel security deposits'),(186,32,'exclusion','Optional tours'),(187,32,'exclusion','Other expenses not listed in inclusions'),(188,18,'inclusion','3 Days and 2 Nights Hotel Accommodation'),(189,18,'inclusion','Daily Hotel Breakfasts'),(190,18,'inclusion','Round Trip Airport Transfer'),(191,18,'exclusion','Round Trip Airfare'),(192,18,'exclusion','Other meals and personal expenses'),(193,18,'exclusion','Hotel security deposits'),(194,18,'exclusion','Optional tours'),(195,18,'exclusion','Other expenses not listed in inclusions'),(196,33,'inclusion','5 Days and 4 Nights Hotel Accommodation'),(197,33,'inclusion','Daily Hotel Breakfasts'),(198,33,'inclusion','Round Trip Airport Transfer'),(199,33,'exclusion','Round Trip Airfare'),(200,33,'exclusion','Other meals and personal expenses'),(201,33,'exclusion','Hotel security deposits'),(202,33,'exclusion','Optional tours'),(203,33,'exclusion','Other expenses not listed in inclusions'),(204,34,'inclusion','7 Days and 6 Nights Hotel Accommodation'),(205,34,'inclusion','Daily Hotel Breakfasts'),(206,34,'inclusion','Round Trip Airport Transfer'),(207,34,'exclusion','Round Trip Airfare'),(208,34,'exclusion','Other meals and personal expenses'),(209,34,'exclusion','Hotel security deposits'),(210,34,'exclusion','Optional tours'),(211,34,'exclusion','Other expenses not listed in inclusions'),(212,19,'inclusion','3 Days and 2 Nights Hotel Accommodation'),(213,19,'inclusion','Daily Hotel Breakfasts'),(214,19,'inclusion','Round Trip Airport Transfer'),(215,19,'exclusion','Round Trip Airfare'),(216,19,'exclusion','Other meals and personal expenses'),(217,19,'exclusion','Hotel security deposits'),(218,19,'exclusion','Optional tours'),(219,19,'exclusion','Other expenses not listed in inclusions'),(220,35,'inclusion','5 Days and 4 Nights Hotel Accommodation'),(221,35,'inclusion','Daily Hotel Breakfasts'),(222,35,'inclusion','Round Trip Airport Transfer'),(223,35,'exclusion','Round Trip Airfare'),(224,35,'exclusion','Other meals and personal expenses'),(225,35,'exclusion','Hotel security deposits'),(226,35,'exclusion','Optional tours'),(227,35,'exclusion','Other expenses not listed in inclusions'),(228,36,'inclusion','7 Days and 6 Nights Hotel Accommodation'),(229,36,'inclusion','Daily Hotel Breakfasts'),(230,36,'inclusion','Round Trip Airport Transfer'),(231,36,'exclusion','Round Trip Airfare'),(232,36,'exclusion','Other meals and personal expenses'),(233,36,'exclusion','Hotel security deposits'),(234,36,'exclusion','Optional tours'),(235,36,'exclusion','Other expenses not listed in inclusions');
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
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `package_inquiries`
--

LOCK TABLES `package_inquiries` WRITE;
/*!40000 ALTER TABLE `package_inquiries` DISABLE KEYS */;
INSERT INTO `package_inquiries` VALUES (23,19,13,20,3,2,25000.00,'Hoping to request adjoining rooms if available.','Slots reserved! Please settle at least 30% before Jan 5, 2027.','Accepted','2026-12-01 09:15:00'),(24,19,14,22,4,2,31600.00,'Vegetarian breakfast option please.','Accepted and noted vegetarian preference.','Accepted','2026-12-04 10:15:00'),(25,19,17,28,3,2,42000.00,'Preferred balcony seats for Opera Epiclese.','Confirmed! Opera seats are tentatively assigned to Row B.','Accepted','2026-12-05 08:45:00'),(26,19,15,24,4,1,18500.00,'Solo traveler joining the group tour.','Approved and travel permit instructions emailed.','Accepted','2026-10-03 11:30:00'),(27,19,16,26,3,2,33800.00,'Early booking for our spring break trip.','Initially confirmed; later cancelled at client request with full refund.','Accepted','2026-11-18 14:00:00'),(28,19,18,30,NULL,3,51600.00,'Checking availability for 3 adults.',NULL,'Pending','2026-12-17 16:25:00'),(29,19,19,32,4,2,49000.00,'Can we shorten the expedition to 3 days?','Unable to split the lodge charter on this date. Please consider the April 16 schedule for the full itinerary.','Declined','2026-12-10 12:10:00'),(30,20,14,22,3,4,63200.00,'Family group of four; please include pork-free meal options.','Approved for 4 slots. Full schedule is now at capacity.','Accepted','2026-11-26 09:00:00'),(31,21,18,30,4,2,34400.00,'Anniversary getaway — sunrise hot spring slot preferred.','Booking cancelled per client request; partial refund processed.','Accepted','2026-11-23 13:15:00'),(32,22,13,20,4,1,12500.00,'Solo weekend trip.','Cancelled after client shifted travel dates.','Accepted','2026-11-29 10:50:00'),(33,22,17,28,3,1,21000.00,'Rebooking from earlier Mondstadt inquiry.','Approved — awaiting payment proof submission.','Accepted','2026-12-16 15:05:00'),(34,19,14,23,2,3,47400.00,NULL,NULL,'Accepted','2026-12-21 18:55:25');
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
) ENGINE=InnoDB AUTO_INCREMENT=65 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `package_schedules`
--

LOCK TABLES `package_schedules` WRITE;
/*!40000 ALTER TABLE `package_schedules` DISABLE KEYS */;
INSERT INTO `package_schedules` VALUES (20,13,'2027-01-15',10,2,'Open'),(21,13,'2027-02-22',8,0,'Open'),(22,14,'2027-02-05',6,6,'Full'),(23,14,'2027-03-18',10,3,'Open'),(24,15,'2026-11-10',8,1,'Open'),(25,15,'2027-03-08',8,0,'Open'),(26,16,'2027-03-04',10,0,'Open'),(27,16,'2027-04-02',10,0,'Open'),(28,17,'2027-02-18',8,3,'Open'),(29,17,'2027-03-25',8,0,'Open'),(30,18,'2027-03-12',10,0,'Open'),(31,18,'2027-04-10',10,0,'Open'),(32,19,'2027-03-20',6,0,'Open'),(33,19,'2027-04-16',6,0,'Open'),(37,20,'2027-02-12',10,0,'Open'),(38,20,'2027-03-19',10,0,'Open'),(39,24,'2027-02-26',8,0,'Open'),(40,24,'2027-04-09',8,0,'Open'),(41,25,'2027-02-19',10,0,'Open'),(42,25,'2027-03-26',10,0,'Open'),(43,26,'2027-03-05',8,0,'Open'),(44,26,'2027-04-16',8,0,'Open'),(45,27,'2027-02-20',8,0,'Open'),(46,27,'2027-03-27',8,0,'Open'),(47,28,'2027-03-14',8,0,'Open'),(48,28,'2027-04-20',8,0,'Open'),(49,29,'2027-02-24',10,0,'Open'),(50,29,'2027-04-06',10,0,'Open'),(51,30,'2027-03-16',8,0,'Open'),(52,30,'2027-04-22',8,0,'Open'),(53,31,'2027-03-02',8,0,'Open'),(54,31,'2027-04-08',8,0,'Open'),(55,32,'2027-03-18',8,0,'Open'),(56,32,'2027-04-24',8,0,'Open'),(57,33,'2027-03-06',10,0,'Open'),(58,33,'2027-04-14',10,0,'Open'),(59,34,'2027-03-22',8,0,'Open'),(60,34,'2027-04-26',8,0,'Open'),(61,35,'2027-03-04',6,0,'Open'),(62,35,'2027-04-12',6,0,'Open'),(63,36,'2027-03-28',6,0,'Open'),(64,36,'2027-04-28',6,0,'Open');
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
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `packages`
--

LOCK TABLES `packages` WRITE;
/*!40000 ALTER TABLE `packages` DISABLE KEYS */;
INSERT INTO `packages` VALUES (13,12,'Breezes of Faith and Freedom','Unwind by the gentle shores of Cider Lake before strolling beneath the ancient, rustling branches of Vennessa\'s tree at Windrise. Conclude your journey in the city center to marvel at the soaring arches and timeless hymns inside the grand Cathedral of Mondstadt.',11500.00,3,2,'Welcome to Mondstadt, where you will experience breezy days, rolling hills, and a relaxing countryside atmosphere—perfect for leisurely walks and peaceful picnics. Take your time to unwind and admire your surroundings while remaining mindful of your safety. From the gentle breeze to the lush greenery, every little detail can leave a lasting memory and bring comfort and joy to your heart!','When preparing your wardrobe, we highly recommend packing light layers and a trusty windbreaker to comfortably handle the constant Anemo breezes near Cider Lake and Windrise. You will also want to bring comfortable, flat walking shoes for climbing the endless flights of stairs leading up to the grand Cathedral, along with a picnic blanket, your Wind Glider license, and a reusable water bottle.','../assets/images/uploads/pkg_4cd28f5d55bd2518e467bb71.png',1,'active','2026-12-20 22:11:07'),(14,13,'Reeds of Dihua and Subterranean Wonders','Discover the trade power and street delicacies nestled within Liyue Harbor before wandering through the silver reeds and tranquil waters of Dihua Marsh. Finish with an escorted descent toward the rugged, mineral-veined depths and luminescent cliffs of The Chasm.',12800.00,3,2,'Liyue blends bustling harbor commerce with quiet wetlands and mineral-rich caverns. Expect lively markets, long views across reed beds, and dramatic cliff scenery.','Pack light layers, comfortable walking shoes for harbor streets and marsh paths, sun protection, and a light jacket for the cooler air near The Chasm.','../assets/images/uploads/pkg_172d7e4db789d355a6c34bbe.png',1,'active','2026-12-20 22:11:07'),(15,14,'Shrine Whispers and Sunlit Shoals','Receive sacred fortune slips at Narukami Island Grand Shrine before stepping into the magical, blue-lit gloom of Chinju Forest alongside playful bake-danuki. Emerge onto the expansive, wave-washed tides of Nazuchi Beach framed by ancient shipwrecks and blooming dendrobiums.',12000.00,3,2,'Inazuma\'s shrine paths and forest trails are quiet and atmospheric, with a dramatic finish along the coast. Expect sacred sites, shaded woods, and open sea views.','Pack comfortable walking shoes for shrine steps and forest paths, light layers, sun protection for the beach, and a light rain jacket.','../assets/images/uploads/pkg_de823e882b702159d21434cc.png',0,'active','2026-12-20 22:11:07'),(16,15,'Canopy City to Border Outpost','Navigate the sweeping botanical terraces, lively bazaars, and intellectual halls of Sumeru City. Wander beneath the colossal leaves and tranquil treehouses of Gandharva Ville before arriving at the sturdy desert gateway of Caravan Ribat.',11800.00,3,2,'Sumeru City and Gandharva Ville are lush and lively, while Caravan Ribat marks the transition into drier border country. Expect green terraces, forest paths, and a gateway atmosphere.','Pack light layers, comfortable walking shoes, sun protection for the border, and a light rain jacket for forest areas.','../assets/images/uploads/pkg_09cb6d634c272d501d44cf49.png',0,'active','2026-12-20 22:11:07'),(17,16,'Sunken Castles and Weeping Willows','Dive into the submerged, dream-like corridors and fairy-tale remnants of Annapausis. Unearth the buried imperial legacy and marble colonnades of Caesareum Palace before roaming the mist-draped shores and weeping willows of Erinnyes Forest.',11800.00,3,2,'A mysterious, water-focused route through Fontaine\'s submerged ruins and misty forest shores. Expect dreamlike interiors and quiet waterside paths.','Pack a swimsuit, waterproof outerwear, comfortable walking shoes, and a light jacket for misty evenings.','../assets/images/uploads/pkg_029e856e9e42d64fd683f1ba.png',0,'active','2026-12-20 22:11:07'),(18,17,'Roaring Arenas and Canyon Echoes','Feel the pulse of primal combat, cheers, and sacred braziers at the grand Tepeacac Stadium. Trek through the towering, gem-streaked ravines of Children of the Echoes Canyon before relaxing in the soothing, vaporous waters of the People of the Springs basin.',12000.00,3,2,'Natlan\'s arenas, canyons, and hot springs create a high-energy route with moments of relaxation. Expect heat, dramatic rock formations, and lively stadium atmosphere.','Pack breathable layers, sturdy walking shoes for canyon trails, swimwear for the springs, sun protection, and a light jacket for evenings.','../assets/images/uploads/pkg_2bdf02483dc58b2d200895af.png',0,'active','2026-12-20 22:11:07'),(19,18,'Imperial Outskirts and Frozen Bastions','Behold the silver spires and solemn authority lining the outskirts of the majestic Zapolyarny Palace. Brave the winds whistling through pristine Frost-bound Valleys, and meet hardened sentries stationed within rugged Glacial Outposts.',12500.00,3,2,'A cold, formal route through Snezhnaya\'s imperial outskirts and frozen valleys. Expect snow, wind, and solemn architecture.','Pack thermal layers, an insulated coat, gloves, sturdy snow boots, and windproof outerwear. Hand warmers and a scarf are strongly recommended.','../assets/images/uploads/pkg_dc196e3cea7d8dbb00b8c810.png',0,'active','2026-12-20 22:11:07'),(20,12,'Windswept Lakeshore to Harbor Gateway','Trace the origin of early legends at the serene Starfell Lake before taking in the sacred, rolling meadows surrounding Windrise. Venture onward across the northern trade routes to witness the maritime hustle and breezy docks of Dornman Port.',19500.00,5,4,'This journey blends lakeside serenity with the brisk energy of a working harbor. Expect open skies, breezy docks, and a mix of quiet nature stops and lively trade-route scenery.','Pack light layers, a windbreaker for the harbor and lakeshore breezes, comfortable walking shoes for dock pathways, and sun protection for open stretches near Starfell Lake and Dornman Port.','../assets/images/uploads/pkg_7e802fa6f5d968df13246677.png',0,'active','2026-12-20 22:11:07'),(24,12,'Winds of the Past and Frost of the Summit','Brave the biting blizzards and ancient subterranean mysteries hidden beneath the jagged peak of Dragonspine. Stand among the wind-carved ruins of Decarabian\'s Tower in Old Mondstadt before taking in panoramic highland vistas from Windrest Peak.',30000.00,7,6,'An adventurous route through frozen peaks and ancient ruins. This package is best for travelers who enjoy cold-weather scenery, historical sites, and highland vistas rather than purely relaxed lakeside sightseeing.','Pack thermal layers, an insulated jacket, gloves, sturdy snow boots, windproof outerwear, and hand warmers. For Dragonspine especially, prepare for sub-zero conditions and changing mountain weather.','../assets/images/uploads/pkg_06900cbe2a85752347237a45.png',0,'active','2026-12-21 21:40:54'),(25,13,'Mist-Veiled Valleys and Celestial Abodes','Immerse yourself in the bustling docks, glowing street lanterns, and rich history of Liyue Harbor. Journey into the clouds to visit Cloud Retainer\'s tranquil mountaintop retreat at Mt. Aocang, then traverse the misty, tea-scented hills of Chenyu Vale.',22500.00,5,4,'A balance of harbor energy and misty mountain calm. Expect lantern-lit streets, high mountain views, and tea-scented hills.','Bring light layers for the harbor, a warm outer layer for Mt. Aocang, comfortable walking shoes for mountain paths, and rain protection for Chenyu Vale.','../assets/images/uploads/pkg_e0a63f7ca0ad0a992f1428b9.png',0,'active','2026-12-21 21:40:54'),(26,13,'Seals of the Dragon and Sacred Waters','Begin along the bustling pavilion wharves of Liyue Harbor before venturing out into Nantianmen to behold the towering grandeur of the Dragon-Queller tree. Complete the spiritual circuit within the sacred, ethereal waters and cascading falls of Carp\'s Rest.',34900.00,7,6,'A longer, more contemplative route through Liyue\'s harbors, sacred trees, and quiet waters. Best for travelers who enjoy lore, landscapes, and slower days.','Pack comfortable walking shoes, light layers, rain protection for waterfall areas, and a warm outer layer for mountain evenings.','../assets/images/uploads/pkg_43a4984dbe125e0684355f02.png',0,'active','2026-12-21 21:40:54'),(27,14,'Docks of Trade to the Sovereign\'s Keep','Ascend the winding stone stairs under falling sakura blossoms toward Narukami Island\'s Grand Shrine. Explore the vibrant international merchant lanes of Ritou Trading Port before witnessing the imposing, thunder-crested sovereignty of Tenshukaku.',21500.00,5,4,'A route through Inazuma\'s sacred and political landmarks, from shrine stairs and merchant lanes to the towering seat of the Shogun.','Pack comfortable walking shoes for long stair climbs, light layers, rain protection for sudden Inazuma showers, and a camera for city views.','../assets/images/uploads/pkg_22bce0a7dfa5e870440fb9e2.png',0,'active','2026-12-21 21:40:54'),(28,14,'Stormlit Isle to Coral Abyssal Waters','Explore the storm-torn remnants and floating relics scattered across the crackling expanse of Seirai Island. Journey past the historic, shrine-tended lanes of Konda Village toward the radiant, pastel pearl architecture of Watatsumi\'s Sangonomiya Shrine.',37500.00,7,6,'A longer, more adventurous Inazuma route through storm-battered shores, coral-colored waters, and quiet village lanes.','Pack sturdy walking shoes, rain protection for Seirai\'s volatile weather, light layers for island evenings, and sun protection for open water views.','../assets/images/uploads/pkg_ea019432b421bd8bad4a4bb9.png',0,'active','2026-12-21 21:40:54'),(29,15,'Scholarly Heights and Varuna\'s Downpour','Admire the vibrant urban foliage of Sumeru City before ascending to the tranquil, domed heights of the Sanctuary of Surasthana. Venture deep beneath the mist-laden, glowing tree canopies of Apam Woods where ancient rain mechanisms hum with life.',26000.00,5,4,'A scholarly and misty route through Sumeru\'s city heights and rain-fed forest canopies. Expect humid forest air and quiet, contemplative stops.','Pack light, breathable layers, comfortable walking shoes, rain protection for Apam Woods, and a camera for canopy views.','../assets/images/uploads/pkg_ed0bd51228052c6b3e255b8b.png',0,'active','2026-12-21 21:40:54'),(30,15,'Sacred Gardens to the Timeless Sands','Discover the cosmopolitan splendor of Sumeru City before finding quiet contemplation amid the ornate glasshouses of Pardis Dhyai. Journey beyond the shifting golden desert dunes to behold the suspended, crystal-water marvel of the Eternal Oasis.',39500.00,7,6,'A long route from Sumeru\'s lush city and glasshouses into deep desert dunes and the surreal calm of the Eternal Oasis.','Pack breathable layers, sun protection and a scarf for desert travel, warm layers for desert nights, and sturdy shoes for sand and stone paths.','../assets/images/uploads/pkg_9aa23c1362974d76be0c3ee4.png',0,'active','2026-12-21 21:40:54'),(31,16,'Subterranean Crystals and Operatic Heights','Explore the glowing, cavernous depths and raw industrial wonder of the Geode Mine Shaft. Dress for an evening of unmatched drama, melody, and judgment at the Opera Epiclese, followed by a visit to the ethereal sunlit waters of the Real Annapausis.',24000.00,5,4,'A blend of underground industry and operatic grandeur. Expect dramatic interiors, glowing mineral caverns, and evenings of high-court pageantry.','Bring a smart evening outfit for the Opera Epiclese, warm layers for the Geode Mine Shaft, comfortable shoes for walking between venues, and a camera for cavern views.','../assets/images/uploads/pkg_4e631c88413af2f82bcc70a9.png',0,'active','2026-12-21 21:40:54'),(32,16,'Primordial Vistas and Abyssal Remains','Witness the cosmic, reality-bending marvels sealed within the Genesis of a Certain Micro-Universe. Meet gentle Melusines inside the pastel-hued, subterranean haven of Merusea Village before gazing upon the colossal, fossilized horn-peaks of the Elynas Skull.',31000.00,7,6,'A deeper, stranger journey through Fontaine\'s underwater and primordial wonders. Best for travelers who enjoy exploration, odd landscapes, and quiet, curious places.','Pack a swimsuit, waterproof outerwear, comfortable walking shoes, and a good camera. Bring layers for subterranean areas and sun protection for surface travel between sites.','../assets/images/uploads/pkg_4b2ee3ef331ce3a607de2197.png',0,'active','2026-12-21 21:40:54'),(33,17,'Turquoise Waters and Jagged Ridge Horizons','Soak in the bubbling, restorative leisure pools across the vibrant Ameyalco Waters. Take in breathtaking highland panoramas across the cliffs of Coatepec Mountain before traversing the rugged, canyon-carved trails of the Tezcatepetonco Range.',22000.00,5,4,'A highland route through hot pools, mountain cliffs, and rugged canyons. Best for travelers who want both relaxation and elevated views.','Pack swimwear, sturdy hiking shoes, breathable layers, sun protection, and a warm layer for highland evenings.','../assets/images/uploads/pkg_b0511314db7d5b689027c721.png',0,'active','2026-12-21 21:40:54'),(34,17,'Megalithic Secrets and the Ancient Sacred Spire','Traverse the towering volcanic pillars and forgotten earthen statues across the Land of Myriad Megaliths. Pay homage to ancestral legends at the sacred Pyro Archon Temple before ascending the cloud-capped, ceremonial heights of the Ancient Sacred Mountain.',35500.00,7,6,'A ceremonial and archaeological route through Natlan\'s megaliths, temples, and sacred heights. Expect long days, strong sun, and highland air.','Pack sturdy hiking shoes, breathable layers, sun protection, a warm layer for mountain heights, and a camera for wide landscapes.','../assets/images/uploads/pkg_438582dc03faa5527e347bdf.png',0,'active','2026-12-21 21:40:54'),(35,18,'Tundra Wilderness and Sovereign Stages','Traverse the trackless, wolf-haunted wilderness across the windswept Volkodlak Tundra. Stand before the austere grandeur of the Pale Crown Palace, then enjoy an evening of opera and ballet at the prestigious Korolevskiy Theater.',22000.00,5,4,'A contrast between wild tundra and refined theater. Expect long cold stretches, grand palace architecture, and an evening of formal performance.','Bring thermal layers, a warm coat, snow boots, gloves, and a smart outfit for the Korolevskiy Theater.','../assets/images/uploads/pkg_774ddcb7bd59b1bfaa20b0d2.png',0,'active','2026-12-21 21:40:54'),(36,18,'Thermal Canyons and Celestial Heights','Marvel at the geothermal geysers and fiery mineral rifts running through Flamefeather Valley. Listen to echoing, crystalline ocean winds deep inside Tidesong Cavern before scaling the snowbound peak of Cloudborne Altar.',34000.00,7,6,'A varied Snezhnaya route through geothermal valleys, echoing caverns, and a snowbound peak. Best for travelers who want dramatic terrain and changing conditions.','Pack thermal layers, a waterproof outer shell, sturdy snow boots, gloves, and a warm hat. Bring a camera and hand warmers for the summit.','../assets/images/uploads/pkg_5b9ed6af0bcc08a9c174d6bb.png',0,'active','2026-12-21 21:40:54');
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

-- Dump completed on 2026-12-21 22:15:33
