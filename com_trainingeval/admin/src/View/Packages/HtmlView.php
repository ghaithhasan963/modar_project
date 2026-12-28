<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * عرض قائمة الحزم — تجهيز الصفوف والصفحات والفلاتر وشريط الأدوات.
 * نفس هيكل Courses/HtmlView بالحرف حتى المشروع يضل متناسق.
 */

namespace Modar\Component\Trainingeval\Administrator\View\Packages;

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
	 * نموذج الفلاتر (filter_packages.xml)
	 * @var    Form
	 */
	public $filterForm;

	/**
	 * الفلاتر المفعّلة — بتفتح صندوق الفلاتر لو في فلتر شغال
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
	 * شريط الأدوات حسب الصلاحيات (والفحص الحقيقي بالمتحكم كالعادة)
	 *
	 * @return  void
	 */
	protected function addToolbar(): void
	{
		$user    = $this->getCurrentUser();
		$toolbar = $this->getDocument()->getToolbar();

		ToolbarHelper::title(Text::_('COM_TRAININGEVAL_PACKAGES_TITLE'), 'box packages');

		if ($user->authorise('core.create', 'com_trainingeval')) {
			$toolbar->addNew('package.add');
		}

		if ($user->authorise('core.edit.state', 'com_trainingeval')) {
			$toolbar->publish('packages.publish')->listCheck(true);
			$toolbar->unpublish('packages.unpublish')->listCheck(true);
			$toolbar->archive('packages.archive')->listCheck(true);
			$toolbar->checkin('packages.checkin');

			if ((int) $this->state->get('filter.state') === -2 && $user->authorise('core.delete', 'com_trainingeval')) {
				// حذف نهائي — بس منفلتر على المهملة
				$toolbar->delete('packages.delete', 'JTOOLBAR_DELETE_FROM_TRASH')
					->message('JGLOBAL_CONFIRM_DELETE')
					->listCheck(true);
			} else {
				$toolbar->trash('packages.trash')->listCheck(true);
			}
		}
	}
}
