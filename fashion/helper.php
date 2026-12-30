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

use Joomla\CMS\Filter\OutputFilter;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;

/*
 * Functions shared by the portfolio view and the article page of the style.
 */
if(!class_exists('TplFashionHelper', false)){
    final class TplFashionHelper
    {
        const DEFAULTS  = array(
            'display' => 'cloth',
            'ratio' => '',
            'line' => 'Cloth, Designer, Cut, Lives in',
            'price' => 'Price',
            'facts' => '1',
            'fact_fields' => '',
            'cloth' => 'Swatch',
            'cloth_folder' => 'images/cloth',
            'colours' => '#6f7480, #4f7ea3, #8a6f52, #5d6b57, #8d4a4a',
            'number' => 'Look number',
            'mark' => '#ff5436',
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

        /** Colours of an option. Only hex values are used, because they end up in a style attribute. */
        public static function colours($list, string $default): array
        {
            preg_match_all('/#[0-9a-f]{6}\b|#[0-9a-f]{3}\b/i', (string) $list, $m);

            return $m[0] ?: array($default);
        }

        /** The cloth behind an article: the picture of the cloth, or a colour for the weave of the style */
        public static function cloth(array &$fields, Registry $options, int $index): string
        {
            $name   = OutputFilter::stringURLSafe(self::text(self::take($fields, $options -> get('cloth'))));
            $folder = trim(str_replace('\\', '/', (string) $options -> get('cloth_folder')), '/ ');
            if($name !== '' && preg_match('#^[\w/.-]+$#', $folder) && strpos($folder, '..') === false){
                foreach(array('webp', 'jpg', 'jpeg', 'png', 'avif') as $type){
                    if(is_file(JPATH_ROOT.'/'.$folder.'/'.$name.'.'.$type)){
                        return '--tp-cloth:url('.Uri::root(true).'/'.$folder.'/'.$name.'.'.$type.');';
                    }
                }
            }
            $colours    = self::colours($options -> get('colours'), '#6f7480');

            return '--tp-cloth-colour:'.$colours[$index % count($colours)].';';
        }

        /** The number behind an article. Figures and letters only, because it ends up in a style attribute. */
        public static function number(array &$fields, Registry $options, int $index): string
        {
            $value  = preg_replace('/[^\p{L}\p{N}]/u', '', self::text(self::take($fields, $options -> get('number'))));

            return mb_substr((string) $value !== '' ? $value : (string) ($index + 1), 0, 3);
        }
    }
}
