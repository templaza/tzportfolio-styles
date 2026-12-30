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
$event = $row->kind === 'event' ? $row : TplEventoryKinds::eventOf($row);
$list  = $event ? TplEventoryKinds::programme($event) : [];
if ($row->kind === 'session') {
    $list = array_values(array_filter($list, static fn ($s) => $s->id !== $row->id && $s->to > $row->from));
    $list = array_slice($list, 0, 4);
}
?>
<?php if ($list) : ?>
<section class="ev-more ev-more--prog"><h2><?php echo Text::_($row->kind === 'event' ? 'TPL_EVENTORY_PROGRAMME' : 'TPL_EVENTORY_MORE_SESSIONS'); ?></h2><?php echo TplEventoryKinds::widget('programme', ['id' => 'evp-more', 'sessions' => $list, 'layout' => 'list', 'tracks' => [], 'filter' => 0, 'event' => $event->title, 'place' => $event->address, 'sunset' => '', 'sunrise' => '']); ?></section>
<?php endif; ?>
<?php if ($row->kind === 'event' && ($next = TplEventoryKinds::events(['exclude' => [$row->id], 'limit' => 3]))) : ?>
<section class="ev-more"><h2><?php echo Text::_('TPL_EVENTORY_MORE_EVENTS'); ?></h2><div class="ev-cards"><?php foreach ($next as $x) { echo TplEventoryKinds::part('event', ['item' => $x]); } ?></div></section>
<?php endif; ?>
