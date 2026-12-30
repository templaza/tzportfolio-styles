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

require_once JPATH_SITE.'/components/com_tz_portfolio/styles/fashion/helper.php';
require_once JPATH_SITE.'/components/com_tz_portfolio/styles/fashion/kinds.php';

// On a site with the template Fashion: the articles it knows get its page
if(!empty($this -> generateLayout) && ($row = TplFashionKinds::known($this -> item))){
    include JPATH_SITE.'/components/com_tz_portfolio/styles/fashion/kinds/article/default.php';

    return;
}

/*
 * Article page of the style: the core template (arranged with the Layout Builder) in a wrapper
 * with the display and the colours of the style. The SCSS draws the picture from these.
 */
$options    = TplFashionHelper::options(TZ_PortfolioTemplate::getTemplate(true));
$display    = $options -> get('display');
$class      = 'tp-style-fashion tp-fashion--'.$display.($options -> get('heading_font') == 'site' ? ' tp-font--site' : '');
$fields = !empty($this -> item -> extrafields) ? array_values((array) $this -> item -> extrafields) : array();
$vars   = '';
if($display == 'cloth'){
    $vars  .= TplFashionHelper::cloth($fields, $options, max(0, (int) $this -> item -> id - 1));
}
// Only a number of its own is shown here, because the article does not know its place in the list
if($display == 'number' && TplFashionHelper::take($fields, $options -> get('number'))){
    $fields = array_values((array) $this -> item -> extrafields);
    $number = TplFashionHelper::number($fields, $options, 0);
    $vars  .= '--tp-number:"'.$number.'";';
    if(mb_strlen($number) > 1){
        $class .= ' tp-fashion--long';
    }
}
if(preg_match('/^#[0-9a-f]{3,8}$/i', $mark = trim((string) $options -> get('mark')))){
    $vars  .= '--tp-mark:'.$mark.';';
}
?>
<div class="<?php echo $class; ?>"<?php echo $vars !== '' ? ' style="'.$this -> escape($vars).'"' : ''; ?>>
    <?php require JPATH_SITE.'/components/com_tz_portfolio/tmpl/article/default.php'; ?>
</div>
