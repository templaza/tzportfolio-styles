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

require_once JPATH_SITE.'/components/com_tz_portfolio/styles/newage/helper.php';
require_once JPATH_SITE.'/components/com_tz_portfolio/styles/newage/kinds.php';

// On a site with the template New Age: the articles it knows get its page
if(!empty($this -> generateLayout) && ($row = TplNewageKinds::known($this -> item))){
    include JPATH_SITE.'/components/com_tz_portfolio/styles/newage/kinds/article/default.php';

    return;
}

/*
 * Article page of the style: the core template (arranged with the Layout Builder) in a wrapper
 * with the display and the colours of the style. The SCSS draws the picture from these.
 */
$options    = TplNewageHelper::options(TZ_PortfolioTemplate::getTemplate(true));
$display    = $options -> get('display');
$class      = 'tp-style-newage tp-newage--'.$display.($options -> get('heading_font') == 'site' ? ' tp-font--site' : '');
$vars   = '';
foreach(array('shelf', 'cap') as $name){
    if(preg_match('/^#[0-9a-f]{3,8}$/i', $colour = trim((string) $options -> get($name)))){
        $vars  .= '--tp-'.$name.':'.$colour.';';
    }
}
?>
<div class="<?php echo $class; ?>"<?php echo $vars !== '' ? ' style="'.$this -> escape($vars).'"' : ''; ?>>
    <?php require JPATH_SITE.'/components/com_tz_portfolio/tmpl/article/default.php'; ?>
</div>
