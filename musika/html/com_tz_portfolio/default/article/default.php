<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    TemPlaza

# Copyright: Copyright (C) 2011-2026 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://tzportfolio.com

# Technical Support:  Forum - https://github.com/templaza/tz_portfolio/issues/

-------------------------------------------------------------------------*/

// No direct access.
defined('_JEXEC') or die;

use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioTemplate;

require_once JPATH_SITE.'/components/com_tz_portfolio/styles/musika/helper.php';
require_once JPATH_SITE.'/components/com_tz_portfolio/styles/musika/kinds.php';

// On a site with the template Musika: the articles it knows get its page
if(!empty($this -> generateLayout) && ($row = TplMusikaKinds::known($this -> item))){
    include JPATH_SITE.'/components/com_tz_portfolio/styles/musika/kinds/article/default.php';

    return;
}

/*
 * Article page of the style: the core template (arranged with the Layout Builder) in a wrapper
 * with the display and the colours of the style. The SCSS draws the picture from these.
 */
$options    = TplMusikaHelper::options(TZ_PortfolioTemplate::getTemplate(true));
$display    = $options -> get('display');
$class      = 'tp-style-musika tp-musika--'.$display.($options -> get('heading_font') == 'site' ? ' tp-font--site' : '');
$vars   = $display == 'sleeve' && $options -> get('palette') ? TplMusikaHelper::palette(TplMusikaHelper::image($this -> item)) : '';
if($vars !== ''){
    $class .= ' tp-musika--cover';
}
?>
<div class="<?php echo $class; ?>"<?php echo $vars !== '' ? ' style="'.$this -> escape($vars).'"' : ''; ?>>
    <?php require JPATH_SITE.'/components/com_tz_portfolio/tmpl/article/default.php'; ?>
</div>
