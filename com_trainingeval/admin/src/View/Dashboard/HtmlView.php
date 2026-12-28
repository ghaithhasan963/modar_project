<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * عرض لوحة القيادة.
 *
 * الـ View وظيفتها تجهيز البيانات وتمررها للقالب (tmpl).
 * هلق الصفحة ترحيب وروابط سريعة بس، فما بتجيب شي من قاعدة البيانات.
 * بالمرحلة 5 منضيف هون استعلامات إحصائية عبر الموديلات:
 * مثلاً $this->get('Stats') يلي بتنادي StatsModel::getStats().
 */

namespace Modar\Component\Trainingeval\Administrator\View\Dashboard;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

\defined('_JEXEC') or die;

class HtmlView extends BaseHtmlView
{
	/**
	 * عرض الصفحة — ما في تجهيزات لحال، منكتفى بالأب
	 */
	public function display($tpl = null): void
	{
		parent::display($tpl);
	}
}
