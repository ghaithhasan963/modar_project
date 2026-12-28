<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * قالب شاشة تعديل المقرر.
 *
 * class="form-validate" بتشغل التحقق بالمتصفح (مع behavior.formvalidator)،
 * بس تذكر الدرس الثابت بالمشروع: تحقق المتصفح بيسهل المستخدم فقط،
 * الفحص الحقيقي بينعاد على السيرفر مرتين:
 * مرة بنموذج التحقق (FormModel::validate) ومرة بفحوصات الجدول (CourseTable::check).
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Modar\Component\Trainingeval\Administrator\View\Course\HtmlView $this */

HTMLHelper::_('behavior.formvalidator');
HTMLHelper::_('behavior.keepalive');
?>
<form action="<?php echo Route::_('index.php?option=com_trainingeval&layout=edit&id=' . (int) $this->item->id); ?>"
	method="post" name="adminForm" id="course-form" class="form-validate">

	<div class="card mb-3">
		<div class="card-header"><?php echo Text::_('COM_TRAININGEVAL_COURSE_FIELDSET_BASIC'); ?></div>
		<div class="card-body">
			<?php foreach ($this->form->getFieldset('basic') as $field) : ?>
				<?php echo $field->renderField(); ?>
			<?php endforeach; ?>
		</div>
	</div>

	<div class="card mb-3">
		<div class="card-header"><?php echo Text::_('COM_TRAININGEVAL_COURSE_FIELDSET_PUBLISHING'); ?></div>
		<div class="card-body">
			<?php foreach ($this->form->getFieldset('publishing') as $field) : ?>
				<?php echo $field->renderField(); ?>
			<?php endforeach; ?>
		</div>
	</div>

	<?php
	// المهمة الافتراضية لو ضغط المستخدم Enter — أزرار الشريط بتغيرها لحالها
	// والتوكن: حماية CSRF، بدونو السيرفر بيرفض الطلب لحاله
	?>
	<input type="hidden" name="task" value="course.save">
	<?php echo HTMLHelper::_('form.token'); ?>
</form>
