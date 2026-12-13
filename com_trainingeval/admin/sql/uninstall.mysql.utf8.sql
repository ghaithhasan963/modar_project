-- =====================================================================
-- com_trainingeval — حذف جداول المكوّن عند إزالة التثبيت
-- تُحذف الجداول الفرعية أولاً ثم الأمهات، مع تعطيل فحص المفاتيح
-- الأجنبية مؤقتاً لتفادي أي ترتيب متبقٍ في الحالات الخاصة.
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `#__trainingeval_attempt_answer_options`;
DROP TABLE IF EXISTS `#__trainingeval_attempt_answers`;
DROP TABLE IF EXISTS `#__trainingeval_attempts`;
DROP TABLE IF EXISTS `#__trainingeval_results`;
DROP TABLE IF EXISTS `#__trainingeval_notifications`;
DROP TABLE IF EXISTS `#__trainingeval_exam_questions`;
DROP TABLE IF EXISTS `#__trainingeval_exams`;
DROP TABLE IF EXISTS `#__trainingeval_question_options`;
DROP TABLE IF EXISTS `#__trainingeval_questions`;
DROP TABLE IF EXISTS `#__trainingeval_question_categories`;
DROP TABLE IF EXISTS `#__trainingeval_enrollments`;
DROP TABLE IF EXISTS `#__trainingeval_package_courses`;
DROP TABLE IF EXISTS `#__trainingeval_courses`;
DROP TABLE IF EXISTS `#__trainingeval_packages`;

SET FOREIGN_KEY_CHECKS = 1;
