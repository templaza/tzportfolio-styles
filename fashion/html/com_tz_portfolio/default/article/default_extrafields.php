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

use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioTemplate;

require_once JPATH_SITE.'/components/com_tz_portfolio/styles/fashion/helper.php';
require_once JPATH_SITE.'/components/com_tz_portfolio/styles/fashion/kinds.php';

// On a site with the template Fashion: the articles it knows get its page
if($row = TplFashionKinds::known($this->item)){
    include JPATH_SITE.'/components/com_tz_portfolio/styles/fashion/kinds/article/extrafields.php';

    return;
}

/*
 * Extra fields of the article page. The price stands above the others.
 */
if(($item = $this -> item) && !empty($item -> extrafields)){
    $params     = $item -> params;
    $options    = TplFashionHelper::options(TZ_PortfolioTemplate::getTemplate(true));
    $fields     = array_values((array) $item -> extrafields);
    $price      = TplFashionHelper::text(TplFashionHelper::take($fields, $options -> get('price')));
    // The number stands behind the picture already
    if($options -> get('display') == 'number'){
        TplFashionHelper::take($fields, $options -> get('number'));
    }
?>
<div class="tp-facts">
    <?php if($price !== ''){ ?>
    <p class="tp-facts__price"><?php echo $this -> escape($price); ?></p>
    <?php } ?>
    <?php if($fields){ ?>
    <div class="tp-extrafield__list">
        <?php foreach($fields as $field){
            $value  = (string) $field -> getListing();
            if(trim(strip_tags($value, '<img><iframe><video><audio>')) === ''){
                continue;
            }
            ?>
        <div class="tp-extrafield__item">
            <?php if($field -> hasTitle()){ ?>
            <div class="tp-extrafield__label">
                <?php if($params -> get('show_cat_field_image', $field -> hasImage()) && $field -> getImage()){ ?>
                <span class="tp-extrafield__image"><img src="<?php echo $this -> escape($field -> getImage()); ?>" alt=""></span>
                <?php } ?>
                <?php echo $field -> getTitle(); ?>
            </div>
            <?php } ?>
            <div class="tp-extrafield__value"><?php echo $value; ?></div>
        </div>
        <?php } ?>
    </div>
    <?php } ?>
</div>
<?php
}
