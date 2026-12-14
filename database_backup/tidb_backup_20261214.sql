-- TiDB Cloud Backup for toda_registration_db
-- Generated: 2026-12-14T02:20:40+00:00

SET FOREIGN_KEY_CHECKS=0;

-- Table: cache
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`) /*T![clustered_index] CLUSTERED */,
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES ('laravel-cache-despabiladeras@gmail.com|127.0.0.1', 'i:1;', '1796812930');
INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES ('laravel-cache-despabiladeras@gmail.com|127.0.0.1:timer', 'i:1796812929;', '1796812930');

-- Table: cache_locks
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`) /*T![clustered_index] CLUSTERED */,
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Table: drivers
CREATE TABLE `drivers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `driver_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `driver_id_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `toda_association` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `first_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `middle_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact_number` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `license_number` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `license_expiration` date DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) /*T![clustered_index] CLUSTERED */,
  UNIQUE KEY `drivers_driver_id_unique` (`driver_id`),
  UNIQUE KEY `drivers_license_number_unique` (`license_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=30007;

INSERT INTO `drivers` (`id`, `driver_id`, `driver_id_number`, `toda_association`, `first_name`, `middle_name`, `last_name`, `address`, `contact_number`, `license_number`, `license_expiration`, `status`, `created_at`, `updated_at`) VALUES ('2', 'DRV-2026-0002', 'DRV-ID-12345', 'BUHATODA', 'Pedro', 'Santos', 'Penduko', 'Bibincahan, Sorsogon City', '09223456789', 'N02-23-456789', '2026-09-15', 'active', '2026-08-31 04:03:38', '2026-11-07 05:14:17');
INSERT INTO `drivers` (`id`, `driver_id`, `driver_id_number`, `toda_association`, `first_name`, `middle_name`, `last_name`, `address`, `contact_number`, `license_number`, `license_expiration`, `status`, `created_at`, `updated_at`) VALUES ('3', 'DRV-2026-0003', NULL, NULL, 'Maria', 'Alim', 'Clara', 'Talisan, Sorsogon City', '09333456789', 'N03-34-567890', '2026-08-26', 'active', '2026-08-31 04:03:38', '2026-08-31 04:03:38');
INSERT INTO `drivers` (`id`, `driver_id`, `driver_id_number`, `toda_association`, `first_name`, `middle_name`, `last_name`, `address`, `contact_number`, `license_number`, `license_expiration`, `status`, `created_at`, `updated_at`) VALUES ('4', 'DRV-2026-0004', NULL, NULL, 'Jose', 'Mercado', 'Rizal', 'Salog, Sorsogon City', '09443456789', 'N04-45-678901', '2026-10-30', 'inactive', '2026-08-31 04:03:38', '2026-08-31 04:03:38');
INSERT INTO `drivers` (`id`, `driver_id`, `driver_id_number`, `toda_association`, `first_name`, `middle_name`, `last_name`, `address`, `contact_number`, `license_number`, `license_expiration`, `status`, `created_at`, `updated_at`) VALUES ('5', 'DRV-2026-0005', NULL, NULL, 'Andres', 'Castro', 'Bonifacio', 'Balogo, Sorsogon City', '09553456789', 'N05-56-789012', NULL, 'active', '2026-08-31 04:03:38', '2026-08-31 04:03:38');

-- Table: failed_jobs
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) /*T![clustered_index] CLUSTERED */,
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Table: franchise_renewals
CREATE TABLE `franchise_renewals` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `franchise_id` bigint unsigned NOT NULL,
  `previous_expiration_date` date NOT NULL,
  `new_expiration_date` date NOT NULL,
  `renewal_date` date NOT NULL,
  `reference_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `processed_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) /*T![clustered_index] CLUSTERED */,
  KEY `franchise_renewals_franchise_id_foreign` (`franchise_id`),
  KEY `franchise_renewals_processed_by_foreign` (`processed_by`),
  CONSTRAINT `franchise_renewals_franchise_id_foreign` FOREIGN KEY (`franchise_id`) REFERENCES `franchises` (`id`) ON DELETE CASCADE,
  CONSTRAINT `franchise_renewals_processed_by_foreign` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=30002;

INSERT INTO `franchise_renewals` (`id`, `franchise_id`, `previous_expiration_date`, `new_expiration_date`, `renewal_date`, `reference_number`, `remarks`, `processed_by`, `created_at`, `updated_at`) VALUES ('1', '4', '2026-10-10', '2027-10-10', '2026-09-30', NULL, NULL, NULL, '2026-09-30 02:02:29', '2026-09-30 02:02:29');

-- Table: franchises
CREATE TABLE `franchises` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `franchise_number` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `operator_id` bigint unsigned NOT NULL,
  `vehicle_id` bigint unsigned NOT NULL,
  `franchise_date` date NOT NULL,
  `expiration_date` date NOT NULL,
  `status` enum('active','expired','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `processed_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) /*T![clustered_index] CLUSTERED */,
  UNIQUE KEY `franchises_franchise_number_unique` (`franchise_number`),
  KEY `franchises_operator_id_foreign` (`operator_id`),
  KEY `franchises_vehicle_id_foreign` (`vehicle_id`),
  KEY `franchises_processed_by_foreign` (`processed_by`),
  CONSTRAINT `franchises_operator_id_foreign` FOREIGN KEY (`operator_id`) REFERENCES `operators` (`id`) ON DELETE CASCADE,
  CONSTRAINT `franchises_processed_by_foreign` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `franchises_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=30005;

INSERT INTO `franchises` (`id`, `franchise_number`, `operator_id`, `vehicle_id`, `franchise_date`, `expiration_date`, `status`, `processed_by`, `created_at`, `updated_at`) VALUES ('1', 'FR-2026-0001', '1', '1', '2025-10-31', '2026-10-30', 'active', NULL, '2026-08-31 04:03:38', '2026-08-31 04:03:38');
INSERT INTO `franchises` (`id`, `franchise_number`, `operator_id`, `vehicle_id`, `franchise_date`, `expiration_date`, `status`, `processed_by`, `created_at`, `updated_at`) VALUES ('2', 'FR-2026-0002', '2', '2', '2025-10-01', '2026-09-20', 'active', NULL, '2026-08-31 04:03:38', '2026-08-31 04:03:38');
INSERT INTO `franchises` (`id`, `franchise_number`, `operator_id`, `vehicle_id`, `franchise_date`, `expiration_date`, `status`, `processed_by`, `created_at`, `updated_at`) VALUES ('3', 'FR-2026-0003', '1', '3', '2025-08-31', '2026-08-26', 'active', NULL, '2026-08-31 04:03:38', '2026-08-31 04:03:38');
INSERT INTO `franchises` (`id`, `franchise_number`, `operator_id`, `vehicle_id`, `franchise_date`, `expiration_date`, `status`, `processed_by`, `created_at`, `updated_at`) VALUES ('4', 'FR-2026-0004', '2', '4', '2026-03-03', '2027-10-10', 'active', NULL, '2026-08-31 04:03:38', '2026-09-30 02:02:29');

-- Table: job_batches
CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`) /*T![clustered_index] CLUSTERED */
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Table: jobs
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`) /*T![clustered_index] CLUSTERED */,
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Table: members
CREATE TABLE `members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `member_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `first_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `middle_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact_number` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `membership_date` date NOT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) /*T![clustered_index] CLUSTERED */,
  UNIQUE KEY `members_member_id_unique` (`member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Table: migrations
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`) /*T![clustered_index] CLUSTERED */
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=30024;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('1', '0001_01_01_000000_create_users_table', '1');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('2', '0001_01_01_000001_create_cache_table', '1');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('3', '0001_01_01_000002_create_jobs_table', '1');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('4', '2026_08_08_042427_create_roles_table', '2');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('5', '2026_08_08_042600_add_role_id_to_users_table', '2');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('6', '2026_08_18_003824_create_drivers_table', '3');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('7', '2026_08_18_003901_create_operators_table', '3');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('8', '2026_08_18_003909_create_vehicles_table', '3');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('9', '2026_08_18_003921_create_franchises_table', '3');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('10', '2026_08_18_003935_create_members_table', '3');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('11', '2026_08_25_035916_add_profile_picture_to_users_table', '3');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('12', '2026_08_31_114926_add_relations_to_vehicles_table', '4');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('13', '2026_09_01_000001_create_franchise_renewals_table', '5');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('14', '2026_09_22_000001_add_theme_to_users_table', '6');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('15', '2026_09_22_000002_add_member_fields_to_users_table', '7');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('16', '2026_09_29_000001_create_todos_table', '8');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('17', '2026_09_30_000001_drop_renewal_fee_from_franchise_renewals_table', '9');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('18', '2026_11_06_050030_add_registration_fields_to_drivers_operators_and_vehicles_tables', '9');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('19', '2026_11_07_034232_add_processed_by_to_franchises_table', '10');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('20', '2026_12_04_000001_add_mtop_fields_to_operators_and_vehicles_tables', '11');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('21', '2026_12_04_000002_create_mtop_applications_table', '11');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('22', '2026_12_04_000003_create_mtop_permits_table', '11');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('23', '2026_12_04_000004_create_mtop_documents_table', '11');

-- Table: mtop_applications
CREATE TABLE `mtop_applications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `application_number` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `operator_id` bigint unsigned NOT NULL,
  `driver_id` bigint unsigned DEFAULT NULL,
  `vehicle_id` bigint unsigned NOT NULL,
  `franchise_id` bigint unsigned NOT NULL,
  `previous_mtop_application_id` bigint unsigned DEFAULT NULL,
  `is_operator_driver` tinyint(1) NOT NULL DEFAULT '0',
  `operator_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `operator_birthdate` date DEFAULT NULL,
  `operator_gender` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `operator_address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `operator_barangay` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `operator_contact_number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `toda_association` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `driver_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `driver_license_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `driver_contact_number` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `driver_address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `plate_number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `make_model` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `year_model` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `engine_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `chassis_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `or_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cr_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `insurance_expiration` date DEFAULT NULL,
  `franchise_number` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mtop_number` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `operating_zone` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_issued` date NOT NULL,
  `expiration_date` date NOT NULL,
  `application_type` enum('new','renewal') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new',
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `submitted_by` bigint unsigned DEFAULT NULL,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `rejected_at` timestamp NULL DEFAULT NULL,
  `review_remarks` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) /*T![clustered_index] CLUSTERED */,
  UNIQUE KEY `mtop_applications_application_number_unique` (`application_number`),
  KEY `mtop_applications_vehicle_id_foreign` (`vehicle_id`),
  KEY `mtop_applications_franchise_id_foreign` (`franchise_id`),
  KEY `mtop_applications_previous_mtop_application_id_foreign` (`previous_mtop_application_id`),
  KEY `mtop_applications_submitted_by_foreign` (`submitted_by`),
  KEY `mtop_applications_reviewed_by_foreign` (`reviewed_by`),
  KEY `mtop_applications_operator_id_status_index` (`operator_id`,`status`),
  KEY `mtop_applications_driver_id_status_index` (`driver_id`,`status`),
  KEY `mtop_applications_mtop_number_index` (`mtop_number`),
  KEY `mtop_applications_expiration_date_index` (`expiration_date`),
  CONSTRAINT `mtop_applications_driver_id_foreign` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `mtop_applications_franchise_id_foreign` FOREIGN KEY (`franchise_id`) REFERENCES `franchises` (`id`) ON DELETE CASCADE,
  CONSTRAINT `mtop_applications_operator_id_foreign` FOREIGN KEY (`operator_id`) REFERENCES `operators` (`id`) ON DELETE CASCADE,
  CONSTRAINT `mtop_applications_previous_mtop_application_id_foreign` FOREIGN KEY (`previous_mtop_application_id`) REFERENCES `mtop_applications` (`id`) ON DELETE SET NULL,
  CONSTRAINT `mtop_applications_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `mtop_applications_submitted_by_foreign` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `mtop_applications_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=30002;

INSERT INTO `mtop_applications` (`id`, `application_number`, `operator_id`, `driver_id`, `vehicle_id`, `franchise_id`, `previous_mtop_application_id`, `is_operator_driver`, `operator_name`, `operator_birthdate`, `operator_gender`, `operator_address`, `operator_barangay`, `operator_contact_number`, `toda_association`, `driver_name`, `driver_license_number`, `driver_contact_number`, `driver_address`, `plate_number`, `body_number`, `make_model`, `year_model`, `engine_number`, `chassis_number`, `or_number`, `cr_number`, `insurance_expiration`, `franchise_number`, `mtop_number`, `operating_zone`, `date_issued`, `expiration_date`, `application_type`, `status`, `submitted_by`, `reviewed_by`, `reviewed_at`, `approved_at`, `rejected_at`, `review_remarks`, `created_at`, `updated_at`) VALUES ('1', 'MTOP-APP-2026-0001', '2', '4', '4', '4', NULL, '0', 'Manuel Luis Quezon', '2026-12-09', 'Male', 'Pangpang, Sorsogon City', 'Brgy. Buhatan', '09181234567', 'BUHATODA', 'Jose Mercado Rizal', 'N04-45-678901', '09443456789', 'Salog, Sorsogon City', '012-JKL', 'BDY-123', 'Suzuki GD110', '2005', 'ENG-123', 'CHS-123', 'OR-123', 'CR-123', '2026-12-16', 'FR-2026-0004', 'MTOP-2026-0001', 'East District', '2026-03-03', '2027-10-10', 'new', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, '2026-12-04 03:01:39', '2026-12-04 03:01:39');

-- Table: mtop_documents
CREATE TABLE `mtop_documents` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `mtop_application_id` bigint unsigned NOT NULL,
  `document_type` enum('certificate_of_roadworthiness','certificate_of_franchise','previous_mtop') COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_size` bigint unsigned NOT NULL DEFAULT '0',
  `is_verified` tinyint(1) NOT NULL DEFAULT '0',
  `verified_by` bigint unsigned DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `verification_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) /*T![clustered_index] CLUSTERED */,
  UNIQUE KEY `mtop_app_doc_type_unique` (`mtop_application_id`,`document_type`),
  KEY `mtop_documents_verified_by_foreign` (`verified_by`),
  CONSTRAINT `mtop_documents_mtop_application_id_foreign` FOREIGN KEY (`mtop_application_id`) REFERENCES `mtop_applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `mtop_documents_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=30004;

INSERT INTO `mtop_documents` (`id`, `mtop_application_id`, `document_type`, `original_name`, `file_path`, `mime_type`, `file_size`, `is_verified`, `verified_by`, `verified_at`, `verification_remarks`, `created_at`, `updated_at`) VALUES ('1', '1', 'certificate_of_roadworthiness', 'icondownload.png', 'mtop_documents/1/DksBApX6y5sp8SqH4JISLx7ajkr9ZctASydyJYTZ.png', 'image/png', '6051', '0', NULL, NULL, NULL, '2026-12-04 03:01:40', '2026-12-04 03:01:40');
INSERT INTO `mtop_documents` (`id`, `mtop_application_id`, `document_type`, `original_name`, `file_path`, `mime_type`, `file_size`, `is_verified`, `verified_by`, `verified_at`, `verification_remarks`, `created_at`, `updated_at`) VALUES ('2', '1', 'certificate_of_franchise', 'icondownload.png', 'mtop_documents/1/P3Bw3FMuwYrOrVK29V6RDznUXpeVI3E1Ah2qipS9.png', 'image/png', '6051', '0', NULL, NULL, NULL, '2026-12-04 03:01:40', '2026-12-04 03:01:40');
INSERT INTO `mtop_documents` (`id`, `mtop_application_id`, `document_type`, `original_name`, `file_path`, `mime_type`, `file_size`, `is_verified`, `verified_by`, `verified_at`, `verification_remarks`, `created_at`, `updated_at`) VALUES ('3', '1', 'previous_mtop', 'icondownload.png', 'mtop_documents/1/NjTV4HPR7SNLMXiUzsTTQCDuoVsdWqCpYdyzJyIL.png', 'image/png', '6051', '0', NULL, NULL, NULL, '2026-12-04 03:01:40', '2026-12-04 03:01:40');

-- Table: mtop_permits
CREATE TABLE `mtop_permits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `mtop_application_id` bigint unsigned NOT NULL,
  `operator_id` bigint unsigned NOT NULL,
  `driver_id` bigint unsigned DEFAULT NULL,
  `vehicle_id` bigint unsigned NOT NULL,
  `franchise_id` bigint unsigned NOT NULL,
  `mtop_number` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `franchise_number` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `operating_zone` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_issued` date NOT NULL,
  `expiration_date` date NOT NULL,
  `permit_type` enum('new','renewal') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new',
  `status` enum('registered','superseded') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'registered',
  `registered_by` bigint unsigned DEFAULT NULL,
  `registered_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) /*T![clustered_index] CLUSTERED */,
  UNIQUE KEY `mtop_permits_mtop_application_id_unique` (`mtop_application_id`),
  KEY `mtop_permits_vehicle_id_foreign` (`vehicle_id`),
  KEY `mtop_permits_franchise_id_foreign` (`franchise_id`),
  KEY `mtop_permits_registered_by_foreign` (`registered_by`),
  KEY `mtop_permits_operator_id_status_index` (`operator_id`,`status`),
  KEY `mtop_permits_driver_id_status_index` (`driver_id`,`status`),
  KEY `mtop_permits_mtop_number_index` (`mtop_number`),
  KEY `mtop_permits_expiration_date_index` (`expiration_date`),
  CONSTRAINT `mtop_permits_driver_id_foreign` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `mtop_permits_franchise_id_foreign` FOREIGN KEY (`franchise_id`) REFERENCES `franchises` (`id`) ON DELETE CASCADE,
  CONSTRAINT `mtop_permits_mtop_application_id_foreign` FOREIGN KEY (`mtop_application_id`) REFERENCES `mtop_applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `mtop_permits_operator_id_foreign` FOREIGN KEY (`operator_id`) REFERENCES `operators` (`id`) ON DELETE CASCADE,
  CONSTRAINT `mtop_permits_registered_by_foreign` FOREIGN KEY (`registered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `mtop_permits_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Table: operators
CREATE TABLE `operators` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `operator_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `toda_association` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `first_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `middle_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `birthdate` date DEFAULT NULL,
  `gender` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `barangay` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_number` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) /*T![clustered_index] CLUSTERED */,
  UNIQUE KEY `operators_operator_id_unique` (`operator_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=30004;

INSERT INTO `operators` (`id`, `operator_id`, `toda_association`, `first_name`, `middle_name`, `last_name`, `birthdate`, `gender`, `address`, `barangay`, `contact_number`, `email`, `status`, `created_at`, `updated_at`) VALUES ('1', 'OPR-2026-0001', NULL, 'Emilio', 'Famy', 'Aguinaldo', NULL, NULL, 'Bacon, Sorsogon City', NULL, '09171234567', 'emilio@gmail.com', 'active', '2026-08-31 04:03:38', '2026-08-31 04:03:38');
INSERT INTO `operators` (`id`, `operator_id`, `toda_association`, `first_name`, `middle_name`, `last_name`, `birthdate`, `gender`, `address`, `barangay`, `contact_number`, `email`, `status`, `created_at`, `updated_at`) VALUES ('2', 'OPR-2026-0002', NULL, 'Manuel', 'Luis', 'Quezon', '2026-12-09', 'Male', 'Pangpang, Sorsogon City', 'Brgy. Buhatan', '09181234567', 'manuel@gmail.com', 'active', '2026-08-31 04:03:38', '2026-12-04 03:01:39');
INSERT INTO `operators` (`id`, `operator_id`, `toda_association`, `first_name`, `middle_name`, `last_name`, `birthdate`, `gender`, `address`, `barangay`, `contact_number`, `email`, `status`, `created_at`, `updated_at`) VALUES ('3', 'OPR-2026-0003', NULL, 'Apolinario', 'Maranan', 'Mabini', NULL, NULL, 'Cabid-an, Sorsogon City', NULL, '09191234567', 'apolinario@gmail.com', 'inactive', '2026-08-31 04:03:38', '2026-08-31 04:03:38');

-- Table: password_reset_tokens
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`) /*T![clustered_index] CLUSTERED */
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Table: roles
CREATE TABLE `roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) /*T![clustered_index] CLUSTERED */,
  UNIQUE KEY `roles_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=30003;

INSERT INTO `roles` (`id`, `name`, `created_at`, `updated_at`) VALUES ('1', 'admin', '2026-08-08 04:49:34', '2026-08-08 04:49:34');
INSERT INTO `roles` (`id`, `name`, `created_at`, `updated_at`) VALUES ('2', 'staff', '2026-08-31 04:03:38', '2026-08-31 04:03:38');

-- Table: sessions
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`) /*T![clustered_index] CLUSTERED */,
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES ('CIA7X2IgNpyShV3oYYtra1rfkdl0Wp4AxCoBtDcK', NULL, '175.158.214.201', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'eyJfdG9rZW4iOiJ1cWpNWTJQdXducFJkcDlCU2JFZWRwMjJQd1Z1N21WMWNkZzF2Sm5vIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL3Rmcm8tcmVnLXN5cy5vbnJlbmRlci5jb21cL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9fQ==', '1796960450');
INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES ('claqVsuvV1MOb7e1EEHvB1o3ZxE7VlLCv1kyXXgm', '30009', '175.158.214.201', 'Mozilla/5.0 (Linux; Android 15; Infinix X6726B Build/AP3A.240905.015.A2; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/158.0.8127.92 Mobile Safari/537.36 [FB_IAB/FB4A;FBAV/590.0.0.61.199;]', 'eyJfdG9rZW4iOiJHa2hjZ3NXYVljSDB4ODkxVEtBVlg2eERQYm1rTmMxQlZ4NGZoaE5GIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC90ZnJvLXJlZy1zeXMub25yZW5kZXIuY29tXC9yZXBvcnRzXC9wZGYiLCJyb3V0ZSI6InJlcG9ydHMucGRmIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfSwibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjMwMDA5fQ==', '1796960398');
INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES ('ClTxOZacupbl1BGyF607kV5mvO0mxi0qN8OzZ1fm', NULL, '34.168.108.203', 'Go-http-client/2.0', 'eyJfdG9rZW4iOiJlUERGNkFEanVQQUhMek5SVTVwTVJDckxyc1drSk5KMlRGVVUxczF1IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC90ZnJvLXJlZy1zeXMub25yZW5kZXIuY29tIiwicm91dGUiOm51bGx9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19', '1796824835');
INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES ('kzAygf7A3KyABw61zL0ZZzkkeblHIbfCqp9l7nsj', NULL, '208.71.224.156', 'Mozilla/5.0 (Linux; Android 15; Infinix X6726B Build/AP3A.240905.015.A2; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/158.0.8127.92 Mobile Safari/537.36 [FB_IAB/FB4A;FBAV/589.0.0.118.98;]', 'eyJfdG9rZW4iOiJ1ZUdqeG5yNjF4UVZmVHR2NnUzUmk5N25ickZLYnF3SWRnMHVna1JQIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL3Rmcm8tcmVnLXN5cy5vbnJlbmRlci5jb21cL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9fQ==', '1796826139');
INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES ('rqRnrSVpww2hdhUVrMPatnkA92pcgEZE0QZYRG9r', NULL, '203.177.59.198', 'Mozilla/5.0 (Linux; Android 13; TECNO BG6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'eyJfdG9rZW4iOiJrN3VmMk5iWEk1b01XSnNnRjE2dnAzZEZSRXpWTmdiUktJbFZaQ1BBIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC90ZnJvLXJlZy1zeXMub25yZW5kZXIuY29tXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', '1796960455');
INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES ('scKwNxpZStBSKvGbA5CMajSRvZfN4zfsS9y0z2I6', NULL, '114.108.207.168', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'eyJfdG9rZW4iOiJsRzg4b0U5MW9WUWFFTzVlTjNpcUtzUEJqTXdsMVhGWkVGRlZTVmVEIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC90ZnJvLXJlZy1zeXMub25yZW5kZXIuY29tXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', '1796960405');
INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES ('soPm4Hhp8VPRaAVXgHhXy3sv4kkaCHlVNXZcQkQ5', NULL, '49.145.119.188', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiJMMnZZaURzQW15ZXFWVHFCdUlOT01WZEpYS2RybUg2WHZvN0g2Zm56IiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL3Rmcm8tcmVnLXN5cy5vbnJlbmRlci5jb21cL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9fQ==', '1796824992');
INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES ('UABs1nox7SszOHDS9zI94L7X3gHENV3ntjCpubVW', NULL, '34.168.108.203', 'Go-http-client/2.0', 'eyJfdG9rZW4iOiJ6NW9iTWFubjNlbHN5akRqMEoyRFBpZktmMWZUeDdPM3plQUg1YzNMIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC90ZnJvLXJlZy1zeXMub25yZW5kZXIuY29tXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', '1796824835');
INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES ('UzyDshYrQYEI9e8EQqvWGSe0HFn0mM8ReYWvhvvq', NULL, '208.71.224.156', 'curl/8.22.0', 'eyJfdG9rZW4iOiJHNDU2ek9JaUlWNFlIOGNmVVpUdXBMZTVZdm9qUVBDZGRGNzJ3aUV3IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC90ZnJvLXJlZy1zeXMub25yZW5kZXIuY29tXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', '1797214788');
INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES ('Y32VuWkXWIpUsEB1gnQlHOXP4siTSdiUOVVzu7eS', NULL, '::1', 'Go-http-client/1.1', 'eyJfdG9rZW4iOiJGM1ZlUTF6MVhRTXBHaXJKWHRRM25BMlE1UTFybjFMN3FLS2Jsa1FzIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', '1796824834');

-- Table: todos
CREATE TABLE `todos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `assigned_to` bigint unsigned DEFAULT NULL,
  `week_start` date DEFAULT NULL,
  `week_end` date DEFAULT NULL,
  `deadline` date DEFAULT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) /*T![clustered_index] CLUSTERED */,
  KEY `todos_created_by_foreign` (`created_by`),
  KEY `todos_assigned_to_status_index` (`assigned_to`,`status`),
  KEY `todos_week_start_week_end_index` (`week_start`,`week_end`),
  CONSTRAINT `todos_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `todos_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=30004;

INSERT INTO `todos` (`id`, `title`, `description`, `assigned_to`, `week_start`, `week_end`, `deadline`, `status`, `completed_at`, `created_by`, `created_at`, `updated_at`) VALUES ('1', 'Verify driver registration records', 'Review and cross-check newly submitted driver licenses and TODA clearance records.', NULL, '2026-09-28', '2026-10-04', '2026-10-02', 'completed', '2026-09-29 03:27:17', NULL, '2026-09-29 02:57:37', '2026-09-29 03:27:17');
INSERT INTO `todos` (`id`, `title`, `description`, `assigned_to`, `week_start`, `week_end`, `deadline`, `status`, `completed_at`, `created_by`, `created_at`, `updated_at`) VALUES ('2', 'Update vehicle registration records', 'Ensure plate numbers and motor numbers match LTO registration files.', NULL, '2026-09-28', '2026-10-04', '2026-10-03', 'completed', '2026-09-28 02:57:37', NULL, '2026-09-29 02:57:37', '2026-09-29 02:57:37');
INSERT INTO `todos` (`id`, `title`, `description`, `assigned_to`, `week_start`, `week_end`, `deadline`, `status`, `completed_at`, `created_by`, `created_at`, `updated_at`) VALUES ('3', 'Process expiring franchise renewals', 'Contact operators with franchises expiring within 30 days and assist in renewal submission.', NULL, '2026-09-28', '2026-10-04', '2026-10-04', 'completed', '2026-09-29 03:27:24', NULL, '2026-09-29 02:57:37', '2026-09-29 03:27:24');

-- Table: users
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `member_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact_number` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `profile_picture` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `theme` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'light',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `role_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`) /*T![clustered_index] CLUSTERED */,
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_member_id_unique` (`member_id`),
  KEY `users_role_id_foreign` (`role_id`),
  CONSTRAINT `users_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=60009;

INSERT INTO `users` (`id`, `member_id`, `name`, `email`, `contact_number`, `address`, `status`, `email_verified_at`, `password`, `profile_picture`, `theme`, `remember_token`, `created_at`, `updated_at`, `role_id`) VALUES ('30009', 'MEM-2026-0005', 'ADMINISTRATOR', 'admin@gmail.com', '09123456789', 'Sorsogon city', 'active', NULL, '$2y$12$.bznESuGA0LGNa.LjCJQJehaNUB4s0RIFNvS/DuutM0loSEqVk.jm', NULL, 'dark', NULL, '2026-12-08 05:01:49', '2026-12-11 03:40:45', '1');
INSERT INTO `users` (`id`, `member_id`, `name`, `email`, `contact_number`, `address`, `status`, `email_verified_at`, `password`, `profile_picture`, `theme`, `remember_token`, `created_at`, `updated_at`, `role_id`) VALUES ('30010', 'MEM-2026-0006', 'Staff', 'staff@gmail.com', '09987654321', 'Sorsogon city', 'active', NULL, '$2y$12$oNQqi.fksBpeIWI3drA3cuZ2wlKSgwaBOKYxqIjLLN/nkAQMyIWw2', NULL, 'light', NULL, '2026-12-08 05:03:04', '2026-12-08 05:03:04', '2');

-- Table: vehicles
CREATE TABLE `vehicles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `vehicle_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `plate_number` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `franchise_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lto_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `or_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cr_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `make` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `model` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `year_model` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `color` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `motor_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `chassis_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vehicle_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `registration_expiration` date DEFAULT NULL,
  `insurance_expiration` date DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `driver_id` bigint unsigned DEFAULT NULL,
  `operator_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`) /*T![clustered_index] CLUSTERED */,
  UNIQUE KEY `vehicles_vehicle_id_unique` (`vehicle_id`),
  UNIQUE KEY `vehicles_plate_number_unique` (`plate_number`),
  KEY `vehicles_driver_id_foreign` (`driver_id`),
  KEY `vehicles_operator_id_foreign` (`operator_id`),
  CONSTRAINT `vehicles_driver_id_foreign` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `vehicles_operator_id_foreign` FOREIGN KEY (`operator_id`) REFERENCES `operators` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=30005;

INSERT INTO `vehicles` (`id`, `vehicle_id`, `plate_number`, `body_number`, `franchise_number`, `lto_number`, `or_number`, `cr_number`, `make`, `model`, `year_model`, `color`, `motor_number`, `chassis_number`, `vehicle_type`, `registration_expiration`, `insurance_expiration`, `status`, `created_at`, `updated_at`, `driver_id`, `operator_id`) VALUES ('1', 'VEH-2026-0001', '123-ABC', NULL, NULL, NULL, NULL, NULL, 'Kawasaki', 'Barako 175', NULL, 'Black', NULL, NULL, NULL, NULL, NULL, 'active', '2026-08-31 04:03:38', '2026-08-31 04:03:38', NULL, NULL);
INSERT INTO `vehicles` (`id`, `vehicle_id`, `plate_number`, `body_number`, `franchise_number`, `lto_number`, `or_number`, `cr_number`, `make`, `model`, `year_model`, `color`, `motor_number`, `chassis_number`, `vehicle_type`, `registration_expiration`, `insurance_expiration`, `status`, `created_at`, `updated_at`, `driver_id`, `operator_id`) VALUES ('2', 'VEH-2026-0002', '456-DEF', NULL, NULL, NULL, NULL, NULL, 'Honda', 'TMX 125', NULL, 'Red', NULL, NULL, NULL, NULL, NULL, 'active', '2026-08-31 04:03:38', '2026-09-30 06:40:25', '5', '1');
INSERT INTO `vehicles` (`id`, `vehicle_id`, `plate_number`, `body_number`, `franchise_number`, `lto_number`, `or_number`, `cr_number`, `make`, `model`, `year_model`, `color`, `motor_number`, `chassis_number`, `vehicle_type`, `registration_expiration`, `insurance_expiration`, `status`, `created_at`, `updated_at`, `driver_id`, `operator_id`) VALUES ('3', 'VEH-2026-0003', '789-GHI', NULL, NULL, NULL, NULL, NULL, 'Yamaha', 'YTX 125', NULL, 'Blue', NULL, NULL, NULL, NULL, NULL, 'active', '2026-08-31 04:03:38', '2026-08-31 04:03:38', NULL, NULL);
INSERT INTO `vehicles` (`id`, `vehicle_id`, `plate_number`, `body_number`, `franchise_number`, `lto_number`, `or_number`, `cr_number`, `make`, `model`, `year_model`, `color`, `motor_number`, `chassis_number`, `vehicle_type`, `registration_expiration`, `insurance_expiration`, `status`, `created_at`, `updated_at`, `driver_id`, `operator_id`) VALUES ('4', 'VEH-2026-0004', '012-JKL', 'BDY-123', NULL, NULL, 'OR-123', 'CR-123', 'Suzuki', 'GD110', '2005', 'Gray', NULL, NULL, NULL, NULL, '2026-12-16', 'active', '2026-08-31 04:03:38', '2026-12-04 03:01:39', NULL, NULL);

SET FOREIGN_KEY_CHECKS=1;
