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

/** A building beside its own model, a room before and after, a bridge with lorries on it, a job with its picture */
require_once JPATH_SITE . '/components/com_tz_portfolio/styles/scaffold/helper.php';
TpScaffold::load();
$row = TpScaffold::item((int) $this->item->id);
if (!$row || !$row->kind) {
    include JPATH_SITE . '/components/com_tz_portfolio/tmpl/article/default_media.php';

    return;
}
$e = static fn ($v) => TpScaffold::esc($v);
$t = static fn (string $k) => Text::_('TPL_SCAFFOLD_' . $k);
[$w, $h] = $row->image ? (@getimagesize(JPATH_ROOT . '/' . $row->image) ?: [1800, 1200]) : [0, 0];
$img = $row->image ? '<img src="' . $e(TpScaffold::url($row->image)) . '" alt="' . $e($row->title) . '" width="' . $w . '" height="' . $h . '" fetchpriority="high">' : '';
if ($row->kind === 'building') :
    TpScaffold::script('model');
    TpScaffold::script('building');
    ?>
<div class="sf-pair<?php echo $img === '' ? ' is-single' : ''; ?>">
    <?php if ($img !== '') : ?><figure class="sf-pair__photo"><?php echo $img; ?></figure><?php endif; ?>
    <div class="sf-model" data-sf-building="<?php echo TpScaffold::data(['model' => $row->model + ['context' => false], 'auto' => false, 'at' => .42, 'words' => ['week' => $t('WEEK_N'), 'play' => $t('PLAY'), 'hold' => $t('HOLD'), 'again' => $t('AGAIN')]]); ?>">
        <div class="sf-site__view"><canvas class="sf-site__main" tabindex="0" role="img" aria-label="<?php echo $e($t('SITE_CANVAS')); ?>"></canvas><canvas class="sf-site__arm" aria-hidden="true"></canvas></div>
        <?php echo TpScaffold::part('programme'); ?>
    </div>
</div>
<?php elseif ($row->kind === 'room' && $row->key !== '') : ?>
<div class="sf-pair is-room<?php echo $img === '' ? ' is-single' : ''; ?>">
    <div class="sf-pair__room"><?php echo TpScaffold::halves($row->key, $t('OLD_NEW')); ?><p><span><?php echo $e($t('OLD')); ?></span><span><?php echo $e($t('NEW')); ?></span></p></div>
    <?php if ($img !== '') : ?><figure class="sf-pair__photo"><?php echo $img; ?></figure><?php endif; ?>
</div>
<?php elseif ($row->kind === 'bridge') :
    TpScaffold::script('bridge');
    TpScaffold::script('crossing');
    ?>
<div class="sf-under" data-sf-crossing="<?php echo TpScaffold::data(['type' => $row->type, 'span' => $row->span, 'rise' => $row->span ? round($row->rise / $row->span, 3) : 0, 'auto' => true, 'words' => ['tonnes' => $t('N_TONNES'), 'push' => $t('SPAN_PUSH'), 'pull' => $t('SPAN_PULL'), 'sag' => $t('SPAN_SAG'), 'idle' => $t('SPAN_IDLE')]]); ?>">
    <div class="sf-span__view"><canvas tabindex="0" role="img" aria-label="<?php echo $e($t('SPAN_CANVAS')); ?>"></canvas></div>
    <div class="sf-strip"><div class="sf-strip__note" aria-live="off"><strong data-what><?php echo $e($t('SPAN_IDLE')); ?></strong><span data-say><?php echo $e($t('SPAN_HINT')); ?></span></div><div class="sf-strip__scale"><?php echo TpScaffold::elevation($row->type, $row->span, 0, 1000); ?><span><?php echo $e(Text::_('TPL_SCAFFOLD_IN_A_KILOMETRE')); ?></span></div></div>
</div>
<?php elseif ($img !== '') : ?>
<figure class="sf-pic sf-pic--band"><?php echo $img; ?></figure>
<?php endif; ?>
