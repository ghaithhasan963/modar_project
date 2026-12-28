<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * متحكم لوحة القيادة (Dashboard)
 *
 * الرابط: index.php?option=com_trainingeval&view=dashboard
 * كيف بيتعرف الكلاس؟ جوملا بترجع اسم الـ view لاسم الكلاس تلقائياً:
 * dashboard → Controller\DashboardController داخل الـ namespace تبعنا.
 * يعني اسم الملف واسم الكلاس مش رفاهية، لو غلط حرف واحد ما رح يلاقيه النظام.
 *
 * هالصفحة "عرض بس"، ما فيها حفظ ولا حذف ولا شي،
 * فما منحتاج نكتب مهمة display لحالها — بترثها من BaseController
 * وهو بيعمل كل الشغل: يجيب الـ View، يشغّل القالب، ويرجّع HTML.
 */

namespace Modar\Component\Trainingeval\Administrator\Controller;

use Joomla\CMS\MVC\Controller\BaseController;

\defined('_JEXEC') or die;

class DashboardController extends BaseController
{
	// فاضي لحاله — الشغل كلو بعمله الأب.
	// بالمرحلة 5 منرجعله ونضيف إحصائيات (عدد المقررات، الامتحانات الجارية...).
}
