<?php $data = $gallery->getData(); ?>
<h1 class="margin-bottom"><?php echo $infosite['name_site']; ?></h1>
<?php echo $gallery->getGaleria($data['tresc'], 'gallery-grid'); ?>