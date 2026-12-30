<?php
/**
 * Musika, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined("_JEXEC") or die;

/** Songs of the Music add-on, played by the player of the template so that the sound survives a change of page */
if (!$this->tracks) {
    return;
}
$row = TplMusikaKinds::item((int) (is_object($this->item ?? null) ? $this->item->id : ($this->article->id ?? 0)));
if (!$row || empty($row->tracks)) {
    // Video files and pages without a catalogue number keep the player of the add-on
    include JPATH_SITE . '/components/com_tz_portfolio/add-ons/content/music/tmpl/article/default.php';

    return;
}
TplMusikaKinds::script('musika');
echo TplMusikaKinds::part('tracks', ['item' => $row]);
?>
<noscript><ol><?php foreach ($row->tracks as $track) : ?><li><?php echo TplMusikaKinds::esc($track['t']); ?><br><audio controls preload="none" src="<?php echo TplMusikaKinds::esc($track['u']); ?>"></audio></li><?php endforeach; ?></ol></noscript>
