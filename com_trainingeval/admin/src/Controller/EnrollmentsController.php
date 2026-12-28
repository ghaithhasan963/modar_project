<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * متحكم قائمة التسجيلات — عمليات الدفعة (حذف أساساً؛
 * التسجيلات ما إلها ترشيل لأنو حالة التسجيل بتنعديل من شاشة العنصر).
 */

namespace Modar\Component\Trainingeval\Administrator\Controller;

use Joomla\CMS\MVC\Controller\AdminController;

\defined('_JEXEC') or die;

class EnrollmentsController extends AdminController
{
	/**
	 * بادئة رسائل القائمة
	 */
	protected $text_prefix = 'COM_TRAININGEVAL_ENROLLMENT';

	/**
	 * الموديل الافتراضي لعمليات الدفعة
	 */
	public function getModel($name = 'Enrollment', $prefix = 'Administrator', $config = ['ignore_request' => true])
	{
		return parent::getModel($name, $prefix, $config);
	}
}
