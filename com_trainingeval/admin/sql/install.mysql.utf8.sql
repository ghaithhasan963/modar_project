-- =====================================================================
-- com_trainingeval — مخطط قاعدة البيانات (بينفذ وقت التنصيب)
--
-- الـ #__ بتنستبدل ببادئة الموقع تلقائياً (عندنا بتكون te_)
-- المحرك InnoDB إجباري: هو الوحيد يلي بيدعم المفاتيح الأجنبية والمعاملات
-- والترميز utf8mb4 مش utf8 العادي، لأن utf8 القديم بيحفظ 3 بايتات للحرف
-- وبيرمي رموز كتير (إيموجي وغيرها)
--
-- ملاحظة على أنواع المفاتيح (وقفت معنا بالمشروع):
-- جوملا معرفة users.id كـ int موقّع (signed)، وقاعدة البيانات بترفض
-- مفتاح أجنبي بين نوعين مختلفين بالإشارة. لهيك:
-- كل عمود بيشار لجدول مستخدمي جوملا → int موقّع
-- والمفاتيح بين جداولنا الداخلية → int unsigned متل مفاتيحنا الأساسية
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1) الحزم التدريبية: مجموعة مقررات لها وصف ومدة وسعر اختياري
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `#__trainingeval_packages` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `asset_id` int unsigned NOT NULL DEFAULT 0 COMMENT 'مرجع صلاحيات ACL في #__assets',
  `title` varchar(255) NOT NULL COMMENT 'عنوان الحزمة',
  `description` text NULL COMMENT 'وصف الحزمة',
  `duration_days` int unsigned NULL DEFAULT NULL COMMENT 'المدة بالأيام',
  `price` decimal(10,2) unsigned NULL DEFAULT NULL COMMENT 'السعر (اختياري)',
  `state` tinyint NOT NULL DEFAULT 1 COMMENT '1 منشورة، 0 غير منشورة، -2 مهملة',
  `access` int unsigned NOT NULL DEFAULT 1 COMMENT 'مستوى الوصول',
  `ordering` int NOT NULL DEFAULT 0 COMMENT 'الترتيب',
  `created_by` int NOT NULL DEFAULT 0 COMMENT 'المستخدم المنشئ',
  `created` datetime NULL DEFAULT NULL COMMENT 'تاريخ الإنشاء',
  `modified_by` int NOT NULL DEFAULT 0,
  `modified` datetime NULL DEFAULT NULL,
  `checked_out` int unsigned NULL DEFAULT NULL,
  `checked_out_time` datetime NULL DEFAULT NULL,
  `params` text NULL,
  PRIMARY KEY (`id`),
  KEY `idx_te_packages_state` (`state`),
  KEY `idx_te_packages_created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2) المقررات
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `#__trainingeval_courses` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `asset_id` int unsigned NOT NULL DEFAULT 0 COMMENT 'مرجع صلاحيات ACL',
  `title` varchar(255) NOT NULL COMMENT 'عنوان المقرر',
  `code` varchar(32) NOT NULL COMMENT 'رمز المقرر الفريد',
  `description` text NULL COMMENT 'وصف المقرر',
  `instructor_id` int NOT NULL COMMENT 'المدرّب المسؤول (→ #__users)',
  `start_date` date NULL DEFAULT NULL COMMENT 'تاريخ البداية',
  `end_date` date NULL DEFAULT NULL COMMENT 'تاريخ النهاية',
  `capacity` int unsigned NOT NULL DEFAULT 0 COMMENT 'السعة القصوى، 0 = غير محدودة',
  `state` tinyint NOT NULL DEFAULT 1 COMMENT '1 منشور، 0 غير منشور، -2 مهمل',
  `access` int unsigned NOT NULL DEFAULT 1 COMMENT 'مستوى الوصول',
  `ordering` int NOT NULL DEFAULT 0,
  `created_by` int NOT NULL DEFAULT 0,
  `created` datetime NULL DEFAULT NULL,
  `modified_by` int NOT NULL DEFAULT 0,
  `modified` datetime NULL DEFAULT NULL,
  `checked_out` int unsigned NULL DEFAULT NULL,
  `checked_out_time` datetime NULL DEFAULT NULL,
  `params` text NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_te_courses_code` (`code`),
  KEY `idx_te_courses_instructor` (`instructor_id`),
  KEY `idx_te_courses_state` (`state`),
  CONSTRAINT `fk_te_courses_instructor` FOREIGN KEY (`instructor_id`)
    REFERENCES `#__users`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3) ربط المقررات بالحزم التدريبية (many-to-many)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `#__trainingeval_package_courses` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `package_id` int unsigned NOT NULL,
  `course_id` int unsigned NOT NULL,
  `ordering` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_te_pkg_course` (`package_id`, `course_id`),
  KEY `idx_te_pkg_course_course` (`course_id`),
  CONSTRAINT `fk_te_pkgc_package` FOREIGN KEY (`package_id`)
    REFERENCES `#__trainingeval_packages`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_te_pkgc_course` FOREIGN KEY (`course_id`)
    REFERENCES `#__trainingeval_courses`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4) تسجيلات الطلاب في المقررات (بحالة موافقة)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `#__trainingeval_enrollments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `course_id` int unsigned NOT NULL,
  `user_id` int NOT NULL COMMENT 'الطالب (→ #__users)',
  `package_id` int unsigned NULL DEFAULT NULL COMMENT 'الحزمة إن كان التسجيل عبرها',
  `status` varchar(20) NOT NULL DEFAULT 'pending'
    COMMENT 'pending قيد الانتظار، approved مقبول، completed مكتمل، withdrawn منسحب',
  `requested_at` datetime NULL DEFAULT NULL COMMENT 'وقت طلب التسجيل',
  `approved_by` int NULL DEFAULT NULL COMMENT 'الموافق (→ #__users)',
  `approved_at` datetime NULL DEFAULT NULL COMMENT 'وقت الموافقة',
  `final_grade` decimal(5,2) NULL DEFAULT NULL COMMENT 'الدرجة النهائية للمقرر',
  `params` text NULL,
  `created` datetime NULL DEFAULT NULL,
  `modified` datetime NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_te_enroll_course_user` (`course_id`, `user_id`),
  KEY `idx_te_enroll_user_status` (`user_id`, `status`),
  KEY `idx_te_enroll_package` (`package_id`),
  CONSTRAINT `fk_te_enroll_course` FOREIGN KEY (`course_id`)
    REFERENCES `#__trainingeval_courses`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_te_enroll_user` FOREIGN KEY (`user_id`)
    REFERENCES `#__users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_te_enroll_package` FOREIGN KEY (`package_id`)
    REFERENCES `#__trainingeval_packages`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5) تصنيفات/مواضيع الأسئلة لكل مقرر
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `#__trainingeval_question_categories` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `course_id` int unsigned NOT NULL,
  `title` varchar(255) NOT NULL COMMENT 'اسم الموضوع/التصنيف',
  `description` text NULL,
  `state` tinyint NOT NULL DEFAULT 1,
  `created_by` int NOT NULL DEFAULT 0,
  `created` datetime NULL DEFAULT NULL,
  `modified` datetime NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_te_qcat_course_title` (`course_id`, `title`),
  CONSTRAINT `fk_te_qcat_course` FOREIGN KEY (`course_id`)
    REFERENCES `#__trainingeval_courses`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6) بنك الأسئلة
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `#__trainingeval_questions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `asset_id` int unsigned NOT NULL DEFAULT 0,
  `course_id` int unsigned NOT NULL,
  `category_id` int unsigned NULL DEFAULT NULL COMMENT 'الموضوع/التصنيف',
  `type` varchar(20) NOT NULL DEFAULT 'single'
    COMMENT 'single اختيار واحد، multiple إجابة أو أكثر، truefalse صح/خطأ، short إجابة قصيرة',
  `question_text` text NOT NULL COMMENT 'نص السؤال',
  `difficulty` varchar(10) NOT NULL DEFAULT 'medium' COMMENT 'easy سهل، medium متوسط، hard صعب',
  `points` decimal(5,2) unsigned NOT NULL DEFAULT 1.00 COMMENT 'درجة السؤال',
  `explanation` text NULL COMMENT 'شرح الإجابة الصحيحة',
  `state` tinyint NOT NULL DEFAULT 1 COMMENT '1 منشور، 0 غير منشور، -2 مهمل',
  `created_by` int NOT NULL DEFAULT 0,
  `created` datetime NULL DEFAULT NULL,
  `modified_by` int NOT NULL DEFAULT 0,
  `modified` datetime NULL DEFAULT NULL,
  `checked_out` int unsigned NULL DEFAULT NULL,
  `checked_out_time` datetime NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_te_q_course_type` (`course_id`, `type`),
  KEY `idx_te_q_course_difficulty` (`course_id`, `difficulty`),
  KEY `idx_te_q_category` (`category_id`),
  CONSTRAINT `fk_te_q_course` FOREIGN KEY (`course_id`)
    REFERENCES `#__trainingeval_courses`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_te_q_category` FOREIGN KEY (`category_id`)
    REFERENCES `#__trainingeval_question_categories`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7) خيارات الأسئلة (للأنواع single/multiple/truefalse)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `#__trainingeval_question_options` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `question_id` int unsigned NOT NULL,
  `option_text` text NOT NULL COMMENT 'نص الخيار',
  `is_correct` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 صحيح، 0 خطأ',
  `ordering` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_te_qopt_question` (`question_id`),
  CONSTRAINT `fk_te_qopt_question` FOREIGN KEY (`question_id`)
    REFERENCES `#__trainingeval_questions`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8) الامتحانات
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `#__trainingeval_exams` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `asset_id` int unsigned NOT NULL DEFAULT 0,
  `course_id` int unsigned NOT NULL,
  `title` varchar(255) NOT NULL COMMENT 'عنوان الامتحان',
  `description` text NULL,
  `selection_mode` varchar(10) NOT NULL DEFAULT 'manual' COMMENT 'manual يدوي، random عشوائي',
  `random_count` int unsigned NULL DEFAULT NULL COMMENT 'عدد الأسئلة العشوائية المطلوبة',
  `random_difficulty` varchar(10) NULL DEFAULT NULL COMMENT 'فلتر صعوبة اختياري للعشوائي',
  `random_category_id` int unsigned NULL DEFAULT NULL COMMENT 'فلتر موضوع اختياري للعشوائي',
  `time_limit_minutes` int unsigned NOT NULL DEFAULT 0 COMMENT 'مدة الامتحان بالدقائق، 0 = بلا حد',
  `attempts_allowed` tinyint unsigned NOT NULL DEFAULT 1 COMMENT 'عدد المحاولات المسموح',
  `open_at` datetime NULL DEFAULT NULL COMMENT 'بداية نافذة الامتحان',
  `close_at` datetime NULL DEFAULT NULL COMMENT 'نهاية نافذة الامتحان',
  `pass_score` decimal(5,2) unsigned NOT NULL DEFAULT 60.00 COMMENT 'نسبة النجاح 0-100',
  `shuffle_questions` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'خلط ترتيب الأسئلة',
  `shuffle_answers` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'خلط ترتيب الخيارات',
  `show_correct_answers` tinyint NOT NULL DEFAULT 0
    COMMENT '0 أبداً، 1 فور التسليم، 2 بعد إغلاق نافذة الامتحان',
  `publish_results` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'نشر النتيجة فور التصحيح',
  `state` tinyint NOT NULL DEFAULT 0 COMMENT '0 مسودة، 1 منشور، -2 مهمل',
  `created_by` int NOT NULL DEFAULT 0,
  `created` datetime NULL DEFAULT NULL,
  `modified_by` int NOT NULL DEFAULT 0,
  `modified` datetime NULL DEFAULT NULL,
  `checked_out` int unsigned NULL DEFAULT NULL,
  `checked_out_time` datetime NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_te_exam_course` (`course_id`),
  KEY `idx_te_exam_state` (`state`),
  KEY `idx_te_exam_window` (`open_at`, `close_at`),
  CONSTRAINT `fk_te_exam_course` FOREIGN KEY (`course_id`)
    REFERENCES `#__trainingeval_courses`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9) أسئلة كل امتحان (اختيار يدوي أو ناتج عشوائي)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `#__trainingeval_exam_questions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `exam_id` int unsigned NOT NULL,
  `question_id` int unsigned NOT NULL,
  `ordering` int NOT NULL DEFAULT 0,
  `points` decimal(5,2) unsigned NULL DEFAULT NULL COMMENT 'تجاوز درجة السؤال إن حُددت',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_te_examq_exam_question` (`exam_id`, `question_id`),
  KEY `idx_te_examq_question` (`question_id`),
  CONSTRAINT `fk_te_examq_exam` FOREIGN KEY (`exam_id`)
    REFERENCES `#__trainingeval_exams`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_te_examq_question` FOREIGN KEY (`question_id`)
    REFERENCES `#__trainingeval_questions`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 10) محاولات الطالب في الامتحانات
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `#__trainingeval_attempts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `exam_id` int unsigned NOT NULL,
  `user_id` int NOT NULL COMMENT 'الطالب (→ #__users)',
  `attempt_number` tinyint unsigned NOT NULL DEFAULT 1 COMMENT 'رقم المحاولة',
  `status` varchar(20) NOT NULL DEFAULT 'in_progress'
    COMMENT 'in_progress جارية، submitted مسلّمة، graded مصححة، expired انتهت بالوقت',
  `question_ids` text NULL COMMENT 'JSON لقطة معرّفات الأسئلة المعروضة وترتيبها وقت البدء',
  `started_at` datetime NULL DEFAULT NULL,
  `expires_at` datetime NULL DEFAULT NULL COMMENT 'موعد التسليم النهائي يُحسب من السيرفر',
  `submitted_at` datetime NULL DEFAULT NULL,
  `graded_at` datetime NULL DEFAULT NULL,
  `score` decimal(6,2) unsigned NULL DEFAULT NULL COMMENT 'الدرجة المكتسبة',
  `max_score` decimal(6,2) unsigned NULL DEFAULT NULL COMMENT 'الدرجة الكاملة للمحاولة',
  `percentage` decimal(5,2) NULL DEFAULT NULL COMMENT 'النسبة المئوية',
  `passed` tinyint(1) NULL DEFAULT NULL COMMENT '1 ناجح، 0 راسب، NULL غير محسوم',
  `params` text NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_te_attempt_unique` (`exam_id`, `user_id`, `attempt_number`),
  KEY `idx_te_attempt_user` (`user_id`),
  KEY `idx_te_attempt_status` (`status`),
  CONSTRAINT `fk_te_attempt_exam` FOREIGN KEY (`exam_id`)
    REFERENCES `#__trainingeval_exams`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_te_attempt_user` FOREIGN KEY (`user_id`)
    REFERENCES `#__users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 11) إجابات الطالب لكل سؤال في كل محاولة
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `#__trainingeval_attempt_answers` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `attempt_id` int unsigned NOT NULL,
  `question_id` int unsigned NOT NULL,
  `answer_text` text NULL COMMENT 'الإجابة المكتوبة (نوع short)',
  `is_correct` tinyint(1) NULL DEFAULT NULL COMMENT 'NULL لم يُصحح بعد (إجابة قصيرة)',
  `points_awarded` decimal(5,2) unsigned NULL DEFAULT NULL,
  `answered_at` datetime NULL DEFAULT NULL COMMENT 'وقت آخر حفظ تلقائي للإجابة',
  `graded_by` int NULL DEFAULT NULL COMMENT 'المصحح اليدوي (→ #__users)',
  `graded_at` datetime NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_te_aa_attempt_question` (`attempt_id`, `question_id`),
  KEY `idx_te_aa_question` (`question_id`),
  CONSTRAINT `fk_te_aa_attempt` FOREIGN KEY (`attempt_id`)
    REFERENCES `#__trainingeval_attempts`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_te_aa_question` FOREIGN KEY (`question_id`)
    REFERENCES `#__trainingeval_questions`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 12) الخيارات المختارة لكل إجابة (يدعم الإجابات المتعددة)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `#__trainingeval_attempt_answer_options` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `attempt_answer_id` int unsigned NOT NULL,
  `option_id` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_te_aao_answer_option` (`attempt_answer_id`, `option_id`),
  KEY `idx_te_aao_option` (`option_id`),
  CONSTRAINT `fk_te_aao_answer` FOREIGN KEY (`attempt_answer_id`)
    REFERENCES `#__trainingeval_attempt_answers`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_te_aao_option` FOREIGN KEY (`option_id`)
    REFERENCES `#__trainingeval_question_options`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 13) النتائج النهائية (طبقة التقارير والنشر)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `#__trainingeval_results` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `attempt_id` int unsigned NOT NULL,
  `user_id` int NOT NULL COMMENT 'الطالب (→ #__users)',
  `exam_id` int unsigned NOT NULL,
  `course_id` int unsigned NOT NULL,
  `score` decimal(6,2) unsigned NOT NULL DEFAULT 0.00,
  `max_score` decimal(6,2) unsigned NOT NULL DEFAULT 0.00,
  `percentage` decimal(5,2) NOT NULL DEFAULT 0.00,
  `passed` tinyint(1) NOT NULL DEFAULT 0,
  `published` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 النتيجة منشورة للطالب',
  `computed_at` datetime NULL DEFAULT NULL COMMENT 'وقت حساب النتيجة',
  `published_at` datetime NULL DEFAULT NULL COMMENT 'وقت النشر',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_te_result_attempt` (`attempt_id`),
  KEY `idx_te_result_user_course` (`user_id`, `course_id`),
  KEY `idx_te_result_exam` (`exam_id`),
  KEY `idx_te_result_course_passed` (`course_id`, `passed`),
  CONSTRAINT `fk_te_result_attempt` FOREIGN KEY (`attempt_id`)
    REFERENCES `#__trainingeval_attempts`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_te_result_user` FOREIGN KEY (`user_id`)
    REFERENCES `#__users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_te_result_exam` FOREIGN KEY (`exam_id`)
    REFERENCES `#__trainingeval_exams`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_te_result_course` FOREIGN KEY (`course_id`)
    REFERENCES `#__trainingeval_courses`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 14) الإشعارات الداخلية
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `#__trainingeval_notifications` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL COMMENT 'المستلم (→ #__users)',
  `type` varchar(32) NOT NULL
    COMMENT 'enrollment_approved، exam_available، result_published',
  `title` varchar(255) NOT NULL,
  `message` text NULL,
  `link` varchar(255) NULL COMMENT 'رابط داخلي عند الضغط على الإشعار',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created` datetime NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_te_notif_user_read` (`user_id`, `is_read`),
  KEY `idx_te_notif_created` (`created`),
  CONSTRAINT `fk_te_notif_user` FOREIGN KEY (`user_id`)
    REFERENCES `#__users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
