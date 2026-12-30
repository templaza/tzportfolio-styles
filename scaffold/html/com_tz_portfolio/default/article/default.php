<?php
/**
 * Scaffold, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

/** The page of a building, a room, a bridge or a job. What is on it and in which order is set in the layout builder of TZ Portfolio. */
require_once JPATH_SITE . '/components/com_tz_portfolio/styles/scaffold/helper.php';
TpScaffold::load();
$row = TpScaffold::item((int) $this->item->id);
if (!$row || !$row->kind || empty($this->generateLayout)) {
    include JPATH_SITE . '/components/com_tz_portfolio/tmpl/article/default.php';

    return;
}
?>
<div class="sf-item sf-item--<?php echo $row->kind; ?> <?php echo $this->escape($this->pageclass_sfx); ?>">
    <?php echo $this->generateLayout; ?>
    <script type="application/ld+json"><?php echo json_encode(TpScaffold::schema($row), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); ?></script>
</div>
