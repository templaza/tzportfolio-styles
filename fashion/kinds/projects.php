<?php
/**
 * Fashion, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

/** The Projects widget of "TZ Portfolio for page builders" with these cards. Prints nothing when one of the projects is of no known kind. */
$ids   = array_map(static fn ($p) => (int) $p->id, $projects);
$cards = [];
foreach (TplFashionKinds::articles(['ids' => $ids ?: [0]]) as $row) {
    if ($row->kind !== '') {
        $cards[$row->id] = $row;
    }
}
if (count($cards) !== count($projects)) {
    return;
}
// Looks stand in the order in which they come out
if ($cards && reset($cards)->kind === 'look') {
    uasort($cards, static fn ($a, $b) => $a->no <=> $b->no);
    $ids = array_keys($cards);
}
?>
<div class="fa-cards tz-builder is-<?php echo $cards ? reset($cards)->kind : 'none'; ?>" style="--cols:<?php echo max(1, (int) $options->columns); ?>"><?php foreach ($ids as $id) { echo TplFashionKinds::part('card', ['item' => $cards[$id], 'heading' => $options->heading ?: 'h3']); } ?></div>
