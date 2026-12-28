<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * عرض شاشة تعديل الحزمة — نموذج + سجل + أزرار حفظ حسب الصلاحيات.
 */

namespace Modar\Component\Trainingeval\Administrator\View\Package;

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
	 * السجل يلي منعدله (id = 0 يعني جديد)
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
	 * أزرار شاشة التعديل — حفظ متاح فقط لمن إله core.edit (أو core.create للجديد)
	 *
	 * @return  void
	 */
	protected function addToolbar(): void
	{
		// منطفي القائمة الجانبية وقت التحرير
		Factory::getApplication()->getInput()->set('hidemainmenu', true);

		$user    = $this->getCurrentUser();
		$isNew   = ((int) $this->item->id === 0);
		$toolbar = $this->getDocument()->getToolbar();

		ToolbarHelper::title(
			$isNew
				? Text::_('COM_TRAININGEVAL_PACKAGE_NEW')
				: Text::sprintf('COM_TRAININGEVAL_PACKAGE_EDIT', $this->item->title),
			'box packages'
		);

		$canSave = $isNew
			? $user->authorise('core.create', 'com_trainingeval')
			: $user->authorise('core.edit', 'com_trainingeval.package.' . $this->item->id);

		if ($canSave) {
			$toolbar->apply('package.apply');
			$toolbar->save('package.save');

			if ($user->authorise('core.create', 'com_trainingeval')) {
				$toolbar->save2new('package.save2new');

				if (!$isNew) {
					$toolbar->save2copy('package.save2copy');
				}
			}
		}

		if ($isNew) {
			$toolbar->cancel('package.cancel', 'JTOOLBAR_CANCEL');
		} else {
			$toolbar->cancel('package.cancel');
		}
	}
}
