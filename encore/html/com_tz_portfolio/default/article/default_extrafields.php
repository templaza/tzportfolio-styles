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

use Joomla\CMS\Uri\Uri;

/*
 * Extra fields of the single article. A field with the address of an audio file is shown as a player, a color as a dot.
 */
if(($item = $this -> item) && !empty($item -> extrafields)){
    $params = $item -> params;
?>
<div class="tp-extrafield__list">
    <?php foreach($item -> extrafields as $field){
        $value  = (string) $field -> getListing();
        $plain  = preg_match('/<a\s[^>]*href="([^"]+)"/i', $value, $match) ? html_entity_decode($match[1]) : trim(strip_tags($value));
        $audio  = preg_match('#^[^\s<>"]+\.(mp3|m4a|ogg|oga|opus|wav)(\?[^\s<>"]*)?$#i', $plain) && !preg_match('#^(?!https?:)[a-z][a-z0-9+.-]*:#i', $plain);
        if($audio && !preg_match('#^(https?:)?/#i', $plain)){
            $plain  = Uri::root(true).'/'.$plain;
        }
        ?>
    <div class="tp-extrafield__item<?php echo $audio?' tp-extrafield__item--audio':''; ?>">
        <?php if($field -> hasTitle()){ ?>
        <div class="tp-extrafield__label">
            <?php if($params -> get('show_cat_field_image', $field -> hasImage())){ ?>
            <span class="tp-extrafield__image"><img src="<?php echo $this -> escape($field -> getImage()); ?>" alt=""></span>
            <?php } ?>
            <?php echo $field -> getTitle(); ?>
        </div>
        <?php } ?>
        <div class="tp-extrafield__value">
            <?php if($audio){ ?>
            <audio controls preload="none" src="<?php echo $this -> escape($plain); ?>"></audio>
            <?php }elseif(preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', $plain)){ ?>
            <span class="tp-swatch" style="--tp-tint: <?php echo $plain; ?>"></span>
            <?php }else{
                echo $value;
            } ?>
        </div>
    </div>
    <?php } ?>
</div>
<?php
}
