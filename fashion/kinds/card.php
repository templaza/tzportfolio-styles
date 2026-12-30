<?php
/**
 * Fashion, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** One coat, look, model or pair of jeans in a list */
/** @var array $displayData item, heading */
$row = $displayData['item'];
$tag = in_array($displayData['heading'] ?? '', ['h2', 'h3', 'h4', 'h5'], true) ? $displayData['heading'] : 'h3';
$e   = static fn ($v) => TplFashionKinds::esc($v);
$pic = TplFashionKinds::image($row->media, 'l');
[$w, $h] = $pic && ($size = @getimagesize(JPATH_ROOT . '/' . $pic)) ? $size : [600, 760];
?>
<article class="fa-card is-<?php echo $row->kind ?: 'plain'; ?>">
    <?php if ($pic) : ?><div class="fa-card__pic"<?php echo $row->kind === 'coat' && $row->swatch ? ' style="--cloth:url(' . $e($row->swatch) . ')"' : ''; ?>><?php if ($row->kind === 'look') : ?><b class="fa-card__no<?php echo $row->no > 9 ? ' is-two' : ''; ?>" aria-hidden="true"><?php echo $row->no; ?></b><?php endif; ?><img src="<?php echo $e(TplFashionKinds::url($pic)); ?>" alt="" width="<?php echo $w; ?>" height="<?php echo $h; ?>" loading="lazy"<?php echo $row->kind === 'look' && !$row->whole ? ' class="is-half"' : ''; ?>><?php echo TplFashionKinds::heart($row); ?></div><?php endif; ?>
    <div class="fa-card__say">
        <<?php echo $tag; ?>><a href="<?php echo $e($row->link); ?>"><?php echo $e($row->title); ?></a></<?php echo $tag; ?>>
        <?php if ($row->kind === 'coat') : ?>
        <p><?php echo $e($row->weave); ?></p><p class="fa-card__foot"><b><?php echo $e(TplFashionKinds::money($row->price)); ?></b> <span><?php echo $e(Text::sprintf('TPL_FASHION_N_HOURS', $row->hours)); ?></span></p>
        <?php elseif ($row->kind === 'look') : ?>
        <p><?php echo $e(Text::sprintf('TPL_FASHION_BY', $row->by)); ?></p>
        <?php elseif ($row->kind === 'model') : ?>
        <p><?php echo $e(Text::sprintf('TPL_FASHION_CM_SHOE', $row->height, $row->shoe)); ?></p><p><?php echo $e(Text::sprintf('TPL_FASHION_LIVES', $row->base)); ?></p>
        <?php elseif ($row->kind === 'jeans') : ?>
        <p><?php echo $e($row->fit . ($row->rise !== '' ? ', ' . mb_strtolower(Text::sprintf('TPL_FASHION_WAIST', $row->rise)) : '')); ?></p><p class="fa-card__foot"><b><?php echo $e(TplFashionKinds::money($row->price)); ?></b> <span><?php echo $e($row->colour); ?></span></p>
        <?php else : ?><p><?php echo $e($row->intro); ?></p><?php endif; ?>
    </div>
</article>
