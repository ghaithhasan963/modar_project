<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * موديل المقرر الواحد (شاشة إضافة/تعديل).
 *
 * AdminModel بيجيبه جاهز فيها شغل كتير بيوفر علينا سطور كتير:
 * - الحفظ مع التحقق من النموذج (validate) قبل اللمس بقاعدة البيانات
 * - قفل السجل أثناء التعديل (checked_out) حتى ما يعدل اتنين بنفس الوقت
 * - إدارة سجل الصلاحية (asset_id) مع الجدول تبعنا
 * شغلنا هون بس: منعطيه نموذج الحقول، ومنقيّد قراءة السجل على الملكية.
 */

namespace Modar\Component\Trainingeval\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\AdminModel;

\defined('_JEXEC') or die;

class CourseModel extends AdminModel
{
	/**
	 * بادئة مفاتيح الترجمة تبع هالعنصر (تم الحفظ، عدد المحذوف...).
	 * FormController و AdminController بيقراها ويركبو عليها مفاتيح الرسائل.
	 */
	protected $text_prefix = 'COM_TRAININGEVAL_COURSE';

	/**
	 * الجدول تبعنا — بيتعرف من الـ namespace بالاسم:
	 * Course → Administrator\Table\CourseTable
	 */
	public function getTable($name = 'Course', $prefix = 'Administrator', $options = [])
	{
		return parent::getTable($name, $prefix, $options);
	}

	/**
	 * نموذج الحقول — ملف XML بمجلد forms
	 *
	 * @param   array    $data      بيانات (بنمررها فاضية عادي)
	 * @param   boolean  $loadData  تحميل القيم من السجل/الجلسة
	 * @return  Form|boolean
	 */
	public function getForm($data = [], $loadData = true)
	{
		// ملفات النماذج عندنا بمجلد forms مباشرة مش models/forms
		// (جوملا بتدور بالاثنين بس منحددها صريح حتى الكود يشرح حاله)
		Form::addFormPath(JPATH_COMPONENT_ADMINISTRATOR . '/forms');

		$form = $this->loadForm(
			'com_trainingeval.course',
			'course',
			['control' => 'jform', 'load_data' => $loadData]
		);

		return empty($form) ? false : $form;
	}

	/**
	 * من وين منجيب قيم النموذج؟
	 * أول أولوية للجلسة: لو في رسالة خطأ ورجع المستخدم للنموذج
	 * بنحفظ قيمو لما لازم يكتبها كلها من جديد.
	 * وإلا منجيبها من السجل نفسه.
	 *
	 * @return  array|object
	 */
	protected function loadFormData()
	{
		$data = Factory::getApplication()->getUserState('com_trainingeval.edit.course.data', []);

		if (empty($data)) {
			$data = $this->getItem();
		}

		$this->preprocessData('com_trainingeval.course', $data);

		return $data;
	}

	/**
	 * قراءة السجل مع حماية الملكية (ضد IDOR):
	 * المدرّب يقدر يفتح مقرره هو فقط، واللي إلهم صلاحية إدارة المكوّن يشوفوا كل شي.
	 *
	 * مثال الهجمة اللي منمنعها هون: مدرّب بيغير رقم id بالرابط
	 * ويحاول يفتح أو يعدل مقرر زميله — بيرجعله ممنوع 403.
	 *
	 * @param   integer|null  $pk  معرف السجل (null = من الطلب)
	 * @return  object|boolean
	 * @throws  \Exception
	 */
	public function getItem($pk = null)
	{
		$item = parent::getItem($pk);

		if ($item && (int) $item->id) {
			$user = $this->getCurrentUser();

			$isManager = $user->authorise('core.manage', 'com_trainingeval')
				|| $user->authorise('core.admin', 'com_trainingeval');

			if (!$isManager && (int) $item->instructor_id !== (int) $user->id) {
				throw new \Exception(Text::_('JERROR_ALERTNOAUTHOR'), 403);
			}
		}

		return $item;
	}
}
