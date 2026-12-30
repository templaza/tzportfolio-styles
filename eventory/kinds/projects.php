<?php
/**
 * Eventory, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

$cards = [];
foreach (TplEventoryKinds::articles(['ids' => array_map(static fn ($p) => (int) $p->id, $projects) ?: [0], 'has' => 'ev_date']) as $row) {
    $cards[$row->id] = $row;
}
if (count($cards) !== count($projects)) {
    return;
}
usort($cards, static fn ($a, $b) => [$a->past, $a->from] <=> [$b->past, $b->from]);
?>
<div class="ev-cards tz-builder" style="--cols:<?php echo max(1, (int) $options->columns); ?>"><?php foreach ($cards as $row) { echo TplEventoryKinds::part('event', ['item' => $row, 'heading' => $options->heading ?: 'h3']); } ?></div>
