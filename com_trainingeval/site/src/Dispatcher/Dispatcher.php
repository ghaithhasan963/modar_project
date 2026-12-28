<?php
/**
 * @package     TrainingEval
 * @subpackage  Site
 *
 * نقطة البداية بتشغيل المكوّن بالموقع العام (ما بيتطلب تسجيل دخول إلا للصفحات الخاصة).
 *
 * نفس فكرة الـ Dispatcher تبع الإدارة، بس هون بالموقع (site).
 * بالمرحلة 3 منرجعله ونضيف توجيه لصفحات الطالب
 * (ملئ امتحانه، عرض نتايجه) وحدة بعد وحدة.
 */

namespace Modar\Component\Trainingeval\Site\Dispatcher;

use Joomla\CMS\Dispatcher\ComponentDispatcher;

\defined('_JEXEC') or die;

class Dispatcher extends ComponentDispatcher
{
	// مافي إضافات — الشغل كلو بيعمله الأب.
}
