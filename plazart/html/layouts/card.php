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
use Joomla\CMS\Language\Text;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioTemplate;

/*
 * One card of the style. The portfolio view, the related articles and the module layout of a template
 * (LayoutHelper::render('card', $data, .../styles/plazart/html/layouts)) share this file.
 *
 * $displayData: item, link, media (HTML), fields (extra fields), params (style options),
 *               category (HTML), text (HTML), info (HTML), readmore (bool)
 */
extract($displayData + array('media' => '', 'fields' => array(), 'params' => null, 'category' => '', 'text' => '', 'info' => '', 'readmore' => true));

$lang   = Factory::getApplication() -> getLanguage();
TZ_PortfolioTemplate::loadLanguage('plazart');

$esc    = static function($value){ return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); };
$limit  = (int) $params -> get('facts', 4);

// Two extra fields have a job of their own: the ribbon over the image and the price
$status = $price = '';
$facts  = array();
foreach($fields ?: array() as $field){
    $id = (int) $field -> id;
    if($id && $id === (int) $params -> get('status_field', 0)){
        $status = trim(strip_tags((string) $field -> getListing()));
    }elseif($id && $id === (int) $params -> get('price_field', 0)){
        $price  = trim(strip_tags((string) $field -> getListing()));
    }elseif(!in_array($id, array_map('intval', (array) $params -> get('skip_fields', array())), true)){
        $facts[]    = $field;
    }
}
$facts  = array_slice($facts, 0, $limit);
$slug   = ApplicationHelper::stringURLSafe($status);

// "Rental price" for the status "For rent": add TPL_PLAZART_PRICE_{STATUS} to the language file for more
$key    = 'TPL_PLAZART_PRICE_'.strtoupper(str_replace('-', '_', $slug));
$label  = Text::_($price === '' ? 'TPL_PLAZART_STATUS' : ($slug !== '' && $lang -> hasKey($key) ? $key : 'TPL_PLAZART_PRICE'));
$price  = $price === '' ? $status : $price;
?>
<article class="tp-card tp-machine<?php echo $media ? '' : ' tp-card--no-media'; ?><?php echo !empty($item -> featured) ? ' tp-card--featured' : ''; ?>">
    <div class="tp-machine__head">
        <h3 class="tp-item-title"><a href="<?php echo $esc($link); ?>"><?php echo $esc($item -> title); ?></a></h3>
        <?php if($category){ ?><div class="tp-machine__category"><?php echo $category; ?></div><?php } ?>
    </div>
    <?php if($media){ ?>
    <div class="tp-machine__visual">
        <?php echo $media; ?>
        <?php if($status !== ''){ ?><span class="tp-ribbon tp-ribbon--<?php echo $slug; ?>"><?php echo $esc($status); ?></span><?php } ?>
    </div>
    <?php } ?>
    <div class="tp-machine__body">
        <?php echo $info.$text; ?>
        <?php if($facts){ ?>
        <dl class="tp-facts">
            <?php foreach($facts as $field){ ?>
            <div class="tp-facts__item">
                <dt class="tp-facts__label"><?php echo $field -> getTitle(); ?></dt>
                <dd class="tp-facts__value"><?php echo $field -> getListing(); ?></dd>
            </div>
            <?php } ?>
        </dl>
        <?php } ?>
        <?php if($price !== '' || $readmore){ ?>
        <div class="tp-machine__foot">
            <?php if($price !== ''){ ?>
            <div class="tp-price"><span class="tp-price__label"><?php echo $label; ?></span> <strong class="tp-price__value"><?php echo $esc($price); ?></strong></div>
            <?php } ?>
            <?php if($readmore){ ?>
            <a class="tp-item-readmore" href="<?php echo $esc($link); ?>"><?php echo Text::_('TPL_PLAZART_VIEW'); ?><span class="visually-hidden"> <?php echo $esc($item -> title); ?></span></a>
            <?php } ?>
        </div>
        <?php } ?>
    </div>
</article>
