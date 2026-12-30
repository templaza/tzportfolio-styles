<?php
/**
 * Syllabus, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Joomla\CMS\Factory;

/** The page of a programme or a subject. What is on it and in which order is set in the layout builder of TZ Portfolio. */
require_once JPATH_SITE . '/components/com_tz_portfolio/styles/syllabus/helper.php';
TpSyllabus::load();
$row = TpSyllabus::item((int) $this->item->id);
if (!$row || !$row->kind || empty($this->generateLayout)) {
    include JPATH_SITE . '/components/com_tz_portfolio/tmpl/article/default.php';

    return;
}
$css = TpSyllabus::dress($row->color);
// The template around the page can wear the colour of the faculty too
Factory::getApplication()->getDocument()->addStyleDeclaration('body{' . $css . '}');
?>
<div class="sy-item sy-item--<?php echo $row->kind . (!empty($row->graduate) ? ' is-graduate' : ''); ?> <?php echo $this->escape($this->pageclass_sfx); ?>" style="<?php echo $css; ?>">
    <?php echo $this->generateLayout; ?>
    <script type="application/ld+json"><?php echo json_encode(TpSyllabus::schema($row), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); ?></script>
</div>
