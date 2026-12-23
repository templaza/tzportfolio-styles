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

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioTemplate;

/*
 * Article page of the style: the core template (arranged with the Layout Builder) in a wrapper that
 * knows the wall of the article. It is the wall that the article has in the portfolio view.
 */
$style  = TZ_PortfolioTemplate::getTemplate(true);
$image  = !empty($this -> item -> media -> image -> url) ? (string) $this -> item -> media -> image -> url : '';

// Only hex values are used, because they end up in a style attribute.
preg_match_all('/#[0-9a-f]{6}\b|#[0-9a-f]{3}\b/i', (string) $style -> params -> get('walls', '#123f44, #85341f, #d39c30, #45314f'), $m);
$walls  = $m[0] ?: array('#123f44');
$index  = (int) $this -> item -> id - 1;
if($style -> params -> get('paint', 'category') != 'item'){
    $db     = Factory::getContainer() -> get(DatabaseInterface::class);
    $query  = $db -> getQuery(true) -> select($db -> quoteName('id')) -> from($db -> quoteName('#__tz_portfolio_categories'))
        -> where($db -> quoteName('level').' > 0') -> where($db -> quoteName('extension').' = '.$db -> quote('com_tz_portfolio')) -> order($db -> quoteName('id'));
    $index  = (int) array_search($this -> item -> catid, $db -> setQuery($query) -> loadColumn());
}

// A picture without background stands on the plinth, a photo hangs on the wall
$class  = 'tp-style-plinth '.(preg_match('/\.(png|webp|avif|svg)$/i', $image) ? 'tp-plinth--object' : 'tp-plinth--photo');
?>
<div class="<?php echo $class; ?>" style="--tp-wall:<?php echo $walls[max(0, $index) % count($walls)]; ?>">
    <?php require JPATH_SITE.'/components/com_tz_portfolio/tmpl/article/default.php'; ?>
</div>
