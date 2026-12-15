<?php
/*------------------------------------------------------------------------

# TZ Portfolio Plus Extension

# ------------------------------------------------------------------------

# author    DuongTVTemPlaza

# copyright Copyright (C) 2015 templaza.com. All Rights Reserved.

# @license - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Websites: http://www.templaza.com

# Technical Support:  Forum - http://templaza.com/Forum

-------------------------------------------------------------------------*/

//no direct access
defined('_JEXEC') or die();

JHtml::addIncludePath(JPATH_COMPONENT.'/helpers');

$params = &$this -> params;

$tzTemplate = TZ_Portfolio_PlusTemplate::getTemplate(true);
$tplParams  = $tzTemplate->params;
$ratio      =   $tplParams->get('ratio','5:3');

list($rwidth,$rheight)  =   explode(':', $ratio);

$lightboxopt=   $tplParams->get('lightbox_option',['zoom', 'slideShow', 'fullScreen', 'thumbs', 'close']);
if ($lightboxopt && is_array($lightboxopt)) {
    for ($i = 0 ; $i< count($lightboxopt); $i++) {
        $lightboxopt[$i]  =   '"'.$lightboxopt[$i].'"';
    }
    $lightboxopt=   is_array($lightboxopt) ? implode(',', $lightboxopt) : '';
} else {
    $lightboxopt=   '';
}


$doc    = JFactory::getDocument();

$doc -> addStyleSheet(JUri::base(true).'/components/com_tz_portfolio_plus/css/jquery.fancybox.min.css');

$doc -> addScript(JUri::base(true).'/components/com_tz_portfolio_plus/js/jquery.fancybox.min.js');
$doc -> addScript(TZ_Portfolio_PlusUri::base(true).'/templates/zalta/js/lightbox.min.js');

$doc -> addScriptDeclaration('(function($){
    "use strict";
    $(document).ready(function(){
        $(".tpSearch .TzItem").map(function () {
            var media = $(this).find(".TzArticleMedia"),
                colHeight  = ($(this).width() * '.$rheight.')/'.$rwidth.';
            media.height(colHeight);
        });
        zalta_lightbox(['.$lightboxopt.']);
    });
})(jQuery);');

$bootstrapClass = '';
if($params -> get('enable_bootstrap',1) && $params -> get('bootstrapversion', 4) == 4){
    $bootstrapClass = 'tpp-bootstrap ';
}elseif($params -> get('enable_bootstrap',1) && $params -> get('bootstrapversion', 4) == 3){
    $bootstrapClass = 'tzpp_bootstrap3 ';
}
?>
<div class="<?php echo $bootstrapClass;?>tpSearch<?php echo $this->pageclass_sfx;?> tplzalta">
    <?php if ($params->get('show_page_heading', 1)){ ?>
    <h1 class="page-heading">
        <?php echo $this->escape($params->get('page_heading')); ?>
    </h1>
    <?php } ?>

    <?php
    echo $this->loadTemplate('form');
    ?>

    <div class="total">
        <?php echo JText::plural('COM_TZ_PORTFOLIO_PLUS_SEARCH_KEYWORD_N_RESULTS', '<span class="badge badge-info">'
            . $this -> total . '</span>');?>
    </div>

    <?php if($this -> items){
        echo $this -> loadTemplate('results');
    }else{
        echo $this->loadTemplate('error');
    } ?>
</div>

