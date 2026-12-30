<?php
/**
 * Scaffold, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** The facts of a building, a room, a bridge or a job, and the buttons that go with it */
require_once JPATH_SITE . '/components/com_tz_portfolio/styles/scaffold/helper.php';
TpScaffold::load();
$row = TpScaffold::item((int) $this->item->id);
if (!$row || !$row->kind) {
    include JPATH_SITE . '/components/com_tz_portfolio/tmpl/article/default_extrafields.php';

    return;
}
$e    = static fn ($v) => TpScaffold::esc($v);
$t    = static fn (string $k) => Text::_('TPL_SCAFFOLD_' . $k);
$rows = [];
$add  = static function (string $key, $value, string $unit = '') use (&$rows, $t, $e) { if (trim((string) $value) !== '' && (string) $value !== '0') { $rows[] = [$t($key), $e($value . $unit)]; } };
switch ($row->kind) {
    case 'building':
        $add('F_USE', $row->use);
        $add('F_PLACE', $row->place);
        $add('F_AREA', $row->area);
        $add('F_FRAME', $row->frame);
        $add('F_SKIN', $row->skin);
        $add('F_WEEKS', $row->weeks);
        $add('F_COST', $row->cost);
        $add('F_YEAR', $row->year);
        break;
    case 'room':
        $add('F_FROM', $row->from ? TpScaffold::money($row->from) : '');
        $add('F_WEEKS', $row->weeks);
        $add('F_DUST', $row->dust);
        $add('F_FIRST', $row->first);
        break;
    case 'bridge':
        $add('F_KIND', $t('KIND_' . strtoupper($row->type)));
        $add('F_SPAN', number_format($row->span, 0, '.', ','), ' m');
        $add('F_RISE', $row->rise, ' m');
        $add('F_OVER', $row->over);
        $add('F_PLACE', $row->place);
        $add('F_CARRIES', $row->carries);
        $add('F_STEEL', $row->steel);
        $add('F_YEAR', $row->year);
        break;
    default:
        $add('F_PAY', $row->pay);
        $add('F_SHIFT', $row->shift);
        $add('F_PLACE', $row->place);
        $add('F_UNTIL', $row->until !== '' && ($time = strtotime($row->until)) ? HTMLHelper::_('date', gmdate('Y-m-d', $time), 'j F Y', 'UTC') : $row->until);
}
$go    = TpScaffold::links($row);
$heart = $row->kind === 'job' ? '' : TpScaffold::heart($row);
$own   = TpScaffold::ownFields();
// Fields that somebody has added to the group are listed below the known ones
foreach (!empty($this->item->extrafields) ? $this->item->extrafields : [] as $field) {
    if (!in_array((int) preg_replace('/^.*\D/', '', (string) $field->getId()), $own, true) && trim(strip_tags($value = (string) $field->getListing(), '<img>')) !== '') {
        $rows[] = [$e($field->getTitle()), $value];
    }
}
?>
<div class="sf-facts">
    <?php if ($rows) : ?><dl><?php foreach ($rows as [$name, $value]) : ?><div><dt><?php echo $name; ?></dt><dd><?php echo $value; ?></dd></div><?php endforeach; ?></dl><?php endif; ?>
    <?php if ($go || $heart !== '') : ?><div class="sf-facts__go"><?php foreach ($go as $i => [$url, $label]) : ?><a class="btn btn-<?php echo $i ? 'secondary' : 'primary'; ?>" href="<?php echo $e($url); ?>"><?php echo $e($label); ?></a><?php endforeach; ?><?php echo $heart; ?></div><?php endif; ?>
</div>
