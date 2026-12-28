<?php
/**
 * @package     TrainingEval
 * @subpackage  Site
 *
 * المتحكم الافتراضي لقسم الموقع — نفس فكرة الـ DisplayController تبع الإدارة.
 *
 * بالمرحلة 3 منرجعله ونضيف حماية الدخول للصفحات الخاصة بالطالب
 * (شاشة الامتحان، النتايج...). هلق مسودة بسيطة حتى يشتغل الرابط الأساسي.
 */

namespace Modar\Component\Trainingeval\Site\Controller;

use Joomla\CMS\MVC\Controller\BaseController;

\defined('_JEXEC') or die;

class DisplayController extends BaseController
{
	/**
	 * العرض الافتراضي للموقع (مؤقتاً — بينحسن بالمرحلة 3)
	 * @var    string
	 */
	protected $default_view = 'dashboard';

	/**
	 * عرض الصفحة — تمرير مباشر للأب.
	 *
	 * @param   boolean  $cachable   هل يسمح بالتخزين المؤقت
	 * @param   array    $urlparams  باراميترات آمنة للتخزين
	 * @return  BaseController|boolean
	 */
	public function display($cachable = false, $urlparams = [])
	{
		return parent::display();
	}
}
