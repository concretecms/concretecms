<?php

defined('C5_EXECUTE') or die('Access Denied.');

/**
 * @var string|int|null $vWidth
 * @var string|int|null $vHeight
 * @var string|int|null $sizing
 */

$responsiveClass = 'youtubeBlockResponsive16by9';
$sizeDisabled = '';
if (!empty($vWidth) && !empty($vHeight)) {
    $sizeDisabled = 'style="width:' . (int) $vWidth . 'px; height:' . (int) $vHeight . 'px"';
    $responsiveClass = '';
} elseif (($sizing ?? null) == '4:3') {
    $responsiveClass = 'youtubeBlockResponsive4by3';
}

?>
<div class="ccm-edit-mode-disabled-item youtubeBlock <?= $responsiveClass ?>" <?= $sizeDisabled ?>>
    <div><?= t('YouTube Video disabled in edit mode.') ?></div>
</div>
