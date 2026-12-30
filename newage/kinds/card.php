<?php
/**
 * New Age, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** One pot, print or village in a list */
/** @var array $displayData item, heading */
$row = $displayData['item'];
$tag = in_array($displayData['heading'] ?? '', ['h2', 'h3', 'h4', 'h5'], true) ? $displayData['heading'] : 'h3';
$e   = static fn ($v) => TplNewageKinds::esc($v);
$t   = static fn (string $k) => Text::_('TPL_NEWAGE_' . $k);
$pic = TplNewageKinds::image($row->media, 'l');
[$w, $h] = $pic && ($size = @getimagesize(JPATH_ROOT . '/' . $pic)) ? $size : [800, 1000];
$img = $pic ? '<img src="' . $e(TplNewageKinds::url($pic)) . '" alt="" width="' . $w . '" height="' . $h . '" loading="lazy">' : '';
$pot = '';
if ($row->kind === 'pot') {
    TplNewageKinds::script('pot');
    TplNewageKinds::script('shelf');
    $pot = ' data-na-pot="' . $e(json_encode(['shape' => $row->shape, 'glaze' => $row->glaze, 'motif' => $row->motif])) . '"';
} elseif ($row->kind === 'print' && $img === '') {
    TplNewageKinds::script('press');
    $img = '<canvas data-na-print-src="' . $e($row->src) . '" width="1000" height="720"></canvas>';
} elseif ($row->kind === 'village' && $img === '') {
    $img = '<img class="is-load" src="' . $e($row->src) . '" alt="" width="240" height="240" loading="lazy">';
}
?>
<article class="na-card is-<?php echo $row->kind ?: 'plain'; ?><?php echo $row->kind === 'print' && $h > $w ? ' is-tall' : ''; ?>">
    <?php if ($img !== '' || $pot !== '') : ?><div class="na-card__pic"><?php if ($pot !== '') : ?><div class="na-pot"<?php echo $pot; ?>><?php echo $img; ?></div><?php else : ?><?php echo $img; ?><?php endif; ?><?php if ($row->kind === 'village' && $pic) : ?><i class="na-card__load"><img src="<?php echo $e($row->src); ?>" alt="" width="72" height="72" loading="lazy"></i><?php endif; ?><?php echo $row->kind ? TplNewageKinds::heart($row) : ''; ?></div><?php endif; ?>
    <div class="na-card__say">
        <<?php echo $tag; ?>><a href="<?php echo $e($row->link); ?>"><?php echo $e($row->title); ?></a></<?php echo $tag; ?>>
        <?php if ($row->kind === 'pot') : ?>
        <p class="na-card__foot"><b><?php echo $e(TplNewageKinds::money($row->price)); ?></b> <span><?php echo $e(implode(', ', array_filter([$row->height !== '' ? $row->height . ' cm' : '', mb_strtolower($t('GLAZE_' . strtoupper($row->glaze)))], 'strlen'))); ?></span></p>
        <?php elseif ($row->kind === 'print') : ?>
        <p class="na-card__foot"><b><?php echo $e(TplNewageKinds::money($row->price)); ?></b> <span><?php echo $e($row->wish); ?></span></p>
        <?php elseif ($row->kind === 'village') : ?>
        <p class="na-card__foot"><b><?php echo $e($row->craft); ?></b> <span><?php echo $e(Text::sprintf('TPL_NEWAGE_KM', number_format($row->km, 0, '.', ','))); ?></span></p>
        <?php else : ?><p><?php echo $e($row->intro); ?></p><?php endif; ?>
    </div>
</article>
