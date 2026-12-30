<?php
/**
 * Musika, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined("_JEXEC") or die;

use Joomla\CMS\Factory;

/**
 * The page of a release or an artist. What is shown and where is decided in TZ Portfolio > Layouts, this file only
 * gives the page the colours of the sleeve.
 */
TplMusikaKinds::script('musika');
if ($row->kind === 'release') {
    TplMusikaKinds::page('is-album');
    Factory::getApplication()->getDocument()->addStyleDeclaration('body.is-album{' . TplMusikaKinds::vars($row->palette) . '}');
}
$url  = Factory::getApplication()->getConfig()->get('sitename');
$data = $row->kind === 'release'
    ? ['@context' => 'https://schema.org', '@type' => 'MusicAlbum', 'name' => $row->title, 'byArtist' => ['@type' => 'MusicGroup', 'name' => $row->artist], 'datePublished' => substr($row->created, 0, 10), 'numTracks' => count($row->tracks), 'genre' => $row->category, 'recordLabel' => $url,
        'track' => array_map(static fn ($t, $i) => ['@type' => 'MusicRecording', 'position' => $i + 1, 'name' => $t['t']] + ($t['d'] ? ['duration' => 'PT' . (int) round($t['d']) . 'S'] : []), $row->tracks, array_keys($row->tracks))]
    : ['@context' => 'https://schema.org', '@type' => 'MusicGroup', 'name' => $row->title, 'genre' => $row->fields['tb_role'] ?? ''];
?>
<div class="tb-item tb-item--<?php echo $row->kind; ?><?php echo $row->kind === 'release' ? ' tb-album' : ''; ?> <?php echo $this->pageclass_sfx; ?>">
    <?php echo $this->generateLayout; ?>
    <script type="application/ld+json"><?php echo json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
</div>
