<?php
/**
 * @package     TrainingEval
 * @subpackage  Installer
 *
 * سكربت تثبيت com_trainingeval:
 * - ينشئ مجموعتي المستخدمين "Instructor" و "Student" تحت مجموعة Registered.
 * - يخزّن معرّف المجموعتين في إعدادات المكوّن حتى تبقى فحوصات ACL صحيحة
 *   حتى لو غُيّر اسم المجموعة لاحقاً.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Table\Usergroup;

class Com_TrainingevalInstallerScript
{
	/**
	 * المجموعات المطلوب إنشاؤها: مفتاح الإعداد => عنوان المجموعة.
	 */
	private const GROUPS = [
		'instructor_group_id' => 'Instructor',
		'student_group_id'    => 'Student',
	];

	/**
	 * يُنفّذ بعد التثبيت أو التحديث.
	 */
	public function postflight($type, $parent): void
	{
		$this->ensureUserGroups();
	}

	/**
	 * إنشاء المجموعات إن لم تكن موجودة وتخزين معرّفاتها بإعدادات المكوّن.
	 */
	private function ensureUserGroups(): void
	{
		$registeredId = $this->findGroupId('Registered');

		if ($registeredId === 0)
		{
			return;
		}

		$groupIds = [];

		foreach (self::GROUPS as $paramKey => $title)
		{
			$groupId = $this->findGroupId($title);

			if ($groupId === 0)
			{
				$groupId = $this->createGroup($title, $registeredId);
			}

			$groupIds[$paramKey] = $groupId;
		}

		$this->saveGroupIds($groupIds);
	}

	/**
	 * البحث عن مجموعة مستخدمين بعنوانها، وإرجاع 0 إن لم توجد.
	 */
	private function findGroupId(string $title): int
	{
		$db   = Factory::getDbo();
		$bind = $title;
		$query = $db->getQuery(true)
			->select($db->quoteName('id'))
			->from($db->quoteName('#__usergroups'))
			->where($db->quoteName('title') . ' = :title')
			->bind(':title', $bind);

		return (int) ($db->setQuery($query)->loadResult() ?: 0);
	}

	/**
	 * إنشاء مجموعة جديدة تحت المجموعة الأم.
	 * store() في جدول Joomla يعيد بناء شجرة lft/rgt تلقائياً بعد الحفظ،
	 * لذا يكفي تعيين title و parent_id فقط.
	 */
	private function createGroup(string $title, int $parentId): int
	{
		$group = new Usergroup(Factory::getDbo());
		$group->title     = $title;
		$group->parent_id = $parentId;

		if (!$group->store())
		{
			return 0;
		}

		return (int) $group->id;
	}

	/**
	 * حفظ معرّفات المجموعات في معاملات المكوّن (table #__extensions.params)
	 * دون الكتابة فوق أي قيمة محفوظة مسبقاً.
	 */
	private function saveGroupIds(array $groupIds): void
	{
		if (in_array(0, $groupIds, true))
		{
			return;
		}

		$extension = Table::getInstance('Extension');

		if (!$extension->load(['type' => 'component', 'element' => 'com_trainingeval']))
		{
			return;
		}

		$params = json_decode($extension->get('params') ?: '{}', true);

		if (!is_array($params))
		{
			$params = [];
		}

		$changed = false;

		foreach ($groupIds as $key => $value)
		{
			if (empty($params[$key]))
			{
				$params[$key] = $value;
				$changed      = true;
			}
		}

		if ($changed)
		{
			$extension->set('params', json_encode($params));
			$extension->store();
		}
	}
}
