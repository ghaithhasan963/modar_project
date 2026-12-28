<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * عرض قائمة التسجيلات — نفس هيكل القوائم السابقة بالحرف.
 * ما في ترشيل هون (ما في عمود state) — الحذف مباشر بس.
 */

namespace Modar\Component\Trainingeval\Administrator\View\Enrollments;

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
	 * حالة الموديل
	 * @var    Registry
	 */
	protected $state;

	/**
	 * نموذج الفلاتر
	 * @var    Form
	 */
	public $filterForm;

	/**
	 * الفلاتر المفعّلة
	 * @var    array
	 */
	public $activeFilters = [];

	/**
	 * @param   string|null  $tpl  اسم القالب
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
	 * شريط الأدوات — إضافة + حذف مباشر (بدون ترشيل)
	 *
	 * @return  void
	 */
	protected function addToolbar(): void
	{
		$user    = $this->getCurrentUser();
		$toolbar = $this->getDocument()->getToolbar();

		ToolbarHelper::title(Text::_('COM_TRAININGEVAL_ENROLLMENTS_TITLE'), 'users enrollments');

		if ($user->authorise('core.create', 'com_trainingeval')) {
			$toolbar->addNew('enrollment.add');
		}

		if ($user->authorise('core.delete', 'com_trainingeval')) {
			$toolbar->delete('enrollments.delete')
				->message('JGLOBAL_CONFIRM_DELETE')
				->listCheck(true);
		}
	}
}
