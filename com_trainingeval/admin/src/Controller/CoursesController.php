<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * متحكم قائمة المقررات — بيشتغل مع عمليات الدفعة:
 * حذف مجموعة سجلات، نشر/إلغاء نشر، أرشفة... (مهمات جاهزة بAdminController)
 *
 * لاحظ اسم الكلاس: view=courses → CoursesController (بالجمع).
 * أما شاشة تعديل العنصر الواحد فview=course → CourseController (بالمفرد).
 * القاعدة العامة بالمشروع: الجمع للقوائم والمفرد للعنصر الواحد.
 */

namespace Modar\Component\Trainingeval\Administrator\Controller;

use Joomla\CMS\MVC\Controller\AdminController;

\defined('_JEXEC') or die;

class CoursesController extends AdminController
{
	/**
	 * بادئة رسائل القائمة (عدد المحذوفين، عدد المنشورين...)
	 */
	protected $text_prefix = 'COM_TRAININGEVAL_COURSE';

	/**
	 * الموديل الافتراضي لمهمات الدفعة.
	 * ignore_request يعني الموديل ما بيقرا فلاتر القائمة من الطلب —
	 * مهم للعمليات الجماعية حتى ما تتأثر بالفلاتر المفتوحة بالجلسة.
	 */
	public function getModel($name = 'Course', $prefix = 'Administrator', $config = ['ignore_request' => true])
	{
		return parent::getModel($name, $prefix, $config);
	}
}
