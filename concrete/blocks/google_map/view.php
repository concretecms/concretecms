<?php defined('C5_EXECUTE') or die('Access Denied.');

/**
 * @var int $width
 * @var int $height
 * @var int $zoom
 * @var float $latitude
 * @var float $longitude
 * @var bool $scrollwheel
 */
?>
<?php if (strlen($title) > 0) { ?><<?php echo $titleFormat; ?>><?= $title; ?></<?php echo $titleFormat; ?>><?php } ?>
<div class="googleMapCanvas"
     style="width: <?= $width; ?>; height: <?= $height; ?>"
     data-zoom="<?= $zoom; ?>"
     data-latitude="<?= $latitude; ?>"
     data-longitude="<?= $longitude; ?>"
     data-scrollwheel="<?= (bool) $scrollwheel ? 'true' : 'false'; ?>"
     data-draggable="<?= (bool) $scrollwheel ? 'true' : 'false'; ?>"
>
</div>
