-- FlexZone v2.0 Idempotent Database Migration
-- Dual-compatible with MySQL 8.x and MariaDB 10.4+

SET NAMES utf8mb4 COLLATE utf8mb4_general_ci;
SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS;
SET FOREIGN_KEY_CHECKS=0;

-- 1. Create new/formerly-runtime tables if missing
CREATE TABLE IF NOT EXISTS `progressive_overload` (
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
  CONSTRAINT `fk_po_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `support_messages` (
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

-- 2. Stored procedure helper for idempotent column/index/FK migrations
DROP PROCEDURE IF EXISTS `fz_upgrade_v2`;
DELIMITER $$
CREATE PROCEDURE `fz_upgrade_v2`()
BEGIN
  DECLARE v_db VARCHAR(128);
  SET v_db = DATABASE();

  -- progressive_overload.exercise_id
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = v_db AND TABLE_NAME = 'progressive_overload' AND COLUMN_NAME = 'exercise_id'
  ) THEN
    ALTER TABLE `progressive_overload` ADD COLUMN `exercise_id` int(11) DEFAULT NULL AFTER `user_id`;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = v_db AND TABLE_NAME = 'progressive_overload' AND INDEX_NAME = 'idx_po_user_ex'
  ) THEN
    ALTER TABLE `progressive_overload` ADD INDEX `idx_po_user_ex` (`user_id`,`exercise_name`,`log_date`);
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = v_db AND TABLE_NAME = 'progressive_overload' AND CONSTRAINT_NAME = 'fk_po_exercise'
  ) THEN
    ALTER TABLE `progressive_overload`
      ADD CONSTRAINT `fk_po_exercise` FOREIGN KEY (`exercise_id`) REFERENCES `exercises` (`id`) ON DELETE SET NULL;
  END IF;

  -- workout_exercises.duration_seconds
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = v_db AND TABLE_NAME = 'workout_exercises' AND COLUMN_NAME = 'duration_seconds'
  ) THEN
    ALTER TABLE `workout_exercises` ADD COLUMN `duration_seconds` int(11) DEFAULT NULL AFTER `reps`;
  END IF;

  -- weight_log.log_day + deduplication + unique index
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = v_db AND TABLE_NAME = 'weight_log' AND COLUMN_NAME = 'log_day'
  ) THEN
    ALTER TABLE `weight_log` ADD COLUMN `log_day` date NULL AFTER `weight_kg`;
    UPDATE `weight_log` SET `log_day` = DATE(`log_date`) WHERE `log_day` IS NULL;
    ALTER TABLE `weight_log` MODIFY COLUMN `log_day` date NOT NULL;
  ELSE
    UPDATE `weight_log` SET `log_day` = DATE(`log_date`) WHERE `log_day` IS NULL;
  END IF;

  -- Remove duplicate weight_log rows per (user_id, log_day), keeping latest log_id
  DELETE wl1 FROM `weight_log` wl1
  INNER JOIN `weight_log` wl2
    ON wl1.user_id = wl2.user_id
   AND wl1.log_day = wl2.log_day
   AND wl1.log_id < wl2.log_id;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = v_db AND TABLE_NAME = 'weight_log' AND INDEX_NAME = 'uniq_weight_user_day'
  ) THEN
    ALTER TABLE `weight_log` ADD UNIQUE KEY `uniq_weight_user_day` (`user_id`,`log_day`);
  END IF;

  -- user_badges deduplication + unique index + FK
  DELETE ub1 FROM `user_badges` ub1
  INNER JOIN `user_badges` ub2
    ON ub1.user_id = ub2.user_id
   AND ub1.badge_type = ub2.badge_type
   AND ub1.id < ub2.id;

  DELETE FROM `user_badges`
  WHERE `badge_type` NOT IN (SELECT `badge_type` FROM `badges`);

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = v_db AND TABLE_NAME = 'user_badges' AND INDEX_NAME = 'uniq_user_badge'
  ) THEN
    ALTER TABLE `user_badges` ADD UNIQUE KEY `uniq_user_badge` (`user_id`,`badge_type`);
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = v_db AND TABLE_NAME = 'user_badges' AND CONSTRAINT_NAME = 'fk_ub_badge_type'
  ) THEN
    ALTER TABLE `user_badges`
      ADD CONSTRAINT `fk_ub_badge_type` FOREIGN KEY (`badge_type`) REFERENCES `badges` (`badge_type`) ON DELETE CASCADE ON UPDATE CASCADE;
  END IF;

  -- login_attempts upgrade from ip_address PK to attempt_key PK
  IF EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = v_db AND TABLE_NAME = 'login_attempts' AND COLUMN_NAME = 'ip_address'
  ) AND NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = v_db AND TABLE_NAME = 'login_attempts' AND COLUMN_NAME = 'attempt_key'
  ) THEN
    DROP TABLE `login_attempts`;
    CREATE TABLE `login_attempts` (
      `attempt_key` varchar(128) NOT NULL,
      `ip_address` varchar(45) NOT NULL,
      `attempts` int(11) NOT NULL DEFAULT 1,
      `last_attempt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
      PRIMARY KEY (`attempt_key`),
      KEY `idx_la_last_attempt` (`last_attempt`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
  END IF;

  -- exercises index
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = v_db AND TABLE_NAME = 'exercises' AND INDEX_NAME = 'idx_ex_type_muscle'
  ) THEN
    ALTER TABLE `exercises` ADD INDEX `idx_ex_type_muscle` (`type`,`muscle_group`);
  END IF;
END$$
DELIMITER ;

CALL `fz_upgrade_v2`();
DROP PROCEDURE IF EXISTS `fz_upgrade_v2`;

-- 3. Remap duplicate exercises & clean catalog to 71 canonical exercises
UPDATE `workout_exercises` SET `exercise_id` = 19 WHERE `exercise_id` = 67;
UPDATE `workout_exercises` SET `exercise_id` = 21 WHERE `exercise_id` = 68;
UPDATE `workout_exercises` SET `exercise_id` = 20 WHERE `exercise_id` = 69;
UPDATE `workout_exercises` SET `exercise_id` = 65 WHERE `exercise_id` = 70;
UPDATE `workout_exercises` SET `exercise_id` = 64 WHERE `exercise_id` = 71;
UPDATE `workout_exercises` SET `exercise_id` = 17 WHERE `exercise_id` = 75;
UPDATE `workout_exercises` SET `exercise_id` = 18 WHERE `exercise_id` = 77;
UPDATE `workout_exercises` SET `exercise_id` = 16 WHERE `exercise_id` = 78;

DELETE FROM `exercises` WHERE `id` IN (67, 68, 69, 70, 71, 75, 77, 78);

-- Normalize names & SVG keys for all 71 canonical exercises
UPDATE `exercises` SET `image_url` = CASE `id`
  WHEN 1 THEN 'svg:jumping_jacks'
  WHEN 2 THEN 'svg:arm_circles'
  WHEN 3 THEN 'svg:high_knees'
  WHEN 4 THEN 'svg:butt_kicks'
  WHEN 5 THEN 'svg:torso_twists'
  WHEN 6 THEN 'svg:inchworms'
  WHEN 7 THEN 'svg:leg_swings'
  WHEN 8 THEN 'svg:band_pull_aparts'
  WHEN 9 THEN 'svg:shoulder_dislocations'
  WHEN 10 THEN 'svg:pushups'
  WHEN 11 THEN 'svg:squats'
  WHEN 12 THEN 'svg:plank'
  WHEN 13 THEN 'svg:lunges'
  WHEN 14 THEN 'svg:dumbbell_rows'
  WHEN 15 THEN 'svg:overhead_press'
  WHEN 16 THEN 'svg:bicep_curls'
  WHEN 17 THEN 'svg:goblet_squats'
  WHEN 18 THEN 'svg:lateral_raises'
  WHEN 19 THEN 'svg:bb_deadlift'
  WHEN 20 THEN 'svg:bb_bench_press'
  WHEN 21 THEN 'svg:bb_squat'
  WHEN 22 THEN 'svg:bb_rows'
  WHEN 23 THEN 'svg:kb_swing'
  WHEN 24 THEN 'svg:turkish_getup'
  WHEN 25 THEN 'svg:kb_squat'
  WHEN 26 THEN 'svg:pullups'
  WHEN 27 THEN 'svg:chinups'
  WHEN 28 THEN 'svg:hanging_leg_raise'
  WHEN 29 THEN 'svg:db_bench_press'
  WHEN 30 THEN 'svg:bench_dips'
  WHEN 31 THEN 'svg:step_ups'
  WHEN 32 THEN 'svg:face_pulls'
  WHEN 33 THEN 'svg:banded_squats'
  WHEN 34 THEN 'svg:treadmill_run'
  WHEN 35 THEN 'svg:treadmill_incline'
  WHEN 36 THEN 'svg:bike_ride'
  WHEN 37 THEN 'svg:bike_sprints'
  WHEN 38 THEN 'svg:cobra'
  WHEN 39 THEN 'svg:child_pose'
  WHEN 40 THEN 'svg:hamstring_stretch'
  WHEN 41 THEN 'svg:quad_stretch'
  WHEN 42 THEN 'svg:butterfly'
  WHEN 43 THEN 'svg:cat_cow'
  WHEN 44 THEN 'svg:pigeon_pose'
  WHEN 45 THEN 'svg:tricep_stretch'
  WHEN 46 THEN 'svg:doorway_stretch'
  WHEN 47 THEN 'svg:db_rdl'
  WHEN 48 THEN 'svg:db_tricep_ext'
  WHEN 49 THEN 'svg:db_hammer_curls'
  WHEN 50 THEN 'svg:weighted_lunges'
  WHEN 51 THEN 'svg:bb_skull_crushers'
  WHEN 52 THEN 'svg:pendlay_rows'
  WHEN 53 THEN 'svg:bb_military_press'
  WHEN 54 THEN 'svg:bb_front_squat'
  WHEN 55 THEN 'svg:kb_snatch'
  WHEN 56 THEN 'svg:kb_windmill'
  WHEN 57 THEN 'svg:kb_clean'
  WHEN 58 THEN 'svg:kb_sumo_deadlift'
  WHEN 59 THEN 'svg:banded_clamshells'
  WHEN 60 THEN 'svg:banded_lateral_walk'
  WHEN 61 THEN 'svg:banded_glute_bridge'
  WHEN 62 THEN 'svg:banded_rows'
  WHEN 63 THEN 'svg:diamond_pushups'
  WHEN 64 THEN 'svg:mountain_climbers'
  WHEN 65 THEN 'svg:burpees'
  WHEN 66 THEN 'svg:hollow_body_hold'
  WHEN 72 THEN 'svg:jump_squats'
  WHEN 73 THEN 'svg:knee_pushups'
  WHEN 74 THEN 'svg:band_assisted_pullups'
  WHEN 76 THEN 'svg:bicycle_crunches'
  WHEN 79 THEN 'svg:tricep_dips'
  ELSE `image_url`
END;

UPDATE `exercises` SET `exercise_name` = 'Knee Push-ups' WHERE `id` = 73;
UPDATE `exercises` SET `exercise_name` = 'Band-Assisted Pull-ups' WHERE `id` = 74;

-- 4. Backfill users.total_workouts from workout_log
UPDATE `users` u
SET u.total_workouts = (
  SELECT COUNT(*) FROM `workout_log` wl WHERE wl.user_id = u.id
);

-- 5. Normalize legacy progressive_overload short names and link exercise_id
UPDATE `progressive_overload` SET `exercise_name` = 'Barbell Bench Press', `exercise_id` = 20 WHERE `exercise_name` = 'Bench Press';
UPDATE `progressive_overload` SET `exercise_name` = 'Barbell Squat', `exercise_id` = 21 WHERE `exercise_name` = 'Squat';
UPDATE `progressive_overload` SET `exercise_name` = 'Barbell Deadlift', `exercise_id` = 19 WHERE `exercise_name` = 'Deadlift';
UPDATE `progressive_overload` SET `exercise_name` = 'Barbell Military Press', `exercise_id` = 53 WHERE `exercise_name` = 'Overhead Press';
UPDATE `progressive_overload` SET `exercise_name` = 'Bent Over Rows', `exercise_id` = 22 WHERE `exercise_name` = 'Barbell Row';
UPDATE `progressive_overload` SET `exercise_name` = 'Pull-ups', `exercise_id` = 26 WHERE `exercise_name` IN ('Pull-up', 'Pull-up (Weighted)');

UPDATE `progressive_overload` po
INNER JOIN `exercises` e ON LOWER(e.exercise_name COLLATE utf8mb4_general_ci) = LOWER(po.exercise_name COLLATE utf8mb4_general_ci)
SET po.exercise_id = e.id
WHERE po.exercise_id IS NULL;

-- 6. Seed expanded exercise catalog (IDs 80..108 -> 100 total canonical exercises)
INSERT INTO `exercises` (`id`,`exercise_name`,`type`,`description`,`image_url`,`met_value`,`muscle_group`,`equipment`,`difficulty`,`default_reps`,`default_duration`) VALUES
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
(108,'Seated Forward Fold','Cool-down','Seated deep stretch for hamstrings, calves, and lower back decompression.','svg:seated_forward_fold',1.50,'Legs','None','Beginner',NULL,40)
ON DUPLICATE KEY UPDATE
  `exercise_name` = VALUES(`exercise_name`),
  `type` = VALUES(`type`),
  `description` = VALUES(`description`),
  `image_url` = VALUES(`image_url`),
  `met_value` = VALUES(`met_value`),
  `muscle_group` = VALUES(`muscle_group`),
  `equipment` = VALUES(`equipment`),
  `difficulty` = VALUES(`difficulty`),
  `default_reps` = VALUES(`default_reps`),
  `default_duration` = VALUES(`default_duration`);

SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS;
