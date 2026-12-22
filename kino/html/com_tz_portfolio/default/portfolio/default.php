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
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioTemplate;

/*
 * Portfolio view of the style. Same markup as the core layout
 * (components/com_tz_portfolio/tmpl/portfolio/default.php), plus a "tp-style-{style}"
 * class on the wrapper, used by the style's SCSS, and the options of the style.
 */
$params     = &$this -> params;
$style      = TZ_PortfolioTemplate::getTemplate(true);
$styleName  = $style -> template;

// Language strings of the style
TZ_PortfolioTemplate::loadLanguage($styleName);

// Options of the style: classes and CSS custom properties read by its SCSS.
$options    = $style -> params;
$styleClass = $options -> get('heading_font') == 'site' ? ' tp-font--site' : '';
$reel       = $options -> get('display', 'reel') != 'wall';
$styleClass .= $reel ? ' tp-kino--reel' : ' tp-kino--wall';
$styleVars  = '';
foreach(array('accent' => '--tp-style-accent') as $name => $var){
    if(preg_match('/^#[0-9a-f]{3,8}$/i', $color = trim((string) $options -> get($name, '')))){
        $styleVars .= $var.':'.$color.';';
    }
}

if($reel){
    $this -> document -> getWebAssetManager() -> registerAndUseScript('com_tz_portfolio.style.kino.script',
        'components/com_tz_portfolio/styles/kino/js/kino.js', array('version' => 'auto'), array('defer' => true));
}
?>
<div id="portfolio" class="tp-portfolio tp-style-<?php echo $this -> escape($styleName);
echo $styleClass; ?> <?php echo $this->pageclass_sfx;?>"<?php
echo $styleVars ? ' style="'.$this -> escape($styleVars).'"' : ''; ?>>
    <?php if ($params->get('show_page_heading', 1)){ ?>
        <h1 class="page-heading">
            <?php echo $this->escape($params->get('page_heading')); ?>
        </h1>
    <?php } ?>

    <?php
    // Display category about when the portfolio has filter category by category id
    echo $this -> loadTemplate('category_about');
    ?>

    <?php
    // Display tag about when the portfolio has filter tag by tag id
    echo $this -> loadTemplate('tag_about');
    ?>

    <?php
    // Display author about when the portfolio has filter user by user id
    echo $this -> loadTemplate('author_about');
    ?>

    <?php if($params -> get('use_filter_first_letter',0)){?>
        <div class="tp-letters">
            <?php echo $this -> loadTemplate('letters');?>
        </div>
    <?php } ?>

    <div class="tp-portfolio__body" data-tp-filter=".js-tp-portfolio">

        <?php if($params -> get('tz_show_filter',1) || $params -> get('show_sort',0)){ ?>
        <div class="tp-portfolio__controls">
        <?php } ?>

        <?php if($params -> get('tz_show_filter',1)){ ?>
        <div class="js-tp-filter">
            <div class="filter-title"><?php echo Text::_('COM_TZ_PORTFOLIO_FILTER');?></div>
            <ul id="tp-filter-list" class="tp-pills js-tp-filter-list">
                <li class="tp-active" data-tp-filter-control=""><a href="#" aria-pressed="true"><?php echo Text::_('JALL');?></a></li>
                <?php
                switch($params -> get('tz_filter_type','tags')){
                    default:
                    case 'tags':
                        echo $this -> loadTemplate('filter_tags');
                        break;
                    case 'categories':
                        echo $this -> loadTemplate('filter_categories');
                        break;
                }
                ?>
            </ul>
        </div>
        <?php } ?>

        <?php if($params -> get('show_sort',0) && ($sortfields = $params -> get('sort_fields',array('date','hits','title')))){
            $sort   = $params -> get('orderby_sec','rdate');
            $active = ' class="tp-active"';
            ?>
        <div class="js-tp-sort">
            <div class="filter-title"><?php echo Text::_('COM_TZ_PORTFOLIO_SORT_BY')?></div>
            <ul id="tp-sort-list" class="tp-pills">
                <?php foreach($sortfields as $sortfield){
                    switch($sortfield){
                        case 'title': ?>
                <li data-tp-sort="data-name" data-tp-order="<?php echo $sort == 'ralpha'?'desc':'asc';?>"<?php
                echo ($sort == 'alpha' || $sort == 'ralpha')?$active:''?>>
                    <a href="#title"><?php echo Text::_('COM_TZ_PORTFOLIO_TITLE');?></a>
                </li>
                        <?php break;
                        case 'date': ?>
                <li data-tp-sort="data-date" data-tp-order="<?php echo $sort == 'rdate'?'desc':'asc';?>"<?php
                echo ($sort == 'date' || $sort == 'rdate')?$active:''?>>
                    <a href="#date"><?php echo Text::_('COM_TZ_PORTFOLIO_DATE');?></a>
                </li>
                        <?php break;
                        case 'hits': ?>
                <li data-tp-sort="data-hits" data-tp-order="<?php echo $sort == 'rhits'?'desc':'asc';?>"<?php
                echo ($sort == 'hits' || $sort == 'rhits')?$active:''?>>
                    <a href="#hits"><?php echo Text::_('JGLOBAL_HITS');?></a>
                </li>
                        <?php break;
                    }
                } ?>
            </ul>
        </div>
        <?php } ?>

        <?php if($params -> get('tz_show_filter',1) || $params -> get('show_sort',0)){ ?>
        </div>
        <?php } ?>

        <?php echo $this -> loadTemplate('item');?>

        <?php if($reel){ ?>
        <div class="tp-reel" data-label="<?php echo $this -> escape($params -> get('page_heading') ?: Text::_('TPL_KINO_PROJECTS')); ?>" hidden>
            <div class="tp-reel__count" aria-hidden="true"><span class="tp-reel__current-number">01</span><span class="tp-reel__total"> / <span class="tp-reel__total-number">01</span></span></div>
            <div class="tp-reel__track" aria-hidden="true"><span></span></div>
            <button type="button" class="tp-reel__button" data-tp-reel="prev" aria-label="<?php echo Text::_('JPREV'); ?>"><span class="fas fa-arrow-left" aria-hidden="true"></span></button>
            <button type="button" class="tp-reel__button" data-tp-reel="next" aria-label="<?php echo Text::_('JNEXT'); ?>"><span class="fas fa-arrow-right" aria-hidden="true"></span></button>
        </div>
        <?php } ?>
    </div>

    <?php if($params -> get('tz_portfolio_layout', 'ajaxButton') == 'default'):?>
        <?php if (($params->def('show_pagination', 1) == 1  || ($params->get('show_pagination', 1) == 2)) && ($this->pagination->pagesTotal > 1)) : ?>
            <div class="tp-pagination">
                <?php if ($params->def('show_pagination_results', 1)) : ?>
                    <p class="counter">
                        <?php echo $this->pagination->getPagesCounter(); ?>
                    </p>
                <?php endif; ?>

                <?php echo $this->pagination->getPagesLinks(); ?>
            </div>
        <?php endif;?>
    <?php endif;?>

    <?php if($params -> get('tz_portfolio_layout', 'ajaxButton') == 'ajaxButton'
        || $params -> get('tz_portfolio_layout', 'ajaxButton') == 'ajaxInfiScroll'):?>
        <?php echo $this -> loadTemplate('infinite_scroll');?>
    <?php endif;?>
</div>
