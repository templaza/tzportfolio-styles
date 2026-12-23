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

/*
 * Extra fields of the article. The markup is the one of the core layout; the field that the style
 * option "Field to Count" names is also drawn in tally marks.
 */
$item   = $this -> item;
if($item && !empty($item -> extrafields)){
    $params     = $item -> params;
    $style      = TZ_PortfolioTemplate::getTemplate(true);
    $tallyField = $style ? (int) $style -> params -> get('tally', 1) : 1;
?>
<div class="tp-extrafield__list">
    <?php foreach(array_values($item -> extrafields) as $n => $field){
        $marks  = '';
        if($n + 1 == $tallyField){
            $this -> tallyValue = $field -> getListing();
            ob_start();
            include dirname(__DIR__).'/portfolio/default_tally.php';
            $marks  = trim(ob_get_clean());
        } ?>
    <div class="tp-extrafield__item<?php echo $marks ? ' tp-extrafield__item--tally' : ''; ?>">
        <?php if($field -> hasTitle()){ ?>
        <div class="tp-extrafield__label">
            <?php if($params -> get('show_cat_field_image', $field -> hasImage())){ ?>
            <span class="tp-extrafield__image"><img src="<?php echo $this -> escape($field -> getImage()); ?>" alt=""></span>
            <?php } ?>
            <?php echo $field -> getTitle(); ?>
        </div>
        <?php } ?>
        <div class="tp-extrafield__value"><?php echo $marks.$field -> getListing(); ?></div>
    </div>
    <?php } ?>
</div>
<?php } ?>
