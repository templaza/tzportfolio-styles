<?php
/**
 * Musika, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined("_JEXEC") or die;

use Joomla\CMS\Language\Text;

$item = $displayData["item"];
$e    = static fn ($v) => TplMusikaKinds::esc($v);
?>
<article class="tb-sleeve" data-tb-album="<?php echo $item->id; ?>" style="<?php echo $e(TplMusikaKinds::vars($item->palette)); ?>" data-tb-in>
    <div class="tb-sleeve__pic">
        <span class="tb-sleeve__disc" aria-hidden="true"></span>
        <a href="<?php echo $e($item->link); ?>" tabindex="-1" aria-hidden="true"><?php if ($item->thumb) : ?><img data-tb-sleeve src="<?php echo $e(TplMusikaKinds::url($item->thumb)); ?>" alt="" width="600" height="600" loading="lazy"><?php endif; ?></a>
        <?php echo !empty($item->tracks) ? TplMusikaKinds::playButton((int) $item->id, -1, $item->title) : ''; ?>
    </div>
    <div class="tb-sleeve__text">
        <h3><a href="<?php echo $e($item->link); ?>"><?php echo $e($item->title); ?></a></h3>
        <p><?php echo $e($item->artist); ?></p>
        <p class="tb-sleeve__data tb-num"><span><?php echo $e($item->catno); ?></span><span><?php echo $e($item->year); ?></span><?php if (!empty($item->tracks)) : ?><span><?php echo $e(Text::plural('TPL_MUSIKA_N_TRACKS', count($item->tracks))); ?></span><?php endif; ?></p>
    </div>
</article>
