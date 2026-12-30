<?php
/**
 * Musika, a style of TZ Portfolio
 *
 * @author    TemPlaza https://www.templaza.com
 * @copyright Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license   GNU General Public License version 2 or later; see LICENSE.txt
 */
defined("_JEXEC") or die;

use Joomla\CMS\Language\Text;

/** @var object $row  The article */
$e = static fn ($v) => TplMusikaKinds::esc($v);
?>
<?php
// The name of the artist and the instrument already stand in the heading
$skip = array_filter([$row->fields['tb_artist'] ?? '', $row->fields['tb_role'] ?? '']);
$list = [];
foreach (!empty($this->item->extrafields) ? $this->item->extrafields : [] as $field) {
    $value = (string) $field->getListing();
    if (trim(strip_tags($value, '<img>')) !== '' && !in_array(trim(strip_tags($value)), $skip, true)) {
        $list[] = [$field->getTitle(), $value];
    }
}
?>
<?php if ($list) : ?>
<dl class="tb-data">
    <?php foreach ($list as [$title, $value]) : ?>
    <dt><?php echo $e($title); ?></dt><dd><?php echo $value; ?></dd>
    <?php endforeach; ?>
    <?php if ($row->kind === 'release' && $row->length) : ?><dt><?php echo $e(Text::_('TPL_MUSIKA_LENGTH')); ?></dt><dd class="tb-num"><?php echo TplMusikaKinds::time($row->length); ?></dd><?php endif; ?>
</dl>
<?php endif; ?>
