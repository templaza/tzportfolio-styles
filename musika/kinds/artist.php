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
<article class="tb-person">
    <a href="<?php echo $e($item->link); ?>">
        <span class="tb-person__pic"><?php if ($item->thumb) : ?><img src="<?php echo $e(TplMusikaKinds::url($item->thumb)); ?>" alt="" width="600" height="750" loading="lazy"><?php endif; ?></span>
        <strong><?php echo $e($item->title); ?></strong>
        <span><?php echo $e($item->fields['tb_role'] ?? $item->category); ?></span>
    </a>
</article>
