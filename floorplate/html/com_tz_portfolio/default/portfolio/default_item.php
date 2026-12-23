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
 * (tp-grid, tp-card, data-filter-* attributes read by tp-portfolio.js). The image stands
 * between the walls of a floor plan, and one extra field is drawn as a table with seats.
 */
if($items = $this -> items){
    $pparams        = $this -> params;
    $style          = TZ_PortfolioTemplate::getTemplate(true);
    // Style options; the defaults apply until the layout is saved in the admin.
    $tplParams      = clone $style -> params;
    foreach(array('facts' => 2, 'seats' => 1, 'door' => 1) as $name => $value){
        $tplParams -> def($name, $value);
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

    // Style options
    $door       = (bool) $tplParams -> get('door', 1);
    $seatField  = (int) $tplParams -> get('seats', 1);
    $factLimit  = (int) $tplParams -> get('facts', 2);

    // A table from above with a seat for everybody: 12 units for each seat along the table
    $drawSeats  = function($people){
        $ends   = $people > 4 ? 2 : 0;
        $side   = (int) ceil(($people - $ends) / 2);
        $length = $side * 12 + 4;
        $left   = $ends ? 11 : 1;
        $seat   = '<rect class="tp-seat" x="%s" y="%s" width="8" height="8" rx="2.5"/>';
        $svg    = '';
        for($i = 0; $i < $people - $ends; $i++){
            $svg    .= sprintf($seat, $left + 4 + floor($i / 2) * 12, $i % 2 ? 26 : 0);
        }
        if($ends){
            $svg    .= sprintf($seat, 0, 13).sprintf($seat, $left + $length + 3, 13);
        }
        $width  = $length + $left * 2;
        return '<svg class="tp-seats" viewBox="0 0 '.$width.' 34" width="'.$width.'" height="34" aria-hidden="true">'
            .'<rect class="tp-table" x="'.$left.'" y="11" width="'.$length.'" height="12" rx="2"/>'.$svg.'</svg>';
    };
?>
<div class="<?php echo implode(' ', $gridClass); ?>"<?php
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

        // The field with the seats does not appear in the list of facts again.
        $fields     = !empty($item -> extrafields) ? array_values($item -> extrafields) : array();
        $seatsHtml  = '';
        if($seatField > 0 && isset($fields[$seatField - 1])){
            $field      = $fields[$seatField - 1];
            $value      = trim((string) $field -> getListing());
            $people     = preg_match('/^\D*(\d{1,3})(?!\d)/', html_entity_decode(strip_tags($value)), $match) ? (int) $match[1] : 0;
            if($value !== ''){
                $seatsHtml  = '<div class="tp-card__seats">'.($people > 0 && $people <= 24 ? $drawSeats($people) : '')
                    .'<div class="tp-card__people"><span class="tp-facts__label">'.$field -> getTitle().'</span> '.$value.'</div></div>';
            }
            unset($fields[$seatField - 1]);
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

        echo $seatsHtml;

        // Extra fields as facts. A definition list keeps the label and the value together for screen readers.
        if($factLimit > 0 && $fields){ ?>
                <dl class="tp-facts">
                    <?php foreach(array_slice($fields, 0, $factLimit) as $field){ ?>
                    <div class="tp-facts__item">
                        <dt class="tp-facts__label"><?php echo $field -> getTitle(); ?></dt>
                        <dd class="tp-facts__value"><?php echo $field -> getListing(); ?></dd>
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
                <?php if($door){ ?>
                <span class="tp-card__door" aria-hidden="true"></span>
                <?php } ?>
            </div>
            <?php } ?>
            <?php if($edit || $title || $info){ ?>
            <div class="tp-card__head">
                <?php echo $info.$title.$edit; ?>
            </div>
            <?php } ?>
            <?php if($content){ ?>
            <div class="tp-card__body"><?php echo $content; ?></div>
            <?php } ?>
        </div>
    </div>
    <?php } ?>
</div>
<?php } ?>
