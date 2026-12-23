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

/*
 * Extra fields of the single article. A field that ends with a colour, for example
 * "Copper #b0591f", is shown with a strand in that colour.
 */
if(($item = $this -> item) && !empty($item -> extrafields)){
    $params = $item -> params;
?>
<div class="tp-extrafield__list">
    <?php foreach($item -> extrafields as $field){
        $value  = (string) $field -> getListing();
        $shade  = preg_match('/^(.*?)\s*(#[0-9a-f]{6})$/iu', trim(strip_tags($value)), $match);
        ?>
    <div class="tp-extrafield__item<?php echo $shade?' tp-extrafield__item--shade':''; ?>"<?php echo $shade?' style="--tp-shade:'.$match[2].'"':''; ?>>
        <?php if($field -> hasTitle()){ ?>
        <div class="tp-extrafield__label">
            <?php if($params -> get('show_cat_field_image', $field -> hasImage())){ ?>
            <span class="tp-extrafield__image"><img src="<?php echo $this -> escape($field -> getImage()); ?>" alt=""></span>
            <?php } ?>
            <?php echo $field -> getTitle(); ?>
        </div>
        <?php } ?>
        <div class="tp-extrafield__value">
            <?php if($shade){ ?>
            <span class="tp-extrafield__strand" aria-hidden="true"></span>
            <?php echo $match[1] !== '' ? $match[1] : $match[2]; ?>
            <?php }else{
                echo $value;
            } ?>
        </div>
    </div>
    <?php } ?>
</div>
<?php
}
