<?php

global $parameters;
global $sky;

$title = "Nowa Strona";
$data = array();
if ($parameters[1] == 'edit') {
    $data = $sites->getData($parameters[2]);
    $title = "Edycja Strony - ".$data['nazwa'];
}

?>



<section class="content-header"><h1><?php echo $title; ?></h1></section>
<section class="content">

<form method="post" id="form<?php echo date('Ym') ?>" >


<div class="row">

        <!-- left column -->
        <div class="col-md-12 col-ms-12">

          <!-- general form elements -->
          <div class="box box-primary">
            <div class="box-header with-border">
              <div class="box-tools float-end">
                <button class="btn btn-box-tool" type="button" data-widget="collapse">
                  <i class="fa fa-minus"></i>
                </button>
              </div>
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
    'label' => 'Nazwa Strony',
    'name' => 'nazwa',
    'value' => tipi::val($data, 'nazwa'),
    'typ' => 'text',
    'plus' => 'required'
));

 // Rodzic
$rodzice = $sites->getXroot();
echo xform::addField(array(
    'label' => 'Strona jest podstroną dla',
    'name' => 'rodzic',
    'value' => tipi::val($data, 'rodzic'),
    'typ' => 'select',
    'values' => $rodzice
));

 // Sortowanie
echo xform::addField(array(
    'label' => 'Sortowanie',
    'name' => 'sort',
    'value' => tipi::val($data, 'sort'),
    'typ' => 'text',
    'class' => 'wym',
    'info' => 'liczba kolejności'
));

// w menu
echo xform::addField(array(
    'label' => 'Widoczna w menu',
    'name' => 'in_menu',
    'value' => tipi::val($data, 'in_menu'),
    'typ' => 'taknie'
));

// układ
echo xform::addField(array(
    'label' => 'Układ Strony:',
    'name' => 'layout',
    'value' => tipi::val($data, 'layout'),
    'typ' => 'select',
    'values' => $sky['layouts'],
    'class' => 'last'
));

$typy = $sites->getOptionTyp();
//
echo xform::addField(array(
    'label' => 'Typ',
    'name' => 'typ',
    'value' => tipi::val($data, 'typ'),
    'typ' => 'select',
    'values' => $typy
));

?>
</div>
<!-- /.box-body -->




   <!-- general form elements -->
          <div class="box box-warning collapsed-box meta-box">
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
    'name' => 'urlnew',
    'value' => tipi::val($data, 'url'),
    'typ' => 'text',
    'info' => 'pole można pozostawić puste - adres generuje się automatycznie'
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
    'info' => 'URL względny (np. /media/og.jpg) lub absolutny. Puste = domyślny obraz witryny.'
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
</div>





<?php if ($parameters[1] == 'edit'): ?>
	<?php
    $typy = null;
    $typy = $sites->getTyp();
    $typsite = 'panel/strukture/general/'.$typy[$data['typ']]['name'].'/fields.php';
    if (file_exists($typsite)):

    $_SESSION['typedit'] = $typy[$data['typ']]['name'];

    ?>
        <div class="col-md-12 col-ms-12">
          <!-- general form elements -->
                  <div class="box box-primary">
                    <div class="box-header with-border">
                      <h3 class="box-title"><?php echo $typy[$data['typ']]['menu']; ?></h3>
                    </div>
                    <!-- /.box-header -->
            <div class="box-body">
           <?php  include_once($typsite);   ?>
            </div>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>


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
