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

/*
 * Article page of the style: the core template (arranged with the Layout Builder) in a
 * "tp-style-{style}" wrapper, so the style's SCSS and options apply to this page only.
 */
$style      = TZ_PortfolioTemplate::getTemplate(true);
$options    = $style -> params;
$styleVars  = '';
foreach(array('ink' => '--tp-style-ink', 'paper' => '--tp-style-paper') as $name => $var){
    if(preg_match('/^#[0-9a-f]{3,8}$/i', $color = trim((string) $options -> get($name, '')))){
        $styleVars .= $var.':'.$color.';';
    }
}
?>
<div class="tp-style-<?php echo $this -> escape($style -> template), $options -> get('heading_font') == 'site' ? ' tp-font--site' : ''; ?>"<?php
echo $styleVars ? ' style="'.$this -> escape($styleVars).'"' : ''; ?>>
    <?php require JPATH_SITE.'/components/com_tz_portfolio/tmpl/article/default.php'; ?>
</div>
