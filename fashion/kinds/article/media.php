<?php
/**
 * Fashion, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

if (!$row->image) {
    return;
}
/** @var object $row  The article */
$e = static fn ($v) => TplFashionKinds::esc($v);
[$w, $h] = @getimagesize(JPATH_ROOT . '/' . $row->image) ?: [900, 1300];
?>
<div class="fa-item__pic is-<?php echo $row->kind; ?>"<?php echo $row->kind === 'coat' && $row->swatch ? ' style="--cloth:url(' . $e($row->swatch) . ')"' : ''; ?>><?php if ($row->kind === 'look') : ?><b class="fa-card__no<?php echo $row->no > 9 ? ' is-two' : ''; ?>" aria-hidden="true"><?php echo $row->no; ?></b><?php endif; ?><img src="<?php echo $e(TplFashionKinds::url($row->image)); ?>" alt="<?php echo $e($row->title); ?>" width="<?php echo $w; ?>" height="<?php echo $h; ?>" fetchpriority="high"<?php echo $row->kind === 'look' && !$row->whole ? ' class="is-half"' : ''; ?>></div>
