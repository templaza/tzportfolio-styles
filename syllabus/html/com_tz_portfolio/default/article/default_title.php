<?php
/**
 * Syllabus, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

require_once JPATH_SITE . '/components/com_tz_portfolio/styles/syllabus/helper.php';
TpSyllabus::load();
$row = TpSyllabus::item((int) $this->item->id);
if (!$row || !$row->kind) {
    include JPATH_SITE . '/components/com_tz_portfolio/tmpl/article/default_title.php';

    return;
}
$line = TpSyllabus::line($row);
?>
<header class="sy-title"><h1><?php echo TpSyllabus::esc($row->title); ?></h1><?php if ($line !== '') : ?><p class="sy-title__line"><?php echo TpSyllabus::esc($line); ?></p><?php endif; ?></header>
<?php echo $this->item->event->afterDisplayTitle; ?>
