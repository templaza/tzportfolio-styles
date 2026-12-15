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

$item   = $this -> item;
$image  = $this -> image;
$params = $this -> params;

if($item && $image && isset($image -> url) && !empty($image -> url)):
    $image_url  = $image -> url;
    $size = 'o';
    if (isset($image->temp) && !empty($image->temp)) {
        $image_url_ext = JFile::getExt($image->temp);
        $image_url = str_replace('.' . $image_url_ext, '_' . $size . '.'
            . $image_url_ext, $image->temp);
        $image_url = JURI::root() . $image_url;
    }
?>
    <div class="tz_portfolio_plus_image">
        <a href="<?php echo $item -> link;?>">
            <img src="<?php echo $image -> url;?>"
                 alt="<?php echo $item -> title;?>"
                 title="<?php echo $item -> title;?>"
                 data-origin="<?php echo $image_url; ?>"
                 itemprop="thumbnailUrl"/>
        </a>
    </div>
<?php endif;?>
