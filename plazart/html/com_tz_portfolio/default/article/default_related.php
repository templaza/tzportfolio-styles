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


use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioTemplate;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\ExtraFieldsFrontHelper;

/*
 * Related articles as the cards of the portfolio view.
 */
$params = $this -> item -> params;
if($this -> print || !$this -> itemsRelated || !$params -> get('show_related_article', 1)){
    return;
}
$tplParams  = clone TZ_PortfolioTemplate::getTemplate(true) -> params;
foreach(array('ratio' => '3:2', 'facts' => 4, 'status_field' => 1, 'price_field' => 2) as $name => $value){
    // An option that was left empty on purpose stays empty (def() would replace it)
    if(!$tplParams -> exists($name)){
        $tplParams -> set($name, $value);
    }
}
$ratio  = preg_match('/^\s*(\d+(?:\.\d+)?)\s*:\s*(\d+(?:\.\d+)?)\s*$/', (string) $tplParams -> get('ratio'), $m) ? '--tp-card-ratio:'.$m[1].' / '.$m[2] : '--tp-card-ratio:auto';
?>
<div class="tp-machine-related">
    <?php if($params -> get('show_related_heading', 1)){ ?>
    <h2 class="tp-side-title"><?php echo $this -> escape($params -> get('related_heading') ?: Text::_('COM_TZ_PORTFOLIO_RELATED_ARTICLE')); ?></h2>
    <?php } ?>
    <div class="tp-grid tp-grid--ratio tp-cols-1 tp-cols-2@s tp-cols-3@m tp-gap-large"<?php echo $ratio ? ' style="'.$ratio.'"' : ''; ?>>
        <?php foreach($this -> itemsRelated as $related){ ?>
        <div>
            <?php echo LayoutHelper::render('card', array(
                'item'      => $related,
                'link'      => $related -> link,
                'media'     => !empty($related -> event -> onContentDisplayMediaType) ? '<div class="tp-card__media">'.$related -> event -> onContentDisplayMediaType.'</div>' : '',
                'fields'    => ExtraFieldsFrontHelper::getExtraFields($related, $params, false, array('filter.list_view' => true)),
                'params'    => $tplParams,
            ), dirname(__DIR__, 3).'/layouts'); ?>
        </div>
        <?php } ?>
    </div>
</div>
