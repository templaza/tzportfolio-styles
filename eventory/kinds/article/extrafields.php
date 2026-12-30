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

/** @var object $row  The article */
$e = static fn ($v) => TplEventoryKinds::esc($v);
$rows = [];
$plan = '';
if ($row->kind === 'event') {
    $rows[] = [Text::_('TPL_EVENTORY_WHEN'), $e(TplEventoryKinds::range($row->from, $row->last))];
    if ($row->hour) {
        $rows[] = [Text::_('TPL_EVENTORY_DOORS'), $e($row->hour)];
    }
    if ($row->address) {
        $rows[] = [Text::_('TPL_EVENTORY_WHERE'), $row->geo ? '<a href="https://www.openstreetmap.org/?mlat=' . $row->geo[0] . '&amp;mlon=' . $row->geo[1] . '#map=16/' . $row->geo[0] . '/' . $row->geo[1] . '" target="_blank" rel="noopener">' . $e($row->address) . '</a>' : $e($row->address)];
    }
    if ($row->price !== null) {
        $rows[] = [Text::_('TPL_EVENTORY_PRICE'), $e($row->price > 0 ? Text::sprintf('TPL_EVENTORY_FROM_X', TplEventoryKinds::money($row->price)) : TplEventoryKinds::money($row->price))];
    }
    $s = $row->past ? 'past' : str_replace(' ', '_', $row->status);
    if (in_array($s, ['few_left', 'sold_out', 'free_entry', 'cancelled', 'past'], true)) {
        $rows[] = [Text::_('TPL_EVENTORY_STATUS'), $e(Text::_('TPL_EVENTORY_STATUS_' . strtoupper($s)))];
    }
    $end  = $row->hour ? min($row->last + 86400, max($row->from + 4 * 3600, $row->last + 18 * 3600)) : $row->last + 86400;
    $plan = $e(json_encode(['id' => 'e' . $row->id, 't' => $row->title, 'u' => $row->link, 'a' => $row->from, 'b' => $end, 'r' => $row->venue, 'e' => '', 'p' => $row->address], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
} else {
    $event = TplEventoryKinds::eventOf($row);
    $rows  = array_filter([[Text::_('TPL_EVENTORY_TIME'), $e($row->start . ($row->end ? ' – ' . $row->end : ''))], [Text::_('TPL_EVENTORY_ROOM'), $e($row->room)], [Text::_('TPL_EVENTORY_TRACK'), $e($row->track)], $event ? [Text::_('TPL_EVENTORY_PART_OF'), '<a href="' . $e($event->link) . '">' . $e($event->title) . '</a>'] : ['', '']], static fn ($x) => $x[1] !== '');
    $plan  = TplEventoryKinds::pick($row, $event->title ?? '', $event->address ?? '');
}
$own = TplEventoryKinds::ownFields();
// Fields that somebody has added to the group are listed below the known ones
foreach (!empty($this->item->extrafields) ? $this->item->extrafields : [] as $field) {
    if (!in_array((int) preg_replace('/^.*\D/', '', (string) $field->getId()), $own, true) && trim(strip_tags($value = (string) $field->getListing(), '<img>')) !== '') {
        $rows[] = [$e($field->getTitle()), $value];
    }
}
?>
<aside class="ev-facts">
    <dl><?php foreach ($rows as [$name, $value]) : ?><div><dt><?php echo $name; ?></dt><dd><?php echo $value; ?></dd></div><?php endforeach; ?></dl>
    <?php if ($row->kind === 'event' && $row->tickets !== '' && $row->buyable) : ?><p><a class="btn ev-facts__go" href="<?php echo $e($row->tickets); ?>"><?php echo Text::_('TPL_EVENTORY_GET_TICKETS'); ?></a></p><?php endif; ?>
    <p class="ev-facts__plan"><button type="button" class="ev-pick ev-pick--text" data-ev-pick="<?php echo $plan; ?>" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path class="on" d="M12 5v14M5 12h14"/><path class="off" d="m5 12.5 4.6 4.6L19 7.4"/></svg><?php echo Text::_('TPL_EVENTORY_PLAN'); ?></button></p>
</aside>
