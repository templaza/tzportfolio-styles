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

/** The facts of a dish, a bowl, a room or a class, and the button that goes with it */
$e    = static fn ($v) => TplFoodzKinds::esc($v);
$t    = static fn (string $k) => Text::_('TPL_FOODZ_' . $k);
$rows = [];
$add  = static function (string $key, $value) use (&$rows, $t, $e) { if (trim((string) $value) !== '') { $rows[] = [$t($key), $e($value)]; } };
$go   = ['', ''];
if ($row->kind === 'dish') {
    $add('DRINK', $row->drink);
    $add('ORIGIN', $row->origin);
    $add('CUTLERY', $row->fields['fz_tool'] ?? '');
    $go = [TplFoodzKinds::pageLink('chairs'), $t('KEEP_CHAIR')];
} elseif ($row->kind === 'street') {
    $rows[] = [$t('HEAT'), $e($t('HEAT_' . $row->heat))];
    $go = [TplFoodzKinds::pageLink('bowl'), $t('BUILD_OWN')];
} elseif ($row->kind === 'room') {
    $add('SIZE', $row->size !== '' ? $row->size . ' m²' : '');
    $add('FLOOR', $row->floor);
    $add('BED', $row->bed);
    $add('SLEEPS', $row->sleeps);
    $add('VIEW', $row->view);
    $go = [TplFoodzKinds::ask(Text::sprintf('TPL_FOODZ_ROOM_ORDER', $row->title)), $t('ASK_ROOM')];
} else {
    $add('HOURS', $row->hours);
    $add('WHERE', $row->place);
    if ($row->left !== null) { $add('PLACES', $row->left > 0 ? Text::sprintf('TPL_FOODZ_N_OF_N', $row->left, $row->places) : $t('NO_PLACE')); }
    $go = [$row->past ? '' : TplFoodzKinds::ask(Text::sprintf('TPL_FOODZ_CLASS_ORDER', $row->title) . ';' . TplFoodzKinds::date($row->from, 'l j F Y') . ', ' . $row->start), $t($row->left === 0 ? 'WAIT' : 'JOIN')];
}
$own = TplFoodzKinds::ownFields();
// Fields that somebody has added to the group are listed below the known ones
foreach (!empty($this->item->extrafields) ? $this->item->extrafields : [] as $field) {
    if (!in_array((int) preg_replace('/^.*\D/', '', (string) $field->getId()), $own, true) && trim(strip_tags($value = (string) $field->getListing(), '<img>')) !== '') {
        $rows[] = [$e($field->getTitle()), $value];
    }
}
// The next nights of a room: free or taken
$nights = [];
if ($row->kind === 'room') {
    for ($i = 0; $i < 21; $i++) { $day = TplFoodzKinds::today($i); $nights[] = [strtotime($day . ' 12:00:00 UTC'), TplFoodzKinds::within($day, $row->taken)]; }
}
$per = ['room' => 'PER_NIGHT', 'class' => 'PER_PERSON'][$row->kind] ?? '';
?>
<div class="fz-facts">
    <?php if ($row->price !== null) : ?><p class="fz-facts__price"><b><?php echo $e(TplFoodzKinds::money($row->price)); ?></b><?php echo $per ? ' ' . $e($t($per)) : ''; ?></p><?php endif; ?>
    <?php if ($rows) : ?><dl><?php foreach ($rows as [$name, $value]) : ?><div><dt><?php echo $name; ?></dt><dd><?php echo $value; ?></dd></div><?php endforeach; ?></dl><?php endif; ?>
    <?php if ($row->allergens || $row->diet) : ?><p class="fz-facts__al fz-card" data-fz-has="<?php echo $e(implode('|', $row->allergens)); ?>" data-fz-diet="<?php echo $e(implode('|', $row->diet)); ?>"><?php if ($row->diet) : ?><b><?php echo $e(TplFoodzKinds::word(in_array('Vegan', $row->diet, true) ? 'Vegan' : 'Vegetarian')); ?>.</b> <?php endif; ?><?php echo $e(Text::sprintf('TPL_FOODZ_CANNOT_HAS', implode(', ', array_map(static fn ($a) => mb_strtolower(TplFoodzKinds::word($a)), $row->allergens)))); ?></p><?php endif; ?>
    <?php if ($nights) : ?><div class="fz-nights"><p id="fz-nights"><?php echo $e($t('NIGHTS')); ?></p><ol aria-labelledby="fz-nights"><?php foreach ($nights as [$time, $off]) : ?><li class="<?php echo $off ? 'is-shut' : 'is-open'; ?>"><b><?php echo $e(TplFoodzKinds::date($time, 'j')); ?></b><span><?php echo $e(TplFoodzKinds::date($time, 'D')); ?></span><span class="visually-hidden"><?php echo $e($t($off ? 'SEAT_TAKEN' : 'SEAT_FREE')); ?></span></li><?php endforeach; ?></ol></div><?php endif; ?>
    <?php if ($go[0] !== '') : ?><div class="fz-facts__go"><a class="btn btn-primary" href="<?php echo $e($go[0]); ?>"><?php echo $e($go[1]); ?></a><?php echo TplFoodzKinds::heart($row); ?></div><?php endif; ?>
</div>
