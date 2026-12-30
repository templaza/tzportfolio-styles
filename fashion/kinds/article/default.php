<?php
/**
 * Fashion, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

/** The page of a coat, a look, a model or a pair of jeans. What is on it and in which order is set in the layout builder of TZ Portfolio. */
TplFashionKinds::script('fashion');
TplFashionKinds::page('is-' . $row->kind);
?>
<div class="fa-item fa-item--<?php echo $row->kind; ?> <?php echo $this->escape($this->pageclass_sfx); ?>">
    <?php echo $this->generateLayout; ?>
    <script type="application/ld+json"><?php echo json_encode(TplFashionKinds::schema($row), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); ?></script>
</div>
