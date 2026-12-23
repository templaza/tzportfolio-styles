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
use TemPlaza\Component\TZ_Portfolio\Site\Helper\ExtraFieldsFrontHelper;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\RouteHelper;

/*
 * Grid items of the portfolio view. The markup is the one of the core layout
 * (tp-grid, tp-card, data-filter-* attributes read by tp-portfolio.js). Three extra fields
 * have a place of their own: the price and the old price on a tag at the lower edge of the
 * image, and a badge in its corner. The other fields follow in one line below the title.
 */
if($items = $this -> items){
    $pparams        = $this -> params;
    $style          = TZ_PortfolioTemplate::getTemplate(true);
    // Style options; the defaults apply until the layout is saved in the admin.
    $tplParams      = clone $style -> params;
    foreach(array('ratio' => '1:1', 'price' => 1, 'compare' => 2, 'badge' => 3, 'facts' => 2) as $name => $value){
        // An option saved empty stays empty, def() would put the default back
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
    $styleAttr  = '';
    foreach($vars as $var => $value){
        $styleAttr .= $var.':'.$value.';';
    }
    $factLimit  = (int) $tplParams -> get('facts', 2);
    // The options count the extra fields of the list view from 1; 0 switches a place off.
    $places     = array();
    foreach(array('price', 'compare', 'badge') as $name){
        if(($position = (int) $tplParams -> get($name, 0)) > 0){
            $places[$name]  = $position;
        }
    }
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

        // Extra fields: price, old price and badge by position, the rest are facts.
        // Positions count the fields of the group, so a product without a value does not shift the others.
        $placed     = array();
        $facts      = array();
        $fieldOrder = array();
        if(!empty($item -> extrafields)){
            $groups     = ArrayHelper::getColumn((array) ExtraFieldsFrontHelper::getFieldGroupsByArticleId($item -> id), 'id');
            $groupRows  = array_filter((array) ExtraFieldsFrontHelper::getExtraFieldsByFieldGroupId($groups), static function($row){
                return !empty($row -> list_view);
            });
            foreach(array_values($groupRows) as $index => $row){
                $fieldOrder[$row -> id] = $index + 1;
            }
        }
        foreach(!empty($item -> extrafields) ? array_values($item -> extrafields) : array() as $field){
            $position   = $fieldOrder[$field -> id] ?? 0;
            $place      = array_search($position, $places, true);
            // Text cannot be an old price: it follows with the facts instead of being struck through.
            if($place === 'compare' && !preg_match('/\d/', strip_tags((string) $field -> getListing()))){
                $place  = false;
            }
            if($place !== false){
                $placed[$place] = $field;
            }else{
                $facts[]        = $field;
            }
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

        ob_start();
        if ($params->get('show_cat_author',0) or $showCategory
            or $params->get('show_cat_create_date',0) or $params->get('show_cat_modify_date',0)
            or $params->get('show_cat_publish_date',0) or $params->get('show_cat_parent_category',0)
            or $params->get('show_cat_hits',0) or $params->get('show_cat_tags',0)
            or !empty($item -> event -> beforeDisplayAdditionInfo)
            or !empty($item -> event -> afterDisplayAdditionInfo)){ ?>
                <div class="tp-portfolio__info">
                    <?php echo $item -> event -> beforeDisplayAdditionInfo;?>

                    <?php if ($showCategory){ ?>
                        <div class="tp-item-category">
                            <span class="tp-icon fas fa-folder-open" aria-hidden="true"></span>
                            <?php echo $categoryHtml; ?>
                        </div>
                    <?php } ?>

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

                    <?php echo $item -> event -> afterDisplayAdditionInfo; ?>
                </div>
        <?php }
        $info   = trim(ob_get_clean());

        ob_start();
        if($params -> get('show_cat_intro',1) && !empty($item -> introtext)){ ?>
                <div class="tp-item-introtext" itemprop="description"><?php echo $item -> introtext; ?></div>
        <?php }

        // The other extra fields in one line. The label is there for screen readers.
        if($factLimit > 0 && $facts){ ?>
                <dl class="tp-specs">
                    <?php foreach(array_slice($facts, 0, $factLimit) as $field){ ?>
                    <div class="tp-specs__item">
                        <dt><?php echo $field -> getTitle(); ?></dt>
                        <dd><?php echo $field -> getListing(); ?></dd>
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
    ?>
    <div data-filter-category="<?php echo $cat_filter; ?>" data-name="<?php
    echo $this -> escape($item -> title);?>" data-date="<?php echo strtotime($item -> created);
    ?>" data-hits="<?php echo (int) $item -> hits; ?>"<?php
    echo !empty($tag_filter)?' data-filter-tag="'.$tag_filter.'"':''?> data-tp-id="<?php echo $item -> id; ?>">
        <div class="<?php echo implode(' ', $cardClass); ?>" itemscope itemtype="http://schema.org/BlogPosting">
            <?php if($media){ ?>
            <div class="tp-card__visual">
                <?php echo $media; ?>
                <?php if(isset($placed['badge'])){ ?>
                <div class="tp-badge"><span class="tp-visually-hidden"><?php echo $placed['badge'] -> getTitle(); ?>: </span><?php echo $placed['badge'] -> getListing(); ?></div>
                <?php } ?>
            </div>
            <?php }
            if(isset($placed['price'])){ ?>
            <div class="tp-tag">
                <div class="tp-tag__price"><span class="tp-visually-hidden"><?php echo $placed['price'] -> getTitle(); ?>: </span><?php echo $placed['price'] -> getListing(); ?></div>
                <?php if(isset($placed['compare'])){ ?>
                <div class="tp-tag__old"><span class="tp-visually-hidden"><?php echo $placed['compare'] -> getTitle(); ?>: </span><?php echo $placed['compare'] -> getListing(); ?></div>
                <?php } ?>
            </div>
            <?php } ?>

            <?php if($edit || $title || $info || $content){ ?>
            <div class="tp-card__body">
                <?php echo $edit; ?>
                <?php if($title || $info){ ?>
                <div class="tp-card__head">
                    <?php echo $title.$info; ?>
                </div>
                <?php } ?>
                <?php echo $content; ?>
            </div>
            <?php } ?>
        </div>
    </div>
    <?php } ?>
</div>
<?php } ?>
