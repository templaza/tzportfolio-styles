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

/** All programmes as an index: every faculty has its silk, and its programmes are lines beside it */
/** @var array $rows  @var string $heading  @var bool $search */
$e      = static fn ($v) => TpSyllabus::esc($v);
$groups = [];
foreach ($rows as $row) {
    $groups[$row->faculty][] = $row;
}
$tag = in_array($heading ?? '', ['h2', 'h3', 'h4'], true) ? $heading : 'h2';
$sub = 'h' . ((int) $tag[1] + 1);
?>
<div class="sy-index" data-sy-index>
    <?php if (!empty($search)) : ?><div class="sy-index__find"><label for="sy-find"><?php echo Text::_('TPL_SYLLABUS_FIND'); ?></label><input class="form-control" id="sy-find" type="search" placeholder="<?php echo $e(Text::_('TPL_SYLLABUS_FIND_HINT')); ?>" data-sy-find><p role="status" data-sy-none hidden><?php echo Text::_('TPL_SYLLABUS_FIND_NONE'); ?></p></div><?php endif; ?>
    <?php foreach ($groups as $faculty => $list) : ?>
    <section class="sy-faculty" style="<?php echo TpSyllabus::dress(reset($list)->color ?? '#5a1f86'); ?>" id="<?php echo $e(\Joomla\CMS\Application\ApplicationHelper::stringURLSafe($faculty)); ?>">
        <<?php echo $tag; ?> class="sy-faculty__name"><?php echo $e($faculty ?: Text::_('TPL_SYLLABUS_OTHERS')); ?></<?php echo $tag; ?>>
        <ul class="sy-faculty__list"><?php foreach ($list as $row) : ?><li data-words="<?php echo $e(mb_strtolower($row->title . ' ' . $faculty . ' ' . $row->intro . ' ' . ($row->plan ?? '') . ' ' . ($row->after ?? ''))); ?>">
            <<?php echo $sub; ?>><a href="<?php echo $e($row->link); ?>"><?php echo $e($row->title); ?></a></<?php echo $sub; ?>>
            <p class="sy-faculty__intro"><?php echo $e($row->intro); ?></p>
            <p class="sy-faculty__line"><b><?php echo $e($row->degree); ?></b> <span><?php echo $e($row->years); ?></span></p>
            <?php echo TpSyllabus::heart($row); ?>
        </li><?php endforeach; ?></ul>
    </section>
    <?php endforeach; ?>
</div>
