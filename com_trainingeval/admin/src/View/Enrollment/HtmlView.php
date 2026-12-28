<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * عرض شاشة تعديل التسجيل.
 */

namespace Modar\Component\Trainingeval\Administrator\View\Enrollment;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\GenericDataException;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

class HtmlView extends BaseHtmlView
{
	/**
	 * النموذج (الحقول)
	 * @var    Form
	 */
	protected $form;

	/**
	 * السجل (id = 0 يعني تسجيل جديد)
	 * @var    object
	 */
	protected $item;

	/**
	 * حالة الموديل
	 * @var    object
	 */
	protected $state;

	/**
	 * @param   string|null  $tpl  اسم القالب
	 * @return  void
	 * @throws  \Exception
	 */
	public function display($tpl = null): void
	{
		$model = $this->getModel();

		$this->form  = $model->getForm();
		$this->item  = $model->getItem();
		$this->state = $model->getState();

		if (\count($errors = $model->getErrors())) {
			throw new GenericDataException(implode("\n", $errors), 500);
		}

		$this->addToolbar();

		parent::display($tpl);
	}

	/**
	 * أزرار شاشة التعديل — نفس منطق allowEdit بالمتحكم
	 *
	 * @return  void
	 */
	protected function addToolbar(): void
	{
		Factory::getApplication()->getInput()->set('hidemainmenu', true);

		$user    = $this->getCurrentUser();
		$isNew   = ((int) $this->item->id === 0);
		$toolbar = $this->getDocument()->getToolbar();

		ToolbarHelper::title(
			$isNew
				? Text::_('COM_TRAININGEVAL_ENROLLMENT_NEW')
				: Text::sprintf('COM_TRAININGEVAL_ENROLLMENT_EDIT', (int) $this->item->id),
			'users enrollments'
		);

		$canSave = $isNew
			? $user->authorise('core.create', 'com_trainingeval')
			: (
				$user->authorise('core.manage', 'com_trainingeval')
				|| $user->authorise('core.admin', 'com_trainingeval')
				|| $user->authorise('core.edit.own', 'com_trainingeval')
			);

		if ($canSave) {
			$toolbar->apply('enrollment.apply');
			$toolbar->save('enrollment.save');
		}

		if ($isNew) {
			$toolbar->cancel('enrollment.cancel', 'JTOOLBAR_CANCEL');
		} else {
			$toolbar->cancel('enrollment.cancel');
		}
	}
}
