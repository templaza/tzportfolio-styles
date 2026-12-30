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

use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;

/*
 * Functions shared by the portfolio view and the article page of the style.
 */
if(!class_exists('TplFoodzHelper', false)){
    final class TplFoodzHelper
    {
        const DEFAULTS  = array(
            'display' => 'plate',
            'ratio' => '',
            'line' => 'Name on the board, Wind, Date',
            'price' => 'Price',
            'facts' => '2',
            'fact_fields' => '',
            'courses' => '0',
            'shutter' => '#1b5a45',
            'heading_font' => 'style'
        );

        /** Options of the layout. A default only applies to an option that was never saved, so an empty one stays empty. */
        public static function options($style): Registry
        {
            $options    = $style ? clone $style -> params : new Registry;
            foreach(self::DEFAULTS as $name => $value){
                if(!$options -> exists($name)){
                    $options -> set($name, $value);
                }
            }
            if(!preg_match('/^[a-z]+$/', (string) $options -> get('display'))){
                $options -> set('display', self::DEFAULTS['display']);
            }
            return $options;
        }

        /** Takes the first field with one of the names (title or name of the extra field, commas between them) and a value out of the list */
        public static function take(array &$fields, $names)
        {
            foreach(array_filter(array_map('trim', explode(',', (string) $names)), 'strlen') as $name){
                foreach($fields as $key => $field){
                    if((mb_strtolower((string) $field -> getTitle()) === mb_strtolower($name) || strcasecmp((string) $field -> getName(), $name) === 0)
                        && self::text($field) !== ''){
                        unset($fields[$key]);
                        return $field;
                    }
                }
            }
            return null;
        }

        /** Value of an extra field without markup */
        public static function text($field): string
        {
            return $field ? trim(html_entity_decode(strip_tags((string) $field -> getListing()), ENT_QUOTES | ENT_HTML5, 'UTF-8')) : '';
        }

        /** The other extra fields: the named ones in this order, or the first ones when no name is given */
        public static function facts(array $fields, $names, int $limit): array
        {
            $facts  = array();
            if(trim((string) $names) !== ''){
                foreach(explode(',', (string) $names) as $name){
                    if($field = self::take($fields, $name)){
                        $facts[]    = $field;
                    }
                }
                return $facts;
            }
            foreach($fields as $field){
                if(count($facts) >= $limit){
                    break;
                }
                if(trim(strip_tags((string) $field -> getListing(), '<img>')) !== ''){
                    $facts[]    = $field;
                }
            }
            return $facts;
        }

        /** File of the picture of an article, relative to the site. A small size is enough to look at it. Empty when there is none. */
        public static function image($item): string
        {
            $media  = is_string($item -> media ?? null) ? json_decode($item -> media) : ($item -> media ?? null);
            $url    = (string) ($media -> image -> url ?? '');
            $root   = Uri::root(true).'/';

            $url    = ltrim(strpos($url, $root) === 0 ? substr($url, strlen($root)) : $url, '/');
            if($url === '' || strpos($url, '..') !== false){
                return '';
            }
            // picture.jpg is stored as picture_o.jpg, with smaller sizes beside it
            foreach(array('_m', '_s', '_l', '_o', '') as $size){
                $file   = preg_replace('/(\.[a-z0-9]+)$/i', $size.'$1', $url);
                if(is_file(JPATH_ROOT.'/'.$file)){
                    return $file;
                }
            }
            return '';
        }

        /** Tells if a picture has a transparent background. PNG and WebP say so in their first bytes. */
        public static function isCutout(string $image): bool
        {
            $file   = JPATH_ROOT.'/'.$image;
            if($image === ''){
                return false;
            }
            $head   = (string) file_get_contents($file, false, null, 0, 32);
            if(strncmp($head, "\x89PNG", 4) === 0){
                return in_array(ord($head[25] ?? "\0"), array(4, 6), true);
            }
            if(substr($head, 8, 4) === 'WEBP'){
                $flag   = ord($head[substr($head, 12, 4) === 'VP8L' ? 24 : 20] ?? "\0");
                return in_array(substr($head, 12, 4), array('VP8X', 'VP8L'), true) && ($flag & 0x10);
            }
            return (bool) preg_match('/\.svg$/i', $image);
        }
    }
}
