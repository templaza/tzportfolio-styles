<?php
/**
 * Syllabus, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** The week of a pupil: one subject out of every block, and the timetable fills by itself */
/** @var array $rows  Subjects */
$e      = static fn ($v) => TpSyllabus::esc($v);
$t      = static fn (string $k) => Text::_('TPL_SYLLABUS_' . $k);
$blocks = [];
foreach ($rows as $row) {
    if ($row->kind === 'subject' && $row->block !== '') {
        $blocks[$row->block][] = $row;
    }
}
ksort($blocks);
[$hours, $days] = TpSyllabus::week();
if (count($blocks) < 2 || !$days) {
    return;
}
TpSyllabus::script('week');
TpSyllabus::note();
$cols = max(array_map(static fn ($d) => count($d[1]), $days));
$send = trim((string) TpSyllabus::options()->get('send', ''));
$send = str_starts_with($send, 'index.php?') ? Route::_($send, false) : $send;
$more = static fn ($row) => ['title' => $row->title, 'hours' => (int) $row->hours, 'teacher' => $row->teacher, 'css' => TpSyllabus::dress($row->color)];
?>
<section class="sy-week" data-sy-week="<?php echo TpSyllabus::data(['none' => $t('WEEK_NONE'), 'some' => $t('WEEK_SOME'), 'all' => $t('WEEK_ALL'), 'note' => $t('WEEK_NOTE')]); ?>" hidden>
    <div class="sy-week__pick">
        <h2><?php echo $t('WEEK_TITLE'); ?></h2>
        <p><?php echo $t('WEEK_TEXT'); ?></p>
        <?php foreach ($blocks as $block => $list) : ?><fieldset><legend><?php echo $e(Text::sprintf('TPL_SYLLABUS_BLOCK', $block)); ?></legend><div><?php foreach ($list as $row) : ?><label style="<?php echo TpSyllabus::dress($row->color); ?>"><input type="checkbox" name="sy-<?php echo $e($block); ?>" value="<?php echo $row->id; ?>" data-block="<?php echo $e($block); ?>" data-subject="<?php echo TpSyllabus::data($more($row)); ?>"><span><?php echo $e($row->title); ?></span></label><?php endforeach; ?></div></fieldset><?php endforeach; ?>
    </div>
    <div class="sy-week__table">
        <div class="sy-week__scroll" tabindex="0" role="group" aria-label="<?php echo $e($t('WEEK_TITLE')); ?>"><table>
            <thead><tr><td></td><?php foreach ($days as [$day]) : ?><th scope="col"><?php echo $e($day); ?></th><?php endforeach; ?></tr></thead>
            <tbody><?php for ($i = 0; $i < $cols; $i++) : ?><tr><th scope="row"><?php echo $e($hours[$i] ?? ''); ?></th><?php foreach ($days as [, $cells]) : $cell = $cells[$i] ?? ''; ?><?php if (isset($blocks[mb_strtoupper($cell)])) : ?><td data-cell="<?php echo $e(mb_strtoupper($cell)); ?>"><span><?php echo $e($cell); ?></span></td><?php else : ?><td class="is-fixed"><?php echo $e($cell); ?></td><?php endif; ?><?php endforeach; ?></tr><?php endfor; ?></tbody>
        </table></div>
        <p class="sy-week__sum" role="status" data-sum></p>
        <p class="sy-week__go"><?php if ($send !== '') : ?><a class="btn btn-primary" href="<?php echo $e($send); ?>" data-send><?php echo $t('WEEK_SEND'); ?></a><?php endif; ?><button class="btn btn-secondary" type="button" data-print><?php echo $t('WEEK_PRINT'); ?></button></p>
    </div>
</section>
