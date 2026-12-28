<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * موديل قائمة الحزم — نفس نمط CoursesModel:
 * context ثابتة للجلسة، قايمة بيضاء لأعمدة الفلتر/الترتيب،
 * استعلام محضّر، وصفحات جاهزة من ListModel.
 *
 * الحزم ماتنملك لحالها لأحد (مختلفين عن المقررات يلي لكل مدرّب مقرراته):
 * كل من إله core.manage بشوف كل الحزم، والتعديل محصور بcore.edit.
 */

namespace Modar\Component\Trainingeval\Administrator\Model;

use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

class PackagesModel extends ListModel
{
	/**
	 * مفاتيح حالة القائمة بالجلسة (فلاتر وترتيب المستخدم بيضلوا محفوظين)
	 */
	protected $context = 'com_trainingeval.packages';

	/**
	 * @param   array                     $config   إعدادات (filter_fields)
	 * @param   MVCFactoryInterface|null  $factory  مصنع MVC
	 */
	public function __construct($config = [], ?MVCFactoryInterface $factory = null)
	{
		// القايمة البيضاء: شو ما مش هون ما بيوص للاستعلام أبداً
		if (empty($config['filter_fields'])) {
			$config['filter_fields'] = [
				'id', 'p.id',
				'title', 'p.title',
				'duration_days', 'p.duration_days',
				'price', 'p.price',
				'state', 'p.state',
				'created', 'p.created',
				'courses_count',
			];
		}

		parent::__construct($config, $factory);

		Form::addFormPath(JPATH_COMPONENT_ADMINISTRATOR . '/forms');
	}

	/**
	 * الاستعلام الرئيسي + عدّاد المقررات داخل كل حزمة (رابط مجمع LEFT).
	 * كل القيم من المستخدم عبر bind — حقن SQL مستحيل.
	 *
	 * @return  \Joomla\Database\QueryInterface
	 */
	protected function getListQuery()
	{
		$db    = $this->getDatabase();
		$query = $db->getQuery(true);

		// عدد المقررات: استعلام فرعي مجمع — أسرع وأوضح من GROUP BY هون
		$countSub = $db->getQuery(true)
			->select('COUNT(*)')
			->from($db->quoteName('#__trainingeval_package_courses', 'pc'))
			->where($db->quoteName('pc.package_id') . ' = ' . $db->quoteName('p.id'));

		$query->select($db->quoteName('p') . '.*')
			->select('(' . $countSub . ') AS ' . $db->quoteName('courses_count'))
			->from($db->quoteName('#__trainingeval_packages', 'p'));

		// بحث نصي بالعنوان، و id:12 لبحث مباشر بالمعرف
		$search = (string) $this->getState('filter.search');

		if ($search !== '') {
			if (stripos($search, 'id:') === 0) {
				$id = (int) substr($search, 3);
				$query->where($db->quoteName('p.id') . ' = :id')
					->bind(':id', $id, ParameterType::INTEGER);
			} else {
				$like = '%' . str_replace(' ', '%', trim($search)) . '%';
				$query->where($db->quoteName('p.title') . ' LIKE :like')
					->bind(':like', $like);
			}
		}

		// فلتر الحالة — والعرض العادي منخفي الأرشيف والمهمل
		$state = $this->getState('filter.state');

		if (is_numeric($state)) {
			$state = (int) $state;
			$query->where($db->quoteName('p.state') . ' = :state')
				->bind(':state', $state, ParameterType::INTEGER);
		} else {
			$query->where($db->quoteName('p.state') . ' IN (0, 1)');
		}

		// الترتيب: العمود مفلتر من filter_fields والاتجاه منقيد يدوياً
		$orderCol  = $this->state->get('list.ordering', 'p.title');
		$orderDirn = $this->state->get('list.direction', 'ASC');

		$query->order($db->quoteName($orderCol) . ' ' . $db->escape(strtoupper($orderDirn) === 'DESC' ? 'DESC' : 'ASC'));

		return $query;
	}

	/**
	 * الجدول تبعنا (Package → PackageTable)
	 */
	public function getTable($name = 'Package', $prefix = 'Administrator', $config = [])
	{
		return parent::getTable($name, $prefix, $config);
	}

	/**
	 * الترتيب الافتراضي: بالعنوان تصاعدي (الفلاتر بيعمليهم الأب لحاله)
	 */
	protected function populateState($ordering = 'p.title', $direction = 'ASC')
	{
		parent::populateState($ordering, $direction);
	}
}
