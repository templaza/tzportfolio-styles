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
use Joomla\CMS\Uri\Uri;
use Joomla\Filesystem\File;
use Joomla\Utilities\ArrayHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioTemplate;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\ArticleHelper;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\RouteHelper;

/*
 * Grid items of the portfolio view. The markup is the one of the core layout
 * (tp-grid, tp-card, data-filter-* attributes read by tp-portfolio.js), with the
 * layout of the style set in $tpLayout below. Everything else is done in the style's SCSS.
 */
$tpLayout   = array(
    // Where the title and the meta go: 'below' the media, in an 'overlay' on the media, or
    // 'none' for media-only tiles (items without media always show them below).
    'info'      => 'overlay',
    // Zoom (lightbox) and link buttons in the overlay of the media.
    'actions'   => true,
    // A link covering the media, used for a frame (Art Gallery).
    'frame'     => false,
    // Show the introtext, extra fields and "Read more" when the menu item enables them.
    'content'   => false,
    // Category (and a "Featured" badge) above the title instead of in the meta line.
    'kicker'    => false,
    // Meta line after the introtext instead of under the title.
    'info_after'=> false,
    // Language key of a link shown over the media on hover ('' for none).
    'cover_link'=> '',
);

if($items = $this -> items){
    $pparams        = $this -> params;
    $style          = TZ_PortfolioTemplate::getTemplate(true);
    // Style options; the defaults apply until the layout is saved in the admin.
    $tplParams      = clone $style -> params;
    foreach(array('ratio' => '5:3', 'bgcolor' => 'rgba(0, 0, 0, 0.5)', 'textcolor' => 'rgba(255, 255, 255, 1)') as $name => $value){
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

    // Style options, passed to the SCSS as CSS custom properties.
    $vars   = array();
    if(preg_match('/^\s*(\d+(?:\.\d+)?)\s*:\s*(\d+(?:\.\d+)?)\s*$/', (string) $tplParams -> get('ratio', ''), $m)){
        $vars['--tp-card-ratio']    = $m[1].' / '.$m[2];
        $gridClass[]                = 'tp-grid--ratio';
    }
    if(is_numeric(trim((string) $tplParams -> get('padding', '')))){
        $vars['--tp-item-padding']  = (float) $tplParams -> get('padding').'px';
    }
    if($tplParams -> exists('grayscale')){
        $vars['--tp-grayscale']     = max(0, min(100, (int) $tplParams -> get('grayscale'))).'%';
    }
    foreach(array('bgcolor' => '--tp-overlay-bg', 'textcolor' => '--tp-overlay-color',
        'backgroundcolor' => '--tp-info-bg') as $name => $var){
        if(preg_match('/^(#[0-9a-f]{3,8}|rgba?\([\d\s.,%]+\))$/i', trim((string) $tplParams -> get($name, '')))){
            $vars[$var] = trim($tplParams -> get($name));
        }
    }
    $styleAttr  = '';
    foreach($vars as $var => $value){
        $styleAttr .= $var.':'.$value.';';
    }

    // Lightbox: fancybox of the core, opened from the zoom buttons (data-fancybox).
    $lightbox   = $tpLayout['actions'] && $tplParams -> get('lightbox', 1);
    if($lightbox){
        $wa = $this -> document -> getWebAssetManager();
        $wa -> getRegistry() -> addExtensionRegistryFile('com_tz_portfolio');
        $wa -> useScript('jquery');
        $wa -> useStyle('com_tz_portfolio.fancybox') -> useScript('com_tz_portfolio.fancybox');
        if(($buttons = $tplParams -> get('lightbox_option')) && is_array($buttons)){
            $buttons    = array_values(array_intersect($buttons, array('zoom', 'share', 'slideShow', 'fullScreen',
                'download', 'thumbs', 'close')));
            $wa -> addInlineScript('jQuery(function($){$.fancybox.defaults.buttons='.json_encode($buttons).';});',
                array(), array(), array('com_tz_portfolio.fancybox'));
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

        // Style option "Use Project Link": items open the article's project link.
        $link   = $item -> link;
        if($tplParams -> get('project_link', 0) && ($projectLink = trim((string) $params -> get('project_link', '')))){
            $link   = $projectLink;
        }

        // Large image for the lightbox
        $zoom   = '';
        if($lightbox && isset($item -> media -> image -> url) && $item -> media -> image -> url){
            $src    = $item -> media -> image -> url;
            $ext    = File::getExt($src);
            $large  = ArticleHelper::convertImageLegacy(preg_replace('/\.'.preg_quote($ext, '/').'$/', '_o.'.$ext, $src));
            $zoom   = Uri::base(true).'/'.(is_file(JPATH_ROOT.'/'.$large) ? $large : ArticleHelper::convertImageLegacy($src));
        }

        $media      = $this -> loadTemplate('media');
        $overlay    = $media && $tpLayout['info'] == 'overlay';
        $below      = !$media || $tpLayout['info'] == 'below';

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

        $kicker = '';
        if($tpLayout['kicker'] && ($showCategory || $item -> featured)){
            $kicker = '<div class="tp-item-kicker">'
                .($item -> featured ? '<span class="tp-item-featured"><span class="fas fa-star" aria-hidden="true"></span> '
                    .Text::_('JFEATURED').'</span>' : '')
                .($showCategory ? '<span class="tp-item-category">'.$categoryHtml.'</span>' : '')
                .'</div>';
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
        $title  = $kicker.trim(ob_get_clean());

        ob_start();
        if ($params->get('show_cat_author',0) or ($showCategory && !$tpLayout['kicker'])
            or $params->get('show_cat_create_date',0) or $params->get('show_cat_modify_date',0)
            or $params->get('show_cat_publish_date',0) or $params->get('show_cat_parent_category',0)
            or $params->get('show_cat_hits',0) or $params->get('show_cat_tags',0)
            or !empty($item -> event -> beforeDisplayAdditionInfo)
            or !empty($item -> event -> afterDisplayAdditionInfo)){ ?>
                <div class="tp-portfolio__info">
                    <?php echo $item -> event -> beforeDisplayAdditionInfo;?>

                    <?php if ($showCategory && !$tpLayout['kicker']){ ?>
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
                        $author = '<span itemprop="name">'.($item->created_by_alias ?: $item->author).'</span>'; ?>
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
        if($tpLayout['content']){
            if($params -> get('show_cat_intro',1) && !empty($item -> introtext)){ ?>
                <div class="tp-item-introtext" itemprop="description">
                    <?php echo ($limit = (int) $tplParams -> get('introtext_cuttext', 0))
                        ? HTMLHelper::_('string.truncate', strip_tags($item -> introtext), $limit) : $item -> introtext; ?>
                </div>
            <?php }
            echo $this -> loadTemplate('extrafields');
        }
        echo $item -> event -> contentDisplayVote;
        echo $item -> event -> beforeDisplayContent;
        echo $item -> event -> contentDisplayListView;
        if($tpLayout['content'] && $params -> get('show_cat_readmore',1)){ ?>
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

                <?php if($tpLayout['cover_link']){ ?>
                <a class="tp-card__cover-link" href="<?php echo $this -> escape($link); ?>"><?php echo Text::_($tpLayout['cover_link']); ?></a>
                <?php } ?>

                <?php if($tpLayout['frame']){ ?>
                <a class="tp-card__frame" href="<?php echo $this -> escape($link); ?>" aria-hidden="true" tabindex="-1"></a>
                <?php } ?>

                <?php if($overlay || $tpLayout['actions']){ ?>
                <div class="tp-card__overlay">
                    <?php if($overlay){ ?>
                    <div class="tp-card__overlay-info">
                        <?php echo $title.$info; ?>
                    </div>
                    <?php } ?>
                    <?php if($tpLayout['actions']){ ?>
                    <div class="tp-card__actions">
                        <?php if($zoom){ ?>
                        <a class="tp-card__action tp-card__action--zoom" href="<?php echo $this -> escape($zoom); ?>"
                           data-fancybox="tp-portfolio" data-caption="<?php echo $this -> escape($item -> title); ?>"
                           title="<?php echo $this -> escape($item -> title); ?>"><span class="fas fa-magnifying-glass" aria-hidden="true"></span></a>
                        <?php } ?>
                        <a class="tp-card__action tp-card__action--link" href="<?php echo $this -> escape($link); ?>"
                           title="<?php echo $this -> escape($item -> title); ?>"><span class="fas fa-link" aria-hidden="true"></span></a>
                    </div>
                    <?php } ?>
                </div>
                <?php } ?>
            </div>
            <?php } ?>

            <?php if($edit || ($below && ($title || $info)) || $content){ ?>
            <div class="tp-card__body">
                <?php echo $edit; ?>
                <?php echo $below ? $title.($tpLayout['info_after'] ? '' : $info) : ''; ?>
                <?php echo $content; ?>
                <?php echo $below && $tpLayout['info_after'] ? $info : ''; ?>
            </div>
            <?php } ?>
        </div>
    </div>
    <?php } ?>
</div>
<?php } ?>
