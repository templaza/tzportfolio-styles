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

/** @var object $row  The article */
$e = static fn ($v) => TplMusikaKinds::esc($v);
?>
<?php if ($row->kind === 'release') : ?>
<div class="tb-hero-pic" data-tb-album="<?php echo $row->id; ?>" data-tb-in>
    <span class="tb-record__disc" aria-hidden="true"><i><?php echo $e($row->catno); ?></i></span>
    <img src="<?php echo $e(TplMusikaKinds::url($row->image)); ?>" alt="<?php echo $e(Text::sprintf('TPL_MUSIKA_SLEEVE_X', $row->title, $row->artist)); ?>" width="1200" height="1200" style="view-transition-name:tb-sleeve" fetchpriority="high">
    <?php echo $row->tracks ? TplMusikaKinds::playButton((int) $row->id, -1, $row->title, 'tb-play--big') : ''; ?>
</div>
<?php elseif ($row->image) : ?>
<div class="tb-portrait"><img src="<?php echo $e(TplMusikaKinds::url($row->image)); ?>" alt="<?php echo $e($row->title); ?>" width="960" height="1200" fetchpriority="high"></div>
<?php endif; ?>
