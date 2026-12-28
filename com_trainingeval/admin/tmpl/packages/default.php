<?php
/**
 * @package     TrainingEval
 * @subpackage  Administrator
 *
 * قالب قائمة الحزم — HTML بس، والحماية (escape) عكل نص جاي من القاعدة.
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

/** @var \Modar\Component\Trainingeval\Administrator\View\Packages\HtmlView $this */

$wa = $this->getDocument()->getWebAssetManager();
$wa->useScript('table.columns')
	->useScript('multiselect');

$user      = $this->getCurrentUser();
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
?>
<form action="<?php echo Route::_('index.php?option=com_trainingeval&view=packages'); ?>"
	method="post" name="adminForm" id="adminForm">

	<div class="row">
		<div class="col-md-12">
			<div id="j-main-container" class="j-main-container">
				<?php
				// صندوق البحث والفلاتر من filter_packages.xml
				echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]);
				?>

				<?php if (empty($this->items)) : ?>
					<div class="alert alert-info">
						<span class="icon-info-circle" aria-hidden="true"></span>
						<?php echo Text::_('COM_TRAININGEVAL_PACKAGES_NO_ITEMS'); ?>
					</div>
				<?php else : ?>
					<table class="table" id="packageList">
						<caption class="visually-hidden">
							<?php echo Text::_('COM_TRAININGEVAL_PACKAGES_TABLE_CAPTION'); ?>
						</caption>
						<thead>
							<tr>
								<td class="w-1 text-center">
									<?php echo HTMLHelper::_('grid.checkall'); ?>
								</td>
								<th scope="col" class="w-1 text-center">
									<?php echo HTMLHelper::_('searchtools.sort', 'JSTATUS', 'p.state', $listDirn, $listOrder); ?>
								</th>
								<th scope="col">
									<?php echo HTMLHelper::_('searchtools.sort', 'COM_TRAININGEVAL_PACKAGE_FIELD_TITLE_LABEL', 'p.title', $listDirn, $listOrder); ?>
								</th>
								<th scope="col" class="w-10 d-none d-md-table-cell text-center">
									<?php echo Text::_('COM_TRAININGEVAL_PACKAGES_COURSES_COUNT'); ?>
								</th>
								<th scope="col" class="w-10 d-none d-md-table-cell text-center">
									<?php echo HTMLHelper::_('searchtools.sort', 'COM_TRAININGEVAL_PACKAGE_FIELD_DURATION_LABEL', 'p.duration_days', $listDirn, $listOrder); ?>
								</th>
								<th scope="col" class="w-10 d-none d-lg-table-cell text-end">
									<?php echo HTMLHelper::_('searchtools.sort', 'COM_TRAININGEVAL_PACKAGE_FIELD_PRICE_LABEL', 'p.price', $listDirn, $listOrder); ?>
								</th>
								<th scope="col" class="w-5 d-none d-lg-table-cell text-end">
									<?php echo HTMLHelper::_('searchtools.sort', 'JGRID_HEADING_ID', 'p.id', $listDirn, $listOrder); ?>
								</th>
							</tr>
						</thead>
						<tbody>
						<?php foreach ($this->items as $i => $item) :
							// صلاحيات الصف — الفحص الحقيقي بيعيده المتحكم وقت التنفيذ
							$canEdit   = $user->authorise('core.edit', 'com_trainingeval.package.' . $item->id);
							$canChange = $user->authorise('core.edit.state', 'com_trainingeval.package.' . $item->id);
						?>
							<tr class="row<?php echo $i % 2; ?>">
								<td class="text-center">
									<?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid'); ?>
								</td>
								<td class="text-center">
									<?php echo HTMLHelper::_('jgrid.published', $item->state, $i, 'packages.', $canChange); ?>
								</td>
								<td>
									<?php if ($canEdit) : ?>
										<a href="<?php echo Route::_('index.php?option=com_trainingeval&task=package.edit&id=' . (int) $item->id); ?>"
											title="<?php echo $this->escape($item->title); ?>">
											<?php echo $this->escape($item->title); ?>
										</a>
									<?php else : ?>
										<?php echo $this->escape($item->title); ?>
									<?php endif; ?>
								</td>
								<td class="d-none d-md-table-cell text-center">
									<?php echo (int) $item->courses_count; ?>
								</td>
								<td class="d-none d-md-table-cell text-center">
									<?php echo $item->duration_days !== null ? (int) $item->duration_days : '&mdash;'; ?>
								</td>
								<td class="d-none d-lg-table-cell text-end">
									<?php echo $item->price !== null
										? number_format((float) $item->price, 2)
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
