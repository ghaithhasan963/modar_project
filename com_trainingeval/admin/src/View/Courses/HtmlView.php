<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * عرض قائمة المقررات — بجهز كل شي يلي محتاجه القالب:
 * الصفوف، شريط الصفحات، حالة الفلاتر، نموذج الفلاتر نفسه، وشريط الأدوات.
 */

namespace Modar\Component\Trainingeval\Administrator\View\Courses;

use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\GenericDataException;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Pagination\Pagination;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

class HtmlView extends BaseHtmlView
{
	/**
	 * صفوف القائمة
	 * @var    array
	 */
	protected $items = [];

	/**
	 * شريط الصفحات
	 * @var    Pagination
	 */
	protected $pagination;

	/**
	 * حالة الموديل (الفلاتر والترتيب)
	 * @var    Registry
	 */
	protected $state;

	/**
	 * نموذج الفلاتر (filter_courses.xml)
	 * @var    Form
	 */
	public $filterForm;

	/**
	 * الفلاتر المفعّلة حالياً — بتعلم الواجهة تفتح صندوق الفلاتر لو في فلتر شغال
	 * @var    array
	 */
	public $activeFilters = [];

	/**
	 * تجهيز البيانات وعرض الصفحة
	 *
	 * @param   string|null  $tpl  اسم القالب (null = default.php)
	 * @return  void
	 * @throws  \Exception
	 */
	public function display($tpl = null): void
	{
		$model = $this->getModel();
		$model->setUseExceptions(true);

		$this->items         = $model->getItems();
		$this->pagination    = $model->getPagination();
		$this->state         = $model->getState();
		$this->filterForm    = $model->getFilterForm();
		$this->activeFilters = $model->getActiveFilters();

		if (\count($errors = $model->getErrors())) {
			throw new GenericDataException(implode("\n", $errors), 500);
		}

		$this->addToolbar();

		parent::display($tpl);
	}

	/**
	 * شريط الأدوات.
	 * كل زر بيتعرض بس إذا المستخدم إله الصلاحية — بس تذكر الدرس الثابت:
	 * إخفاء الزر شمال واجهة، الفحص الحقيقي بيعيده المتحكم على السيرفر.
	 *
	 * @return  void
	 */
	protected function addToolbar(): void
	{
		$user    = $this->getCurrentUser();
		$toolbar = $this->getDocument()->getToolbar();

		ToolbarHelper::title(Text::_('COM_TRAININGEVAL_COURSES_TITLE'), 'chalkboard courses');

		if ($user->authorise('core.create', 'com_trainingeval')) {
			$toolbar->addNew('course.add');
		}

		if ($user->authorise('core.edit.state', 'com_trainingeval')) {
			$toolbar->publish('courses.publish')->listCheck(true);
			$toolbar->unpublish('courses.unpublish')->listCheck(true);
			$toolbar->archive('courses.archive')->listCheck(true);
			$toolbar->checkin('courses.checkin');

			if ((int) $this->state->get('filter.state') === -2 && $user->authorise('core.delete', 'com_trainingeval')) {
				// إلغاء نهائي للمهملات — بتشتغل بس لو مفلتر على المهملة حتى ما ينحذف شي بالغلط
				$toolbar->delete('courses.delete', 'JTOOLBAR_DELETE_FROM_TRASH')
					->message('JGLOBAL_CONFIRM_DELETE')
					->listCheck(true);
			} else {
				$toolbar->trash('courses.trash')->listCheck(true);
			}
		}

		if ($user->authorise('core.admin', 'com_trainingeval') || $user->authorise('core.options', 'com_trainingeval')) {
			$toolbar->preferences('com_trainingeval');
		}
	}
}
