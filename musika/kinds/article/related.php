<?php
/**
 * Musika, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined("_JEXEC") or die;

use Joomla\CMS\Language\Text;

/** @var object $row  The article */
$e = static fn ($v) => TplMusikaKinds::esc($v);
?>
<?php
$list = [];
if ($row->kind === 'artist') {
    // Everything that names this artist: the newest record in full, older ones as sleeves, then the dates
    $list  = TplMusikaKinds::releases(['artist' => $row->title, 'exclude' => [$row->id]]);
    $title = Text::_('TPL_MUSIKA_EARLIER');
    $dates = TplMusikaKinds::events(['artist' => $row->title, 'limit' => 6]);
    if ($list) {
        echo '<div class="tb-bleed">' . TplMusikaKinds::widget('record', ['item' => array_shift($list), 'button' => Text::_('TPL_MUSIKA_OPEN_RECORD')]) . '</div>';
    }
} else {
    foreach (TplMusikaKinds::releases(['exclude' => [$row->id], 'order' => 'released']) as $other) {
        if ($other->catno !== '') {
            $list[] = $other;
        }
    }
    // Same genre first, then the closest in time
    usort($list, static fn ($a, $b) => ($b->catid == $row->catid) <=> ($a->catid == $row->catid) ?: abs(strtotime($a->created) - strtotime($row->created)) <=> abs(strtotime($b->created) - strtotime($row->created)));
    $list  = array_slice($list, 0, 4);
    $title = Text::_('TPL_MUSIKA_RELATED');
}
?>
<?php if ($list) : ?>
<section class="tb-more"><h2><?php echo $e($title); ?></h2><div class="tb-wall"><?php foreach ($list as $other) { echo TplMusikaKinds::part('release', ['item' => $other]); } ?></div></section>
<?php endif; ?>
<?php if (!empty($dates)) : TplMusikaKinds::script('events'); ?>
<section class="tb-more tb-events tb-events--list"><h2><?php echo $e(Text::_('TPL_MUSIKA_ON_STAGE')); ?></h2><ol class="tb-events__list"><?php foreach ($dates as $date) { echo TplMusikaKinds::widget('event', ['item' => $date, 'layout' => 'list']); } ?></ol></section>
<?php endif; ?>
