<?php
/**
 * Foodz, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

if (!$row->image) {
    return;
}
$disc = str_ends_with($row->image, '.webp');
$src  = TplFoodzKinds::esc(TplFoodzKinds::url($row->image));
?>
<div class="fz-item__pic<?php echo $disc ? ' is-disc' : ''; ?>"><?php if ($row->kind === 'room') : ?><span class="fz-item__shut" aria-hidden="true"></span><?php endif; ?><img src="<?php echo $src; ?>" alt="" width="<?php echo $disc ? 860 : 1600; ?>" height="<?php echo $disc ? 860 : 1067; ?>" fetchpriority="high"><?php if ($row->kind === 'room') : ?><span class="fz-item__shut" aria-hidden="true"></span><?php endif; ?></div>
