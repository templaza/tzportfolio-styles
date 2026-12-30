<?php
/**
 * Musika, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined("_JEXEC") or die;

/** @var object $row  The article */
$e = static fn ($v) => TplMusikaKinds::esc($v);
?>
<header class="tb-title">
    <?php if ($row->kind === 'release') : ?>
    <p class="tb-crate__no"><span><?php echo $e($row->catno); ?></span><span><?php echo $e($row->category); ?></span><span><?php echo $e($row->year); ?></span></p>
    <?php endif; ?>
    <h1><?php echo $e($row->title); ?></h1>
    <p class="tb-title__by"><?php
    if ($row->kind === 'release') {
        // The artist page is the article with the name of the artist
        $page = current(array_filter(TplMusikaKinds::articles(['title' => $row->artist]), static fn ($a) => isset($a->fields['tb_role']))) ?: null;
        echo $page ? '<a href="' . $e($page->link) . '">' . $e($row->artist) . '</a>' : $e($row->artist);
    } else {
        echo $e($row->fields['tb_role'] ?? '');
    }
    ?></p>
</header>
<?php echo $this->item->event->afterDisplayTitle; ?>
