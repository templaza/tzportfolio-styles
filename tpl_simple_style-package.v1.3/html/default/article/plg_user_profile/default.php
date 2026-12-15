<?php
/*------------------------------------------------------------------------

# TZ Portfolio Plus Extension

# ------------------------------------------------------------------------

# Author:    DuongTVTemPlaza

# Copyright: Copyright (C) 2011-2018 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

# Family website: http://www.templaza.com

# Family Support: Forum - https://www.templaza.com/Forums.html

-------------------------------------------------------------------------*/

// no direct access
defined('_JEXEC') or die;

$params     = $this -> params;
if($params -> get('show_about_author', 1) && ($author = $this -> authorAbout)){
    $this -> document -> addStyleSheet(TZ_Portfolio_PlusUri::base(true).'/addons/user/profile/css/style.css',
        array('version' => 'auto', 'relative' => true));

    $avaName    =   '';
    $arrName    =   explode(' ',$author -> name);

    for ($i=0; $i<count($arrName); $i++){
        if ($word = trim($arrName[$i])) {
            $avaName.=$word[0];
        }
    }
    ?>
    <div class="tpp-author-about border p-3 mb-3">
        <div class="media">
            <div class="d-flex justify-content-center rounded-sm avatar media-left mr-3<?php echo (!$author -> avatar)? ' tpp-avatar__bg-'.rand(1,5):'';?>">
                <?php if($author -> avatar){?>
                    <img src="<?php echo JUri::root().$author -> avatar;?>" alt="<?php echo $author -> name;?>"/>
                <?php }else{?>
                    <span class="align-self-center symbol"><?php echo $avaName; ?></span>
                <?php }?>
            </div>
            <div class="media-body">
                <h3 class="h3 title"><?php echo $author -> name; ?></h3>

                <?php if(($params -> get('show_email_user', 1) && $author -> email) ||
                    ($params -> get('show_gender_user', 1) && $author -> gender) ||
                    ($params -> get('show_url_user',1) AND !empty($author -> url))){?>
                    <ul class="list-inline ml-0 muted text-muted mb-0">
                        <?php if($params -> get('show_email_user', 1) && $author -> email){?>
                            <li class="list-inline-item email hasTooltip" data-toggle="tooltip" title="<?php echo JText::_('TP_STYLE_EMAIL');?>">
                                <i class="tpr tp-envelope"></i>
                                <?php
                                echo $author -> email;?></li>
                        <?php } ?>
                        <?php if($params -> get('show_gender_user', 1) && $author -> gender){?>
                            <li class="list-inline-item hasTooltip" data-toggle="tooltip" title="<?php
                            echo JText::_('TP_STYLE_GENDER');?>">
                                <i class="tps tp-venus-mars"></i>
                                <?php
                                echo ($author -> gender == 'm')?JText::_('COM_TZ_PORTFOLIO_PLUS_MALE'):JText::_('COM_TZ_PORTFOLIO_PLUS_FEMALE');
                                ?></li>
                        <?php } ?>
                        <?php if($params -> get('show_url_user',1) AND !empty($author -> url)){?>
                            <li class="list-inline-item hasTooltip" data-toggle="tooltip" title="<?php
                            echo JText::_('TP_STYLE_WEBSITE');?>">
                                <i class="tps tp-globe" aria-hidden="true"></i>
                                <a href="<?php echo $author -> url;?>" target="_blank">
                                    <?php echo $author -> url;?>
                                </a>
                            </li>
                        <?php } ?>
                    </ul>
                <?php } ?>

                <?php if($params -> get('show_social_link_user', 1) && (!empty($author -> twitter)
                        || !empty($author -> facebook) || !empty($author -> instagram)
                        || !empty($author -> googleplus))){?>
                    <ul class="list-inline social muted text-muted">
                        <?php if($author -> twitter){?>
                            <li class="list-inline-item">
                                <a href="<?php echo $author -> twitter; ?>" target="_blank" class="hasTooltip" title="<?php
                                echo JText::_('PLG_USER_PROFILE_TWITTER');?>" data-toggle="tooltip">
                                    <i class="tpb tp-twitter" aria-hidden="true"></i>
                                </a>
                            </li>
                        <?php } ?>
                        <?php if($author -> facebook){?>
                            <li class="list-inline-item">
                                <a href="<?php echo $author -> facebook; ?>" target="_blank" class="hasTooltip" title="<?php
                                echo JText::_('PLG_USER_PROFILE_FACEBOOK');?>" data-toggle="tooltip"><i class="tpb tp-facebook"></i></a>
                            </li>
                        <?php } ?>
                        <?php if($author -> instagram){?>
                            <li class="list-inline-item">
                                <a href="<?php echo $author -> instagram; ?>" target="_blank" class="hasTooltip" title="<?php
                                echo JText::_('PLG_USER_PROFILE_INSTAGRAM');?>" data-toggle="tooltip"><i class="tpb tp-instagram"></i></a>
                            </li>
                        <?php } ?>
                        <?php if($author -> googleplus){?>
                            <li class="list-inline-item">
                                <a href="<?php echo $author -> googleplus; ?>" target="_blank" class="hasTooltip" title="<?php
                                echo JText::_('PLG_USER_PROFILE_GOOGLEPLUS');?>" data-toggle="tooltip"><i class="tpb tp-google-plus-g"></i></a>
                            </li>
                        <?php } ?>
                    </ul>
                <?php } ?>
            </div>
        </div>
        <?php if($params -> get('show_description_user', 1)  AND !empty($author -> description)){?>
            <div class="description">
                <?php echo $author -> description; ?>
            </div>
        <?php } ?>
    </div>
    <?php
}