<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * متحكم قائمة الحزم — عمليات الدفعة (نشر/إلغاء/حذف/أرشفة).
 * AdminController بيجيبهن جاهزين، شغلنا بس البادئات والأسماء.
 */

namespace Modar\Component\Trainingeval\Administrator\Controller;

use Joomla\CMS\MVC\Controller\AdminController;

\defined('_JEXEC') or die;

class PackagesController extends AdminController
{
	/**
	 * بادئة رسائل القائمة (عدد المحذوفين/المنشورين...)
	 */
	protected $text_prefix = 'COM_TRAININGEVAL_PACKAGE';

	/**
	 * الموديل الافتراضي — ignore_request حتى عمليات الدفعة ما تتأثر بفلاتر القائمة
	 */
	public function getModel($name = 'Package', $prefix = 'Administrator', $config = ['ignore_request' => true])
	{
		return parent::getModel($name, $prefix, $config);
	}
}
