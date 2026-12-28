<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * موديل قائمة المقررات.
 *
 * ListModel بيجيبه جاهز فيه الصفحات (pagination) والفلاتر والترتيب،
 * وحتى قراءة الفلاتر من الطلب بيعملها لحاله (populateState بيقرا filter[...]).
 * شغلنا هون بس ثلاث أشياء:
 * 1) القايمة البيضاء لأعمدة الفلتر والترتيب (filter_fields)
 * 2) تركيب الاستعلام — استعلام محضّر مع bind، ما في لصق نصوص أبداً
 * 3) تقييد القائمة على الملكية للمدرّبين (نفس فكرة حماية IDOR)
 */

namespace Modar\Component\Trainingeval\Administrator\Model;

use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

class CoursesModel extends ListModel
{
	/**
	 * context بتحدد مفاتيح حالة القائمة بالجلسة،
	 * يعني فلاتر وترتيب المستخدم بيضلوا محفوظين لو رجع على القائمة.
	 * لازم منحددها صريح لأن parent::populateState ما بيشتغل بدونها.
	 */
	protected $context = 'com_trainingeval.courses';

	/**
	 * @param   array                 $config   إعدادات (فيها filter_fields)
	 * @param   MVCFactoryInterface|null  $factory  مصنع MVC
	 */
	public function __construct($config = [], ?MVCFactoryInterface $factory = null)
	{
		// القايمة البيضاء لأعمدة الفلتر والترتيب.
		// شو ما مش هون النظام بيرفضو قبل ما يوصل للاستعلام —
		// هيك ما ممكن عمود مرمي من الرابط يلعب بترتيب الاستعلام.
		if (empty($config['filter_fields'])) {
			$config['filter_fields'] = [
				'id', 'c.id',
				'title', 'c.title',
				'code', 'c.code',
				'instructor_id', 'c.instructor_id',
				'instructor_name',
				'state', 'c.state',
				'start_date', 'c.start_date',
				'end_date', 'c.end_date',
				'capacity', 'c.capacity',
				'created', 'c.created',
			];
		}

		parent::__construct($config, $factory);

		// ملفات النماذج عندنا بمجلد forms — منحددها حتى نموذج الفلاتر يتلقى
		Form::addFormPath(JPATH_COMPONENT_ADMINISTRATOR . '/forms');
	}

	/**
	 * الاستعلام الرئيسي للقائمة.
	 * كل القيم الجاية من المستخدم بتمر عبر bind كمعاملات (:id مثلاً)،
	 * يعني حقن SQL مستحيل حتى لو حدا كتب أوامر بصندوق البحث.
	 *
	 * @return  \Joomla\Database\QueryInterface
	 */
	protected function getListQuery()
	{
		$db    = $this->getDatabase();
		$query = $db->getQuery(true);

		// كل أعمدة الجدول + اسم المدرّب من جدول المستخدمين (رابط LEFT)
		// ملاحظة صغيرة بس مهمة: quoteName('c.*') بيحط اقتباسات حوالين النجمة
		// (`c`.`*`) والسيرفر بيرفضها — فالنجمة منحطها برا الاقتباس.
		$query->select($db->quoteName('c') . '.*')
			->select($db->quoteName('u.name', 'instructor_name'))
			->from($db->quoteName('#__trainingeval_courses', 'c'))
			->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('c.instructor_id'));

		// بحث نصي: بالعنوان أو الرمز، وبيدعم "id:12" لبحث مباشر بالمعرف
		$search = (string) $this->getState('filter.search');

		if ($search !== '') {
			if (stripos($search, 'id:') === 0) {
				$id = (int) substr($search, 3);
				$query->where($db->quoteName('c.id') . ' = :id')
					->bind(':id', $id, ParameterType::INTEGER);
			} else {
				$like = '%' . str_replace(' ', '%', trim($search)) . '%';
				$query->where(
					'(' . $db->quoteName('c.title') . ' LIKE :like1 OR ' . $db->quoteName('c.code') . ' LIKE :like2)'
				)->bind([':like1', ':like2'], $like);
			}
		}

		// فلتر الحالة (منشور / غير منشور / مؤرشف / مهمل)
		$state = $this->getState('filter.state');

		if (is_numeric($state)) {
			$state = (int) $state;
			$query->where($db->quoteName('c.state') . ' = :state')
				->bind(':state', $state, ParameterType::INTEGER);
		} else {
			// بالعرض العادي منخفي المهمل والمؤرشف حتى ما يزعجوا العين
			$query->where($db->quoteName('c.state') . ' IN (0, 1)');
		}

		// فلتر المدرّب
		$instructor = $this->getState('filter.instructor_id');

		if (is_numeric($instructor) && (int) $instructor > 0) {
			$instructor = (int) $instructor;
			$query->where($db->quoteName('c.instructor_id') . ' = :instructor')
				->bind(':instructor', $instructor, ParameterType::INTEGER);
		}

		// حماية الملكية بالقائمة كمان:
		// اللي ما إلو صلاحية إدارة المكوّن بشوف مقرراته هو بس
		// (وما إلو شي يشوف إذا حتى ما إلو core.edit.own)
		$user = $this->getCurrentUser();

		if ($user
			&& !$user->authorise('core.manage', 'com_trainingeval')
			&& !$user->authorise('core.admin', 'com_trainingeval')) {
			if ($user->authorise('core.edit.own', 'com_trainingeval')) {
				$uid = (int) $user->id;
				$query->where($db->quoteName('c.instructor_id') . ' = :uid')
					->bind(':uid', $uid, ParameterType::INTEGER);
			} else {
				// ما إلو صلاحية أصلاً — قائمة فاضية
				$query->where('1 = 0');
			}
		}

		// الترتيب — اسم العمود جاي مفلتر من filter_fields فوق فآمن نمرره مباشرة،
		// والاتجاه منقيدو على ASC/DESC يدوياً (escape للتأكيد المزدوج)
		$orderCol  = $this->state->get('list.ordering', 'c.title');
		$orderDirn = $this->state->get('list.direction', 'ASC');

		$query->order($db->quoteName($orderCol) . ' ' . $db->escape(strtoupper($orderDirn) === 'DESC' ? 'DESC' : 'ASC'));

		return $query;
	}

	/**
	 * الجدول تبعنا (Course → CourseTable)
	 */
	public function getTable($name = 'Course', $prefix = 'Administrator', $config = [])
	{
		return parent::getTable($name, $prefix, $config);
	}

	/**
	 * الفلاتر بتملى حالها من الأب (بيعقرا filter[...] من الطلب)،
	 * منكتفى نحدد الترتيب الافتراضي: بالعنوان تصاعدي
	 */
	protected function populateState($ordering = 'c.title', $direction = 'ASC')
	{
		parent::populateState($ordering, $direction);
	}
}
