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

$e    = static fn ($v) => TplNewageKinds::esc($v);
$t    = static fn (string $k) => Text::_('TPL_NEWAGE_' . $k);
$line = match ($row->kind) {
    'pot'   => implode(', ', array_filter([$t('GLAZE_' . strtoupper($row->glaze)), $row->motif !== 'none' ? mb_strtolower($t('MOTIF_' . strtoupper($row->motif))) : ''], 'strlen')),
    'print' => $row->wish !== '' ? Text::sprintf('TPL_NEWAGE_WISH_FOR', $row->wish) : '',
    default => $row->craft . ', ' . Text::sprintf('TPL_NEWAGE_KM', number_format($row->km, 0, '.', ',')),
};
?>
<header class="na-title"><h1><?php echo $e($row->title); ?></h1><?php if ($line !== '') : ?><p class="na-title__line"><?php echo $e($line); ?></p><?php endif; ?></header>
<?php echo $this->item->event->afterDisplayTitle; ?>
