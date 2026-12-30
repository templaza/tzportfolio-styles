<?php
/**
 * Musika, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined("_JEXEC") or die;

$item = $displayData["item"];
$e    = static fn ($v) => TplMusikaKinds::esc($v);
?>
<ol class="tb-tracks" data-tb-album="<?php echo $item->id; ?>">
    <?php foreach ($item->tracks as $i => $track) : ?>
    <li class="tb-tracks__row" data-tb-track="<?php echo $item->id . ':' . $i; ?>">
        <?php echo TplMusikaKinds::playButton((int) $item->id, $i, $track['t']); ?>
        <span class="tb-tracks__name"><?php echo $e($track['t']); ?></span>
        <canvas class="tb-tracks__wave" data-tb-wave="<?php echo $item->id . ':' . $i; ?>" data-src="<?php echo $e($track['u']); ?>" data-peaks="<?php echo $e($track['p']); ?>" aria-hidden="true"></canvas>
        <span class="tb-tracks__time tb-num"><?php echo TplMusikaKinds::time($track['d']); ?></span>
    </li>
    <?php endforeach; ?>
</ol>
