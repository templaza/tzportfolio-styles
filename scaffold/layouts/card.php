<?php
/**
 * Scaffold, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** One building, room, bridge or job in a list */
/** @var object $row  @var string $heading  @var float $scale  Metres in the width of the picture, for bridges that are compared, or 0 */
$tag = in_array($heading ?? '', ['h2', 'h3', 'h4', 'h5'], true) ? $heading : 'h3';
$e   = static fn ($v) => TpScaffold::esc($v);
$t   = static fn (string $k) => Text::_('TPL_SCAFFOLD_' . $k);
$pic = TpScaffold::image($row->media, 'xl');
[$w, $h] = $pic && ($size = @getimagesize(JPATH_ROOT . '/' . $pic)) ? $size : [1200, 900];
$img  = $pic ? '<img src="' . $e(TpScaffold::url($pic)) . '" alt="" width="' . $w . '" height="' . $h . '" loading="lazy">' : '';
$line = TpScaffold::line($row);
$name = '<' . $tag . '><a href="' . $e($row->link) . '">' . $e($row->title) . '</a></' . $tag . '>';
?>
<?php if ($row->kind === 'job') : ?>
<article class="sf-card is-job"><?php echo $name; ?><p><?php echo $e($row->intro); ?></p><p class="sf-card__foot"><span><?php echo $e($row->shift); ?></span><span><?php echo $e($row->place); ?></span></p><p class="sf-card__pay"><b><?php echo $e($row->pay); ?></b></p></article>
<?php elseif ($row->kind === 'bridge') : ?>
<article class="sf-card is-bridge<?php echo !empty($scale) ? ' is-scaled' : ''; ?>">
    <div class="sf-card__pic"><?php echo TpScaffold::elevation($row->type, $row->span, 0, (float) ($scale ?? 0)); ?></div>
    <div class="sf-card__say"><?php echo $name; ?><p class="sf-card__foot"><b><?php echo $e($line); ?></b> <span><?php echo $e($row->over); ?></span></p></div><?php echo TpScaffold::heart($row); ?>
</article>
<?php else : ?>
<article class="sf-card is-<?php echo $row->kind ?: 'plain'; ?>">
    <?php if ($row->kind === 'room' && $row->key !== '') : ?><div class="sf-card__pic"><?php echo TpScaffold::halves($row->key); ?><?php echo TpScaffold::heart($row); ?></div>
    <?php elseif ($img !== '') : ?><div class="sf-card__pic"><?php echo $img; ?><?php echo $row->kind ? TpScaffold::heart($row) : ''; ?></div><?php endif; ?>
    <div class="sf-card__say">
        <?php echo $name; ?>
        <p class="sf-card__intro"><?php echo $e($row->intro); ?></p>
        <?php if ($line !== '') : ?><p class="sf-card__foot"><b><?php echo $e($line); ?></b></p><?php endif; ?>
        <?php if ($row->kind === 'building') { echo TpScaffold::bars($row->model); } ?>
    </div>
</article>
<?php endif; ?>
