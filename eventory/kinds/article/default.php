<?php
/**
 * Eventory, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

/**
 * The page of an event or a session. What is shown and where is decided in TZ Portfolio > Layouts, this file only gives
 * the page its colour and tells search engines what it is.
 */
TplEventoryKinds::script('eventory');
TplEventoryKinds::page('is-' . $row->kind);
$from = $row->kind === 'event' ? $row : TplEventoryKinds::eventOf($row);
?>
<div class="ev-item ev-<?php echo $row->kind; ?> <?php echo $this->escape($this->pageclass_sfx); ?>"<?php echo TplEventoryKinds::hue($from->hue ?? 'green'); ?>>
    <?php echo $this->generateLayout; ?>
    <?php if ($row->kind === 'event') : ?><script type="application/ld+json"><?php echo json_encode(TplEventoryKinds::schema($row), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); ?></script><?php endif; ?>
</div>
