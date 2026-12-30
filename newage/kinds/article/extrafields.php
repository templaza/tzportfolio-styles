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

/** The facts of a pot, a print or a village, and the buttons that go with it */
$e    = static fn ($v) => TplNewageKinds::esc($v);
$t    = static fn (string $k) => Text::_('TPL_NEWAGE_' . $k);
$rows = [];
$add  = static function (string $key, $value, string $unit = '') use (&$rows, $t, $e) { if (trim((string) $value) !== '') { $rows[] = [$t($key), $e($value . $unit)]; } };
$go   = [];
$page = static fn (string $layout, string $extra = '') => ($url = TplNewageKinds::pageLink($layout)) === '' ? '' : $url . $extra;
if ($row->kind === 'pot') {
    $add('F_HEIGHT', $row->height, ' cm');
    $add('F_GLAZE', $t('GLAZE_' . strtoupper($row->glaze)));
    $add('F_MOTIF', $row->motif !== 'none' ? $t('MOTIF_' . strtoupper($row->motif)) : '');
    $add('F_FIRE', $row->fire, ' °C');
    $go = [[TplNewageKinds::ask($row->title), $t('WANT_POT')], [$page('throw', '#p=' . implode('~', array_map('rawurlencode', [str_replace(' ', '+', $row->shape), $row->glaze, $row->motif]))), $t('LIKE_THIS')]];
} elseif ($row->kind === 'print') {
    $add('F_WISH', $row->wish);
    $add('F_SIZE', $row->size);
    $add('F_BLOCKS', $row->blocks);
    $url = $page('card');
    $go  = [[TplNewageKinds::ask($row->title), $t('WANT_PRINT')], [$url === '' ? '' : $url . (str_contains($url, '?') ? '&' : '?') . 'print=' . rawurlencode($row->block), $t('PRINT_YOURSELF')]];
} else {
    $add('F_CRAFT', $row->craft);
    $add('F_PROVINCE', $row->province);
    $add('F_SINCE', $row->since);
    $add('F_DAYS', $row->days);
    $add('F_STAY', $row->stay);
    $go = [[$page('ride'), $t('PUT_ON_RIDE')], [TplNewageKinds::ask(Text::sprintf('TPL_NEWAGE_VISIT', $row->title)), $t('ASK_VISIT')]];
}
$go  = array_values(array_filter($go, static fn ($g) => $g[0] !== ''));
$own = TplNewageKinds::ownFields();
// Fields that somebody has added to the group are listed below the known ones
foreach (!empty($this->item->extrafields) ? $this->item->extrafields : [] as $field) {
    if (!in_array((int) preg_replace('/^.*\D/', '', (string) $field->getId()), $own, true) && trim(strip_tags($value = (string) $field->getListing(), '<img>')) !== '') {
        $rows[] = [$e($field->getTitle()), $value];
    }
}
?>
<div class="na-facts">
    <?php if ($row->price !== null && $row->kind !== 'village') : ?><p class="na-facts__price"><b><?php echo $e(TplNewageKinds::money($row->price)); ?></b></p><?php endif; ?>
    <?php if ($rows) : ?><dl><?php foreach ($rows as [$name, $value]) : ?><div><dt><?php echo $name; ?></dt><dd><?php echo $value; ?></dd></div><?php endforeach; ?></dl><?php endif; ?>
    <?php if ($go) : ?><div class="na-facts__go"><?php foreach ($go as $i => [$url, $label]) : ?><a class="btn btn-<?php echo $i ? 'secondary' : 'primary'; ?>"<?php echo $i ? '' : ' data-na-go="' . $e($row->title) . '"'; ?> href="<?php echo $e($url); ?>"><?php echo $e($label); ?></a><?php endforeach; ?><?php echo TplNewageKinds::heart($row); ?></div><?php endif; ?>
</div>
