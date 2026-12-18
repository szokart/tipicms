<?php

global $parameters;
global $sky;

$title = "Nowy Baner";
if($parameters[1] == 'edit' ){ $data = $bannery->getData($parameters[2]);$title = "Edycja Banera - ".$data['nazwa'];  }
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
'name'=>'id',
'value'=>$data['id'], 
'typ'=>'hidden'
));
	
}

	  
	  
	  

// Nazwa Strony 
echo xform::addField(array(
'label'=>'Nazwa',  
'name'=>'nazwa',
'value'=>$data['nazwa'], 
'typ'=>'text', 
'plus'=>'required'
));

$statusy=array(  array('id'=>0, 'nazwa'=>'Wyłączony'), array('id'=>1, 'nazwa'=>'Włączony') );
//
echo xform::addField(array(
'label'=>'Status',  
'name'=>'status', 
'value'=>$data['status'], 
'typ'=>'select', 
'values'=>$statusy,
));
	  
$statusy=array(  array('id'=>1, 'nazwa'=>'Inny'),  array('id'=>0, 'nazwa'=>'Artykuł') );
//
echo xform::addField(array(
'label'=>'Typo',  
'name'=>'typo', 
'value'=>$data['typo'], 
'typ'=>'select', 
'values'=>$statusy,
));
	  
$statusy=array(  array('id'=>0, 'nazwa'=>'Duży (770px x 360px)'), array('id'=>1, 'nazwa'=>'Mały Górny (370px x 169px)'), array('id'=>2, 'nazwa'=>'Mały Dolny (370px x 169px)') );
//
echo xform::addField(array(
'label'=>'Położenie',  
'name'=>'place', 
'value'=>$data['place'], 
'typ'=>'select', 
'values'=>$statusy,
));

echo xform::addField(array(
'label'=>'Sorotwanie',  
'name'=>'sort',
'value'=>$data['sort'], 
'typ'=>'text'
));
	 //Zdjęcie Główne
echo xform::addImage(array(
'label'=>'Zdjęcie',  
'id'=>$data['id'],
'name'=>'foto',
'value'=>$data['foto'], 
'url'=>'media/bannery'
));

	  
	  
	  ?>
	  </div></div></div>
			  
			  
			  
	   <!-- left column -->
        <div class="col-md-6 col-ms-12">
        
          <!-- general form elements -->
          <div class="box box-primary">
            <div class="box-header with-border">
              <h3 class="box-title">Artykuł</h3>
            </div>
            <!-- /.box-header -->
    <div class="box-body">
	  
<?php	  
 
echo xform::addField(array(
'label'=>'Id Artykułu',  
'name'=>'idpost',
'value'=>$data['idpost'], 
'typ'=>'text', 
));
		
		
		
	  ?>
	  </div></div></div>
			  
			  
			  
	   <!-- left column -->
        <div class="col-md-6 col-ms-12">
        
          <!-- general form elements -->
          <div class="box box-primary">
            <div class="box-header with-border">
              <h3 class="box-title">Inne</h3>
            </div>
            <!-- /.box-header -->
    <div class="box-body">
	  
<?php	  
 	
	
echo xform::addField(array(
'label'=>'Link',  
'name'=>'link',
'value'=>$data['link'], 
'typ'=>'text', 
));
		
echo xform::addField(array(
'label'=>'Tytuł',  
'name'=>'tresc',
'value'=>$data['tresc'], 
'typ'=>'text', 
));

 echo xform::addField(array(
'label'=>'Opis (jeśli duży)',  
'name'=>'opis',
'value'=>$data['opis'], 
'typ'=>'text', 
));
		
 
?>
		

		
		
		
		
		
		
</div>
<!-- /.box-body -->







  


</div>
</div>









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