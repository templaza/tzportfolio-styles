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

/** The text, and below it the curriculum: a column for every year */
require_once JPATH_SITE . '/components/com_tz_portfolio/styles/syllabus/helper.php';
$row  = TpSyllabus::item((int) $this->item->id);
$plan = $row && $row->kind === 'programme' ? TpSyllabus::plan($row) : [];
include JPATH_SITE . '/components/com_tz_portfolio/tmpl/article/default_fulltext.php';
if (!$plan) {
    return;
}
TpSyllabus::load();
$e = static fn ($v) => TpSyllabus::esc($v);
?>
<section class="sy-plan"><h2><?php echo Text::_('TPL_SYLLABUS_PLAN'); ?></h2><ol><?php foreach ($plan as [$year, $modules]) : ?><li><h3><?php echo $e($year); ?></h3><ul><?php foreach ($modules as $m) : ?><li><?php echo $e($m); ?></li><?php endforeach; ?></ul></li><?php endforeach; ?></ol><?php if ($row->after !== '') : ?><p class="sy-plan__after"><b><?php echo Text::_('TPL_SYLLABUS_AFTER'); ?></b> <?php echo $e($row->after); ?></p><?php endif; ?></section>
