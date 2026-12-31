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

/** One programme or subject in a list */
/** @var object $row  @var string $heading */
$tag  = in_array($heading ?? '', ['h2', 'h3', 'h4', 'h5'], true) ? $heading : 'h3';
$e    = static fn ($v) => TpSyllabus::esc($v);
$name = '<' . $tag . '><a href="' . $e($row->link) . '">' . $e($row->title) . '</a></' . $tag . '>';
$css  = TpSyllabus::dress($row->color ?? '#5a1f86');
?>
<?php if ($row->kind === 'subject') : ?>
<article class="sy-card is-subject" style="<?php echo $css; ?>"><div class="sy-book"><div class="sy-book__label"><?php echo $name; ?><p><?php echo $e($row->quarter); ?></p><p><?php echo $e(Text::sprintf('TPL_SYLLABUS_BLOCK', $row->block)); ?></p></div></div></article>
<?php elseif ($row->kind === 'programme' && $row->graduate) : TpSyllabus::script('engrave'); ?>
<article class="sy-card is-graduate" style="<?php echo $css; ?>">
    <canvas class="sy-card__plate" data-sy-rosette="<?php echo $e($row->title); ?>" aria-hidden="true"></canvas>
    <div class="sy-card__say"><?php echo $name; ?><p class="sy-card__line"><?php echo $e(TpSyllabus::line($row)); ?></p><p class="sy-card__intro"><?php echo $e($row->intro); ?></p></div>
    <?php echo TpSyllabus::heart($row); ?>
</article>
<?php else :
    $pic = TpSyllabus::image($row->media, 'l');
    [$w, $h] = $pic && ($size = @getimagesize(JPATH_ROOT . '/' . $pic)) ? $size : [900, 1200];
    ?>
<article class="sy-card is-<?php echo $row->kind ?: 'plain'; ?>" style="<?php echo $css; ?>">
    <div class="sy-card__pic"><?php if ($pic) : ?><img src="<?php echo $e(TpSyllabus::url($pic)); ?>" alt="" width="<?php echo $w; ?>" height="<?php echo $h; ?>" loading="lazy"><?php endif; ?><?php if ($row->kind === 'programme') : ?><i class="sy-ribbon"></i><?php endif; ?><?php echo $row->kind ? TpSyllabus::heart($row) : ''; ?></div>
    <div class="sy-card__say"><?php echo $name; ?><p class="sy-card__line"><?php echo $e(TpSyllabus::line($row)); ?></p><?php if (($row->faculty ?? '') !== '') : ?><p class="sy-card__foot"><?php echo $e(Text::sprintf('TPL_SYLLABUS_FACULTY_OF', $row->faculty)); ?></p><?php endif; ?></div>
</article>
<?php endif; ?>
