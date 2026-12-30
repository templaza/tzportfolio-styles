<?php
/**
 * Foodz, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

$e    = static fn ($v) => TplFoodzKinds::esc($v);
$line = ['dish' => $row->time ?? '', 'street' => $row->sign ?? '', 'room' => $row->wind ?? '', 'class' => $row->kind === 'class' ? TplFoodzKinds::date($row->from, 'l j F Y') . ', ' . $row->start : ''][$row->kind];
if ($row->kind === 'dish') {
    $line = $line !== '' ? Text::sprintf('TPL_FOODZ_TABLE_AT', $line) : Text::_('TPL_FOODZ_OTHER_NIGHT');
}
?>
<header class="fz-title">
    <h1><?php echo $e($row->title); ?></h1>
    <?php if ($line !== '') : ?><p class="fz-title__line"<?php echo $row->kind === 'street' ? ' lang="vi"' : ''; ?>><?php echo $e($line); ?></p><?php endif; ?>
</header>
<?php echo $this->item->event->afterDisplayTitle; ?>
