<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * نقطة البداية بتشغيل المكوّن بقسم الإدارة.
 *
 * ليش هالكلاس مهم؟ لما بتفتح index.php?option=com_trainingeval،
 * جوملا بتجيب الـ provider.php تبعنا، وهو بيسجل مصنع Dispatcher
 * بالمسار Modar\Component\Trainingeval\Administrator\Dispatcher —
 * يعني جوملا بتجي تبحث عن هالكلاس بالاسم المحدد بالضبط.
 * إذا مش موجود، بترجع لأسلوب المكوّنات القديم (LegacyController)
 * وبيرمي "Invalid controller class" — هالرسالة هي يلي شفناها قبل ما نكتبو.
 *
 * ComponentDispatcher بيعملنا شغل كتير بدون ما نكتب سطر:
 * - يفحص صلاحية core.manage قبل ما يخلي حدا يفتح المكوّن (403 لغير المصرح لهم)
 * - يحمل ملفات الترجمة تبع المكوّن
 * - يفك المهمة task (مثل courses.publish) وينشئ المتحكم المناسب عبر مصنع MVC
 * بس بالمرحلة 5 منرجعله ونضيف توجيه خاص (مثل فتح امتحان للطالب من الموقع).
 */

namespace Modar\Component\Trainingeval\Administrator\Dispatcher;

use Joomla\CMS\Dispatcher\ComponentDispatcher;

\defined('_JEXEC') or die;

class Dispatcher extends ComponentDispatcher
{
	// مافي إضافات — الشغل كلو بيعمله الأب.
}
