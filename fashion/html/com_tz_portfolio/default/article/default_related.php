<?php
/**
 * Fashion, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

require_once JPATH_SITE . '/components/com_tz_portfolio/styles/fashion/kinds.php';

// On a site with the template Fashion: the articles it knows get its page
if ($row = TplFashionKinds::known($this->item)) {
    include JPATH_SITE . '/components/com_tz_portfolio/styles/fashion/kinds/article/related.php';

    return;
}
include JPATH_SITE . '/components/com_tz_portfolio/tmpl/article/default_related.php';
