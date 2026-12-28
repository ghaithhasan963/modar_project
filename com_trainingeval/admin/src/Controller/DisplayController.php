<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * المتحكم الافتراضي للمكوّن.
 *
 * ليش موجود؟ لما بتفتح الرابط بدون task (متل menu link العادي:
 * option=com_trainingeval&view=dashboard)، الـ Dispatcher بيفرض
 * المهمة "display" والمتحكم اسمو "display" — يعني جوملا بتدور
 * على كلاس اسمو DisplayController بالحرف. مش موجود → 404
 * "Invalid controller class: display" (هاد يلي وقف معنا).
 *
 * الوظيفة: يمرر للعرض المناسب حسب باراميتر view،
 * وحيث ما في view معطى بيعرض لوحة القيادة (default_view).
 */

namespace Modar\Component\Trainingeval\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

class DisplayController extends BaseController
{
	/**
	 * العرض الافتراضي: لوحة القيادة
	 * @var    string
	 */
	protected $default_view = 'dashboard';

	/**
	 * عرض الصفحة.
	 *
	 * @param   boolean  $cachable   هل يسمح بالتخزين المؤقت (الإدارة ما بتخزن عادة)
	 * @param   array    $urlparams  باراميترات آمنة للتخزين (مالنا حاجة هلق)
	 * @return  BaseController|boolean  self لدعم التسلسل، false لو رفض الطلب
	 */
	public function display($cachable = false, $urlparams = [])
	{
		$view   = $this->input->get('view');
		$layout = $this->input->get('layout', 'default');
		$id     = $this->input->getInt('id');

		// حارس بسيط على شاشة التعديل: كل سجل بيفتحه لازم يكون
		// مسجل بالجلسة كمفتوح (جوملا بتسجلو وقت ضغط "تعديل" من القائمة).
		// حدو حماية من فتح النموذج برابط مباشر — والفحص الحقيقي
		// للصلاحيات بيعيده CourseController::allowEdit وقت الحفظ نفسه.
		if ($view === 'course' && $layout === 'edit' && !$this->checkEditId('com_trainingeval.edit.course', $id)) {
			if (!\count($this->app->getMessageQueue())) {
				$this->setMessage(Text::sprintf('JLIB_APPLICATION_ERROR_UNHELD_ID', $id), 'error');
			}

			$this->setRedirect(Route::_('index.php?option=com_trainingeval&view=courses', false));

			return false;
		}

		return parent::display();
	}
}
