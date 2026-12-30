<?php
/**
 * Scaffold, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

require_once JPATH_SITE . '/components/com_tz_portfolio/styles/scaffold/helper.php';
TpScaffold::load();
$row = TpScaffold::item((int) $this->item->id);
if (!$row || !$row->kind) {
    include JPATH_SITE . '/components/com_tz_portfolio/tmpl/article/default_title.php';

    return;
}
$line = TpScaffold::line($row);
?>
<header class="sf-title"><h1><?php echo TpScaffold::esc($row->title); ?></h1><?php if ($line !== '') : ?><p class="sf-title__line"><?php echo TpScaffold::esc($line); ?></p><?php endif; ?></header>
<?php echo $this->item->event->afterDisplayTitle; ?>
