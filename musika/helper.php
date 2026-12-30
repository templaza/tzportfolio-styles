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
if(!class_exists('TplMusikaHelper', false)){
    final class TplMusikaHelper
    {
        const DEFAULTS  = array(
            'display' => 'sleeve',
            'ratio' => '',
            'line' => 'Artist, Plays',
            'facts' => '2',
            'fact_fields' => '',
            'palette' => '1',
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

        /** Background, text and accent colour of a cover, as CSS custom properties. The text is always readable on the background. */
        public static function palette(string $image): string
        {
            static $palettes = null;
            static $new = 0;

            $file   = JPATH_ROOT.'/'.$image;
            if($image === '' || !function_exists('imagecreatefromstring')){
                return '';
            }
            $store  = JPATH_CACHE.'/tpl_musika/palettes.json';
            if($palettes === null){
                $palettes   = is_file($store) ? (array) json_decode((string) file_get_contents($store), true) : array();
            }
            $key    = $image.'@'.filemtime($file);
            if(!isset($palettes[$key])){
                // Large pictures are left alone, and one page reads a few new covers at most
                $size   = @getimagesize($file);
                if(!$size || $size[0] * $size[1] > 12000000 || $new++ >= 24 || !($source = @imagecreatefromstring((string) file_get_contents($file)))){
                    return '';
                }
                $palettes[$key] = self::readColours($source);
                if(!is_dir(dirname($store))){
                    @mkdir(dirname($store), 0755, true);
                }
                @file_put_contents($store, json_encode($palettes), LOCK_EX);
            }
            $vars   = '';
            foreach(array('--tp-cover', '--tp-cover-ink', '--tp-cover-mark') as $i => $name){
                if(preg_match('/^#[0-9a-f]{6}$/', (string) ($palettes[$key][$i] ?? ''))){
                    $vars  .= $name.':'.$palettes[$key][$i].';';
                }
            }
            return $vars;
        }

        /** The most common colour is the background, the clearest one the text, and the liveliest one the accent */
        private static function readColours($source): array
        {
            $n      = 64;
            $small  = imagecreatetruecolor($n, $n);
            imagefill($small, 0, 0, imagecolorallocate($small, 255, 255, 255));
            imagecopyresampled($small, $source, 0, 0, 0, 0, $n, $n, imagesx($source), imagesy($source));
            $bins   = array();
            for($y = 0; $y < $n; $y++){
                for($x = 0; $x < $n; $x++){
                    $c  = imagecolorat($small, $x, $y);
                    $c  = array(($c >> 16) & 255, ($c >> 8) & 255, $c & 255);
                    // The edge of a cover weighs more, because it touches the page
                    $w  = ($x < 3 || $y < 3 || $x > $n - 4 || $y > $n - 4) ? 3 : 1;
                    $k  = ($c[0] >> 5).'-'.($c[1] >> 5).'-'.($c[2] >> 5);
                    $bins[$k]   = $bins[$k] ?? array(0, 0, 0, 0);
                    for($i = 0; $i < 3; $i++){
                        $bins[$k][$i]  += $c[$i] * $w;
                    }
                    $bins[$k][3]   += $w;
                }
            }
            usort($bins, function($a, $b){ return $b[3] <=> $a[3]; });
            $colours    = array();
            foreach(array_slice($bins, 0, 24) as $bin){
                if($bin[3] > 14){
                    $colours[]  = array($bin[0] / $bin[3], $bin[1] / $bin[3], $bin[2] / $bin[3], $bin[3]);
                }
            }
            $light  = function($c){
                $v  = array_map(function($x){ return $x / 255 <= .03928 ? $x / 255 / 12.92 : pow(($x / 255 + .055) / 1.055, 2.4); }, array_slice($c, 0, 3));
                return .2126 * $v[0] + .7152 * $v[1] + .0722 * $v[2];
            };
            $contrast   = function($a, $b) use ($light){
                $a  = $light($a);
                $b  = $light($b);
                return (max($a, $b) + .05) / (min($a, $b) + .05);
            };
            $back   = $colours[0] ?? array(18, 18, 20, 1);
            $ink    = null;
            foreach($colours as $c){
                if($contrast($back, $c) >= 4.5 && (!$ink || $contrast($back, $c) > $contrast($back, $ink))){
                    $ink    = $c;
                }
            }
            $ink    = $ink ?: ($contrast($back, array(255, 255, 255)) > $contrast($back, array(14, 14, 16)) ? array(255, 255, 255) : array(14, 14, 16));
            $mark   = $ink;
            $best   = 0;
            foreach($colours as $c){
                $far    = min(abs($c[0] - $ink[0]) + abs($c[1] - $ink[1]) + abs($c[2] - $ink[2]), 200) + max($c[0], $c[1], $c[2]) - min($c[0], $c[1], $c[2]);
                if($contrast($back, $c) >= 1.7 && $far > 90 && $far * sqrt($c[3]) > $best){
                    $best   = $far * sqrt($c[3]);
                    $mark   = $c;
                }
            }
            return array_map(function($c){ return vsprintf('#%02x%02x%02x', array_map('intval', array_map('round', array_slice($c, 0, 3)))); }, array($back, $ink, $mark));
        }
    }
}
