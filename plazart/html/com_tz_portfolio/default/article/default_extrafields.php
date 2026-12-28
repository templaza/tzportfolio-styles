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


use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\Language\Text;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioTemplate;

/*
 * The side column of an article: price box, extra fields as a list and the modules of one position,
 * for example the contact person and a form.
 */
$item   = $this -> item;
$style  = TZ_PortfolioTemplate::getTemplate(true);
$params = clone $style -> params;
foreach(array('status_field' => 1, 'price_field' => 2, 'offer_link' => '#ask', 'side_position' => 'portfolio-side') as $name => $value){
    // An option that was left empty on purpose stays empty (def() would replace it)
    if(!$params -> exists($name)){
        $params -> set($name, $value);
    }
}
TZ_PortfolioTemplate::loadLanguage($style -> template);

$status = $price = '';
$rows   = array();
foreach($item -> extrafields ?? array() as $field){
    if($field -> id && (int) $field -> id === (int) $params -> get('status_field')){
        $status = trim(strip_tags((string) $field -> getListing()));
    }elseif($field -> id && (int) $field -> id === (int) $params -> get('price_field')){
        $price  = trim(strip_tags((string) $field -> getListing()));
    }else{
        $rows[] = $field;
    }
}
$slug   = ApplicationHelper::stringURLSafe($status);
$key    = 'TPL_PLAZART_PRICE_'.strtoupper(str_replace('-', '_', $slug));
$lang   = Factory::getApplication() -> getLanguage();
$label  = Text::_($price === '' ? 'TPL_PLAZART_STATUS' : ($slug !== '' && $lang -> hasKey($key) ? $key : 'TPL_PLAZART_PRICE'));
$modules    = $params -> get('side_position') ? ModuleHelper::getModules($params -> get('side_position')) : array();
?>
<div class="tp-machine-side">
    <?php if($price !== '' || $status !== ''){ ?>
    <div class="tp-side-box tp-offer">
        <div class="tp-price">
            <span class="tp-price__label"><?php echo $label; ?></span>
            <strong class="tp-price__value"><?php echo $this -> escape($price === '' ? $status : $price); ?></strong>
        </div>
        <?php if($modules && $params -> get('offer_link')){ ?>
        <a class="tp-offer__button" href="<?php echo $this -> escape($params -> get('offer_link')); ?>"><?php echo Text::_('TPL_PLAZART_OFFER'); ?></a>
        <?php } ?>
    </div>
    <?php } ?>
    <?php if($rows){ ?>
    <div class="tp-side-box">
        <h2 class="tp-side-title"><?php echo Text::_('TPL_PLAZART_DATA'); ?></h2>
        <dl class="tp-specs">
            <?php foreach($rows as $field){ ?>
            <div class="tp-specs__item">
                <dt><?php echo $field -> getTitle(); ?></dt>
                <dd><?php echo $field -> getListing(); ?></dd>
            </div>
            <?php } ?>
        </dl>
    </div>
    <?php } ?>
    <?php foreach($modules as $module){
        echo ModuleHelper::renderModule($module, array('style' => 'none'));
    } ?>
</div>
