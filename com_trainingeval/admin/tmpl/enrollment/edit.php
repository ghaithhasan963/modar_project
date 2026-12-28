<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * قالب شاشة تعديل التسجيل — نفس بنية الشاشات السابقة:
 * بطاقة معلومات + بطاقة متابعة + توكن CSRF.
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Modar\Component\Trainingeval\Administrator\View\Enrollment\HtmlView $this */

HTMLHelper::_('behavior.formvalidator');
HTMLHelper::_('behavior.keepalive');
?>
<form action="<?php echo Route::_('index.php?option=com_trainingeval&layout=edit&id=' . (int) $this->item->id); ?>"
	method="post" name="adminForm" id="enrollment-form" class="form-validate">

	<div class="card mb-3">
		<div class="card-header"><?php echo Text::_('COM_TRAININGEVAL_ENROLLMENT_FIELDSET_BASIC'); ?></div>
		<div class="card-body">
			<?php foreach ($this->form->getFieldset('basic') as $field) : ?>
				<?php echo $field->renderField(); ?>
			<?php endforeach; ?>
		</div>
	</div>

	<div class="card mb-3">
		<div class="card-header"><?php echo Text::_('COM_TRAININGEVAL_ENROLLMENT_FIELDSET_TRACKING'); ?></div>
		<div class="card-body">
			<?php foreach ($this->form->getFieldset('tracking') as $field) : ?>
				<?php echo $field->renderField(); ?>
			<?php endforeach; ?>
		</div>
	</div>

	<input type="hidden" name="task" value="enrollment.save">
	<?php echo HTMLHelper::_('form.token'); ?>
</form>
