<?php
/**
 * Eventory, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

/** @var object $row  The article */
$e = static fn ($v) => TplEventoryKinds::esc($v);
if (!$row->image) {
    return;
}
?>
<div class="ev-item__pic"><img src="<?php echo $e(TplEventoryKinds::url($row->image)); ?>" alt="" width="1600" height="1000" fetchpriority="high"></div>
