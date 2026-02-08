-- Database Backup: portal
-- Backup Date: 2026-01-14 21:47:52
SET FOREIGN_KEY_CHECKS=0;

DROP TABLE IF EXISTS `academic_schedules`;
CREATE TABLE `academic_schedules` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kelas_id` int(11) NOT NULL,
  `mata_pelajaran_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `day` int(11) NOT NULL COMMENT '1: Senin, 2: Selasa, ... 7: Minggu',
  `time_start` time NOT NULL,
  `time_end` time NOT NULL,
  `ruangan` varchar(20) DEFAULT NULL,
  `semester` int(11) NOT NULL,
  `tahun_ajaran` varchar(9) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `mata_pelajaran_id` (`mata_pelajaran_id`),
  KEY `teacher_id` (`teacher_id`),
  KEY `idx_kelas_day` (`kelas_id`,`day`),
  CONSTRAINT `academic_schedules_ibfk_1` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`),
  CONSTRAINT `academic_schedules_ibfk_2` FOREIGN KEY (`mata_pelajaran_id`) REFERENCES `mata_pelajaran` (`id`),
  CONSTRAINT `academic_schedules_ibfk_3` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


DROP TABLE IF EXISTS `activity_logs`;
CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user_action` (`user_id`,`action`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `activity_logs` VALUES('3', '1', 'create', 'Menambahkan user baru: gina (guru)', NULL, NULL, '2026-01-14 06:02:29');
INSERT INTO `activity_logs` VALUES('4', '1', 'delete', 'Menghapus user: gina', NULL, NULL, '2026-01-14 06:10:09');
INSERT INTO `activity_logs` VALUES('5', '1', 'create', 'Menambahkan user baru: gina (siswa)', NULL, NULL, '2026-01-14 06:10:38');
INSERT INTO `activity_logs` VALUES('6', '1', 'delete', 'Menghapus user: gina', NULL, NULL, '2026-01-14 06:10:44');
INSERT INTO `activity_logs` VALUES('7', '1', 'create', 'Menambahkan user baru: robin (guru)', NULL, NULL, '2026-01-14 06:11:31');
INSERT INTO `activity_logs` VALUES('8', '1', 'create', 'Menambahkan user baru: gina (siswa)', NULL, NULL, '2026-01-14 06:12:02');
INSERT INTO `activity_logs` VALUES('9', '1', 'delete', 'Menghapus user: Andi Siswa', NULL, NULL, '2026-01-14 20:47:07');
INSERT INTO `activity_logs` VALUES('10', '1', 'delete', 'Menghapus user: Pak Guru Test', NULL, NULL, '2026-01-14 20:53:50');
INSERT INTO `activity_logs` VALUES('11', '1', 'delete', 'Menghapus user: gina', NULL, NULL, '2026-01-14 20:54:13');
INSERT INTO `activity_logs` VALUES('12', '1', 'delete', 'Menghapus user: robin', NULL, NULL, '2026-01-14 20:54:17');
INSERT INTO `activity_logs` VALUES('13', '1', 'create', 'Menambahkan user baru: test (guru)', NULL, NULL, '2026-01-14 20:58:37');
INSERT INTO `activity_logs` VALUES('14', '1', 'delete', 'Menghapus user: test', NULL, NULL, '2026-01-14 21:02:42');
INSERT INTO `activity_logs` VALUES('15', '1', 'CREATE_BACKUP', 'Database backup created: backup_2026-01-14_21-11-10.sql', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-14 21:11:10');
INSERT INTO `activity_logs` VALUES('16', '1', 'create', 'Menambahkan user baru: gina (guru)', NULL, NULL, '2026-01-14 21:44:52');
INSERT INTO `activity_logs` VALUES('17', '1', 'create', 'Menambahkan user baru: jokowi (siswa)', NULL, NULL, '2026-01-14 21:45:39');
INSERT INTO `activity_logs` VALUES('18', '1', 'update', 'Mengupdate user: jokowi', NULL, NULL, '2026-01-14 21:46:07');

DROP TABLE IF EXISTS `announcements`;
CREATE TABLE `announcements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `content` text NOT NULL,
  `category` enum('akademik','non-akademik','penting','umum') DEFAULT 'umum',
  `author_id` int(11) NOT NULL,
  `is_pinned` tinyint(1) DEFAULT 0,
  `publish_date` datetime DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `author_id` (`author_id`),
  KEY `idx_publish_date` (`publish_date`),
  KEY `idx_category` (`category`),
  CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `announcements` VALUES('8', 'LIBUR TAR LAGI', 'tar lagi libur yeee', 'penting', '1', '0', '2026-01-14 06:14:00', '2026-01-14 06:16:47');
INSERT INTO `announcements` VALUES('9', 'masak masak', 'nanti masak', 'non-akademik', '1', '1', '2026-01-14 21:46:00', '2026-01-14 21:47:22');

DROP TABLE IF EXISTS `attendances`;
CREATE TABLE `attendances` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `status` enum('H','I','S','A') NOT NULL COMMENT 'H: Hadir, I: Izin, S: Sakit, A: Alpha',
  `keterangan` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_presensi` (`student_id`,`date`),
  KEY `idx_date` (`date`),
  KEY `idx_student_status` (`student_id`,`status`),
  CONSTRAINT `attendances_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


DROP TABLE IF EXISTS `grades`;
CREATE TABLE `grades` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `mata_pelajaran_id` int(11) NOT NULL,
  `semester` int(11) NOT NULL,
  `tahun_ajaran` varchar(9) NOT NULL,
  `nilai_tugas` decimal(5,2) DEFAULT 0.00,
  `nilai_uts` decimal(5,2) DEFAULT 0.00,
  `nilai_uas` decimal(5,2) DEFAULT 0.00,
  `nilai_akhir` decimal(5,2) DEFAULT 0.00,
  `grade` char(2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_nilai` (`student_id`,`mata_pelajaran_id`,`semester`,`tahun_ajaran`),
  KEY `mata_pelajaran_id` (`mata_pelajaran_id`),
  KEY `idx_student_semester` (`student_id`,`semester`),
  CONSTRAINT `grades_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`),
  CONSTRAINT `grades_ibfk_2` FOREIGN KEY (`mata_pelajaran_id`) REFERENCES `mata_pelajaran` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


DROP TABLE IF EXISTS `kelas`;
CREATE TABLE `kelas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(20) NOT NULL,
  `tingkat` int(11) NOT NULL,
  `wali_kelas_id` int(11) DEFAULT NULL,
  `tahun_ajaran` varchar(9) NOT NULL,
  `kapasitas` int(11) DEFAULT 40,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tingkat` (`tingkat`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `kelas` VALUES('7', 'X-IPA-1', '10', NULL, '2025/2026', '40', '2026-01-14 07:08:29');

DROP TABLE IF EXISTS `learning_materials`;
CREATE TABLE `learning_materials` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `teacher_id` int(11) NOT NULL,
  `mata_pelajaran_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `file_size` int(11) DEFAULT NULL,
  `is_published` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `teacher_id` (`teacher_id`),
  KEY `mata_pelajaran_id` (`mata_pelajaran_id`),
  KEY `idx_published` (`is_published`),
  CONSTRAINT `learning_materials_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`),
  CONSTRAINT `learning_materials_ibfk_2` FOREIGN KEY (`mata_pelajaran_id`) REFERENCES `mata_pelajaran` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


DROP TABLE IF EXISTS `mata_pelajaran`;
CREATE TABLE `mata_pelajaran` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kode` varchar(10) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `tingkat` int(11) NOT NULL,
  `semester` int(11) NOT NULL,
  `kkm` int(11) DEFAULT 75,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode` (`kode`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `mata_pelajaran` VALUES('6', 'MAT10', 'Matematika', '10', '1', '75', '2026-01-14 07:08:29');
INSERT INTO `mata_pelajaran` VALUES('7', '001', 'sastra', '0', '0', '0', '2026-01-14 21:11:44');

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `message` varchar(255) NOT NULL,
  `type` enum('info','warning','success','error') DEFAULT 'info',
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user_unread` (`user_id`,`is_read`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `key_name` varchar(255) NOT NULL,
  `value` longtext DEFAULT NULL,
  `description` longtext DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `key_name` (`key_name`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `settings` VALUES('1', 'maintenance_mode', '0', 'Sistem sedang dalam pemeliharaan. Mohon kembali lagi nanti.', '2026-01-14 06:28:22', '2026-01-14 06:28:22');

DROP TABLE IF EXISTS `students`;
CREATE TABLE `students` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `nis` varchar(20) NOT NULL,
  `nisn` varchar(20) DEFAULT NULL,
  `kelas_id` int(11) DEFAULT NULL,
  `tahun_ajaran` varchar(9) NOT NULL,
  `semester_aktif` int(11) DEFAULT 1,
  `tempat_lahir` varchar(50) DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `jenis_kelamin` enum('L','P') NOT NULL,
  `alamat` text DEFAULT NULL,
  `telepon` varchar(20) DEFAULT NULL,
  `nama_ayah` varchar(100) DEFAULT NULL,
  `nama_ibu` varchar(100) DEFAULT NULL,
  `pekerjaan_ortu` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  UNIQUE KEY `nis` (`nis`),
  UNIQUE KEY `nisn` (`nisn`),
  KEY `idx_nis` (`nis`),
  KEY `idx_kelas` (`kelas_id`),
  CONSTRAINT `students_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `students` VALUES('8', '18', '12121212121', NULL, NULL, '2026/2027', '1', NULL, NULL, 'L', NULL, NULL, NULL, NULL, NULL, '2026-01-14 21:45:39');

DROP TABLE IF EXISTS `task_submissions`;
CREATE TABLE `task_submissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `task_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `submission_file` varchar(255) DEFAULT NULL,
  `submitted_at` datetime DEFAULT current_timestamp(),
  `score` decimal(5,2) DEFAULT NULL,
  `feedback` text DEFAULT NULL,
  `status` enum('terkirim','dinilai','telat') DEFAULT 'terkirim',
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_pengumpulan` (`task_id`,`student_id`),
  KEY `student_id` (`student_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `task_submissions_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `task_submissions_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


DROP TABLE IF EXISTS `tasks`;
CREATE TABLE `tasks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `teacher_id` int(11) NOT NULL,
  `kelas_id` int(11) NOT NULL,
  `mata_pelajaran_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `deadline` datetime NOT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `teacher_id` (`teacher_id`),
  KEY `mata_pelajaran_id` (`mata_pelajaran_id`),
  KEY `idx_deadline` (`deadline`),
  KEY `idx_kelas` (`kelas_id`),
  CONSTRAINT `tasks_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`),
  CONSTRAINT `tasks_ibfk_2` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`),
  CONSTRAINT `tasks_ibfk_3` FOREIGN KEY (`mata_pelajaran_id`) REFERENCES `mata_pelajaran` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


DROP TABLE IF EXISTS `teachers`;
CREATE TABLE `teachers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `nip` varchar(20) NOT NULL,
  `jabatan` varchar(50) DEFAULT NULL,
  `mata_pelajaran` varchar(100) DEFAULT NULL,
  `status` enum('aktif','non-aktif') DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  UNIQUE KEY `nip` (`nip`),
  CONSTRAINT `teachers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `teachers` VALUES('9', '17', '121212112', NULL, NULL, 'aktif', '2026-01-14 21:44:52');

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('siswa','guru','admin') NOT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_username` (`username`),
  KEY `idx_role` (`role`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `users` VALUES('1', 'admin', 'admin@sman1kualuh.sch.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator Sistem', 'admin', NULL, '2026-01-14 21:43:49', '2025-12-23 14:11:53', '2026-01-14 21:43:49');
INSERT INTO `users` VALUES('17', 'gina', 'gazinagultom4@gmail.com', '$2y$10$kyvHLW0ugP7v4r9l6ysivenReUv63oZLwhqLBFxghjem2PipmnXh.', 'gina', 'guru', NULL, NULL, '2026-01-14 21:44:52', '2026-01-14 21:44:52');
INSERT INTO `users` VALUES('18', 'jokwok', 'kudaliar00@gmail.com', '$2y$10$mDgw3mkpC4OS1DQFU6djeOoLiJpbdiFzC7KV/8vaOGO3XWRwostNu', 'jokowi', 'siswa', NULL, NULL, '2026-01-14 21:45:39', '2026-01-14 21:46:07');

SET FOREIGN_KEY_CHECKS=1;
