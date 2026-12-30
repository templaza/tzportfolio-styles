<?php
/**
 * Fashion, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** Four more of the same kind: the next ones in the list, or the next looks of the show */
$list = $row->kind === 'look' ? TplFashionKinds::looks() : TplFashionKinds::of($row->kind);
// Start after this one and go round
$at   = array_search($row->id, array_column($list, 'id'), true);
$list = $at === false ? $list : array_merge(array_slice($list, $at + 1), array_slice($list, 0, $at));
$list = array_slice(array_values($list), 0, 4);
if (!$list) {
    return;
}
?>
<section class="fa-more"><h2><?php echo Text::_('TPL_FASHION_MORE_' . strtoupper($row->kind)); ?></h2><div class="fa-cards is-<?php echo $row->kind; ?>" style="--cols:4"><?php foreach ($list as $x) { echo TplFashionKinds::part('card', ['item' => $x]); } ?></div></section>
