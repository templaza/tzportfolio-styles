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

use Joomla\CMS\Factory;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioTemplate;

/*
 * The picture of the single article. With songs of the Music add-on it is a sleeve, and the disc in it turns while
 * one of them plays.
 */
if(($item = $this -> item) && !empty($item -> event -> onContentDisplayMediaType)){
    $helper = 'TemPlaza\\Component\\TZ_Portfolio\\AddOn\\Content\\Music\\Site\\Helper\\MusicHelper';
    $style  = TZ_PortfolioTemplate::getTemplate(true);
    $disc   = $style && (int) $style -> params -> get('disc', 1) && AddonHelper::getPlugin('content', 'music')
        && AddonHelper::getInstance('content', 'music') && class_exists($helper) && $helper::songs($item -> id);
    if($disc){
        Factory::getApplication() -> getDocument() -> getWebAssetManager() -> registerAndUseScript('tp.style.encore',
            'components/com_tz_portfolio/styles/encore/js/encore.js', array('version' => 'auto'), array('defer' => true));
    }
?>
<div class="tp-item-media<?php echo $disc ? ' tp-item-media--record' : ''; ?>">
    <?php if($disc){ ?><span class="tp-record__disc" aria-hidden="true"></span><?php } ?>
    <?php echo $item -> event -> onContentDisplayMediaType; ?>
</div>
<?php }
