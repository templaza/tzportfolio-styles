<?php
/**
 * Eventory, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var array $displayData */
$x = $displayData['item'];
$h = $displayData['heading'] ?? 'h3';
$e = static fn ($v) => TplEventoryKinds::esc($v);
$m = TplEventoryKinds::date($x->from, 'Y-m') !== TplEventoryKinds::date($x->last, 'Y-m');
$d = TplEventoryKinds::date($x->from, 'j') . (TplEventoryKinds::date($x->last, 'Y-m-d') !== TplEventoryKinds::date($x->from, 'Y-m-d') ? '–' . TplEventoryKinds::date($x->last, 'j') : '');
$s = $x->past ? 'past' : str_replace(' ', '_', $x->status);
?>
<article class="ev-card" data-ev-cat="<?php echo (int) $x->catid; ?>"<?php echo TplEventoryKinds::hue($x->hue); ?>>
    <?php if ($x->image) : ?><div class="ev-card__pic"><img src="<?php echo $e(TplEventoryKinds::url($x->thumb ?: $x->image)); ?>" alt="" width="900" height="600" loading="lazy"><?php echo TplEventoryKinds::heart($x); ?></div><?php endif; ?>
    <div class="ev-card__sign">
        <p class="ev-card__date"><b><?php echo $e($d); ?></b> <?php echo $e(TplEventoryKinds::date($x->from, 'M') . ($m ? '–' . TplEventoryKinds::date($x->last, 'M') : '')); ?></p>
        <<?php echo $h; ?> class="ev-card__title"><a href="<?php echo $e($x->link); ?>"><?php echo $e($x->title); ?></a></<?php echo $h; ?>>
        <p class="ev-card__lead"><?php echo $e($x->lead); ?></p>
        <p class="ev-card__foot"><span><?php echo $e($x->city); ?></span><span><?php echo $e(in_array($s, ['few_left', 'sold_out', 'free_entry', 'cancelled', 'past'], true) ? Text::_('TPL_EVENTORY_STATUS_' . strtoupper($s)) : ($x->price !== null ? Text::sprintf('TPL_EVENTORY_FROM_X', TplEventoryKinds::money($x->price)) : '')); ?></span></p>
    </div>
</article>
