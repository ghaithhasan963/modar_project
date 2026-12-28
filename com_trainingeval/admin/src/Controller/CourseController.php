<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * متحكم المقرر الواحد: إضافة، تعديل، حفظ، إلغاء.
 *
 * FormController بيجيبه جاهز فيها:
 * - فحص توكن CSRF قبل أي حفظ (بيرفض الطلب لو التوكن ناقص أو غلط)
 * - فحص صلاحيات الإضافة/التعديل (allowAdd / allowEdit)
 * - قفل السجل أثناء التعديل وفكه بعد الحفظ أو الإلغاء
 * اللي منزيده نحن: منطق الملكية — المدرّب يعدل مقرره هو بس.
 */

namespace Modar\Component\Trainingeval\Administrator\Controller;

use Joomla\CMS\MVC\Controller\FormController;

\defined('_JEXEC') or die;

class CourseController extends FormController
{
	/**
	 * بادئة رسائل العنصر (تم الحفظ مثلاً → COM_TRAININGEVAL_COURSE_SAVE_SUCCESS)
	 */
	protected $text_prefix = 'COM_TRAININGEVAL_COURSE';

	/**
	 * صلاحية التعديل: يا core.edit (مدير)، يا core.edit.own
	 * مع شرط إنو المقرر فعلاً تبع المدرّب يلي بيحاول يعدله.
	 *
	 * منكرر الفحص هون متعمد: إخفاء زر التعديل بالواجهة لحاله ما بحمي شي،
	 * الفحص الحقيقي لازم يكون عالسيرفر وقت تنفيذ العملية.
	 *
	 * @param   array   $data  بيانات السجل (فيها المفتاح)
	 * @param   string  $key   اسم المفتاح
	 * @return  boolean
	 */
	protected function allowEdit($data = [], $key = 'id')
	{
		$recordId = (int) ($data[$key] ?? 0);
		$user     = $this->app->getIdentity();

		// صلاحية عامة على السجل (مدير مثلاً)
		if ($user->authorise('core.edit', 'com_trainingeval.course.' . $recordId)) {
			return true;
		}

		// صلاحية الملكية: بس إذا المقرر معلّم على المدرّب نفسه
		if ($user->authorise('core.edit.own', 'com_trainingeval.course.' . $recordId)) {
			try {
				$item = $this->getModel()->getItem($recordId);
			} catch (\Exception) {
				// الموديل بيرمي 403 على غير المالك — هون منكتفى بالرفض الصامت
				return false;
			}

			if ($item && (int) $item->instructor_id === (int) $user->id) {
				return true;
			}
		}

		return false;
	}
}
