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
 * class on the wrapper, used by the style's SCSS.
 */
$params     = &$this -> params;
$style      = TZ_PortfolioTemplate::getTemplate(true);
$styleName  = $style ? $style -> template : 'system';

// Magnifier: follows the mouse over the images of this style. One listener for the page, so items loaded later work too.
if($this -> document instanceof \Joomla\CMS\Document\HtmlDocument){
    $this -> document -> getWebAssetManager() -> addInlineScript("(function () {
    if (window.tzMonocle) { return; }
    window.tzMonocle = true;
    var glass = null, card = null;
    function hide() { if (card) { card.classList.remove('is-magnified'); card = null; } if (glass) { glass.remove(); } }
    document.addEventListener('pointermove', function (e) {
        if (e.pointerType !== 'mouse') { return; }
        var next = e.target.closest ? e.target.closest('.tp-grid--monocle .tp-card') : null, img = next && next.querySelector('.tp-card__media img');
        if (!img || !img.naturalWidth || e.target.closest('button, .tz-shortlist--card')) { hide(); return; }
        var box = img.getBoundingClientRect(), x = e.clientX - box.left, y = e.clientY - box.top;
        if (x < 0 || y < 0 || x > box.width || y > box.height) { hide(); return; }
        if (next !== card) {
            hide();
            card = next;
            glass = glass || document.createElement('span');
            glass.className = 'tp-monocle';
            glass.setAttribute('aria-hidden', 'true');
            glass.style.backgroundImage = 'url(' + JSON.stringify(img.currentSrc || img.src) + ')';
            next.querySelector('.tp-card__visual').appendChild(glass);
            next.classList.add('is-magnified');
        }
        // The image fills its box like object-fit: cover, the glass has to do the same
        var zoom = parseFloat(getComputedStyle(glass).getPropertyValue('--tp-zoom')) || 2.4, fit = Math.max(box.width / img.naturalWidth, box.height / img.naturalHeight),
            w = img.naturalWidth * fit, h = img.naturalHeight * fit, r = glass.clientWidth / 2, home = glass.parentNode.getBoundingClientRect();
        glass.style.left = (e.clientX - home.left) + 'px';
        glass.style.top = (e.clientY - home.top) + 'px';
        glass.style.backgroundSize = w * zoom + 'px ' + h * zoom + 'px';
        glass.style.backgroundPosition = (r - (x + (w - box.width) / 2) * zoom) + 'px ' + (r - (y + (h - box.height) / 2) * zoom) + 'px';
    }, { passive: true });
    document.addEventListener('pointerleave', hide);
    addEventListener('scroll', hide, { passive: true });
}());", array('name' => 'tz_portfolio.style.monocle'));
}
?>
<div id="portfolio" class="tp-portfolio tp-style-<?php echo $this -> escape($styleName);?> <?php echo $this->pageclass_sfx;?>">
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

    <?php if(($params -> get('tz_portfolio_layout', 'ajaxButton') == 'ajaxButton'
        || $params -> get('tz_portfolio_layout', 'ajaxButton') == 'ajaxInfiScroll')
        && (!isset($this -> pagination) || $this -> pagination -> pagesTotal > 1)):?>
        <?php echo $this -> loadTemplate('infinite_scroll');?>
    <?php endif;?>
</div>
