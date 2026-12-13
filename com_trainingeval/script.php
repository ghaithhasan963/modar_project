<?php
/**
 * @package     TrainingEval
 * @subpackage  Installer
 *
 * سكربت التنصيب تبع com_trainingeval
 *
 * شغلنا هون ببساطة:
 * - بمنعمل مجموعتي Instructor و Student تحت مجموعة Registered
 * - بمنخزن رقم المجموعتين (id) بإعدادات المكوّن مش بالأسماء،
 *   لأن المدير بيقدر يغير اسم المجموعة من لوحة جوملا، والرقم بضل ثابت،
 *   هيك فحوصات الصلاحيات ما بتنكسر أبداً.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Table\Usergroup;

class Com_TrainingevalInstallerScript
{
	/**
	 * المجموعات يلي منحتاجها:
	 * المفتاح = اسم الإعداد يلي منخزن فيه الرقم، والقيمة = اسم المجموعة
	 */
	private const GROUPS = [
		'instructor_group_id' => 'Instructor',
		'student_group_id'    => 'Student',
	];

	/**
	 * بتشتغل بعد ما التنصيت يخلص (يعني الجداول انعملت والملفات اننسخة)
	 * هيك منكون متأكدين إن البيئة جاهزة وما في شي ناقص.
	 */
	public function postflight($type, $parent): void
	{
		$this->ensureUserGroups();
	}

	/**
	 * بمنعمل المجموعات إذا مش موجودة من قبل، وبمنخزن أرقامها بالإعدادات.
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
	 * بندور على المجموعة بالاسم وبترجعلنا رقمها (id)،
	 * وإذا مش موجودة بترجع 0.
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
	 * بعمل مجموعة جديدة تحت المجموعة الأم.
	 *
	 * ملاحظة وقفت معنا بالشغل: ما في setLocation بهالنسخة من Joomla،
	 * يكفي منحط title و parent_id ومنعمل store، وstore لحالها
	 * بتعدل شجرة lft/rgt بعد الحفظ.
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
	 * منحفظ أرقام المجموعات بـ params تبع المكوّن
	 * (العمود params بجدول #__extensions بصيغة JSON).
	 * منتعاقب ما منكتب فوق قيمة موجودة من قبل، ومنسيبها متل ما هي.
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
