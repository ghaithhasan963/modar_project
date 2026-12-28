<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * قالب قائمة المقررات.
 *
 * هون منطبع HTML بس، كل الشغل التقيل صار قبلنا:
 * - searchtools بيطلع صندوق البحث والفلاتر من filterForm (اللي جاي من filter_courses.xml)
 * - jgrid.published بيطلع أيقونة النشر مع مهمة publish/unpublish جاهزة
 * - pagination بيطلع شريط الصفحات
 *
 * نقطتين أمان مهمين بالملف:
 * 1) كل نص جاي من قاعدة البيانات بيمر عبر $this->escape() قبل الطباعة —
 *    هاد الحماية من حقن جافاسكربت (XSS)، مش مجاملة.
 * 2) أزرار الصف بتنعرض حسب الصلاحيات، بس الفحص الحقيقي بيعيده المتحكم.
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

/** @var \Modar\Component\Trainingeval\Administrator\View\Courses\HtmlView $this */

// سكربتات جوملا الجاهزة: أعمدة الجدول القابلة للتبديل + تحديد الكل
$wa = $this->getDocument()->getWebAssetManager();
$wa->useScript('table.columns')
	->useScript('multiselect');

$user      = $this->getCurrentUser();
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
?>
<form action="<?php echo Route::_('index.php?option=com_trainingeval&view=courses'); ?>"
	method="post" name="adminForm" id="adminForm">

	<div class="row">
		<div class="col-md-12">
			<div id="j-main-container" class="j-main-container">
				<?php
				// صندوق البحث والفلاتر والترتيب — كله من filter_courses.xml بدون كود إضافي
				echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]);
				?>

				<?php if (empty($this->items)) : ?>
					<div class="alert alert-info">
						<span class="icon-info-circle" aria-hidden="true"></span>
						<?php echo Text::_('COM_TRAININGEVAL_COURSES_NO_ITEMS'); ?>
					</div>
				<?php else : ?>
					<table class="table" id="courseList">
						<caption class="visually-hidden">
							<?php echo Text::_('COM_TRAININGEVAL_COURSES_TABLE_CAPTION'); ?>
						</caption>
						<thead>
							<tr>
								<td class="w-1 text-center">
									<?php echo HTMLHelper::_('grid.checkall'); ?>
								</td>
								<th scope="col" class="w-1 text-center">
									<?php echo HTMLHelper::_('searchtools.sort', 'JSTATUS', 'c.state', $listDirn, $listOrder); ?>
								</th>
								<th scope="col">
									<?php echo HTMLHelper::_('searchtools.sort', 'COM_TRAININGEVAL_COURSE_FIELD_TITLE_LABEL', 'c.title', $listDirn, $listOrder); ?>
								</th>
								<th scope="col" class="w-10">
									<?php echo HTMLHelper::_('searchtools.sort', 'COM_TRAININGEVAL_COURSE_FIELD_CODE_LABEL', 'c.code', $listDirn, $listOrder); ?>
								</th>
								<th scope="col" class="w-15 d-none d-md-table-cell">
									<?php echo HTMLHelper::_('searchtools.sort', 'COM_TRAININGEVAL_COURSE_FIELD_INSTRUCTOR_LABEL', 'instructor_name', $listDirn, $listOrder); ?>
								</th>
								<th scope="col" class="w-10 d-none d-md-table-cell">
									<?php echo HTMLHelper::_('searchtools.sort', 'COM_TRAININGEVAL_COURSE_FIELD_START_DATE_LABEL', 'c.start_date', $listDirn, $listOrder); ?>
								</th>
								<th scope="col" class="w-10 d-none d-md-table-cell">
									<?php echo HTMLHelper::_('searchtools.sort', 'COM_TRAININGEVAL_COURSE_FIELD_END_DATE_LABEL', 'c.end_date', $listDirn, $listOrder); ?>
								</th>
								<th scope="col" class="w-5 d-none d-lg-table-cell text-center">
									<?php echo HTMLHelper::_('searchtools.sort', 'COM_TRAININGEVAL_COURSE_FIELD_CAPACITY_LABEL', 'c.capacity', $listDirn, $listOrder); ?>
								</th>
								<th scope="col" class="w-5 d-none d-lg-table-cell text-end">
									<?php echo HTMLHelper::_('searchtools.sort', 'JGRID_HEADING_ID', 'c.id', $listDirn, $listOrder); ?>
								</th>
							</tr>
						</thead>
						<tbody>
						<?php foreach ($this->items as $i => $item) :
							// صلاحيات الصف: تعديل (مدير أو مالك)، تغيير حالة النشر
							$canEdit   = $user->authorise('core.edit', 'com_trainingeval.course.' . $item->id)
								|| (
									$user->authorise('core.edit.own', 'com_trainingeval.course.' . $item->id)
									&& (int) $item->instructor_id === (int) $user->id
								);
							$canChange = $user->authorise('core.edit.state', 'com_trainingeval.course.' . $item->id);
						?>
							<tr class="row<?php echo $i % 2; ?>">
								<td class="text-center">
									<?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid'); ?>
								</td>
								<td class="text-center">
									<?php echo HTMLHelper::_('jgrid.published', $item->state, $i, 'courses.', $canChange); ?>
								</td>
								<td>
									<?php if ($canEdit) : ?>
										<a href="<?php echo Route::_('index.php?option=com_trainingeval&task=course.edit&id=' . (int) $item->id); ?>"
											title="<?php echo $this->escape($item->title); ?>">
											<?php echo $this->escape($item->title); ?>
										</a>
									<?php else : ?>
										<?php echo $this->escape($item->title); ?>
									<?php endif; ?>
								</td>
								<td><?php echo $this->escape($item->code); ?></td>
								<td class="d-none d-md-table-cell">
									<?php echo $this->escape($item->instructor_name ?? ''); ?>
								</td>
								<td class="d-none d-md-table-cell">
									<?php echo !empty($item->start_date) ? $this->escape($item->start_date) : '&mdash;'; ?>
								</td>
								<td class="d-none d-md-table-cell">
									<?php echo !empty($item->end_date) ? $this->escape($item->end_date) : '&mdash;'; ?>
								</td>
								<td class="d-none d-lg-table-cell text-center">
									<?php echo (int) $item->capacity === 0
										? Text::_('COM_TRAININGEVAL_COURSES_UNLIMITED')
										: (int) $item->capacity; ?>
								</td>
								<td class="d-none d-lg-table-cell text-end">
									<?php echo (int) $item->id; ?>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>

					<?php
					// شريط الصفحات + عداد السجلات
					echo $this->pagination->getListFooter();
					?>
				<?php endif; ?>

				<?php
				// المهمة الحالية وعدّاد المحدد — جافاسكربت جوملا بيتعامل معهم لحاله
				?>
				<input type="hidden" name="task" value="">
				<input type="hidden" name="boxchecked" value="0">
				<?php echo HTMLHelper::_('form.token'); ?>
			</div>
		</div>
	</div>
</form>
