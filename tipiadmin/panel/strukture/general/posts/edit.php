<?php

global $parameters;
global $sky;

$title = "Nowy Artykuł";
$data = array();
if ($parameters[1] == 'edit') {
    $data = $posts->getData($parameters[2]);
    $title = "Edycja Artykułu - ".$data['nazwa'];
}
?>



<section class="content-header"><h1><?php echo $title; ?></h1></section>
<section class="content">

<form method="post" id="form<?php echo date('Ym') ?>" enctype="multipart/form-data" >


<div class="row">

        <!-- left column -->
        <div class="col-md-12 col-ms-12">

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
    'name' => 'keyform',
    'value' => keyform::getKf(),
    'typ' => 'hidden'
));

if ($parameters[1] == 'edit') {
    echo xform::addField(array(
        'name' => 'id',
        'value' => $data['id'],
        'typ' => 'hidden'
    ));
}

// Nazwa Strony
echo xform::addField(array(
    'label' => 'Tytuł Artykułu',
    'name' => 'nazwa',
    'value' => tipi::val($data, 'nazwa'),
    'typ' => 'text',
    'plus' => 'required'
));

//Zdjęcie Główne
echo xform::addImage(array(
    'label' => 'Zdjęcie',
    'id' => tipi::val($data, 'id'),
    'name' => 'foto',
    'value' => tipi::val($data, 'foto'),
    'url' => 'media/artykuly/mini'
));

// Działy
$dzialy = $posts->getDzialy();
echo xform::addField(array(
    'label' => 'Główny Działy',
    'name' => 'gdzial',
    'value' => tipi::val($data, 'gdzial'),
    'typ' => 'select',
    'values' => $dzialy,
));

//$rootoption = $artykuly->getXroot();
echo xform::addField(array(
    'label' => 'Działy',
    'name' => 'dzial',
    'value' => $posts->getDzialValueForForm(tipi::val($data, 'dzial')),
    'typ' => 'multiselect',
    'values' => $dzialy,
    'info' => 'aby zaznaczyć więcej niż 1 pole należy przytrzymać klawisz Crtl',
    'plus' => 7
));

//Galeria
echo xform::addField(array(
    'label' => 'Galeria',
    'name' => 'galeria',
    'value' => tipi::val($data, 'galeria'),
    'typ' => 'select',
    'values' => $posts->getAlbums(),
    'info' => ''
));

$statusy = array(  array('id' => 0, 'nazwa' => 'Wyłączony'), array('id' => 1, 'nazwa' => 'Włączony') );
//
echo xform::addField(array(
    'label' => 'Status',
    'name' => 'status',
    'value' => tipi::val($data, 'status'),
    'typ' => 'select',
    'values' => $statusy,
));

//Data
echo xform::addField(array(
    'label' => 'Data publikacji',
    'name' => 'czasp',
    'value' => tipi::val($data, 'czasp'),
    'typ' => 'datepicker'
));

?>
</div>
<!-- /.box-body -->










</div>
</div>





<div class="col-md-12 col-ms-12">
          <!-- general form elements -->
                  <div class="box box-primary">

                    <!-- /.box-header -->
            <div class="box-body">
  <?php
      $builderState = class_exists('ContentBuilder', false)
          ? ContentBuilder::getEditorState(
              'post',
              (int) tipi::val($data, 'id'),
              (string) tipi::val($data, 'tresc')
          )
          : ['mode' => 'wysiwyg', 'document' => ['schema_version' => 1, 'rows' => []]];
      $builderEntityType = 'post';
      $builderEntityId = (int) tipi::val($data, 'id');
      include __DIR__ . '/../contentbuilder/editor.php';

      echo '<div data-builder-wysiwyg>';
      echo xform::addField(array(
          'label' => 'Treść',
          'name' => 'tresc',
          'value' => tipi::val($data, 'tresc'),
          'typ' => 'editors',
          'plus' => 'rows="10" cols="80" ',
          'info' => 'Składniki dodajemy znacznikiem: {skladniki}<br>
Przepis dodajemy znacznikiem: {przepis}<br>'
      ));
      echo '</div>';
?>
				 </div>
            </div>


             <!-- general form elements -->
          <div class="box box-primary">
            <div class="box-header with-border">
              <h3 class="box-title">Dodatkowe</h3>
            </div>
            <!-- /.box-header -->
            <div class="box-body">

<?php

// Nazwa Strony
echo xform::addField(array(
    'label' => 'Autor',
    'name' => 'author',
    'value' => tipi::val($data, 'author'),
    'typ' => 'text',
));

?>        </div>
            </div>


             <!-- general form elements -->
          <div class="box box-warning collapsed-box">
            <div class="box-header with-border">
              <h3 class="box-title">Zaawansowane / SEO</h3>

             <div class="box-tools float-end">
            <button class="btn btn-box-tool" type="button" data-widget="collapse">
            <i class="fa fa-plus"></i>
            </button>
            </div>

            </div>
            <!-- /.box-header -->
            <div class="box-body">
        <?php
         // Nazwa Strony
echo xform::addField(array(
    'label' => 'Adres URL',
    'name' => 'url',
    'value' => tipi::val($data, 'url'),
    'typ' => 'text',
    'info' => 'pole można pozostawić puste - adres generuje się automatycznie'
));

echo xform::addField(array(
    'name' => 'oldurl',
    'value' => tipi::val($data, 'url'),
    'typ' => 'hidden'
));

 // Tytul Strony [META]'
echo xform::addField(array(
    'label' => 'Tytuł Strony [META]',
    'name' => 'tytul_meta',
    'value' => tipi::val($data, 'tytul_meta'),
    'typ' => 'text',
    'info' => 'do 11 słów lub 70 znaków'
));

// Slowa kluczowe [META]
echo xform::addField(array(
    'label' => 'Słowa kluczowe [META]',
    'name' => 'slowa_meta',
    'value' => tipi::val($data, 'slowa_meta'),
    'typ' => 'textarea'
));

// Opis [META]
echo xform::addField(array(
    'label' => 'Opis [META]',
    'name' => 'opis_meta',
    'value' => tipi::val($data, 'opis_meta'),
    'typ' => 'textarea',
    'class' => 'h15',
    'info' => 'do 70 słów (350 znaków)'
));

echo xform::addField(array(
    'label' => 'Obraz Open Graph',
    'name' => 'og_image',
    'value' => tipi::val($data, 'og_image'),
    'typ' => 'text',
    'info' => 'URL względny lub absolutny. Puste = zdjęcie artykułu, potem domyślny obraz witryny.'
));

echo xform::addField(array(
    'label' => 'Ukryj w wyszukiwarkach (noindex)',
    'name' => 'seo_noindex',
    'value' => tipi::val($data, 'seo_noindex') !== '' ? tipi::val($data, 'seo_noindex') : 0,
    'typ' => 'taknie',
    'info' => 'TAK = meta robots noindex + wykluczenie z sitemap'
));

?>
        </div>
		</div>
</div>



<div class="col-md-12 col-ms-12">
<?php
echo xform::addButton(array(
    array(
        'value' => 'Zapisz',
        'type' => 'submit',
        'onclik' => $framework->getUrla('save/')
    ),
    array(
        'value' => 'Zapisz i Kontynuuj',
        'type' => 'submit',
        'onclik' => $framework->getUrla('save/k')
    )
));
?>
</div>


</div>

</form>
</section>
