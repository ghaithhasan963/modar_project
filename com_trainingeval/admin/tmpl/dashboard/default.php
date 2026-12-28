<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * قالب لوحة القيادة.
 *
 * قاعدة عندنا بالمشروع: ملفات tmpl منطبع فيها HTML بس.
 * ما في استعلامات ولا منطق أعمال هون — المنطق بالـ Model والتجهيز بالـ View،
 * هيك الكود بضل مرتب وبتعرف وين تلاقي كل شي وقت التعديل.
 *
 * كل نص بينطبع عبر Text::_() يلي بيقرا الجملة من ملف الترجمة،
 * يعني تغيير نص أو لغة بتم من ملف اللغة بدون ما نلمس هالملف.
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

// ستايلاتنا البسيطة تبع الإدارة (media/com_trainingeval/css/admin.css)
HTMLHelper::_('stylesheet', 'com_trainingeval/admin.css', ['version' => 'auto']);

// الروابط السريعة: view → مفتاح الترجمة (نفس مفاتيح قائمة الإدارة)
$quickLinks = [
	'courses'     => 'COM_TRAININGEVAL_MENU_COURSES',
	'packages'    => 'COM_TRAININGEVAL_MENU_PACKAGES',
	'enrollments' => 'COM_TRAININGEVAL_ENROLLMENTS_TITLE',
	'questions'   => 'COM_TRAININGEVAL_MENU_QUESTIONS',
	'exams'       => 'COM_TRAININGEVAL_MENU_EXAMS',
];
?>
<div class="card">
	<div class="card-body">
		<h1 class="h3 mb-1"><?php echo Text::_('COM_TRAININGEVAL_DASHBOARD_TITLE'); ?></h1>
		<p class="text-secondary mb-0"><?php echo Text::_('COM_TRAININGEVAL_DASHBOARD_WELCOME'); ?></p>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<h2 class="h4"><?php echo Text::_('COM_TRAININGEVAL_DASHBOARD_QUICK_ACTIONS'); ?></h2>
		<div class="te-admin__summary">
			<?php foreach ($quickLinks as $view => $labelKey) : ?>
				<a class="te-admin__summary-card text-decoration-none"
					href="<?php echo Route::_('index.php?option=com_trainingeval&view=' . $view); ?>">
					<strong><?php echo Text::_($labelKey); ?></strong>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</div>
