<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * موديل الحزمة الواحد (إضافة/تعديل).
 *
 * أهم شي هون: تنسيق علاقة الحزمة مع مقرراتها (جدول package_courses).
 * النموذج بيرتبها هون وليس بالجدول لأنها علاقة many-to-many:
 * - عند القراءة (getItem): بيرفق قائمة المقررات المختارة للحزمة
 * - عند الحفظ (save): بيفك حقل course_ids من بيانات النموذج،
 *   بيحفظ الحزمة نفسها، وبعدين بينسق صفوف الربط
 *   (منحذف القديم ومنحط الجديد بمعاملة واحدة transaction حتى ما ينلخبط النص نص)
 */

namespace Modar\Component\Trainingeval\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

class PackageModel extends AdminModel
{
	/**
	 * بادئة رسائل العنصر (تم الحفظ → COM_TRAININGEVAL_PACKAGE_SAVE_SUCCESS)
	 */
	protected $text_prefix = 'COM_TRAININGEVAL_PACKAGE';

	/**
	 * الجدول تبعنا — Package → Administrator\Table\PackageTable
	 */
	public function getTable($name = 'Package', $prefix = 'Administrator', $options = [])
	{
		return parent::getTable($name, $prefix, $options);
	}

	/**
	 * نموذج الحقول — forms/package.xml
	 *
	 * @param   array    $data      بيانات (فاضية عادة)
	 * @param   boolean  $loadData  تحميل القيم من السجل/الجلسة
	 * @return  Form|boolean
	 */
	public function getForm($data = [], $loadData = true)
	{
		Form::addFormPath(JPATH_COMPONENT_ADMINISTRATOR . '/forms');

		$form = $this->loadForm(
			'com_trainingeval.package',
			'package',
			['control' => 'jform', 'load_data' => $loadData]
		);

		return empty($form) ? false : $form;
	}

	/**
	 * قيم النموذج: الجلسة أولاً (إذا رجع المستخدم بعد خطأ)، وإلا السجل
	 *
	 * @return  array|object
	 */
	protected function loadFormData()
	{
		$data = Factory::getApplication()->getUserState('com_trainingeval.edit.package.data', []);

		if (empty($data)) {
			$data = $this->getItem();
		}

		$this->preprocessData('com_trainingeval.package', $data);

		return $data;
	}

	/**
	 * قراءة الحزمة + إرفاق مقرراتها المختارة.
	 *
	 * @param   integer|null  $pk  معرف السجل
	 * @return  object|boolean
	 */
	public function getItem($pk = null)
	{
		$item = parent::getItem($pk);

		if ($item && (int) $item->id) {
			$item->course_ids = $this->getCourseIds((int) $item->id);
		} else {
			// حزمة جديدة — حتى الحقل المتعدد يعرف إنه فاضي وما يتصرف غلط
			$item->course_ids = [];
		}

		return $item;
	}

	/**
	 * معرفات المقررات المرتبطة بحزمة.
	 *
	 * @param   integer  $packageId  معرف الحزمة
	 * @return  array
	 */
	public function getCourseIds(int $packageId): array
	{
		if ($packageId <= 0) {
			return [];
		}

		$db    = $this->getDatabase();
		$query = $db->getQuery(true)
			->select($db->quoteName('course_id'))
			->from($db->quoteName('#__trainingeval_package_courses'))
			->where($db->quoteName('package_id') . ' = :pid')
			->bind(':pid', $packageId, ParameterType::INTEGER)
			->order($db->quoteName('ordering') . ' ASC');

		$db->setQuery($query);

		return array_map('intval', (array) $db->loadColumn());
	}

	/**
	 * الحفظ: بيفك المقررات، بيسجل الحزمة، وبينسق الربط.
	 *
	 * @param   array  $data  بيانات النموذج (jform)
	 * @return  boolean
	 */
	public function save($data)
	{
		// الحقل مش عمود بجدول packages — لازم ينفك قبل الحفظ
		// وإلا الجدول بيرفض (عمود مجهول).
		$courseIds = isset($data['course_ids']) ? (array) $data['course_ids'] : [];
		unset($data['course_ids']);

		// مننضف القيم: أرقام صحيحة موجبة بس، وبمنشل التكرارات
		$courseIds = array_values(array_unique(array_map('intval', $courseIds)));
		$courseIds = array_filter($courseIds, static fn ($id) => $id > 0);

		if (!parent::save($data)) {
			return false;
		}

		// معرف الحزمة المحفوظة (جديد أو قديم) منعرفه من الحالة
		$packageId = (int) $this->getState($this->getName() . '.id');

		return $this->syncCourses($packageId, $courseIds);
	}

	/**
	 * تنسيق جدول الربط package_courses بحزمة:
	 * منحذف كل صفوف الحزمة ومنحط المجموعة الجديدة.
	 *
	 * ليش DELETE + INSERT مش مقارنة تفاضلية؟ لأنو أبسط وأضمن:
	 * ما بيضل سطر قديم منسي، والترتيب بيرجع يتنظم من الأول.
	 * والمعاملة (transaction) بتحمينا: يا كلو ينبلع يا كلو بضل متل ما هو.
	 *
	 * منتحق كمان إنو كل مقرر موجود فعلاً قبل الإضافة حتى ما يدخل معرف وهمي
	 * (المفتاح الأجنبي بالقاعدة بمنعو كمان — دفاع مزدوج).
	 *
	 * @param   integer  $packageId  معرف الحزمة
	 * @param   array    $courseIds  معرفات المقررات المطلوبة
	 * @return  boolean
	 */
	protected function syncCourses(int $packageId, array $courseIds): bool
	{
		if ($packageId <= 0) {
			return false;
		}

		$db = $this->getDatabase();

		// فلترة مقررات وهمية: نأخذ بس الموجودين فعلاً بجدول المقررات
		if ($courseIds) {
			$query = $db->getQuery(true)
				->select($db->quoteName('id'))
				->from($db->quoteName('#__trainingeval_courses'))
				->where($db->quoteName('id') . ' IN (' . implode(',', array_map('intval', $courseIds)) . ')');
			$db->setQuery($query);

			$courseIds = array_map('intval', (array) $db->loadColumn());
		}

		$db->transactionStart();

		try {
			// حذف القديم
			$query = $db->getQuery(true)
				->delete($db->quoteName('#__trainingeval_package_courses'))
				->where($db->quoteName('package_id') . ' = :pid')
				->bind(':pid', $packageId, ParameterType::INTEGER);
			$db->setQuery($query)->execute();

			// إدخال الجديد بالترتيب المرسل
			if ($courseIds) {
				$columns = ['package_id', 'course_id', 'ordering'];
				$query   = $db->getQuery(true)
					->insert($db->quoteName('#__trainingeval_package_courses'))
					->columns($db->quoteName($columns));

				foreach (array_values($courseIds) as $i => $courseId) {
					$query->values(implode(',', [(int) $packageId, (int) $courseId, (int) $i]));
				}

				$db->setQuery($query)->execute();
			}

			$db->transactionCommit();

			return true;
		} catch (\Exception $e) {
			$db->transactionRollback();
			$this->setError(Text::_('COM_TRAININGEVAL_PACKAGE_ERROR_SYNC_COURSES'));

			return false;
		}
	}
}
