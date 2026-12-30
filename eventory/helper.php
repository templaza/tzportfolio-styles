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
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

/*
 * Functions shared by the portfolio view and the article page of the style.
 */
if(!class_exists('TplEventoryHelper', false)){
    final class TplEventoryHelper
    {
        const DEFAULTS  = array(
            'display' => 'sign',
            'ratio' => '',
            'date' => 'Date, Day',
            'until' => 'Last day',
            'time' => 'Doors, Starts',
            'end' => 'Ends',
            'place' => 'Place, Room or stage',
            'price' => 'Price from, Price',
            'hue' => 'Colour',
            'colours' => '#006a4a, #0067b1, #f26b21, #7b4a2d, #ffc629, #c8102e',
            'paint' => 'category',
            'past' => '1',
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

        /** The colour of the sign and black or white for its text, as CSS custom properties */
        public static function sign($item, array &$fields, Registry $options, int $index): string
        {
            $names  = array('green' => '#006a4a', 'blue' => '#0067b1', 'brown' => '#7b4a2d', 'orange' => '#f26b21', 'yellow' => '#ffc629', 'red' => '#c8102e');
            $value  = strtolower(self::text(self::take($fields, $options -> get('hue'))));
            $colour = $names[$value] ?? (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/', $value) ? $value : '');
            if($colour === ''){
                $colours    = self::colours($options -> get('colours'), '#006a4a');
                if($options -> get('paint') != 'item'){
                    $index  = self::category((int) $item -> catid);
                }
                $colour = $colours[$index % count($colours)];
            }
            $hex    = ltrim($colour, '#');
            $hex    = strlen($hex) == 3 ? $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2] : $hex;
            $v      = array_map(function($x){ $x = hexdec($x) / 255; return $x <= .03928 ? $x / 12.92 : pow(($x + .055) / 1.055, 2.4); }, str_split($hex, 2));
            $light  = .2126 * $v[0] + .7152 * $v[1] + .0722 * $v[2];

            return '--tp-sign:'.$colour.';--tp-sign-ink:'.(1.05 / ($light + .05) >= 4.5 ? '#fff' : '#14110a').';';
        }

        /** Place of a category in the database, so that it has the same colour on every page */
        private static function category(int $id): int
        {
            static $ids = null;
            if($ids === null){
                $db     = Factory::getContainer() -> get(DatabaseInterface::class);
                $query  = $db -> getQuery(true) -> select($db -> quoteName('id')) -> from($db -> quoteName('#__tz_portfolio_categories'))
                    -> where($db -> quoteName('level').' > 0') -> where($db -> quoteName('extension').' = '.$db -> quote('com_tz_portfolio')) -> order($db -> quoteName('id'));
                $ids    = array_flip($db -> setQuery($query) -> loadColumn());
            }
            return (int) ($ids[$id] ?? 0);
        }

        /** The day in a field as 2027-10-14, or an empty string */
        public static function day($field): string
        {
            $value  = $field ? $field -> value : '';
            $value  = is_scalar($value) ? substr(trim((string) $value), 0, 10) : '';

            return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $value : '';
        }

        /** The day in large figures and the month beside it, for example "14 to 15 Oct" or "30 Sep to 2 Oct" */
        public static function date(string $day, string $last = ''): string
        {
            $part   = function($value, $format){ return HTMLHelper::_('date', $value, $format, 'UTC'); };
            if($last <= $day){
                $last   = '';
            }
            $year   = substr($last ?: $day, 0, 4);
            $year   = $year != date('Y') ? ' '.$year : '';
            if($last === ''){
                return '<time datetime="'.$day.'"><b>'.$part($day, 'j').'</b> '.$part($day, 'M').$year.'</time>';
            }
            if(substr($day, 0, 7) === substr($last, 0, 7)){
                return '<time datetime="'.$day.'"><b>'.$part($day, 'j').'–'.$part($last, 'j').'</b> '.$part($last, 'M').$year.'</time>';
            }
            return '<time datetime="'.$day.'"><b>'.$part($day, 'j').'</b> '.$part($day, 'M').'</time> – <time datetime="'.$last.'">'.$part($last, 'j M').$year.'</time>';
        }

        /** The last part of an address, without its postcode: "Maashaven 40, 3081 AE Rotterdam" is Rotterdam */
        public static function city(string $address): string
        {
            $parts  = array_filter(array_map('trim', preg_split('/[,\n]/', $address)), 'strlen');
            $city   = (string) end($parts);
            $name   = trim((string) preg_replace('/\b\d[\w-]*\b(\s+[A-Z]{2}\b)?/', '', $city));

            return $name !== '' ? $name : $city;
        }
    }
}
