<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * جدول تسجيلات الطلاب بالمقررات.
 *
 * هالجدول هو "عقد القيد" بين الطالب والمقرر: حالته بيتقلب
 * (قيد الانتظار → مقبول → مكتمل، أو منسحب)، وفيه الدرجة النهائية.
 *
 * أهم فحص هنا: الطالب لازم يكون ضمن مجموعة الطلاب (زي فحص المدرّب بالمقررات)
 * والكiple (طالب + مقرر) ممنوع يتكرر — والقاعدة نفسها مضاهاها فهرس UNIQUE
 * يعني حتى لو عدينا الفحص بالكود القاعدة بترفض. دفاعين مرة وحدة.
 */

namespace Modar\Component\Trainingeval\Administrator\Table;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Event\DispatcherInterface;

\defined('_JEXEC') or die;

class EnrollmentTable extends Table
{
	/**
	 * الحالات المسموحة — منعرفها هون حتى أي كود مستقبلي يستخدم نفس القيم
	 */
	public const STATUS_PENDING   = 'pending';
	public const STATUS_APPROVED  = 'approved';
	public const STATUS_COMPLETED = 'completed';
	public const STATUS_WITHDRAWN = 'withdrawn';

	/** أسعار ودرجات بتقبل NULL — منحتاج التعامل الصحيح معها */
	protected $_supportNullValue = true;

	/**
	 * عمود الحالة عندنا اسمه status حرفياً (مش state ولا published)
	 * فما منحتاج alias — بس منحط typeAlias حتى سجل الصلاحيات يشتغل صح.
	 */
	public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
	{
		$this->typeAlias = 'com_trainingeval.enrollment';

		parent::__construct('#__trainingeval_enrollments', 'id', $db, $dispatcher);
	}

	/**
	 * الفحوصات قبل الحفظ.
	 *
	 * @return  boolean
	 */
	public function check()
	{
		try {
			parent::check();
		} catch (\Exception $e) {
			$this->setError($e->getMessage());

			return false;
		}

		$db = $this->getDatabase();

		// 1) المقرر إجباري ولازم يكون موجود
		$courseId = (int) ($this->course_id ?? 0);
		$this->course_id = $courseId;

		if ($courseId <= 0) {
			$this->setError(Text::_('COM_TRAININGEVAL_ENROLLMENT_ERROR_COURSE_REQUIRED'));

			return false;
		}

		$query = $db->getQuery(true)
			->select('COUNT(*)')
			->from($db->quoteName('#__trainingeval_courses'))
			->where($db->quoteName('id') . ' = :cid')
			->bind(':cid', $courseId, ParameterType::INTEGER);
		$db->setQuery($query);

		if (!(int) $db->loadResult()) {
			$this->setError(Text::_('COM_TRAININGEVAL_ENROLLMENT_ERROR_COURSE_INVALID'));

			return false;
		}

		// 2) الطالب إجباري: مستخدم موجود بحساب مفعل
		$userId = (int) ($this->user_id ?? 0);
		$this->user_id = $userId;

		if ($userId <= 0) {
			$this->setError(Text::_('COM_TRAININGEVAL_ENROLLMENT_ERROR_USER_REQUIRED'));

			return false;
		}

		$query = $db->getQuery(true)
			->select('COUNT(*)')
			->from($db->quoteName('#__users'))
			->where($db->quoteName('id') . ' = :uid')
			->where($db->quoteName('block') . ' = 0')
			->bind(':uid', $userId, ParameterType::INTEGER);
		$db->setQuery($query);

		if (!(int) $db->loadResult()) {
			$this->setError(Text::_('COM_TRAININGEVAL_ENROLLMENT_ERROR_USER_INVALID'));

			return false;
		}

		// ولازم يكون ضمن مجموعة الطلاب (أو مدير عام كاستثناء)
		$groupId = (int) ComponentHelper::getParams('com_trainingeval')->get('student_group_id', 0);

		$query = $db->getQuery(true)
			->select('COUNT(*)')
			->from($db->quoteName('#__user_usergroup_map'))
			->where($db->quoteName('user_id') . ' = :uid')
			->where($db->quoteName('group_id') . ' = :gid')
			->bind(':uid', $userId, ParameterType::INTEGER)
			->bind(':gid', $groupId, ParameterType::INTEGER);
		$db->setQuery($query);

		if (!(int) $db->loadResult()) {
			if (!Factory::getUser($userId)->authorise('core.admin')) {
				$this->setError(Text::_('COM_TRAININGEVAL_ENROLLMENT_ERROR_USER_NOT_STUDENT'));

				return false;
			}
		}

		// 3) منع تكرار نفس الطالب بنفس المقرر
		// (الفهرس UNIQUE بالقاعدة طبقة تانية لو حصل شي غريب)
		$query = $db->getQuery(true)
			->select($db->quoteName('id'))
			->from($db->quoteName('#__trainingeval_enrollments'))
			->where($db->quoteName('course_id') . ' = :cid')
			->where($db->quoteName('user_id') . ' = :uid')
			->bind(':cid', $courseId, ParameterType::INTEGER)
			->bind(':uid', $userId, ParameterType::INTEGER)
			->setLimit(1);
		$db->setQuery($query);
		$duplicateId = (int) $db->loadResult();

		if ($duplicateId && $duplicateId !== (int) $this->id) {
			$this->setError(Text::_('COM_TRAININGEVAL_ENROLLMENT_ERROR_DUPLICATE'));

			return false;
		}

		// 4) الحالة: مننضفها ولازم تكون من القايمة المسموحة
		$allowedStatuses = [self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_COMPLETED, self::STATUS_WITHDRAWN];
		$this->status = trim((string) ($this->status ?? ''));

		if ($this->status === '') {
			$this->status = self::STATUS_PENDING;
		}

		if (!\in_array($this->status, $allowedStatuses, true)) {
			$this->setError(Text::_('COM_TRAININGEVAL_ENROLLMENT_ERROR_STATUS_INVALID'));

			return false;
		}

		// 5) وقت طلب التسجيل: أول مرة بس
		if (empty($this->requested_at)) {
			$this->requested_at = Factory::getDate()->toSql();
		}

		// 6) لما الحالة تصير "مقبول" مننسجل مين وافق ومتى (إذا مش مسجلين من قبل)
		if ($this->status === self::STATUS_APPROVED) {
			if (empty($this->approved_by)) {
				$this->approved_by = (int) (Factory::getApplication()->getIdentity()?->id ?? 0);
			}

			if (empty($this->approved_at)) {
				$this->approved_at = Factory::getDate()->toSql();
			}
		}

		// 7) الدرجة النهائية: بين 0 و 100 لو موجودة
		if ($this->final_grade !== null && (string) $this->final_grade !== '') {
			$this->final_grade = round((float) $this->final_grade, 2);

			if ($this->final_grade < 0 || $this->final_grade > 100) {
				$this->setError(Text::_('COM_TRAININGEVAL_ENROLLMENT_ERROR_GRADE_RANGE'));

				return false;
			}
		} else {
			$this->final_grade = null;
		}

		// 8) تاريخ الإنشاء أول مرة
		if (!(int) $this->created) {
			$this->created = Factory::getDate()->toSql();
		}

		return true;
	}

	/**
	 * الحفظ — تسجيل وقت آخر تعديل (ما في created_by بهالجدول بالمخطط،
	 * فينا نعرف صاحب التسجيل من طلب الموافقة أو من التسجيل الذاتي بالموقع لاحقاً)
	 *
	 * @param   boolean  $updateNulls  تحديث الأعمدة الفاضية
	 * @return  boolean
	 */
	public function store($updateNulls = true)
	{
		$this->modified = Factory::getDate()->toSql();

		return parent::store($updateNulls);
	}

	/**
	 * التسجيلات مالها سجل صلاحية لحالها (مش محتاجين asset per row) —
	 * صلاحياتها بيديرها قسم المكوّن مباشرة، فمنستخدم الاسم القياسي.
	 *
	 * @return  string
	 */
	protected function _getAssetName()
	{
		return 'com_trainingeval.enrollment.' . (int) $this->id;
	}
}
