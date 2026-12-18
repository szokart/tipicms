<?php

global $parameters;
global $sky;

$title = "Nowy blok";
$data = array();
if($parameters[1] == 'edit' ){ $data = $blocks->getData($parameters[2]); $title = "Edycja boksu - ".$data['nazwa'];  }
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
'value'=>tipi::val($data, 'nazwa'), 
'typ'=>'text', 
'plus'=>'required'
));


// Stan
$stan= array( array('id'=>'0', 'nazwa'=>'Aktywny'), array('id'=>'1', 'nazwa'=>'Wyłączony') );
//
echo xform::addField(array(
'label'=>'Stan',  
'name'=>'stan', 
'value'=>tipi::val($data, 'stan'), 
'typ'=>'select', 
'values'=>$stan
));


// Poziom
echo xform::addField(array(
'label'=>'Kolumna / Przestrzeń',  
'name'=>'poziom', 
'value'=>tipi::val($data, 'poziom'), 
'typ'=>'select', 
'values'=>$sky['boxdest']
));

// Przeznaczenie 
$typy = $blocks->getDest();
//
echo xform::addField(array(
'label'=>'Przeznaczenie',  
'name'=>'dest', 
'value'=>tipi::val($data, 'dest'), 
'typ'=>'multiselect', 
'values'=>$typy
));



// Poziom
$typy = $blocks->getTypy();
//
echo xform::addField(array(
'label'=>'Typ',  
'name'=>'typ', 
'value'=>tipi::val($data, 'typ'), 
'typ'=>'select', 
'values'=>$typy
));


// Linkx
echo xform::addField(array(
'label'=>'Link',  
'name'=>'linkx',
'value'=>tipi::val($data, 'linkx'), 
'typ'=>'text', 
));


// Sortowanie
echo xform::addField(array(
'label'=>'Sortowanie',  
'name'=>'sort', 
'value'=>tipi::val($data, 'sort'), 
'typ'=>'text', 
'class'=>'wym',
'info'=>'liczba kolejności'
));
 
?>
</div>
<!-- /.box-body -->







  


</div>
</div>





<div class="col-md-6 col-ms-12">
          <!-- general form elements -->
                  <div class="box box-primary">
                  
                    <!-- /.box-header -->
            <div class="box-body">
  <?php  
  
     



// Tresc //
if($parameters[1]!=NULL){
$czyWyswig = $blocks->czyWyswig(tipi::val($data, 'typ'));
}else{
$czyWyswig = 1;	
}

if( $czyWyswig == 1){

	echo xform::addField(array(
	'label'=>'Treść',  
	'name'=>'tresc',
	'value'=>tipi::val($data, 'tresc'), 
	'typ'=>'editors', 
	'plus'=>'rows="15" cols="80" '
	));
	
	echo xform::addField(array(
	'label'=>'Class-a',  
	'name'=>'tresc_b',
	'value'=>tipi::val($data, 'tresc_b'), 
	'typ'=>'text', 
	));
	
	
	
}else{
	
	echo xform::addField(array(
	'label'=>'Treść',  
	'name'=>'tresc', 
	'value'=>tipi::val($data, 'tresc'), 
	'typ'=>'textarea',
	'plus'=>'rows="20" cols="80" '
	));
	
}


?>
       
            </div>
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
