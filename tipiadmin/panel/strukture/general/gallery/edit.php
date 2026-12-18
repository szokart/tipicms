<?php

global $parameters;
global $sky;

$data = array();
$title = "Nowa Galeria";
if($parameters[1] == 'edit' ){ $data = $gallery->getData($parameters[2]);$title = "Edycja Galerii - ".$data['name'];  }
?>



<section class="content-header"><h1><?php echo $title; ?></h1></section>
<section class="content">

<form method="post" id="form<?php echo date('Ym') ?>" enctype="multipart/form-data" >


<div class="row"> 

        <!-- left column -->
        <div class="col-md-6 col-ms-12">
        
          <!-- general form elements -->
          <div class="box box-primary">
            <div class="box-header with-border">
              <h3 class="box-title">Ogólne</h3>
            </div>
            <!-- /.box-header -->
    <div class="box-body">
              
<?php

// keyform
echo xform::addField(array(
'name'=>'keyform',
'value'=>keyform::getKf(), 
'typ'=>'hidden'
));


if($parameters[1] == 'edit' ){
	
echo xform::addField(array(
'name'=>'gallery_id',
'value'=>$data['gallery_id'], 
'typ'=>'hidden'
));
	
}


// Nazwa Strony 
echo xform::addField(array(
'label'=>'Nazwa albumu',  
'name'=>'name',
'value'=>tipi::val($data, 'name'), 
'typ'=>'text', 
'plus'=>'required'
));


// TIPIcms 2.2.1: proporcje miniatur per-album
$ratioOptions = array(array('id' => '', 'nazwa' => '— dziedzicz z ustawień globalnych —'));
if (!class_exists('TipiImage', false)) {
	$tipiImagePath = dirname(__DIR__, 5) . '/sky/core/tipiimage.php';
	if (is_file($tipiImagePath)) {
		require_once $tipiImagePath;
	}
}
if (class_exists('TipiImage', false)) {
	foreach (TipiImage::getRatios() as $rKey => $rInfo) {
		$ratioOptions[] = array('id' => $rKey, 'nazwa' => $rInfo['label']);
	}
	echo xform::addField(array(
	'label' => 'Proporcje miniatury',
	'name'  => 'thumb_ratio',
	'value' => tipi::val($data, 'thumb_ratio'),
	'typ'   => 'select',
	'values'=> $ratioOptions,
	));
}


?>
</div>
<!-- /.box-body -->

</div>
</div>

<!--<div class="col-md-6 col-ms-12">
<div class="box box-primary">
<div class="box-body">

...

</div>
</div>
</div>-->
            
           



<div class="col-md-12 col-ms-12">
<?php
echo xform::addButton(array(
array(
'value'=>'Zapisz',  
'type'=>'submit',
'onclik'=>$framework->getUrla('save/')
),
array(
'value'=>'Zapisz i Kontynuuj',  
'type'=>'submit',
'onclik'=>$framework->getUrla('save/k')
)  
));
?>
</div>


</div> 

</form>
</section>
