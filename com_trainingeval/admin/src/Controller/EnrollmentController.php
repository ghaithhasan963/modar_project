<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * متحكم التسجيل الواحد (إضافة/تعديل/حفظ).
 *
 * FormController بيفحص core.edit على سجل الصلاحية com_trainingeval.enrollment.<id>
 * — بس الاسمين هدول بيصيروا asset لكل تسجيل وحدة منسجلينه بالجدول.
 * الحماية الحقيقية من الموديل (getItem بيرمي 403 على غير مالك المقرر)
 * وهون منضيف من فوق فحص الـ allowEdit حتى الإدخال نفسه يكون محمي.
 */

namespace Modar\Component\Trainingeval\Administrator\Controller;

use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

\defined('_JEXEC') or die;

class EnrollmentController extends FormController
{
	/**
	 * بادئة رسائل العنصر
	 */
	protected $text_prefix = 'COM_TRAININGEVAL_ENROLLMENT';

	/**
	 * صلاحية التعديل: مدير، أو مدرّب مالك المقرر تبع هالتسجيل.
	 * ما منقدر نعتمد عالبينات الطلب — منقرا المقرر من القاعدة مباشرة.
	 *
	 * @param   array   $data  بيانات السجل
	 * @param   string  $key   اسم المفتاح
	 * @return  boolean
	 */
	protected function allowEdit($data = [], $key = 'id')
	{
		$recordId = (int) ($data[$key] ?? 0);
		$user     = $this->app->getIdentity();

		if ($user->authorise('core.manage', 'com_trainingeval')
			|| $user->authorise('core.admin', 'com_trainingeval')) {
			return true;
		}

		if (!$user->authorise('core.edit.own', 'com_trainingeval')) {
			return false;
		}

		// فحص الملكية عبر الموديل مباشرة (بالجدول e ↔ c)
		$model = $this->getModel('Enrollment', 'Administrator', ['ignore_request' => true]);

		if ($model instanceof BaseDatabaseModel && method_exists($model, 'isCourseOwner')) {
			return $model->isCourseOwner($recordId, (int) $user->id);
		}

		return false;
	}

	/**
	 * صلاحية الإضافة: منعنا المدرّب من إنشاء تسجيل بالطاير لأنو لازم يحدد
	 * مقرر تبعه — الفحص الدقيق للمقرر المحدد بيعمله الجدول وقت الحفظ.
	 * هون منخلي المدرّبين يقدروا يضيفوا (شرط core.create) والفحص النهائي بالجدول.
	 *
	 * @param   array   $data  بيانات السجل
	 * @return  boolean
	 */
	protected function allowAdd($data = [])
	{
		$user = $this->app->getIdentity();

		return $user->authorise('core.create', 'com_trainingeval');
	}
}
