<?php
/**
 * Eventory, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

/** @var object $row  The article */
$e = static fn ($v) => TplEventoryKinds::esc($v);
$event = $row->kind === 'session' ? TplEventoryKinds::eventOf($row) : null;
?>
<header class="ev-title">
    <?php if ($event) : ?><p class="ev-title__up"><a href="<?php echo $e($event->link); ?>"><?php echo $e($event->title); ?></a></p><?php endif; ?>
    <h1><?php echo $e($row->title); ?></h1>
    <p class="ev-title__line"><?php echo $e($row->kind === 'event' ? TplEventoryKinds::range($row->from, $row->last) . ($row->city ? ', ' . $row->city : '') : TplEventoryKinds::date($row->from, 'l j F') . ', ' . $row->start . ($row->end ? ' – ' . $row->end : '')); ?></p>
</header>
<?php echo $this->item->event->afterDisplayTitle; ?>
