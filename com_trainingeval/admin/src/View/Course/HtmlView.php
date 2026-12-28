<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * عرض شاشة تعديل المقرر — منجيب النموذج والسجل، ونركب أزرار الحفظ
 * حسب صلاحيات المستخدم (بدون ما نظهر زر حدا ما بيقدر يستخدمه أصلاً).
 */

namespace Modar\Component\Trainingeval\Administrator\View\Course;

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
	 * السجل يلي منعدله (id = 0 يعني إضافة جديد)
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
	 * أزرار شاشة التعديل
	 *
	 * @return  void
	 */
	protected function addToolbar(): void
	{
		// منطفي القائمة الجانبية وقت التحرير حتى ما يروح المستخدم ونسيان
		// السجل مفتوح — ولما يرجع بالمتصفح بنلغي القفل (checkin) لحالنا
		Factory::getApplication()->getInput()->set('hidemainmenu', true);

		$user    = $this->getCurrentUser();
		$isNew   = ((int) $this->item->id === 0);
		$toolbar = $this->getDocument()->getToolbar();

		ToolbarHelper::title(
			$isNew
				? Text::_('COM_TRAININGEVAL_COURSE_NEW')
				: Text::sprintf('COM_TRAININGEVAL_COURSE_EDIT', $this->item->title),
			'chalkboard courses'
		);

		// منطق الحفظ نفس منطق allowEdit بالمتحكم: مدير، أو مدرّب صاحب المقرر
		$canSave = $isNew
			? $user->authorise('core.create', 'com_trainingeval')
			: (
				$user->authorise('core.edit', 'com_trainingeval.course.' . $this->item->id)
				|| (
					$user->authorise('core.edit.own', 'com_trainingeval.course.' . $this->item->id)
					&& (int) $this->item->instructor_id === (int) $user->id
				)
			);

		if ($canSave) {
			// حفظ ويضل بالشاشة
			$toolbar->apply('course.apply');
			// حفظ ويرجع للقائمة
			$toolbar->save('course.save');

			if ($user->authorise('core.create', 'com_trainingeval')) {
				// حفظ وبيبلش سجل جديد
				$toolbar->save2new('course.save2new');

				// حفظ كنسخة جديدة — بس للسجلات الموجودة
				if (!$isNew) {
					$toolbar->save2copy('course.save2copy');
				}
			}
		}

		if ($isNew) {
			$toolbar->cancel('course.cancel', 'JTOOLBAR_CANCEL');
		} else {
			$toolbar->cancel('course.cancel');
		}
	}
}
