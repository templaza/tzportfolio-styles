<?php
/**
 * Foodz, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** One dish, bowl, room or class in a list */
/** @var array $displayData item, heading */
$row = $displayData['item'];
$tag = in_array($displayData['heading'] ?? '', ['h2', 'h3', 'h4', 'h5'], true) ? $displayData['heading'] : 'h3';
$e   = static fn ($v) => TplFoodzKinds::esc($v);
$pic = TplFoodzKinds::image($row->media, in_array($row->kind, ['dish', 'street'], true) ? 'l' : 'xl');
$disc = str_ends_with($pic, '.webp');
$bad = $row->allergens ? ' data-fz-has="' . $e(implode('|', $row->allergens)) . '" data-fz-diet="' . $e(implode('|', $row->diet)) . '"' : '';
?>
<article class="fz-card is-<?php echo $row->kind ?: 'plain'; ?><?php echo $disc ? ' is-disc' : ''; ?>"<?php echo $bad; ?>>
    <?php if ($pic) : ?><div class="fz-card__pic"><img src="<?php echo $e(TplFoodzKinds::url($pic)); ?>" alt="" width="<?php echo $disc ? 600 : 1200; ?>" height="<?php echo $disc ? 600 : 800; ?>" loading="lazy"><?php echo TplFoodzKinds::heart($row); ?></div><?php endif; ?>
    <div class="fz-card__say">
        <?php if ($row->kind === 'street') : ?><p class="fz-card__sign" lang="vi"><?php echo $e($row->sign); ?></p><?php endif; ?>
        <<?php echo $tag; ?>><a href="<?php echo $e($row->link); ?>"><?php echo $e($row->title); ?></a></<?php echo $tag; ?>>
        <?php if ($row->kind === 'room') : ?><p class="fz-card__wind"><?php echo $e($row->wind); ?></p><?php endif; ?>
        <?php if ($row->kind === 'class') : ?><p class="fz-card__when"><time datetime="<?php echo $e($row->date); ?>"><?php echo $e(TplFoodzKinds::date($row->from, 'l j F')); ?></time><?php echo $e(', ' . $row->start); ?></p><?php endif; ?>
        <p><?php echo $e($row->intro); ?></p>
        <p class="fz-card__foot">
            <?php if ($row->price !== null) : ?><b><?php echo $e(TplFoodzKinds::money($row->price)); ?></b><?php endif; ?>
            <?php if ($row->kind === 'room') : ?><span><?php echo $e($row->size); ?> m²</span><span><?php echo $e(Text::sprintf('TPL_FOODZ_SLEEPS_N', $row->sleeps)); ?></span>
            <?php elseif ($row->kind === 'class' && $row->left !== null) : ?><span<?php echo $row->left < 1 ? ' class="is-out"' : ''; ?>><?php echo $e($row->left > 1 ? Text::sprintf('TPL_FOODZ_N_PLACES', $row->left) : Text::_($row->left ? 'TPL_FOODZ_ONE_PLACE' : 'TPL_FOODZ_NO_PLACE')); ?></span>
            <?php elseif ($row->diet) : ?><span><?php echo $e(TplFoodzKinds::word(in_array('Vegan', $row->diet, true) ? 'Vegan' : 'Vegetarian')); ?></span><?php endif; ?>
            <?php if ($row->kind === 'street' && $row->heat) : ?><span class="fz-heat" role="img" aria-label="<?php echo $e(Text::_('TPL_FOODZ_HEAT_' . $row->heat)); ?>"><?php echo str_repeat('<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15.5 4.2c1.300.3 2.300-.6 3-1.900M9.200 7.600c3-2.600 7.800-2.200 9 .6 1.600 3.900-3.500 12.400-14.700 13.300 5.200-3 3.300-10.900 5.700-13.900z"/></svg>', $row->heat); ?></span><?php endif; ?>
        </p>
        <?php if ($row->allergens) : ?><p class="fz-card__why" hidden></p><?php endif; ?>
    </div>
</article>
