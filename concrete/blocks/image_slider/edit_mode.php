<?php

defined('C5_EXECUTE') or die('Access Denied.');

/**
 * @var array[] $rows
 */

?>
<div class="ccm-edit-mode-disabled-item">
    <i style="font-size:40px; margin-bottom:20px; display:block;" class="fas fa-image" aria-hidden="true"></i>
    <div style="padding: 40px 0px 40px 0px"><?= t('Image Slider disabled in edit mode.') ?>
        <div style="margin-top: 15px; font-size:9px;">
            <?= str_repeat('<i class="fas fa-circle" aria-hidden="true"></i> ', max(1, count($rows))) ?>
        </div>
    </div>
</div>
