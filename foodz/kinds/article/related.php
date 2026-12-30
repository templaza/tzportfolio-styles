<?php
/**
 * Foodz, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** Three more of the same kind: the next courses of the evening, other bowls, other rooms, the next classes */
$list = $row->kind === 'dish' && $row->time !== '' ? TplFoodzKinds::courses() : ($row->kind === 'class' ? TplFoodzKinds::classes() : TplFoodzKinds::of($row->kind));
// Start after this one and go round
$at   = array_search($row->id, array_column($list, 'id'), true);
$list = $at === false ? $list : array_merge(array_slice($list, $at + 1), array_slice($list, 0, $at));
$list = array_slice(array_values($list), 0, 3);
if (!$list) {
    return;
}
?>
<section class="fz-more"><h2><?php echo Text::_('TPL_FOODZ_MORE_' . strtoupper($row->kind)); ?></h2><div class="fz-cards is-<?php echo $row->kind; ?>" style="--cols:3"><?php foreach ($list as $x) { echo TplFoodzKinds::part('card', ['item' => $x]); } ?></div></section>
