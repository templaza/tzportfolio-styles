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

/** The facts of a coat, a look, a model or a pair of jeans, and the button that goes with it */
$e    = static fn ($v) => TplFashionKinds::esc($v);
$t    = static fn (string $k) => Text::_('TPL_FASHION_' . $k);
$rows = [];
$add  = static function (string $key, $value, string $unit = '') use (&$rows, $t, $e) { if (trim((string) $value) !== '') { $rows[] = [$t($key), $e($value . $unit)]; } };
$go   = ['', ''];
if ($row->kind === 'coat') {
    $add('F_CLOTH', $row->weave . ($row->weight !== '' ? ', ' . $row->weight . ' g/m²' : ''));
    $add('F_LINING', $row->lining);
    $add('F_BUTTONS', $row->buttons);
    $add('F_HOURS', $row->hours !== '' ? Text::sprintf('TPL_FASHION_N_HOURS_WORK', $row->hours) : '');
    if ($page = TplFashionKinds::pageLink('order')) { $go = [$page . (str_contains($page, '?') ? '&' : '?') . 'cloth=' . rawurlencode(strtolower($row->cloth)), $t('ORDER_THIS')]; }
} elseif ($row->kind === 'look') {
    if ($row->worn !== '') { $m = TplFashionKinds::named('model', $row->worn); $rows[] = [$t('F_WORN'), $m ? '<a href="' . $e($m->link) . '">' . $e($row->worn) . '</a>' : $e($row->worn)]; }
    $add('F_FABRIC', $row->fabric);
    $add('F_EXIT', $row->exit);
    $go = [TplFashionKinds::ask(Text::sprintf('TPL_FASHION_LOOK_ORDER', $row->no, $row->title)), $t('WANT_LOOK')];
} elseif ($row->kind === 'model') {
    $add('F_HEIGHT', $row->height, ' cm');
    $add('F_SHOE', $row->shoe);
    $add('F_WALK', $row->walk);
    $add('F_SINCE', $row->since);
    $go = [TplFashionKinds::ask(Text::sprintf('TPL_FASHION_BOOK_ORDER', $row->title)), $t('BOOK')];
} else {
    $add('F_WAIST', $row->rise);
    $add('F_DENIM', $row->oz, ' oz');
    $add('F_COLOUR', $row->colour);
    $go = [TplFashionKinds::ask($row->title), $t('KEEP_PAIR')];
}
$own = TplFashionKinds::ownFields();
// Fields that somebody has added to the group are listed below the known ones
foreach (!empty($this->item->extrafields) ? $this->item->extrafields : [] as $field) {
    if (!in_array((int) preg_replace('/^.*\D/', '', (string) $field->getId()), $own, true) && trim(strip_tags($value = (string) $field->getListing(), '<img>')) !== '') {
        $rows[] = [$e($field->getTitle()), $value];
    }
}
// "28 to 40" becomes the sizes that are on the shelf
$sizes = [];
if ($row->kind === 'jeans' && preg_match('/^(\d+)\s*(?:to|-|–)\s*(\d+)$/', $row->sizes, $m)) {
    foreach (range((int) $m[1], (int) $m[2]) as $n) { if ($n <= 34 || $n % 2 === 0) { $sizes[] = $n; } }
} elseif ($row->kind === 'jeans' && $row->sizes !== '') {
    $sizes = $row->sizes === 'XS to XXL' ? ['XS', 'S', 'M', 'L', 'XL', 'XXL'] : array_filter(array_map('trim', explode(',', $row->sizes)), 'strlen');
}
$worn = $row->kind === 'model' ? array_filter(TplFashionKinds::looks(), static fn ($l) => $l->worn === $row->title) : [];
?>
<div class="fa-facts">
    <?php if ($row->price !== null) : ?><p class="fa-facts__price"><b><?php echo $e(TplFashionKinds::money($row->price)); ?></b></p><?php endif; ?>
    <?php if ($rows) : ?><dl><?php foreach ($rows as [$name, $value]) : ?><div><dt><?php echo $name; ?></dt><dd><?php echo $value; ?></dd></div><?php endforeach; ?></dl><?php endif; ?>
    <?php if ($sizes) : ?><fieldset class="fa-sizes" data-fa-sizes="<?php echo $e(Text::_('TPL_FASHION_SIZE_ORDER')); ?>"><legend><?php echo $t('F_SIZE'); ?></legend><div><?php foreach ($sizes as $i => $n) : ?><label><input type="radio" name="fa-size" value="<?php echo $e($n); ?>"><span><?php echo $e($n); ?></span></label><?php endforeach; ?></div></fieldset><?php endif; ?>
    <?php if ($go[0] !== '') : ?><div class="fa-facts__go"><a class="btn btn-primary" data-fa-go="<?php echo $e($row->title); ?>" href="<?php echo $e($go[0]); ?>"><?php echo $e($go[1]); ?></a><?php if ($row->kind === 'model') : ?><button type="button" class="btn btn-secondary" data-fa-print><?php echo $t('PRINT_CARD'); ?></button><?php endif; ?><?php echo TplFashionKinds::heart($row); ?></div><?php endif; ?>
    <?php if ($worn) : ?><div class="fa-worn"><h2><?php echo $t('WALKS_IN'); ?></h2><ul><?php foreach ($worn as $l) : ?><li><a href="<?php echo $e($l->link); ?>"><img src="<?php echo $e(TplFashionKinds::url(TplFashionKinds::image($l->media, 'm'))); ?>" alt="" loading="lazy"><span><?php echo $e(Text::sprintf('TPL_FASHION_LOOK_N', $l->no)); ?></span></a></li><?php endforeach; ?></ul></div><?php endif; ?>
</div>
