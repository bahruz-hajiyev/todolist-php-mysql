-- Back-End Task Manager (To-Do List) Relational Database Schema
-- Author: Bahruz Hajiyev (UFAZ BSc CS)
-- Compatible with MySQL 8+ / MariaDB 11+

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `tasks_tags`;
DROP TABLE IF EXISTS `tasks_categories`;
DROP TABLE IF EXISTS `tasks`;
DROP TABLE IF EXISTS `tags`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `difficulties`;
DROP TABLE IF EXISTS `priorities`;
DROP TABLE IF EXISTS `statuses`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `idUser` INT NOT NULL AUTO_INCREMENT,
  `usernameUser` VARCHAR(50) NOT NULL,
  `emailUser` VARCHAR(100) NOT NULL,
  `validUser` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`idUser`),
  UNIQUE KEY `emailUser` (`emailUser`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `categories` (
  `idCategory` INT NOT NULL AUTO_INCREMENT,
  `labelCategory` VARCHAR(30) NOT NULL,
  `validCategory` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`idCategory`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `difficulties` (
  `idDifficulty` INT NOT NULL AUTO_INCREMENT,
  `labelDifficulty` VARCHAR(20) NOT NULL,
  `validDifficulty` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`idDifficulty`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `priorities` (
  `idPriority` INT NOT NULL AUTO_INCREMENT,
  `labelPriority` VARCHAR(30) NOT NULL,
  `validPriority` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`idPriority`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `statuses` (
  `idStatus` INT NOT NULL AUTO_INCREMENT,
  `labelStatus` VARCHAR(20) NOT NULL,
  `validStatus` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`idStatus`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tags` (
  `idTag` INT NOT NULL AUTO_INCREMENT,
  `labelTag` VARCHAR(30) NOT NULL,
  `colorTag` VARCHAR(7) NOT NULL DEFAULT '#4a6fa5',
  `validTag` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`idTag`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tasks` (
  `idTask` INT NOT NULL AUTO_INCREMENT,
  `titleTask` VARCHAR(100) NOT NULL,
  `descriptionTask` TEXT DEFAULT NULL,
  `startTask` DATE NOT NULL,
  `endTask` DATE DEFAULT NULL,
  `createdAtTask` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAtTask` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `isArchivedTask` TINYINT(1) NOT NULL DEFAULT 0,
  `idUser` INT NOT NULL DEFAULT 1,
  `idStatus` INT NOT NULL,
  `idDifficulty` INT NOT NULL,
  `idPriority` INT NOT NULL,
  PRIMARY KEY (`idTask`),
  KEY `idx_tasks_user` (`idUser`),
  KEY `idx_tasks_status` (`idStatus`),
  KEY `idx_tasks_difficulty` (`idDifficulty`),
  KEY `idx_tasks_priority` (`idPriority`),
  CONSTRAINT `fk_tasks_user` FOREIGN KEY (`idUser`) REFERENCES `users` (`idUser`),
  CONSTRAINT `fk_tasks_status` FOREIGN KEY (`idStatus`) REFERENCES `statuses` (`idStatus`),
  CONSTRAINT `fk_tasks_difficulty` FOREIGN KEY (`idDifficulty`) REFERENCES `difficulties` (`idDifficulty`),
  CONSTRAINT `fk_tasks_priority` FOREIGN KEY (`idPriority`) REFERENCES `priorities` (`idPriority`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tasks_categories` (
  `idTask` INT NOT NULL,
  `idCategory` INT NOT NULL,
  PRIMARY KEY (`idTask`, `idCategory`),
  KEY `idx_tc_category` (`idCategory`),
  CONSTRAINT `fk_tc_task` FOREIGN KEY (`idTask`) REFERENCES `tasks` (`idTask`) ON DELETE CASCADE,
  CONSTRAINT `fk_tc_category` FOREIGN KEY (`idCategory`) REFERENCES `categories` (`idCategory`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tasks_tags` (
  `idTask` INT NOT NULL,
  `idTag` INT NOT NULL,
  PRIMARY KEY (`idTask`, `idTag`),
  KEY `idx_tt_tag` (`idTag`),
  CONSTRAINT `fk_tt_task` FOREIGN KEY (`idTask`) REFERENCES `tasks` (`idTask`) ON DELETE CASCADE,
  CONSTRAINT `fk_tt_tag` FOREIGN KEY (`idTag`) REFERENCES `tags` (`idTag`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `users` (`idUser`, `usernameUser`, `emailUser`, `validUser`) VALUES
(1, 'bahruz', 'bahruz@ufaz.az', 1);

INSERT INTO `categories` (`idCategory`, `labelCategory`, `validCategory`) VALUES
(1, 'Personal', 1), (2, 'Work', 1), (3, 'Study', 1), (4, 'Shopping', 1), (5, 'Home', 1);

INSERT INTO `difficulties` (`idDifficulty`, `labelDifficulty`, `validDifficulty`) VALUES
(1, 'Easy', 1), (2, 'Medium', 1), (3, 'Hard', 1);

INSERT INTO `priorities` (`idPriority`, `labelPriority`, `validPriority`) VALUES
(1, 'Very Important', 1), (2, 'Important', 1), (3, 'Necessary', 1), (4, 'Not Important', 1), (5, 'Optional', 1);

INSERT INTO `statuses` (`idStatus`, `labelStatus`, `validStatus`) VALUES
(1, 'Pending', 1), (2, 'In Progress', 1), (3, 'Completed', 1), (4, 'Cancelled', 1);

INSERT INTO `tags` (`idTag`, `labelTag`, `colorTag`, `validTag`) VALUES
(1, 'Urgent', '#e74c3c', 1), (2, 'Exam', '#8e44ad', 1), (3, 'Project', '#2980b9', 1),
(4, 'Health', '#27ae60', 1), (5, 'Recurring', '#d35400', 1), (6, 'Reading', '#16a085', 1);

INSERT INTO `tasks` (`idTask`, `titleTask`, `descriptionTask`, `startTask`, `endTask`, `createdAtTask`, `updatedAtTask`, `isArchivedTask`, `idUser`, `idStatus`, `idDifficulty`, `idPriority`) VALUES
(1, 'Database Schema Design', 'Design relational MySQL schema with normalization and many-to-many tables.', '2026-10-10', '2026-10-15', '2026-10-10 09:30:00', '2026-10-15 16:00:00', 0, 1, 3, 2, 1),
(2, 'HTML5 & CSS Grid Layout', 'Build responsive semantic forms and dashboard layout for desktop and mobile.', '2026-11-02', '2026-11-08', '2026-11-02 11:00:00', '2026-11-08 18:20:00', 0, 1, 3, 2, 2),
(3, 'PHP OOP & PDO Architecture', 'Implement Task, Category, Priority, Status, and Tag classes with prepared statements.', '2026-12-15', '2026-12-23', '2026-12-15 10:00:00', '2026-12-22 19:00:00', 0, 1, 2, 3, 1),
(4, 'Back-End Final Exam Revision', 'Review PHP sessions, mysqli/PDO security, SQL joins, and OOP principles.', '2026-12-20', '2026-12-24', '2026-12-20 09:00:00', '2026-12-22 14:30:00', 0, 1, 2, 3, 1),
(5, 'Submit Peer Review Assessments', 'Evaluate 3 fellow students projects on Moodle based on official rubric.', '2026-12-25', '2026-12-28', '2026-12-22 12:00:00', '2026-12-22 12:00:00', 0, 1, 1, 1, 2),
(6, 'French Vocabulary Practice', 'Review A1/A2 essential verbs and daily conversation phrases.', '2026-12-10', '2026-12-19', '2026-12-10 08:30:00', '2026-12-18 20:00:00', 0, 1, 1, 1, 3),
(7, 'Weekly Grocery Shopping', 'Buy fruits, vegetables, oats, and high-protein groceries for the week.', '2026-12-18', '2026-12-20', '2026-12-18 10:15:00', '2026-12-19 10:15:00', 0, 1, 2, 1, 3),
(8, 'Gym & Cardio Session', 'Strength training and 25 minutes cardio routine.', '2026-12-22', '2026-12-25', '2026-12-22 08:00:00', '2026-12-22 08:00:00', 0, 1, 1, 2, 4),
(9, 'Old Prototype Cleanup', 'Cancelled redundant static mockups after switching to dynamic PHP views.', '2026-11-20', '2026-11-25', '2026-11-20 14:00:00', '2026-11-24 17:00:00', 0, 1, 4, 1, 5),
(10, 'Archive: Semester 1 Setup', 'Initial local development setup completed earlier in the semester.', '2026-10-01', '2026-10-05', '2026-10-01 09:00:00', '2026-10-05 15:00:00', 1, 1, 3, 1, 4);

INSERT INTO `tasks_categories` (`idTask`, `idCategory`) VALUES
(1, 2), (1, 3), (2, 3), (3, 2), (3, 3), (4, 3), (5, 3), (6, 1), (6, 3), (7, 4), (7, 5), (8, 1), (9, 2), (10, 3);

INSERT INTO `tasks_tags` (`idTask`, `idTag`) VALUES
(1, 3), (2, 3), (3, 1), (3, 3), (4, 1), (4, 2), (5, 1), (5, 3), (6, 6), (6, 5), (7, 5), (8, 4), (8, 5), (9, 3), (10, 3);

SET FOREIGN_KEY_CHECKS = 1;
