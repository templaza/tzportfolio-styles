<?php
/**
 * Foodz, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

/** The page of a dish, a bowl, a room or a class. What is on it and in which order is set in the layout builder of TZ Portfolio. */
TplFoodzKinds::script('foodz');
TplFoodzKinds::page('is-' . $row->kind);
?>
<div class="fz-item fz-item--<?php echo $row->kind; ?> <?php echo $this->escape($this->pageclass_sfx); ?>">
    <?php echo $this->generateLayout; ?>
    <script type="application/ld+json"><?php echo json_encode(TplFoodzKinds::schema($row), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); ?></script>
</div>
