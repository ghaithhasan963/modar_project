<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * قالب قائمة التسجيلات.
 * العمود الأول: الطالب (اسم، ورابط تعديل التسجيل لو مسموح).
 * الحالة بتصير badge ملوّن حتى تنقر العين بسرعة.
 * كل نص جاي من القاعدة بيمر عبر escape — الحماية من XSS مش اختيارية.
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

/** @var \Modar\Component\Trainingeval\Administrator\View\Enrollments\HtmlView $this */

$wa = $this->getDocument()->getWebAssetManager();
$wa->useScript('table.columns')
	->useScript('multiselect');

$user      = $this->getCurrentUser();
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));

// ألوان الشارات حسب الحالة — أصفر قيد الانتظار، أخضر مقبول، أزرق مكتمل، رمادي منسحب
$statusBadges = [
	'pending'   => 'bg-warning text-dark',
	'approved'  => 'bg-success',
	'completed' => 'bg-primary',
	'withdrawn' => 'bg-secondary',
];
?>
<form action="<?php echo Route::_('index.php?option=com_trainingeval&view=enrollments'); ?>"
	method="post" name="adminForm" id="adminForm">

	<div class="row">
		<div class="col-md-12">
			<div id="j-main-container" class="j-main-container">
				<?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>

				<?php if (empty($this->items)) : ?>
					<div class="alert alert-info">
						<span class="icon-info-circle" aria-hidden="true"></span>
						<?php echo Text::_('COM_TRAININGEVAL_ENROLLMENTS_NO_ITEMS'); ?>
					</div>
				<?php else : ?>
					<table class="table" id="enrollmentList">
						<caption class="visually-hidden">
							<?php echo Text::_('COM_TRAININGEVAL_ENROLLMENTS_TABLE_CAPTION'); ?>
						</caption>
						<thead>
							<tr>
								<td class="w-1 text-center">
									<?php echo HTMLHelper::_('grid.checkall'); ?>
								</td>
								<th scope="col">
									<?php echo HTMLHelper::_('searchtools.sort', 'COM_TRAININGEVAL_ENROLLMENT_FIELD_USER_LABEL', 'student_name', $listDirn, $listOrder); ?>
								</th>
								<th scope="col">
									<?php echo HTMLHelper::_('searchtools.sort', 'COM_TRAININGEVAL_ENROLLMENT_FIELD_COURSE_LABEL', 'course_title', $listDirn, $listOrder); ?>
								</th>
								<th scope="col" class="w-10 text-center">
									<?php echo HTMLHelper::_('searchtools.sort', 'COM_TRAININGEVAL_ENROLLMENT_FIELD_STATUS_LABEL', 'e.status', $listDirn, $listOrder); ?>
								</th>
								<th scope="col" class="w-15 d-none d-md-table-cell">
									<?php echo HTMLHelper::_('searchtools.sort', 'COM_TRAININGEVAL_ENROLLMENT_FIELD_REQUESTED_LABEL', 'e.requested_at', $listDirn, $listOrder); ?>
								</th>
								<th scope="col" class="w-10 d-none d-lg-table-cell text-center">
									<?php echo HTMLHelper::_('searchtools.sort', 'COM_TRAININGEVAL_ENROLLMENT_FIELD_GRADE_LABEL', 'e.final_grade', $listDirn, $listOrder); ?>
								</th>
								<th scope="col" class="w-5 d-none d-lg-table-cell text-end">
									<?php echo HTMLHelper::_('searchtools.sort', 'JGRID_HEADING_ID', 'e.id', $listDirn, $listOrder); ?>
								</th>
							</tr>
						</thead>
						<tbody>
						<?php foreach ($this->items as $i => $item) :
							// صلاحيات الصف: مدير أو مدرّب مالك المقرر
							$isManager = $user->authorise('core.manage', 'com_trainingeval')
								|| $user->authorise('core.admin', 'com_trainingeval');
							$canEdit = $isManager
								|| (
									$user->authorise('core.edit.own', 'com_trainingeval')
									&& (int) $item->instructor_id === (int) $user->id
								);
							$statusKey = 'COM_TRAININGEVAL_STATUS_' . strtoupper($this->escape($item->status));
							$badgeClass = $statusBadges[$item->status] ?? 'bg-secondary';
						?>
							<tr class="row<?php echo $i % 2; ?>">
								<td class="text-center">
									<?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid'); ?>
								</td>
								<td>
									<?php if ($canEdit) : ?>
										<a href="<?php echo Route::_('index.php?option=com_trainingeval&task=enrollment.edit&id=' . (int) $item->id); ?>">
											<?php echo $this->escape($item->student_name ?? ('#' . (int) $item->user_id)); ?>
										</a>
									<?php else : ?>
										<?php echo $this->escape($item->student_name ?? ('#' . (int) $item->user_id)); ?>
									<?php endif; ?>
								</td>
								<td><?php echo $this->escape($item->course_title ?? ('#' . (int) $item->course_id)); ?></td>
								<td class="text-center">
									<span class="badge <?php echo $badgeClass; ?>"><?php echo Text::_($statusKey); ?></span>
								</td>
								<td class="d-none d-md-table-cell">
									<?php echo !empty($item->requested_at) ? $this->escape($item->requested_at) : '&mdash;'; ?>
								</td>
								<td class="d-none d-lg-table-cell text-center">
									<?php echo ($item->final_grade !== null && $item->final_grade !== '')
										? $this->escape((string) round((float) $item->final_grade, 2))
										: '&mdash;'; ?>
								</td>
								<td class="d-none d-lg-table-cell text-end">
									<?php echo (int) $item->id; ?>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>

					<?php echo $this->pagination->getListFooter(); ?>
				<?php endif; ?>

				<input type="hidden" name="task" value="">
				<input type="hidden" name="boxchecked" value="0">
				<?php echo HTMLHelper::_('form.token'); ?>
			</div>
		</div>
	</div>
</form>
