<?php
/**
 * Scaffold, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

$e = static fn ($v) => TpScaffold::esc($v);
$t = static fn (string $k) => Text::_('TPL_SCAFFOLD_' . $k);

/** The programme of a building site: five bars and a line to pull. */
$rows = ['ground' => 'ROW_GROUND', 'frame' => 'ROW_FRAME', 'skin' => 'ROW_SKIN', 'inside' => 'ROW_INSIDE', 'garden' => 'ROW_GARDEN'];
?>
<div class="sf-strip sf-strip--site">
    <button class="sf-strip__play" type="button" data-play aria-label="<?php echo $e($t('PLAY')); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path class="is-go" d="M6 3.500v17L20.500 12z"/><path class="is-hold" d="M5 4h5v16H5zM14 4h5v16h-5z"/><path class="is-again" d="M12 4.200a7.800 7.800 0 1 0 7.600 9.600h-2.900A5 5 0 1 1 12 7v3.600l6-5-6-5z"/></svg></button>
    <div class="sf-strip__note" aria-live="off"><b data-week></b><strong data-what></strong><span data-say></span></div>
    <div class="sf-gantt"><div class="sf-gantt__names" aria-hidden="true"><?php foreach ($rows as $k => $name) : ?><span><?php echo $e($t($name)); ?></span><?php endforeach; ?></div>
        <div class="sf-gantt__board"><?php foreach ($rows as $k => $name) : ?><i class="is-<?php echo $k; ?>" data-bar="<?php echo $k; ?>"></i><?php endforeach; ?><em aria-hidden="true"></em><input type="range" min="0" max="64" step="0.25" value="0" aria-label="<?php echo $e($t('WEEK_SLIDER')); ?>"></div></div>
</div>
