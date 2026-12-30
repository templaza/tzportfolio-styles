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

/** The next ones of the same kind */
require_once JPATH_SITE . '/components/com_tz_portfolio/styles/syllabus/helper.php';
TpSyllabus::load();
$row = TpSyllabus::item((int) $this->item->id);
if (!$row || !$row->kind) {
    include JPATH_SITE . '/components/com_tz_portfolio/tmpl/article/default_related.php';

    return;
}
$list = array_values(array_filter(TpSyllabus::of($row->kind), static fn ($r) => ($r->graduate ?? 0) === ($row->graduate ?? 0)));
// Start after this one and go round
$at   = array_search($row->id, array_column($list, 'id'), true);
$list = $at === false ? $list : array_merge(array_slice($list, $at + 1), array_slice($list, 0, $at));
$cols = $row->kind === 'subject' ? 6 : (!empty($row->graduate) ? 3 : 4);
$list = array_slice($list, 0, $cols);
if (!$list) {
    return;
}
?>
<section class="sy-more is-<?php echo $row->kind; ?>"><h2><?php echo Text::_('TPL_SYLLABUS_MORE_' . (!empty($row->graduate) ? 'GRADUATE' : strtoupper($row->kind))); ?></h2><?php echo TpSyllabus::cards(array_column($list, 'id'), $cols); ?></section>
