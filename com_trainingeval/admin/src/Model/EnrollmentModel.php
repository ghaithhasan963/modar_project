<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * موديل التسجيل الواحد (إضافة/تعديل) + حماية ملكية مدرّب:
 * المدرّب يقدر يدير تسجيلات مقرراته هو بس، والإدارة تشوف الكل.
 * نفس فكرة IDOR يلي طبقناها بالمقررات بالحرف.
 */

namespace Modar\Component\Trainingeval\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

class EnrollmentModel extends AdminModel
{
	/**
	 * بادئة رسائل العنصر
	 */
	protected $text_prefix = 'COM_TRAININGEVAL_ENROLLMENT';

	/**
	 * الجدول تبعنا — Enrollment → Administrator\Table\EnrollmentTable
	 */
	public function getTable($name = 'Enrollment', $prefix = 'Administrator', $options = [])
	{
		return parent::getTable($name, $prefix, $options);
	}

	/**
	 * نموذج الحقول — forms/enrollment.xml
	 *
	 * @param   array    $data      بيانات
	 * @param   boolean  $loadData  تحميل القيم من السجل/الجلسة
	 * @return  Form|boolean
	 */
	public function getForm($data = [], $loadData = true)
	{
		Form::addFormPath(JPATH_COMPONENT_ADMINISTRATOR . '/forms');

		$form = $this->loadForm(
			'com_trainingeval.enrollment',
			'enrollment',
			['control' => 'jform', 'load_data' => $loadData]
		);

		return empty($form) ? false : $form;
	}

	/**
	 * قيم النموذج: الجلسة أولاً (عشان ما يكتب المستخدم كل شي من جديد بعد خطأ)
	 *
	 * @return  array|object
	 */
	protected function loadFormData()
	{
		$data = Factory::getApplication()->getUserState('com_trainingeval.edit.enrollment.data', []);

		if (empty($data)) {
			$data = $this->getItem();
		}

		$this->preprocessData('com_trainingeval.enrollment', $data);

		return $data;
	}

	/**
	 * قراءة التسجيل مع فحص الملكية:
	 * المدرّب مسموحلك بس تسجيلات مقرراته — غير هيك 403.
	 *
	 * @param   integer|null  $pk  معرف السجل
	 * @return  object|boolean
	 * @throws  \Exception
	 */
	public function getItem($pk = null)
	{
		$item = parent::getItem($pk);

		if ($item && (int) $item->id) {
			$user      = $this->getCurrentUser();
			$isManager = $user->authorise('core.manage', 'com_trainingeval')
				|| $user->authorise('core.admin', 'com_trainingeval');

			if (!$isManager && !$this->isCourseOwner((int) $item->id, (int) $user->id)) {
				throw new \Exception(Text::_('JERROR_ALERTNOAUTHOR'), 403);
			}
		}

		return $item;
	}

	/**
	 * هل تسجيل معين يخص مقرر تبع مدرّب معين؟
	 *
	 * @param   integer  $enrollmentId  معرف التسجيل
	 * @param   integer  $userId        معرف المدرّب
	 * @return  boolean
	 */
	public function isCourseOwner(int $enrollmentId, int $userId): bool
	{
		if ($enrollmentId <= 0 || $userId <= 0) {
			return false;
		}

		$db    = $this->getDatabase();
		$query = $db->getQuery(true)
			->select('COUNT(*)')
			->from($db->quoteName('#__trainingeval_enrollments', 'e'))
			->join('INNER', $db->quoteName('#__trainingeval_courses', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('e.course_id'))
			->where($db->quoteName('e.id') . ' = :eid')
			->where($db->quoteName('c.instructor_id') . ' = :uid')
			->bind(':eid', $enrollmentId, ParameterType::INTEGER)
			->bind(':uid', $userId, ParameterType::INTEGER);
		$db->setQuery($query);

		return (bool) $db->loadResult();
	}
}
