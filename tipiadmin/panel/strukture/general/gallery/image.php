<?php
global $parameters;
global $sky;

$data = $gallery->getData($parameters[2]);
$title = "Zdjęcia Albumu - ".$data['name'];
?>



<section class="content-header"><h1><?php echo $title; ?></h1></section>
<section class="content">

<div class="box box-default" style="margin-bottom:15px;">
	<div class="box-body" style="display:flex; align-items:center; justify-content:space-between; gap:15px; flex-wrap:wrap;">
		<div>
			<strong>Proporcje miniatury tego albumu:</strong>
			<?php
				if (!class_exists('TipiImage', false)) {
					$tipiImagePath = dirname(__DIR__, 5) . '/sky/core/tipiimage.php';
					if (is_file($tipiImagePath)) { require_once $tipiImagePath; }
				}
				$global = $gallery->getGlobalSettings();
				$ratioKey = !empty($data['thumb_ratio']) ? $data['thumb_ratio'] : $global['gallery_thumb_ratio'];
				$ratios = class_exists('TipiImage', false) ? TipiImage::getRatios() : array();
				$ratioLabel = isset($ratios[$ratioKey]) ? $ratios[$ratioKey]['label'] : $ratioKey;
				echo '<code>'.htmlspecialchars($ratioKey).'</code> — '.htmlspecialchars($ratioLabel);
				if (empty($data['thumb_ratio'])) {
					echo ' <em>(dziedziczone z ustawień globalnych)</em>';
				}
			?>
		</div>
		<div>
			<a href="<?php echo $framework->getUrla('edit/'.$data['gallery_id']); ?>" class="btn btn-sm btn-info">
                <i class="fa fa-edit"></i> Zmień proporcje
			</a>
			<a href="<?php echo $framework->getUrla('regenerate/'.$data['gallery_id']); ?>"
			   class="btn btn-sm btn-warning"
			   onclick="return confirm('Wygenerować wszystkie miniatury WEBP od nowa dla tego albumu?');">
                <i class="fa fa-refresh"></i> Regeneruj miniatury WEBP
			</a>
		</div>
	</div>
</div>



<!-- The file upload form used as target for the file upload widget -->
    <form id="fileupload" action="<?php echo htmlspecialchars($framework->getUrla('image/upload/'.$data['gallery_id'])); ?>" method="POST" enctype="multipart/form-data">
        <!-- Redirect browsers with JavaScript disabled to the origin page -->
     
        <!-- The fileupload-buttonbar contains buttons to add/delete files and start/cancel the upload -->
        <div class="row fileupload-buttonbar">
            <div class="col-12 col-md-7">
                <!-- The fileinput-button span is used to style the file input field as button -->
                <span class="btn btn-success fileinput-button">
                    <i class="fa fa-plus" aria-hidden="true"></i>
                    <span>Dodaj Zdjęcie...</span>
                    <input type="file" name="files[]" multiple>
                </span>
                <button type="submit" class="btn btn-primary start">
                    <i class="fa fa-upload" aria-hidden="true"></i>
                    <span>Start Ładowania</span>
                </button>
                <button type="reset" class="btn btn-warning cancel">
                    <i class="fa fa-ban" aria-hidden="true"></i>
                    <span>Anuluj Ładowanie</span>
                </button>
                <button type="button" class="btn btn-danger delete" data-gallery-delete-selected>
                    <i class="fa fa-trash" aria-hidden="true"></i>
                    <span>Usuń</span>
                </button>
                <input type="checkbox" class="toggle" aria-label="Zaznacz wszystkie zdjęcia">
            </div>
            <!-- The global progress information -->
            <div class="col-12 col-md-5 fileupload-progress" hidden>
                <!-- The global progress bar -->
                <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100">
                    <div class="bar progress-bar progress-bar-striped progress-bar-animated bg-success" style="width:0%;"></div>
                </div>
                <!-- The extended global progress information -->
                <div class="progress-extended">&nbsp;</div>
            </div>
        </div>
        <!-- The loading indicator is shown during file processing -->
        <div class="fileupload-loading"></div>
        <br>
        <!-- The table listing the files available for upload/download -->
        <table role="presentation" class="table table-striped"><tbody class="files"></tbody></table>
</form>











</section>
