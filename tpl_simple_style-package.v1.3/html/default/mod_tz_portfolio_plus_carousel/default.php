<?php
/*------------------------------------------------------------------------

# TZ Portfolio Plus Carousel Module

# ------------------------------------------------------------------------

# Author:    DuongTVTemPlaza

# Copyright: Copyright (C) 2011-2018 tzportfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://www.tzportfolio.com

# Technical Support:  Forum - http://tzportfolio.com/forum

# Family website: http://www.templaza.com

-------------------------------------------------------------------------*/

// no direct access
defined('_JEXEC') or die;
$tzTemplate = TZ_Portfolio_PlusTemplate::getTemplateById($params -> get('template_id'));
$doc = JFactory::getDocument();
$tplParams = $tzTemplate->params;
if($list){
?>
<div id="module__<?php echo $module -> id;?>" class="tplSimple tpp-module-carousel tpp-module__carousel<?php echo $moduleclass_sfx;?>">
    <div class="owl-carousel owl-theme element">
        <?php foreach($list as $i => $item){
	        ?>
            <div class="TzInner" style="height: <?php echo $tplParams->get('module_carousel_height','450px'); ?>">
	            <?php
	            if(isset($item->event->onContentDisplayMediaType)){
		            ?>
                    <div class="TzArticleMedia">
                        <a href="<?php echo $item->link; ?>">
                            <div class="plusButton"></div>
                        </a>
			            <?php echo $item->event->onContentDisplayMediaType;?>
                    </div>
		            <?php
	            } ?>
            </div>
        <?php } ?>
    </div>
    <?php if($params -> get('show_view_all', 0)){?>
        <div class="tpp-portfolio__action text-center">
            <a href="<?php echo $params -> get('view_all_link');?>"<?php echo ($target = $params -> get('view_all_target'))?' target="'
                .$target.'"':'';?> class="btn btn-primary btn-view-all"><?php
                echo $params -> get('view_all_text', 'View All Portfolios');?></a>
        </div>
    <?php } ?>
</div>
<?php
}