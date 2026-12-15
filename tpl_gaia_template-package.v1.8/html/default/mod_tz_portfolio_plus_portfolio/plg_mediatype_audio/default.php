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

// No direct access.
defined('_JEXEC') or die;

$params = $this->params;
if($params -> get('mt_show_cat_audio',1)):
    list($width, $height) = getimagesize($audio -> thumbnail);
?>
<div class="tpGallery" itemprop="audio" itemscope itemtype="http://schema.org/AudioObject">
    <div class="tpTools">
        <a href="<?php echo $audio -> thumbnail;?>" class="tpZoom" data-size="960x166" data-type="video"
           data-video='<div class="wrapper"><div class="video-wrapper"><iframe class="pswp__video" width="960" height="166" src="<?php echo $audio -> url;?>" frameborder="0" allowfullscreen></iframe></div></div>'
           title="<?php echo $item -> title;?>">
            <i class="tp tp-search"></i>
        </a>
    </div>
    <a href="<?php echo $item -> link; ?>">
        <img src="<?php echo $audio -> thumbnail; ?>"
             title="<?php echo ($audio -> caption) ? ($audio -> caption) : ($item->title); ?>"
             alt="<?php echo ($audio -> caption) ? ($audio -> caption) : ($item->title); ?>"
             itemprop="thumbnailUrl"/>
    </a>
</div>
<?php
endif;