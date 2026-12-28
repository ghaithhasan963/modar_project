<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * موديل قائمة التسجيلات.
 * رابط بثلاث جداول: التسجيل + الطالب (users) + المقرر،
 * مع فلترة (بحث/مقرر/حالة) وتقييد الملكية للمدرّبين متل المقررات.
 */

namespace Modar\Component\Trainingeval\Administrator\Model;

use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

class EnrollmentsModel extends ListModel
{
	/**
	 * مفاتيح حالة القائمة بالجلسة
	 */
	protected $context = 'com_trainingeval.enrollments';

	/**
	 * @param   array                     $config   إعدادات (filter_fields)
	 * @param   MVCFactoryInterface|null  $factory  مصنع MVC
	 */
	public function __construct($config = [], ?MVCFactoryInterface $factory = null)
	{
		if (empty($config['filter_fields'])) {
			$config['filter_fields'] = [
				'id', 'e.id',
				'course_id', 'e.course_id',
				'course_title',
				'user_id', 'e.user_id',
				'student_name',
				'status', 'e.status',
				'requested_at', 'e.requested_at',
				'final_grade', 'e.final_grade',
			];
		}

		parent::__construct($config, $factory);

		Form::addFormPath(JPATH_COMPONENT_ADMINISTRATOR . '/forms');
	}

	/**
	 * الاستعلام الرئيسي — كل قيم المستخدم عبر bind دائماً.
	 *
	 * @return  \Joomla\Database\QueryInterface
	 */
	protected function getListQuery()
	{
		$db    = $this->getDatabase();
		$query = $db->getQuery(true);

		$query->select($db->quoteName('e') . '.*')
			->select($db->quoteName('u.name', 'student_name'))
			->select($db->quoteName('c.title', 'course_title'))
			->select($db->quoteName('c.instructor_id', 'instructor_id'))
			->from($db->quoteName('#__trainingeval_enrollments', 'e'))
			->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('e.user_id'))
			->join('LEFT', $db->quoteName('#__trainingeval_courses', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('e.course_id'));

		// بحث: باسم الطالب أو عنوان المقرر، و id:9 لبحث مباشر
		$search = (string) $this->getState('filter.search');

		if ($search !== '') {
			if (stripos($search, 'id:') === 0) {
				$id = (int) substr($search, 3);
				$query->where($db->quoteName('e.id') . ' = :id')
					->bind(':id', $id, ParameterType::INTEGER);
			} else {
				$like = '%' . str_replace(' ', '%', trim($search)) . '%';
				$query->where(
					'(' . $db->quoteName('u.name') . ' LIKE :like1 OR ' . $db->quoteName('c.title') . ' LIKE :like2)'
				)->bind([':like1', ':like2'], $like);
			}
		}

		// فلتر المقرر
		$courseId = $this->getState('filter.course_id');

		if (is_numeric($courseId) && (int) $courseId > 0) {
			$courseId = (int) $courseId;
			$query->where($db->quoteName('e.course_id') . ' = :cid')
				->bind(':cid', $courseId, ParameterType::INTEGER);
		}

		// فلتر الحالة
		$status = (string) $this->getState('filter.status');

		if ($status !== '') {
			$query->where($db->quoteName('e.status') . ' = :status')
				->bind(':status', $status);
		}

		// تقييد الملكية: المدرّب يشوف تسجيلات مقرراته هو بس
		$user = $this->getCurrentUser();

		if ($user
			&& !$user->authorise('core.manage', 'com_trainingeval')
			&& !$user->authorise('core.admin', 'com_trainingeval')) {
			if ($user->authorise('core.edit.own', 'com_trainingeval')) {
				$uid = (int) $user->id;
				$query->where($db->quoteName('c.instructor_id') . ' = :uid')
					->bind(':uid', $uid, ParameterType::INTEGER);
			} else {
				$query->where('1 = 0');
			}
		}

		// الترتيب: الافتراضي الأحدث طلباً
		$orderCol  = $this->state->get('list.ordering', 'e.requested_at');
		$orderDirn = $this->state->get('list.direction', 'DESC');

		$query->order($db->quoteName($orderCol) . ' ' . $db->escape(strtoupper($orderDirn) === 'ASC' ? 'ASC' : 'DESC'));

		return $query;
	}

	/**
	 * الجدول تبعنا (Enrollment → EnrollmentTable)
	 */
	public function getTable($name = 'Enrollment', $prefix = 'Administrator', $config = [])
	{
		return parent::getTable($name, $prefix, $config);
	}

	/**
	 * الترتيب الافتراضي: وقت الطلب تنازلي (الأحدث فوق)
	 */
	protected function populateState($ordering = 'e.requested_at', $direction = 'DESC')
	{
		parent::populateState($ordering, $direction);
	}
}
