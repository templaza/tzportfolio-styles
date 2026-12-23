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

/*
 * Tally marks for the first number in $this -> tallyValue: four strokes and a fifth across them.
 * Numbers above 100 are not drawn, because nobody would count them.
 */
$value  = html_entity_decode(strip_tags((string) $this -> tallyValue), ENT_QUOTES, 'UTF-8');
$count  = preg_match('/\d+/', $value, $m) ? (int) $m[0] : 0;
if($count > 0 && $count <= 100){ ?>
<span class="tp-tally" aria-hidden="true"><?php
    for($i = 0; $i < $count; $i += 5){
        $path   = '';
        for($s = 0; $s < min($count - $i, 4); $s++){
            // A small slant that differs from stroke to stroke keeps the marks hand-made
            $slant  = (($i * 3 + $s * 5) % 5 - 2) * .35;
            $path  .= sprintf('M%.1F %.1FL%.1F %.1F', 3 + $s * 6 + $slant, 2 + abs($slant), 3 + $s * 6 - $slant, 26 - abs($slant));
        }
        echo '<svg viewBox="-2 0 30 28" width="30" height="28" style="--i:'.intdiv($i, 5).'"><path pathLength="1" d="'.$path.'"/>'
            .($count - $i > 4 ? '<path pathLength="1" class="is-fifth" d="M-1 20L27 7"/>' : '').'</svg>';
    }
?></span>
<?php } ?>
