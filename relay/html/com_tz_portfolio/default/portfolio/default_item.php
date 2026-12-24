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
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\Utilities\ArrayHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioTemplate;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\RouteHelper;

/*
 * Grid items of the portfolio view. The markup is the one of the core layout
 * (tp-grid, tp-card, data-filter-* attributes read by tp-portfolio.js). How far a project has come
 * is a row of people in front of the image: the goal of the Charity add-on, or an extra field
 * such as "72%" or "7,200 / 10,000".
 */
if($items = $this -> items){
    $pparams        = $this -> params;
    $style          = TZ_PortfolioTemplate::getTemplate(true);
    // Style options; the defaults apply until the layout is saved in the admin. An option that was saved empty stays empty.
    $tplParams      = clone $style -> params;
    foreach(array('ratio' => '4:3', 'facts' => 3, 'people' => 1, 'progress_field' => '') as $name => $value){
        if(!$tplParams -> exists($name)){
            $tplParams -> set($name, $value);
        }
    }
    $enable_masonry = $pparams -> get('enable_masonry', 1);
    $date_format    = $tplParams -> get('date_format', 'l, d F Y H:i');

    // Language strings of the style
    TZ_PortfolioTemplate::loadLanguage($style -> template);

    // Responsive columns: base size, then @s, @m, @l, @xl; "inherit" keeps the smaller size.
    $gridClass  = array('js-tp-portfolio', 'tp-grid', 'tp-portfolio__grid');
    foreach(array('xs' => 1, 's' => 2, 'm' => 3, 'l' => 'inherit', 'xl' => 'inherit') as $size => $default){
        $columns    = (int) $pparams -> get('column_'.$size, $default);
        if($columns >= 1 && $columns <= 6){
            $gridClass[]    = 'tp-cols-'.$columns.($size != 'xs'?'@'.$size:'');
        }
    }
    $gap    = $pparams -> get('column_gap', 'default');
    if(in_array($gap, array('small', 'medium', 'large', 'collapse'))){
        $gridClass[]    = 'tp-gap-'.$gap;
    }

    // Style options, passed to the SCSS as CSS custom properties.
    $vars   = array();
    if(preg_match('/^\s*(\d+(?:\.\d+)?)\s*:\s*(\d+(?:\.\d+)?)\s*$/', (string) $tplParams -> get('ratio', ''), $m)){
        $vars['--tp-card-ratio']    = $m[1].' / '.$m[2];
        $gridClass[]                = 'tp-grid--ratio';
    }
    // How far a field says the project has come, in per cent: "72%", "72 %", "7,200 / 10,000" or "7,200 of 10,000"
    $showPeople     = (bool) $tplParams -> get('people', 1);
    $progressField  = trim((string) $tplParams -> get('progress_field', ''));
    $percentOf      = function($field) use ($showPeople, $progressField){
        if(!$showPeople || ($progressField !== '' && strcasecmp($progressField, trim(strip_tags((string) $field -> getTitle()))) != 0)){
            return null;
        }
        $text   = trim(html_entity_decode(strip_tags((string) $field -> getListing()), ENT_QUOTES, 'UTF-8'));
        if(preg_match('/^(\d{1,3}(?:[.,]\d+)?)\s*%$/', $text, $m)){
            return min(100, (float) str_replace(',', '.', $m[1]));
        }
        if(preg_match('/^\D{0,4}(\d[\d.,\s]*)\D{0,4}\s*(?:\/|of|von|sur|de)\s*\D{0,4}(\d[\d.,\s]*)\D{0,4}$/iu', $text, $m)){
            // Separators of thousands are dropped, cents do not matter for a picture
            $number = function($value){
                return (float) preg_replace('/\D/', '', preg_replace('/[.,]\d{1,2}$/', '', trim($value)));
            };
            return ($goal = $number($m[2])) > 0 ? min(100, $number($m[1]) * 100 / $goal) : null;
        }
        return null;
    };
    $styleAttr  = '';
    foreach($vars as $var => $value){
        $styleAttr .= $var.':'.$value.';';
    }
    $factLimit  = (int) $tplParams -> get('facts', 3);
?>
<div class="<?php echo implode(' ', $gridClass); ?>"<?php
echo $styleAttr?' style="'.$this -> escape($styleAttr).'"':'';
echo $enable_masonry?' data-tp-masonry="'.($pparams -> get('masonry_layout', 'pack') == 'next' ? 'next' : 'pack').'"':'';?>>
    <?php
    foreach($items as $i => $item){
        $this -> item   = $item;
        $params         = $item -> params;

        $tag_filter     = '';
        $cat_filter     = $item -> catid;
        if(isset($item -> second_categories) && $item -> second_categories &&  count($item -> second_categories)) {
            $cat_filter .= ' '.implode(' ', ArrayHelper::getColumn($item -> second_categories, 'id'));
        }
        if($params -> get('tz_filter_type','tags') == 'tags' && $item -> tags && count($item -> tags)){
            $tag_filter  = implode(' ', ArrayHelper::getColumn($item -> tags, 'id'));
        }

        $link   = $item -> link;
        $media  = $this -> loadTemplate('media');

        $showCategory   = $params -> get('show_cat_category', 0);
        $categoryHtml   = '';
        if($showCategory){
            $names  = array($this -> escape($item -> category_title));
            $links  = array('<a href="'.$item -> category_link.'" itemprop="genre">'.$names[0].'</a>');
            if(!empty($item -> second_categories)){
                foreach($item -> second_categories as $scategory){
                    $names[]    = $this -> escape($scategory -> title);
                    $links[]    = '<a href="'.$scategory -> link.'" itemprop="genre">'.$this -> escape($scategory -> title).'</a>';
                }
            }
            $categoryHtml   = $params -> get('cat_link_category', 1) ? implode(', ', $links)
                : '<span itemprop="genre">'.implode(', ', $names).'</span>';
        }

        ob_start();
        if($params -> get('show_cat_title',1)){ ?>
                <h3 class="tp-item-title" itemprop="name">
                    <?php if($params->get('cat_link_titles',1)){ ?>
                        <a href="<?php echo $this -> escape($link); ?>" itemprop="url"><?php echo $this->escape($item -> title); ?></a>
                    <?php }else{ ?>
                        <?php echo $this->escape($item -> title); ?>
                    <?php } ?>
                </h3>
        <?php }
        $title  = trim(ob_get_clean());

        // The Charity add-on prints its goal after the information of the article. It moves up to the image.
        $after  = (string) $item -> event -> afterDisplayAdditionInfo;
        $goal   = '';
        if($showPeople && strpos($after, 'donate-progress') !== false){
            $goal   = $after;
            $after  = '';
        }

        ob_start();
        if ($params->get('show_cat_author',0)
            or $params->get('show_cat_create_date',0) or $params->get('show_cat_modify_date',0)
            or $params->get('show_cat_publish_date',0) or $params->get('show_cat_parent_category',0)
            or $params->get('show_cat_hits',0) or $params->get('show_cat_tags',0)
            or !empty($item -> event -> beforeDisplayAdditionInfo)
            or $after !== ''){ ?>
                <div class="tp-portfolio__info">
                    <?php echo $item -> event -> beforeDisplayAdditionInfo;?>

                    <?php if ($params->get('show_cat_parent_category', 0) && $item->parent_id != 1){
                        $parent = $this->escape($item->parent_title); ?>
                        <div class="tp-item-parent-category">
                            <?php echo Text::sprintf('COM_TZ_PORTFOLIO_PARENT', $params->get('cat_link_parent_category', 1)
                                ? '<a href="'.Route::_(RouteHelper::getCategoryRoute($item->parent_id)).'" itemprop="genre">'.$parent.'</a>'
                                : '<span itemprop="genre">'.$parent.'</span>'); ?>
                        </div>
                    <?php } ?>

                    <?php if ($params->get('show_cat_create_date',0)){ ?>
                        <div class="tp-item-created" itemprop="dateCreated">
                            <span class="tp-icon fas fa-calendar" aria-hidden="true"></span>
                            <?php echo HTMLHelper::_('date', $item->created, $date_format); ?>
                        </div>
                    <?php } ?>

                    <?php if ($params->get('show_cat_modify_date', 0)){ ?>
                        <div class="tp-item-modified" itemprop="dateModified">
                            <span class="tp-icon fas fa-clock-rotate-left" aria-hidden="true"></span>
                            <?php echo HTMLHelper::_('date', $item->modified, $date_format); ?>
                        </div>
                    <?php } ?>

                    <?php if ($params->get('show_cat_publish_date',0)){ ?>
                        <div class="tp-item-published" itemprop="datePublished">
                            <span class="tp-icon fas fa-calendar-check" aria-hidden="true"></span>
                            <?php echo HTMLHelper::_('date', $item->publish_up, $date_format); ?>
                        </div>
                    <?php } ?>

                    <?php if ($params->get('show_cat_author', 0) && !empty($item->author)){
                        $author = '<span itemprop="name">'.$this -> escape($item->created_by_alias ?: $item->author).'</span>'; ?>
                        <div class="tp-item-created-by" itemprop="author" itemscope itemtype="http://schema.org/Person">
                            <span class="tp-icon fas fa-user" aria-hidden="true"></span>
                            <?php echo $params->get('cat_link_author', 1)
                                ? HTMLHelper::_('link', $item -> author_link, $author, array('itemprop' => 'url')) : $author; ?>
                        </div>
                    <?php } ?>

                    <?php if ($params->get('show_cat_hits', 0)){ ?>
                        <div class="tp-item-hit">
                            <span class="tp-icon fas fa-eye" aria-hidden="true"></span>
                            <?php echo (int) $item->hits; ?>
                            <meta itemprop="interactionCount" content="UserPageVisits:<?php echo (int) $item->hits; ?>" />
                        </div>
                    <?php } ?>

                    <?php
                    if ($params->get('show_cat_tags', 0)){
                        echo $this -> loadTemplate('tags');
                    }
                    ?>

                    <?php echo $after; ?>
                </div>
        <?php }
        $info   = trim(ob_get_clean());

        ob_start();
        if($params -> get('show_cat_intro',1) && !empty($item -> introtext)){ ?>
                <div class="tp-item-introtext" itemprop="description"><?php echo $item -> introtext; ?></div>
        <?php }

        // The first field that says how far the project has come becomes the row of people, the others are listed
        $facts  = array();
        foreach(!empty($item -> extrafields) ? $item -> extrafields : array() as $field){
            $percent    = $goal === '' ? $percentOf($field) : null;
            if($percent === null){
                $facts[]    = array($field -> getTitle(), $field -> getListing());
                continue;
            }
            $goal   = '<div class="tp-relay-goal"><div class="tp-relay-people" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="'
                .round($percent).'" aria-label="'.$this -> escape(strip_tags((string) $field -> getTitle())).'"><div style="width:'.round($percent, 1).'%"></div></div><p>'
                .$this -> escape(strip_tags((string) $field -> getTitle())).' <strong>'.$this -> escape(trim(strip_tags((string) $field -> getListing()))).'</strong></p></div>';
        }
        if($factLimit > 0 && $facts){ ?>
                <dl class="tp-facts">
                    <?php foreach(array_slice($facts, 0, $factLimit) as $fact){ ?>
                    <div class="tp-facts__item">
                        <dt class="tp-facts__label"><?php echo $fact[0]; ?></dt>
                        <dd class="tp-facts__value"><?php echo $fact[1]; ?></dd>
                    </div>
                    <?php } ?>
                </dl>
        <?php }
        echo $item -> event -> contentDisplayVote;
        echo $item -> event -> beforeDisplayContent;
        echo $item -> event -> contentDisplayListView;
        if($params -> get('show_cat_readmore',1)){ ?>
                <a class="tp-item-readmore" href="<?php echo $this -> escape($link); ?>"><?php echo Text::_('COM_TZ_PORTFOLIO_READ_MORE'); ?></a>
        <?php }
        echo $item -> event -> afterDisplayContent;
        $content    = trim(ob_get_clean());

        $edit   = $params -> get('access-edit') ? '<div class="tp-card__edit">'.HTMLHelper::_('tpicon.edit', $item, $params).'</div>' : '';

        $cardClass  = array('tp-card');
        if($item -> featured){
            $cardClass[]    = 'tp-card--featured';
        }
        if(!$media){
            $cardClass[]    = 'tp-card--no-media';
        }
        if($goal){
            $cardClass[]    = 'tp-card--goal';
        }
    ?>
    <div data-filter-category="<?php echo $cat_filter; ?>" data-name="<?php
    echo $this -> escape($item -> title);?>" data-date="<?php echo strtotime($item -> created);
    ?>" data-hits="<?php echo (int) $item -> hits; ?>"<?php
    echo !empty($tag_filter)?' data-filter-tag="'.$tag_filter.'"':''?> data-tp-id="<?php echo $item -> id; ?>">
        <div class="<?php echo implode(' ', $cardClass); ?>" itemscope itemtype="http://schema.org/BlogPosting">
            <?php if($media){ ?>
            <div class="tp-card__visual"><?php echo $media; ?></div>
            <?php } ?>
            <?php echo $goal; ?>
            <div class="tp-card__text">
            <?php if($edit || $title || $info || $categoryHtml){ ?>
            <div class="tp-card__head">
                <?php if($categoryHtml){ ?>
                <p class="tp-card__kind tp-item-category"><?php echo $categoryHtml; ?></p>
                <?php } ?>
                <?php echo $title.$info.$edit; ?>
            </div>
            <?php } ?>
            <?php if($content){ ?>
            <div class="tp-card__body"><?php echo $content; ?></div>
            <?php } ?>
            </div>
        </div>
    </div>
    <?php } ?>
</div>
<?php } ?>
