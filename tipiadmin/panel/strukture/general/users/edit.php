<?php

global $parameters;
global $sky;

$data = array();
$title = "Nowy Użytkownik";
if ($parameters[1] == 'edit') {
    $data = $users->getData($parameters[2]);
    $title = "Edycja Użytkownika - ".$data['name'];
}
?>
 


<section class="content-header"><h1><?php echo $title; ?></h1></section>
<section class="content">

<form method="post" id="form<?php echo date('Ym') ?>" >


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
    'label' => 'Nazwa',
    'name' => 'name',
    'value' => tipi::val($data, 'name'),
    'typ' => 'text',
    'plus' => 'required'
));

echo xform::addField(array(
    'label' => 'E-mail',
    'name' => 'emailo',
    'value' => tipi::val($data, 'emailo'),
    'typ' => 'email',
    'plus' => 'required'
));

echo xform::addField(array(
    'label' => 'Typ konta',
    'name' => 'access',
    'value' => Tipi::normalizeAdminAccess((string) tipi::val($data, 'access', Tipi::ADMIN_ACCESS_ALL)),
    'typ' => 'select',
    'values' => Users::getAccessOptions(),
    'info' => 'Konto DEMO ma tylko podgląd: bez zapisu danych i bez uploadu grafik'
));

// układ
echo xform::addField(array(
    'label' => 'Aktywny',
    'name' => 'akt',
    'value' => tipi::val($data, 'akt'),
    'typ' => 'taknie',
    'class' => 'last'
));

echo xform::addField(array(
    'label' => 'Hasło',
    'name' => 'password',
    'value' => '',
    'typ' => 'password',
));

echo xform::addField(array(
    'label' => 'Powtórz Hasło',
    'name' => 'return',
    'value' => '',
    'typ' => 'password',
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
