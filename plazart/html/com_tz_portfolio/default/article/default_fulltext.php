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


use Joomla\CMS\HTML\HTMLHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioTemplate;

/*
 * Every second level heading of the full text becomes a tab. Text before the first heading stays above the tabs.
 */
$html   = (string) $this -> item -> fulltext;
$style  = TZ_PortfolioTemplate::getTemplate(true);
$parts  = $style -> params -> get('tabs', 1) ? preg_split('#<h2[^>]*>(.*?)</h2>#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE) : array($html);

echo $parts[0];

if(count($parts) > 3){
    $set    = 'tp-tabs-'.(int) $this -> item -> id;
    echo '<div class="tp-tabs">';
    echo HTMLHelper::_('uitab.startTabSet', $set, array('active' => $set.'-1', 'recall' => false, 'breakpoint' => 576));
    for($i = 1; $i < count($parts); $i += 2){
        echo HTMLHelper::_('uitab.addTab', $set, $set.'-'.(int) (($i + 1) / 2), $this -> escape(html_entity_decode(strip_tags($parts[$i]), ENT_QUOTES, 'UTF-8')));
        echo $parts[$i + 1];
        echo HTMLHelper::_('uitab.endTab');
    }
    echo HTMLHelper::_('uitab.endTabSet').'</div>';
}elseif(count($parts) > 1){
    echo '<h2>'.$parts[1].'</h2>'.$parts[2];
}
