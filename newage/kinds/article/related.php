<?php
/**
 * New Age, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** What a village makes, and the next ones of the same kind */
$list = $row->kind === 'village' ? TplNewageKinds::villages() : TplNewageKinds::of($row->kind);
// Start after this one and go round
$at    = array_search($row->id, array_column($list, 'id'), true);
$list  = $at === false ? $list : array_merge(array_slice($list, $at + 1), array_slice($list, 0, $at));
$list  = array_slice(array_values($list), 0, $row->kind === 'village' ? 3 : 4);
$parts = [[$row->kind, $list]];
if ($row->kind === 'village' && in_array($made = ['pots' => 'pot', 'prints' => 'print'][$row->load] ?? '', ['pot', 'print'], true)) {
    array_unshift($parts, [$made, array_slice(TplNewageKinds::of($made), 0, 4)]);
}
foreach ($parts as $i => [$kind, $rows]) :
    if (!$rows) {
        continue;
    }
    ?>
<section class="na-more is-<?php echo $kind; ?>"><h2><?php echo $kind !== $row->kind ? $this->escape(Text::sprintf('TPL_NEWAGE_MADE_IN', $row->title)) : Text::_('TPL_NEWAGE_MORE_' . strtoupper($kind)); ?></h2><div class="na-cards is-<?php echo $kind; ?>" style="--cols:<?php echo $kind === 'village' ? 3 : 4; ?>"><?php foreach ($rows as $x) { echo TplNewageKinds::part('card', ['item' => $x]); } ?></div></section>
<?php endforeach; ?>
