<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * متحكم الحزمة الواحدة (إضافة/تعديل/حفظ).
 *
 * الفرق عن مقرر: الحزم ماتنملك لأحد، فالتعديل محصور بcore.edit
 * (السلوك الافتراضي تبع FormController بيفحصها على سجل الصلاحية
 * com_trainingeval.package.<id>) — ما منحتاج نزيدهل allowEdit لحالنا.
 *
 * نفس المنطق الأمني الثابت: الفحص عالسيرفر هون، الإخفاء بالواجهة مجرد ذوق.
 */

namespace Modar\Component\Trainingeval\Administrator\Controller;

use Joomla\CMS\MVC\Controller\FormController;

\defined('_JEXEC') or die;

class PackageController extends FormController
{
	/**
	 * بادئة رسائل العنصر (تم الحفظ → COM_TRAININGEVAL_PACKAGE_SAVE_SUCCESS)
	 */
	protected $text_prefix = 'COM_TRAININGEVAL_PACKAGE';
}
