<?php
/**
 * Fashion, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

$e    = static fn ($v) => TplFashionKinds::esc($v);
$line = match ($row->kind) {
    'coat'  => $row->weave,
    'look'  => Text::sprintf('TPL_FASHION_LOOK_BY', $row->no, $row->by),
    'model' => Text::sprintf('TPL_FASHION_LIVES', $row->base),
    default => implode(', ', array_filter([$row->fit, mb_strtolower($row->colour)], 'strlen')),
};
?>
<header class="fa-title"><h1><?php echo $e($row->title); ?></h1><?php if ($line !== '') : ?><p class="fa-title__line"><?php echo $e($line); ?></p><?php endif; ?></header>
<?php echo $this->item->event->afterDisplayTitle; ?>
