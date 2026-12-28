<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * جدول المقررات — الطبقة يلي بتلمس قاعدة البيانات مباشرة.
 *
 * ليش كلاس لحاله؟ لأن جوملا بتشتغل بمفهوم "الجدول الذكي" (Table):
 * بتعرف اسم الجدول والمفتاح الأساسي، وبتعدي فحوصات check() قبل أي حفظ،
 * وبتدير سجل الصلاحيات (asset_id) بالشجرة بشكل تلقائي.
 *
 * وأهم فكرة أمنية بالمشروع: الفحوصات الحساسة حاطينها هنا بالجدول
 * مش بشاشة النموذج. يعني مهما كانت طريقة الدخول (نموذج، استيراد، أي شي مستقبلاً)
 * ما بممكن يبقى مقرر بدون عنوان أو برمز مكرر أو بمدرّب مش موجود.
 */

namespace Modar\Component\Trainingeval\Administrator\Table;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Asset;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Event\DispatcherInterface;

\defined('_JEXEC') or die;

class CourseTable extends Table
{
	/**
	 * جدولنا فيه أعمدة بتقبل NULL (وصف، تواريخ...)
	 * هاي العلامة بتخلي الجدول يتعامل معها صح بدل ما يحولها لفراغات
	 */
	protected $_supportNullValue = true;

	/**
	 * عمود حالة النشر عندنا اسمه state، وجوملا افتراضياً بتدور على published
	 * (عمليات النشر Table::publish بتحمّل الاسم من هالمصفوفة).
	 * بدونو: "Unknown column 'published' in 'field list'".
	 */
	protected $_columnAlias = ['published' => 'state'];

	/**
	 * المُنشئ: بحدد اسم الجدول والمفتاح الأساسي
	 * نفس التوقيع يلي مركز جوملا مستخدمه بكلاساته (MVCFactory بينادي new CourseTable($db))
	 */
	public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
	{
		$this->typeAlias = 'com_trainingeval.course';

		parent::__construct('#__trainingeval_courses', 'id', $db, $dispatcher);
	}

	/**
	 * الفحوصات قبل الحفظ.
	 * بتشتغل مع كل مسار حفظ لأنها بالجدول نفسه، مش بواجهة النموذج.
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

		// 1) العنوان إجباري
		if (trim((string) $this->title) === '') {
			$this->setError(Text::_('COM_TRAININGEVAL_COURSE_ERROR_TITLE_REQUIRED'));

			return false;
		}

		// 2) الرمز إجباري، ومنوّحده بأحرف كبيرة حتى التخزين
		$this->code = strtoupper(trim((string) ($this->code ?? '')));

		if ($this->code === '') {
			$this->setError(Text::_('COM_TRAININGEVAL_COURSE_ERROR_CODE_REQUIRED'));

			return false;
		}

		// فحص تكرار الرمز بمقارنة UPPER.
		// ملاحظة: الترميز utf8mb4_unicode_ci بقاعدة البيانات حساسيته للحالة
		// مش حادة أصلاً، والفهرس UNIQUE بيمنع التكرار كذلك كطبقة تانية،
		// بس منفحص بعنا ليرفض الطلب قبل ما يوصل لخطأ SQL خام للمستخدم.
		$code = $this->code;
		$query = $db->getQuery(true)
			->select($db->quoteName('id'))
			->from($db->quoteName('#__trainingeval_courses'))
			->where('UPPER(' . $db->quoteName('code') . ') = UPPER(:code)')
			->bind(':code', $code)
			->setLimit(1);
		$db->setQuery($query);
		$duplicateId = (int) $db->loadResult();

		if ($duplicateId && $duplicateId !== (int) $this->id) {
			$this->setError(Text::_('COM_TRAININGEVAL_COURSE_ERROR_CODE_DUPLICATE'));

			return false;
		}

		// 3) المدرّب إجباري
		$instructorId = (int) ($this->instructor_id ?? 0);
		$this->instructor_id = $instructorId;

		if ($instructorId <= 0) {
			$this->setError(Text::_('COM_TRAININGEVAL_COURSE_ERROR_INSTRUCTOR_REQUIRED'));

			return false;
		}

		// لازم يكون مستخدم حقيقي موجود وبحساب مفعل
		$query = $db->getQuery(true)
			->select('COUNT(*)')
			->from($db->quoteName('#__users'))
			->where($db->quoteName('id') . ' = :uid')
			->where($db->quoteName('block') . ' = 0')
			->bind(':uid', $instructorId, ParameterType::INTEGER);
		$db->setQuery($query);

		if (!(int) $db->loadResult()) {
			$this->setError(Text::_('COM_TRAININGEVAL_COURSE_ERROR_INSTRUCTOR_INVALID'));

			return false;
		}

		// ولازم يكون فعلاً ضمن مجموعة المدرّبين (أو مدير عام).
		// رقم المجموعة منخزن بإعدادات المكوّن مش بالاسم،
		// لأن المدير ممكن يغير اسم المجموعة من لوحة جوملا والرقم بضل ثابت.
		// جدول الربط بين المستخدم والمجموعة عند جوملا اسمو user_usergroup_map.
		$groupId = (int) ComponentHelper::getParams('com_trainingeval')->get('instructor_group_id', 0);

		$query = $db->getQuery(true)
			->select('COUNT(*)')
			->from($db->quoteName('#__user_usergroup_map'))
			->where($db->quoteName('user_id') . ' = :uid')
			->where($db->quoteName('group_id') . ' = :gid')
			->bind(':uid', $instructorId, ParameterType::INTEGER)
			->bind(':gid', $groupId, ParameterType::INTEGER);
		$db->setQuery($query);

		if (!(int) $db->loadResult()) {
			// نسمح للمدير العام كاستثناء — عملي وقت تجهيز البيانات والاختبار
			if (!Factory::getUser($instructorId)->authorise('core.admin')) {
				$this->setError(Text::_('COM_TRAININGEVAL_COURSE_ERROR_INSTRUCTOR_NOT_IN_GROUP'));

				return false;
			}
		}

		// 4) لو التواريخ محددة، النهاية لازم تكون بعد البداية
		if (!empty($this->start_date) && !empty($this->end_date) && $this->end_date < $this->start_date) {
			$this->setError(Text::_('COM_TRAININGEVAL_COURSE_ERROR_DATE_ORDER'));

			return false;
		}

		// 5) تاريخ الإنشاء أول مرة بس
		if (!(int) $this->created) {
			$this->created = Factory::getDate()->toSql();
		}

		return true;
	}

	/**
	 * الحفظ — منسجل معه مين عمل السجل ومين آخر واحد عدله ووقتها
	 *
	 * @param   boolean  $updateNulls  تحديث الأعمدة الفاضية كمان
	 *                                 (لازم تكون true حتى تنحذف القيم لو المستخدم فرغها)
	 * @return  boolean
	 */
	public function store($updateNulls = true)
	{
		$userId = (int) (Factory::getApplication()->getIdentity()?->id ?? 0);

		// أول حفظ: منثبت مين صاحب السجل
		if (empty($this->id) && empty($this->created_by)) {
			$this->created_by = $userId;
		}

		// كل حفظ: آخر تعديل ووقتو
		$this->modified_by = $userId;
		$this->modified    = Factory::getDate()->toSql();

		return parent::store($updateNulls);
	}

	/**
	 * اسم سجل الصلاحية بالشجرة.
	 * هيك بيصير لكل مقرر سجل صلاحيات لحاله: com_trainingeval.course.<id>
	 * وممكن نظبط صلاحيات مقرر معين بدون ما نلعب بباقي المقررات.
	 *
	 * @return  string
	 */
	protected function _getAssetName()
	{
		return 'com_trainingeval.course.' . (int) $this->id;
	}

	/**
	 * الأب بالشجرة = سجل المكوّن نفسه (com_trainingeval)
	 * يعني الصلاحيات المعرّفة بمستوى المكوّن بتنورث لكل مقرر أوتوماتيك
	 *
	 * @param   Table|null  $table  الجدول الأب (مش مستخدم عندنا)
	 * @param   int|null    $id     معرف الأب (مش مستخدم عندنا)
	 * @return  integer
	 */
	protected function _getAssetParentId(?Table $table = null, $id = null)
	{
		$asset = new Asset($this->getDatabase());
		$asset->loadByName('com_trainingeval');

		if ((int) $asset->id) {
			return (int) $asset->id;
		}

		return parent::_getAssetParentId($table, $id);
	}
}
