<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * قالب شاشة تعديل الحزمة.
 * نفس بنية شاشة المقرر: بطاقة معلومات، بطاقة نشر، توكن CSRF،
 * وترتيب الفلترة المزدوجة (متصفح → سيرفر).
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Modar\Component\Trainingeval\Administrator\View\Package\HtmlView $this */

HTMLHelper::_('behavior.formvalidator');
HTMLHelper::_('behavior.keepalive');
?>
<form action="<?php echo Route::_('index.php?option=com_trainingeval&layout=edit&id=' . (int) $this->item->id); ?>"
	method="post" name="adminForm" id="package-form" class="form-validate">

	<div class="card mb-3">
		<div class="card-header"><?php echo Text::_('COM_TRAININGEVAL_PACKAGE_FIELDSET_BASIC'); ?></div>
		<div class="card-body">
			<?php foreach ($this->form->getFieldset('basic') as $field) : ?>
				<?php echo $field->renderField(); ?>
			<?php endforeach; ?>
		</div>
	</div>

	<div class="card mb-3">
		<div class="card-header"><?php echo Text::_('COM_TRAININGEVAL_PACKAGE_FIELDSET_PUBLISHING'); ?></div>
		<div class="card-body">
			<?php foreach ($this->form->getFieldset('publishing') as $field) : ?>
				<?php echo $field->renderField(); ?>
			<?php endforeach; ?>
		</div>
	</div>

	<?php // المهمة الافتراضية + توكن CSRF — السيرفر بيرفض أي طلب بدونو ?>
	<input type="hidden" name="task" value="package.save">
	<?php echo HTMLHelper::_('form.token'); ?>
</form>
