<?php
/**
 * Scaffold, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** The next ones of the same kind */
require_once JPATH_SITE . '/components/com_tz_portfolio/styles/scaffold/helper.php';
TpScaffold::load();
$row = TpScaffold::item((int) $this->item->id);
if (!$row || !$row->kind) {
    include JPATH_SITE . '/components/com_tz_portfolio/tmpl/article/default_related.php';

    return;
}
$list = TpScaffold::of($row->kind);
// Start after this one and go round
$at   = array_search($row->id, array_column($list, 'id'), true);
$list = $at === false ? $list : array_merge(array_slice($list, $at + 1), array_slice($list, 0, $at));
$cols = ['room' => 4, 'job' => 1][$row->kind] ?? 3;
$list = array_slice(array_values($list), 0, $row->kind === 'job' ? 5 : $cols);
if (!$list) {
    return;
}
?>
<section class="sf-more is-<?php echo $row->kind; ?>"><h2><?php echo Text::_('TPL_SCAFFOLD_MORE_' . strtoupper($row->kind)); ?></h2><?php echo TpScaffold::cards(array_column($list, 'id'), $cols); ?></section>
