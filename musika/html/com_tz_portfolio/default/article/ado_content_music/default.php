<?php
/**
 * Musika, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

require_once JPATH_SITE . '/components/com_tz_portfolio/styles/musika/kinds.php';

// On a site with the template Musika the songs are played by its player
if (TplMusikaKinds::on()) {
    include JPATH_SITE . '/components/com_tz_portfolio/styles/musika/kinds/article/music.php';

    return;
}
include JPATH_SITE . '/components/com_tz_portfolio/add-ons/content/music/tmpl/article/default.php';
