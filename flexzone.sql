-- FlexZone v2.0 Database Schema
-- Dual-compatible with MySQL 8.x and MariaDB 10.4+

SET NAMES utf8mb4;
SET @OLD_TIME_ZONE=@@TIME_ZONE;
SET TIME_ZONE='+00:00';
SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS;
SET FOREIGN_KEY_CHECKS=0;
SET @OLD_SQL_MODE=@@SQL_MODE;
SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';

-- --------------------------------------------------------
-- Table: badges
-- --------------------------------------------------------
DROP TABLE IF EXISTS `user_badges`;
DROP TABLE IF EXISTS `badges`;
CREATE TABLE `badges` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `badge_type` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `icon` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `badge_type` (`badge_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table: users
-- --------------------------------------------------------
DROP TABLE IF EXISTS `support_messages`;
DROP TABLE IF EXISTS `progressive_overload`;
DROP TABLE IF EXISTS `workout_log`;
DROP TABLE IF EXISTS `workout_exercises`;
DROP TABLE IF EXISTS `workouts`;
DROP TABLE IF EXISTS `weight_log`;
DROP TABLE IF EXISTS `body_measurements`;
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `avatar` varchar(255) DEFAULT 'default_avatar.png',
  `height_cm` decimal(5,2) DEFAULT NULL,
  `weight_kg` decimal(5,2) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `gender` varchar(50) DEFAULT NULL,
  `activity_level` varchar(50) DEFAULT NULL,
  `fitness_goal` varchar(255) DEFAULT NULL,
  `streak_current` int(11) NOT NULL DEFAULT 0,
  `streak_max` int(11) NOT NULL DEFAULT 0,
  `total_workouts` int(11) NOT NULL DEFAULT 0,
  `garage` text DEFAULT NULL,
  `settings` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `layout_preferences` text DEFAULT NULL,
  `privacy_settings` text DEFAULT NULL,
  `hydration_data` text DEFAULT NULL,
  `challenge_data` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table: body_measurements
-- --------------------------------------------------------
CREATE TABLE `body_measurements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `log_date` date NOT NULL,
  `weight_kg` decimal(5,2) DEFAULT NULL,
  `chest_cm` decimal(5,2) DEFAULT NULL,
  `waist_cm` decimal(5,2) DEFAULT NULL,
  `arms_cm` decimal(5,2) DEFAULT NULL,
  `thighs_cm` decimal(5,2) DEFAULT NULL,
  `photo_front` varchar(255) DEFAULT NULL,
  `photo_side` varchar(255) DEFAULT NULL,
  `photo_back` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `is_private` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `idx_bm_user_date` (`user_id`,`log_date`),
  CONSTRAINT `body_measurements_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table: exercises
-- --------------------------------------------------------
DROP TABLE IF EXISTS `exercises`;
CREATE TABLE `exercises` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `exercise_name` varchar(255) NOT NULL,
  `type` enum('Strength','Cardio','Warm-up','Cool-down','Flexibility') DEFAULT 'Strength',
  `description` text DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `met_value` decimal(4,2) DEFAULT NULL,
  `muscle_group` varchar(100) DEFAULT NULL,
  `equipment` varchar(255) DEFAULT 'None',
  `difficulty` enum('Beginner','Intermediate','Advanced') DEFAULT 'Beginner',
  `default_reps` int(11) DEFAULT NULL COMMENT 'Default repetition count for strength',
  `default_duration` int(11) DEFAULT NULL COMMENT 'Default duration in seconds',
  PRIMARY KEY (`id`),
  KEY `idx_ex_type_muscle` (`type`,`muscle_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table: login_attempts
-- --------------------------------------------------------
DROP TABLE IF EXISTS `login_attempts`;
CREATE TABLE `login_attempts` (
  `attempt_key` varchar(128) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `attempts` int(11) NOT NULL DEFAULT 1,
  `last_attempt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`attempt_key`),
  KEY `idx_la_last_attempt` (`last_attempt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table: user_badges
-- --------------------------------------------------------
CREATE TABLE `user_badges` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `badge_type` varchar(50) NOT NULL,
  `unlocked_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_badge` (`user_id`,`badge_type`),
  KEY `fk_ub_badge_type` (`badge_type`),
  CONSTRAINT `user_badges_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ub_badge_type` FOREIGN KEY (`badge_type`) REFERENCES `badges` (`badge_type`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table: weight_log
-- --------------------------------------------------------
CREATE TABLE `weight_log` (
  `log_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `weight_kg` decimal(5,2) NOT NULL,
  `log_day` date NOT NULL,
  `log_date` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  UNIQUE KEY `uniq_weight_user_day` (`user_id`,`log_day`),
  KEY `idx_user_date` (`user_id`,`log_date`),
  CONSTRAINT `weight_log_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table: workouts
-- --------------------------------------------------------
CREATE TABLE `workouts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `duration_min` int(11) DEFAULT NULL,
  `difficulty` enum('Beginner','Intermediate','Advanced') DEFAULT 'Beginner',
  `equipment` varchar(255) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `workouts_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table: workout_exercises
-- --------------------------------------------------------
CREATE TABLE `workout_exercises` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `workout_id` int(11) NOT NULL,
  `exercise_id` int(11) NOT NULL,
  `sets` int(11) DEFAULT NULL,
  `reps` int(11) DEFAULT NULL,
  `duration_seconds` int(11) DEFAULT NULL,
  `rest_seconds` int(11) DEFAULT NULL,
  `order_index` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `workout_id` (`workout_id`),
  KEY `exercise_id` (`exercise_id`),
  CONSTRAINT `workout_exercises_ibfk_1` FOREIGN KEY (`workout_id`) REFERENCES `workouts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `workout_exercises_ibfk_2` FOREIGN KEY (`exercise_id`) REFERENCES `exercises` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table: workout_log
-- --------------------------------------------------------
CREATE TABLE `workout_log` (
  `log_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `workout_id` int(11) DEFAULT NULL,
  `workout_name` varchar(255) DEFAULT NULL,
  `duration_seconds` int(11) DEFAULT NULL,
  `calories_burned` decimal(7,2) DEFAULT NULL,
  `log_date` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  KEY `user_id` (`user_id`),
  KEY `workout_id` (`workout_id`),
  KEY `idx_user_date` (`user_id`,`log_date`),
  CONSTRAINT `workout_log_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `workout_log_ibfk_2` FOREIGN KEY (`workout_id`) REFERENCES `workouts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table: progressive_overload
-- --------------------------------------------------------
CREATE TABLE `progressive_overload` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `exercise_id` int(11) DEFAULT NULL,
  `exercise_name` varchar(100) NOT NULL,
  `weight` decimal(6,2) NOT NULL COMMENT 'Canonical kilograms',
  `reps` int(11) NOT NULL,
  `estimated_1rm` decimal(6,2) NOT NULL,
  `log_date` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_po_user_ex` (`user_id`,`exercise_name`,`log_date`),
  KEY `fk_po_exercise` (`exercise_id`),
  CONSTRAINT `fk_po_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_po_exercise` FOREIGN KEY (`exercise_id`) REFERENCES `exercises` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table: support_messages
-- --------------------------------------------------------
CREATE TABLE `support_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(120) NOT NULL,
  `subject` varchar(160) NOT NULL,
  `message` text NOT NULL,
  `source` enum('contact','help') NOT NULL DEFAULT 'contact',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sm_created` (`created_at`),
  CONSTRAINT `fk_sm_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Seed: exercises (100 canonical exercises with anatomical SVG keys)
-- --------------------------------------------------------
INSERT INTO `exercises` (`id`,`exercise_name`,`type`,`description`,`image_url`,`met_value`,`muscle_group`,`equipment`,`difficulty`,`default_reps`,`default_duration`) VALUES
(1,'Jumping Jacks','Warm-up','A classic full-body cardio exercise to get your heart rate up.','svg:jumping_jacks',8.00,'Full Body','None','Beginner',NULL,60),
(2,'Arm Circles','Warm-up','Simple dynamic stretch for shoulders.','svg:arm_circles',3.00,'Shoulders','None','Beginner',NULL,30),
(3,'High Knees','Warm-up','Running in place while lifting knees high to engage core and legs.','svg:high_knees',8.00,'Legs','None','Beginner',NULL,45),
(4,'Butt Kicks','Warm-up','Jogging in place kicking heels towards glutes to warm up hamstrings.','svg:butt_kicks',7.00,'Legs','None','Beginner',NULL,45),
(5,'Torso Twists','Warm-up','Standing rotation to warm up the spine and obliques.','svg:torso_twists',2.50,'Core','None','Beginner',NULL,30),
(6,'Inchworms','Warm-up','Walk out from standing to plank position to warm up hamstrings and shoulders.','svg:inchworms',4.00,'Full Body','None','Intermediate',8,NULL),
(7,'Leg Swings','Warm-up','Dynamic stretching for hips and hamstrings.','svg:leg_swings',3.00,'Legs','None','Beginner',NULL,30),
(8,'Band Pull-Aparts','Warm-up','Rear delt and posture correction exercise.','svg:band_pull_aparts',3.00,'Shoulders','Resistance Band','Beginner',15,NULL),
(9,'Shoulder Dislocations','Warm-up','Mobility exercise using a band or stick to rotate shoulders.','svg:shoulder_dislocations',3.00,'Shoulders','Resistance Band','Intermediate',10,NULL),
(10,'Push-ups','Strength','Classic bodyweight exercise for chest, shoulders, and triceps.','svg:pushups',3.80,'Chest','None','Beginner',12,NULL),
(11,'Squats','Strength','Full body exercise primarily targeting legs and glutes.','svg:squats',5.00,'Legs','None','Beginner',15,NULL),
(12,'Plank','Strength','Isometric core strengthening exercise.','svg:plank',2.80,'Core','None','Beginner',NULL,45),
(13,'Lunges','Strength','Unilateral leg exercise for balance and strength.','svg:lunges',4.00,'Legs','None','Beginner',10,NULL),
(14,'Dumbbell Rows','Strength','Compound back exercise focusing on lats and biceps.','svg:dumbbell_rows',4.50,'Back','Dumbbells','Intermediate',12,NULL),
(15,'Overhead Press','Strength','Vertical pushing movement for shoulders.','svg:overhead_press',4.00,'Shoulders','Dumbbells','Intermediate',10,NULL),
(16,'Bicep Curls','Strength','Isolation exercise for biceps.','svg:bicep_curls',3.50,'Arms','Dumbbells','Beginner',12,NULL),
(17,'Goblet Squats','Strength','Squat variation holding a dumbbell at chest height.','svg:goblet_squats',5.50,'Legs','Dumbbells','Intermediate',12,NULL),
(18,'Lateral Raises','Strength','Isolation exercise for lateral deltoids.','svg:lateral_raises',3.50,'Shoulders','Dumbbells','Intermediate',12,NULL),
(19,'Barbell Deadlift','Strength','Full-body compound movement focusing on the posterior chain.','svg:bb_deadlift',6.00,'Back','Barbell','Advanced',8,NULL),
(20,'Barbell Bench Press','Strength','Primary compound pushing exercise for chest.','svg:bb_bench_press',5.00,'Chest','Barbell, Bench','Intermediate',10,NULL),
(21,'Barbell Squat','Strength','The king of leg exercises using a barbell.','svg:bb_squat',6.00,'Legs','Barbell','Advanced',8,NULL),
(22,'Bent Over Rows','Strength','Compound pull exercise for back thickness.','svg:bb_rows',5.00,'Back','Barbell','Intermediate',10,NULL),
(23,'Kettlebell Swing','Cardio','Explosive hip-hinge movement for conditioning and power.','svg:kb_swing',8.00,'Full Body','Kettlebell','Intermediate',20,NULL),
(24,'Turkish Get-Up','Strength','Complex full-body movement for stability and strength.','svg:turkish_getup',6.50,'Full Body','Kettlebell','Advanced',5,NULL),
(25,'Goblet Squat (KB)','Strength','Deep squat holding kettlebell at chest.','svg:kb_squat',5.50,'Legs','Kettlebell','Beginner',12,NULL),
(26,'Pull-ups','Strength','Bodyweight vertical pull for back width.','svg:pullups',5.00,'Back','Pull-up Bar','Advanced',5,NULL),
(27,'Chin-ups','Strength','Vertical pull with supinated grip, hitting biceps more.','svg:chinups',5.00,'Back','Pull-up Bar','Intermediate',6,NULL),
(28,'Hanging Leg Raises','Strength','Core exercise targeting lower abs.','svg:hanging_leg_raise',4.00,'Core','Pull-up Bar','Advanced',10,NULL),
(29,'Dumbbell Chest Press','Strength','Chest press performed on a flat bench.','svg:db_bench_press',4.50,'Chest','Dumbbells, Bench','Intermediate',12,NULL),
(30,'Bench Dips','Strength','Tricep isolation using the edge of a bench.','svg:bench_dips',4.00,'Arms','Bench','Beginner',15,NULL),
(31,'Step-ups','Strength','Unilateral leg exercise stepping onto the bench.','svg:step_ups',5.00,'Legs','Bench','Beginner',12,NULL),
(32,'Banded Face Pulls','Strength','Shoulder health and rear delt exercise.','svg:face_pulls',3.50,'Shoulders','Resistance Band','Intermediate',15,NULL),
(33,'Banded Squats','Strength','Squats with added resistance from the band.','svg:banded_squats',5.00,'Legs','Resistance Band','Beginner',15,NULL),
(34,'Treadmill Run','Cardio','Steady state running or jogging.','svg:treadmill_run',9.00,'Legs','Treadmill','Beginner',NULL,600),
(35,'Treadmill Incline Walk','Cardio','Low impact high intensity walking.','svg:treadmill_incline',6.00,'Legs','Treadmill','Beginner',NULL,900),
(36,'Stationary Bike','Cardio','Cycling for cardiovascular endurance.','svg:bike_ride',7.50,'Legs','Bike','Beginner',NULL,900),
(37,'HIIT Bike Sprints','Cardio','High intensity interval sprinting on bike.','svg:bike_sprints',10.00,'Legs','Bike','Intermediate',NULL,300),
(38,'Cobra Stretch','Cool-down','Stretches the abdominal muscles and lower back.','svg:cobra',2.00,'Core','None','Beginner',NULL,30),
(39,'Child Pose','Cool-down','Resting pose that stretches the back and hips.','svg:child_pose',1.50,'Back','None','Beginner',NULL,30),
(40,'Standing Hamstring Stretch','Cool-down','Static stretch for the back of the leg.','svg:hamstring_stretch',1.50,'Legs','None','Beginner',NULL,30),
(41,'Quad Stretch','Cool-down','Standing one-leg stretch for the front of the thigh.','svg:quad_stretch',1.50,'Legs','None','Beginner',NULL,30),
(42,'Butterfly Stretch','Cool-down','Seated stretch for hips and groin.','svg:butterfly',1.50,'Legs','None','Beginner',NULL,45),
(43,'Cat-Cow Stretch','Cool-down','Gentle flow between arching and rounding the back.','svg:cat_cow',2.00,'Back','None','Beginner',NULL,60),
(44,'Pigeon Pose','Cool-down','Deep glute and hip opener.','svg:pigeon_pose',1.80,'Legs','None','Intermediate',NULL,45),
(45,'Triceps Stretch','Cool-down','Overhead arm stretch for triceps.','svg:tricep_stretch',1.50,'Arms','None','Beginner',NULL,30),
(46,'Doorway Chest Stretch','Cool-down','Opens up the chest using a doorframe.','svg:doorway_stretch',1.50,'Chest','None','Beginner',NULL,30),
(47,'Dumbbell Romanian Deadlift','Strength','Targeting hamstrings and glutes with controlled descent.','svg:db_rdl',5.00,'Legs','Dumbbells','Intermediate',12,NULL),
(48,'Dumbbell Tricep Extension','Strength','Overhead extension to isolate the triceps.','svg:db_tricep_ext',3.00,'Arms','Dumbbells','Beginner',12,NULL),
(49,'Dumbbell Hammer Curls','Strength','Neutral grip curls for brachialis and biceps.','svg:db_hammer_curls',3.00,'Arms','Dumbbells','Beginner',12,NULL),
(50,'Weighted Lunges','Strength','Stepping lunges holding dumbbells for added resistance.','svg:weighted_lunges',5.50,'Legs','Dumbbells','Intermediate',20,NULL),
(51,'Barbell Skull Crushers','Strength','Lying tricep extension using an EZ bar or barbell.','svg:bb_skull_crushers',3.50,'Arms','Barbell, Bench','Intermediate',10,NULL),
(52,'Pendlay Rows','Strength','Strict horizontal pull from the floor to build back power.','svg:pendlay_rows',5.50,'Back','Barbell','Advanced',8,NULL),
(53,'Barbell Military Press','Strength','Strict overhead press performed while standing.','svg:bb_military_press',5.00,'Shoulders','Barbell','Intermediate',8,NULL),
(54,'Barbell Front Squat','Strength','Squat variation with the bar resting on front deltoids.','svg:bb_front_squat',6.50,'Legs','Barbell','Advanced',8,NULL),
(55,'Kettlebell Snatch','Cardio','Explosive overhead movement using one arm.','svg:kb_snatch',9.00,'Full Body','Kettlebell','Advanced',10,NULL),
(56,'Kettlebell Windmill','Strength','Core and shoulder stability exercise.','svg:kb_windmill',4.50,'Core','Kettlebell','Advanced',8,NULL),
(57,'Kettlebell Clean','Strength','Pulling the kettlebell from floor to rack position.','svg:kb_clean',6.00,'Full Body','Kettlebell','Intermediate',10,NULL),
(58,'Kettlebell Sumo Deadlift','Strength','Wide-stance deadlift focusing on inner thighs and glutes.','svg:kb_sumo_deadlift',5.00,'Legs','Kettlebell','Beginner',15,NULL),
(59,'Banded Clamshells','Strength','Isolation exercise for gluteus medius.','svg:banded_clamshells',2.50,'Legs','Resistance Band','Beginner',20,NULL),
(60,'Banded Lateral Walk','Strength','Side-stepping with a band to activate hips.','svg:banded_lateral_walk',3.50,'Legs','Resistance Band','Beginner',20,NULL),
(61,'Banded Glute Bridge','Strength','Glute bridge with external resistance from a band.','svg:banded_glute_bridge',3.00,'Legs','Resistance Band','Beginner',20,NULL),
(62,'Banded Rows','Strength','Seated or standing rows using a resistance band.','svg:banded_rows',3.50,'Back','Resistance Band','Beginner',15,NULL),
(63,'Diamond Push-ups','Strength','Push-up variation with hands close together for triceps.','svg:diamond_pushups',4.50,'Chest','None','Intermediate',12,NULL),
(64,'Mountain Climbers','Cardio','High-intensity core and cardio movement.','svg:mountain_climbers',8.00,'Core','None','Beginner',NULL,45),
(65,'Burpees','Cardio','Full-body explosive movement for conditioning.','svg:burpees',10.00,'Full Body','None','Intermediate',15,NULL),
(66,'Hollow Body Hold','Strength','Isometric core hold for abdominal strength.','svg:hollow_body_hold',3.00,'Core','None','Intermediate',NULL,45),
(72,'Jump Squats','Cardio','An explosive lower body HIIT exercise.','svg:jump_squats',7.00,'Legs','None','Intermediate',NULL,30),
(73,'Knee Push-ups','Strength','A beginner friendly alternate for standard push-ups.','svg:knee_pushups',3.80,'Chest','None','Beginner',10,NULL),
(74,'Band-Assisted Pull-ups','Strength','A beginner friendly alternate for pull-ups using a resistance band.','svg:band_assisted_pullups',4.00,'Back','Resistance Band','Beginner',8,NULL),
(76,'Bicycle Crunches','Strength','An intense ab exercise targeting the obliques.','svg:bicycle_crunches',5.00,'Core','None','Intermediate',20,NULL),
(79,'Tricep Dips','Strength','Bodyweight tricep exercise using a bench or chair.','svg:tricep_dips',4.00,'Arms','None','Intermediate',12,NULL),
(80,'Dumbbell Thrusters','Cardio','Squat straight into an explosive overhead press for full-body conditioning.','svg:db_thrusters',8.50,'Full Body','Dumbbells','Intermediate',12,NULL),
(81,'Dumbbell Shadow Boxing','Cardio','Fast-paced shadow punches holding light dumbbells for shoulder stamina.','svg:db_shadow_boxing',7.50,'Shoulders','Dumbbells','Beginner',NULL,45),
(82,'Dumbbell Farmer Walk','Cardio','Loaded brisk walking carrying heavy dumbbells to build grip, core, and work capacity.','svg:db_farmer_walk',6.50,'Core','Dumbbells','Beginner',NULL,60),
(83,'Banded Jumping Jacks','Cardio','Jumping jacks with a resistance band around thighs or wrists for extra burn.','svg:banded_jacks',7.50,'Full Body','Resistance Band','Beginner',NULL,45),
(84,'Banded Mountain Climbers','Cardio','Explosive knee drives in plank position with mini-band foot resistance.','svg:banded_climbers',8.50,'Core','Resistance Band','Intermediate',NULL,40),
(85,'Quick Bench Toe Taps','Cardio','Rapid alternating foot taps onto the edge of a weight bench.','svg:bench_toe_taps',7.50,'Legs','Bench','Beginner',NULL,45),
(86,'Explosive Box Step-ups','Cardio','High-tempo alternating power step-ups onto a flat bench.','svg:explosive_stepups',8.50,'Legs','Bench','Intermediate',NULL,40),
(87,'Skater Hops','Cardio','Lateral bounding hops from side to side for cardio agility and glutes.','svg:skater_hops',8.00,'Legs','None','Intermediate',NULL,45),
(88,'Plank Jacks','Cardio','Dynamic plank jumping out and in with the feet to fire core and heart rate.','svg:plank_jacks',8.00,'Core','None','Intermediate',NULL,40),
(89,'Incline Dumbbell Press','Strength','Pressed at a slight incline on a bench to target the upper chest.','svg:db_incline_press',4.50,'Chest','Dumbbells, Bench','Intermediate',10,NULL),
(90,'Dumbbell Chest Flyes','Strength','Wide-arc pectoral isolation performed lying on a bench.','svg:db_chest_flyes',4.00,'Chest','Dumbbells, Bench','Intermediate',12,NULL),
(91,'Dumbbell Floor Press','Strength','Chest and tricep press from the floor for shoulder-safe pressing strength.','svg:db_floor_press',4.20,'Chest','Dumbbells','Beginner',12,NULL),
(92,'Banded Chest Press','Strength','Standing or anchored chest press using heavy band tension.','svg:banded_chest_press',3.80,'Chest','Resistance Band','Beginner',15,NULL),
(93,'Decline Push-ups','Strength','Push-ups with feet elevated on a bench to emphasize upper pectorals.','svg:decline_pushups',4.50,'Chest','Bench','Intermediate',12,NULL),
(94,'Dumbbell Pullover','Strength','Ribcage and lat pullover performed across a flat bench.','svg:db_pullover',4.20,'Back','Dumbbells, Bench','Intermediate',12,NULL),
(95,'Renegade Rows','Strength','Alternating dumbbell rows from a high plank for back thickness and core stability.','svg:renegade_rows',5.50,'Back','Dumbbells','Advanced',10,NULL),
(96,'Kettlebell Gorilla Row','Strength','Alternating bent-over rows pulling kettlebells cleanly from the floor.','svg:kb_row',5.00,'Back','Kettlebell','Intermediate',12,NULL),
(97,'Superman Hold','Strength','Prone back extension hold strengthening spinal erectors and glutes.','svg:superman_hold',2.80,'Back','None','Beginner',NULL,40),
(98,'Dumbbell Arnold Press','Strength','Rotating overhead press hitting anterior, lateral, and rear deltoids.','svg:arnold_press',4.50,'Shoulders','Dumbbells','Intermediate',10,NULL),
(99,'Dumbbell Rear Delt Flyes','Strength','Hinged lateral raises targeting posterior delts and upper-back posture.','svg:db_rear_delt_fly',3.80,'Shoulders','Dumbbells','Intermediate',12,NULL),
(100,'Dumbbell Concentration Curl','Strength','Strict seated curl braced against the inner thigh to isolate the biceps.','svg:db_conc_curl',3.20,'Arms','Dumbbells','Beginner',12,NULL),
(101,'Banded Bicep Curls','Strength','Standing arm curls with constant ascending resistance band tension.','svg:banded_curls',3.20,'Arms','Resistance Band','Beginner',15,NULL),
(102,'Banded Overhead Tricep Ext','Strength','Standing overhead extension with a resistance band to lock out the triceps.','svg:banded_tricep_ext',3.20,'Arms','Resistance Band','Beginner',15,NULL),
(103,'Pike Push-ups','Strength','Elevated-hip push-up targeting front deltoids and overhead pressing mechanics.','svg:pike_pushups',4.80,'Shoulders','None','Intermediate',10,NULL),
(104,'Bulgarian Split Squat','Strength','Rear-foot-elevated single-leg squat with dumbbells for deep quad and glute growth.','svg:bulgarian_split_squat',5.50,'Legs','Dumbbells, Bench','Advanced',10,NULL),
(105,'Dumbbell Calf Raises','Strength','Controlled standing plantarflexion holding dumbbells for lower-leg strength.','svg:db_calf_raises',3.00,'Legs','Dumbbells','Beginner',20,NULL),
(106,'Russian Twists','Strength','Seated rotational core drill targeting obliques and hip flexors.','svg:russian_twists',4.00,'Core','None','Intermediate',20,NULL),
(107,'Worlds Greatest Stretch','Warm-up','Lunge with thoracic rotation and hamstring opener to prime the entire body.','svg:worlds_greatest_stretch',3.00,'Full Body','None','Beginner',NULL,45),
(108,'Seated Forward Fold','Cool-down','Seated deep stretch for hamstrings, calves, and lower back decompression.','svg:seated_forward_fold',1.50,'Legs','None','Beginner',NULL,40);

-- --------------------------------------------------------
-- Seed: badges
-- --------------------------------------------------------
INSERT INTO `badges` (`id`,`badge_type`,`name`,`icon`,`description`) VALUES
(1,'first_workout','First Step','bx-run','Completed your first workout.'),
(2,'streak_3','On Fire','bxs-flame','Maintained a 3-day workout streak.'),
(3,'workouts_100','Century Club','bx-crown','Completed 100 total workouts.'),
(4,'early_bird','Early Bird','bx-sun','Completed a workout before 8 AM.');

SET TIME_ZONE=@OLD_TIME_ZONE;
SET SQL_MODE=@OLD_SQL_MODE;
SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS;
