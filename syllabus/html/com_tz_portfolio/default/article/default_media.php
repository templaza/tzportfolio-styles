<?php
/**
 * Syllabus, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** A programme with the silk of its faculty, a master's degree with its engraving, a subject with its exercise book */
require_once JPATH_SITE . '/components/com_tz_portfolio/styles/syllabus/helper.php';
TpSyllabus::load();
$row = TpSyllabus::item((int) $this->item->id);
if (!$row || !$row->kind) {
    include JPATH_SITE . '/components/com_tz_portfolio/tmpl/article/default_media.php';

    return;
}
$e = static fn ($v) => TpSyllabus::esc($v);
[$w, $h] = $row->image ? (@getimagesize(JPATH_ROOT . '/' . $row->image) ?: [1800, 1200]) : [0, 0];
$img = $row->image ? '<img src="' . $e(TpSyllabus::url($row->image)) . '" alt="' . $e($row->title) . '" width="' . $w . '" height="' . $h . '" fetchpriority="high">' : '';
?>
<?php if ($row->kind === 'subject') : ?>
<div class="sy-show is-subject"><div class="sy-show__book"><div class="sy-book"><div class="sy-book__label"><p class="sy-book__name"><?php echo $e($row->title); ?></p><p><?php echo $e($row->quarter); ?></p><p><?php echo $e(Text::sprintf('TPL_SYLLABUS_BLOCK', $row->block)); ?></p></div></div></div><?php if ($img !== '') : ?><figure><?php echo $img; ?></figure><?php endif; ?></div>
<?php elseif ($row->graduate) : TpSyllabus::script('engrave'); ?>
<div class="sy-show is-graduate"><div class="sy-show__plate"><canvas data-sy-rosette="<?php echo $e($row->title); ?>" data-sy-lines="30" aria-hidden="true"></canvas></div><?php if ($img !== '') : ?><figure><?php echo $img; ?></figure><?php endif; ?></div>
<?php else : ?>
<div class="sy-show is-programme"><?php if ($img !== '') : ?><figure><?php echo $img; ?></figure><?php endif; ?><i class="sy-ribbon"></i></div>
<?php endif; ?>
