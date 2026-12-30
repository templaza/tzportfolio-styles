<?php
/**
 * New Age, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var object $row  The article */
$e = static fn ($v) => TplNewageKinds::esc($v);
$t = static fn (string $k) => Text::_('TPL_NEWAGE_' . $k);
[$w, $h] = $row->image ? (@getimagesize(JPATH_ROOT . '/' . $row->image) ?: [900, 1125]) : [0, 0];
$img = $row->image ? '<img src="' . $e(TplNewageKinds::url($row->image)) . '" alt="' . $e($row->title) . '" width="' . $w . '" height="' . $h . '" fetchpriority="high">' : '';
if ($row->kind === 'pot') : // turns in the hand, and tries on other glazes
    TplNewageKinds::script('pot');
    TplNewageKinds::script('shelf');
    ?>
<div class="na-turn" data-na-turn="<?php echo $e(json_encode(['shape' => $row->shape, 'glaze' => $row->glaze, 'motif' => $row->motif])); ?>">
    <div class="na-turn__stage"><?php echo $img; ?><canvas tabindex="0" role="img" aria-label="<?php echo $e(Text::sprintf('TPL_NEWAGE_TURN_IT', $row->title)); ?>"></canvas></div>
    <fieldset class="na-swatches"><legend><?php echo $t('OTHER_GLAZE'); ?></legend><div><?php foreach (array_slice(TplNewageKinds::GLAZES, 1) as $g) : ?><label title="<?php echo $e($t('GLAZE_' . strtoupper($g))); ?>"><input type="radio" name="na-glaze" value="<?php echo $g; ?>" data-name="<?php echo $e($t('GLAZE_' . strtoupper($g))); ?>"<?php echo $g === $row->glaze ? ' checked' : ''; ?>><i class="is-<?php echo $g; ?>"></i><span class="visually-hidden"><?php echo $e($t('GLAZE_' . strtoupper($g))); ?></span></label><?php endforeach; ?></div></fieldset>
</div>
<?php elseif ($row->kind === 'print' && $row->src !== '') : // the blocks can be taken off the sheet one by one
    TplNewageKinds::script('press');
    TplNewageKinds::script('blocks');
    ?>
<div class="na-sheet<?php echo $h > $w ? ' is-tall' : ''; ?>" data-na-layers="<?php echo $e(json_encode(['src' => $row->src, 'ink' => ['white' => $t('INK_WHITE'), 'yellow' => $t('INK_YELLOW'), 'red' => $t('INK_RED'), 'green' => $t('INK_GREEN'), 'black' => $t('INK_BLACK')]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)); ?>">
    <div class="na-sheet__paper"><?php echo $img; ?></div>
    <fieldset class="na-sheet__blocks" hidden><legend><?php echo $t('LIFT_BLOCKS'); ?></legend><div></div></fieldset>
</div>
<?php elseif ($img !== '') : ?>
<div class="na-scene"><?php echo $img; ?><?php if ($row->kind === 'village') : ?><i class="na-scene__load"><img src="<?php echo $e($row->src); ?>" alt="" width="160" height="160"></i><?php endif; ?></div>
<?php endif; ?>
