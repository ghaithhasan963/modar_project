<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * جدول الحزم التدريبية.
 *
 * الحزمة = مجموعة مقررات بتتنبعث كمجموعة (متل "دبلومة تطوير الويب").
 * نفس فكرة CourseTable بالضبط: الفحوصات هنا بالجدول حتى أي مسار حفظ
 * ما يقدر يعدي خالي الفحص، وسجل صلاحية لحالها بالشجرة (com_trainingeval.package.<id>).
 *
 * الربط مع المقررات (package_courses) مش شغل الجدول هذا —
 * منديرو من الموديل (PackageModel) لأنو علاقة many-to-many
 * يعني بجداول تانية، والجدول هون مسؤول عن صفا بس.
 */

namespace Modar\Component\Trainingeval\Administrator\Table;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Asset;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;

\defined('_JEXEC') or die;

class PackageTable extends Table
{
	/**
	 * وصف الحزمة والسعر ممكن يكونوا NULL — منحتاج التعامل الصحيح مع القيم الفاضية
	 */
	protected $_supportNullValue = true;

	/**
	 * عمود حالة النشر عندنا اسمه state — بنعلن الاسم المستعار حتى
	 * عمليات النشر الجماعية تبع جوملا تشتغل صح (شوف شرح CourseTable).
	 */
	protected $_columnAlias = ['published' => 'state'];

	/**
	 * اسم الجدول والمفتاح الأساسي — MVCFactory بينادي new PackageTable($db)
	 */
	public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
	{
		$this->typeAlias = 'com_trainingeval.package';

		parent::__construct('#__trainingeval_packages', 'id', $db, $dispatcher);
	}

	/**
	 * الفحوصات قبل الحفظ — نفس ترتيب مقرر: نظافة، إلزامي، منطقي.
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

		// 1) العنوان إجباري
		if (trim((string) $this->title) === '') {
			$this->setError(Text::_('COM_TRAININGEVAL_PACKAGE_ERROR_TITLE_REQUIRED'));

			return false;
		}

		// 2) السعر: خليه NULL لو فاضي حتى ما بضل 0.00 بيلخبط التقارير
		// (فرق بين "ببلاش" و"ما منعرف السعر تبعها" — فممنوع نخليهم متل بعض)
		if ($this->price !== null && (string) $this->price !== '') {
			$this->price = round((float) $this->price, 2);

			if ($this->price < 0) {
				$this->setError(Text::_('COM_TRAININGEVAL_PACKAGE_ERROR_PRICE_NEGATIVE'));

				return false;
			}
		} else {
			$this->price = null;
		}

		// 3) المدة بالأيام: NULL لو فاضية، وإلا رقم موجب
		if (isset($this->duration_days) && (string) $this->duration_days !== '') {
			$this->duration_days = (int) $this->duration_days;

			if ($this->duration_days <= 0) {
				$this->setError(Text::_('COM_TRAININGEVAL_PACKAGE_ERROR_DURATION_INVALID'));

				return false;
			}
		} else {
			$this->duration_days = null;
		}

		// 4) تاريخ الإنشاء أول مرة بس
		if (!(int) $this->created) {
			$this->created = Factory::getDate()->toSql();
		}

		return true;
	}

	/**
	 * الحفظ — تسجيل مين عمل السجل وآخر تعديل (نفس مقرر)
	 *
	 * @param   boolean  $updateNulls  تحديث الأعمدة الفاضية (مهم للسعر والمدة إذا انفرغوا)
	 * @return  boolean
	 */
	public function store($updateNulls = true)
	{
		$userId = (int) (Factory::getApplication()->getIdentity()?->id ?? 0);

		if (empty($this->id) && empty($this->created_by)) {
			$this->created_by = $userId;
		}

		$this->modified_by = $userId;
		$this->modified    = Factory::getDate()->toSql();

		return parent::store($updateNulls);
	}

	/**
	 * اسم سجل الصلاحية — لكل حزمة سجل لحالها بالشجرة
	 *
	 * @return  string
	 */
	protected function _getAssetName()
	{
		return 'com_trainingeval.package.' . (int) $this->id;
	}

	/**
	 * الأب بالشجرة = سجل المكوّن com_trainingeval (وراثة الصلاحيات تلقائياً)
	 *
	 * @param   Table|null  $table  الجدول الأب (مش مستخدم)
	 * @param   int|null    $id     معرف الأب (مش مستخدم)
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
