<?php
/**
 * Syllabus, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** The facts of a programme or a subject, and the buttons that go with it */
require_once JPATH_SITE . '/components/com_tz_portfolio/styles/syllabus/helper.php';
TpSyllabus::load();
$row = TpSyllabus::item((int) $this->item->id);
if (!$row || !$row->kind) {
    include JPATH_SITE . '/components/com_tz_portfolio/tmpl/article/default_extrafields.php';

    return;
}
$e    = static fn ($v) => TpSyllabus::esc($v);
$t    = static fn (string $k) => Text::_('TPL_SYLLABUS_' . $k);
$rows = [];
$add  = static function (string $key, $value, string $unit = '') use (&$rows, $t, $e) { if (trim((string) $value) !== '' && (string) $value !== '0') { $rows[] = [$t($key), $e($value . $unit)]; } };
if ($row->kind === 'programme') {
    $add('F_DEGREE', $row->degree);
    $add('F_YEARS', $row->years);
    $add('F_START', $row->start);
    $add('F_LANG', $row->lang);
    $add('F_PLACES', $row->places);
    $add('F_ENTRY', $row->entry);
    $add($row->graduate ? 'F_FEE_ALL' : 'F_FEE', $row->fee ? TpSyllabus::money($row->fee) : '');
    $add('F_UNTIL', $row->until !== '' && ($time = strtotime($row->until)) ? HTMLHelper::_('date', gmdate('Y-m-d', $time), Text::_('DATE_FORMAT_LC3'), 'UTC') : $row->until);
} else {
    $add('F_QUARTER', $row->quarter);
    $add('F_BLOCK', $row->block);
    $add('F_HOURS', $row->hours);
    $add('F_TEACHER', $row->teacher);
    $add('F_LEADS', $row->leads);
    $add('F_BRING', $row->bring);
}
$go    = TpSyllabus::links($row);
$heart = TpSyllabus::heart($row);
$own   = TpSyllabus::ownFields();
// Fields that somebody has added to the group are listed below the known ones
foreach (!empty($this->item->extrafields) ? $this->item->extrafields : [] as $field) {
    if (!in_array((int) preg_replace('/^.*\D/', '', (string) $field->getId()), $own, true) && trim(strip_tags($value = (string) $field->getListing(), '<img>')) !== '') {
        $rows[] = [$e($field->getTitle()), $value];
    }
}
?>
<div class="sy-facts">
    <?php if ($rows) : ?><dl><?php foreach ($rows as [$name, $value]) : ?><div><dt><?php echo $name; ?></dt><dd><?php echo $value; ?></dd></div><?php endforeach; ?></dl><?php endif; ?>
    <?php if ($go || $heart !== '') : ?><div class="sy-facts__go"><?php foreach ($go as $i => [$url, $label, $note]) : ?><a class="btn btn-<?php echo $i ? 'secondary' : 'primary'; ?>" href="<?php echo $e($url); ?>"<?php echo $note !== '' ? ' data-astroid-form-note="' . $e($note) . '"' : ''; ?>><?php echo $e($label); ?></a><?php endforeach; ?><?php echo $heart; ?></div><?php endif; ?>
</div>
