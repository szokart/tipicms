<?php

global $parameters;
global $sky;
global $user;

if (($parameters[1] ?? null) === 'forms') {
  include __DIR__ . '/settings/forms.php';
  return;
}

if (($parameters[1] ?? null) === 'ai') {
  include __DIR__ . '/settings/ai.php';
  return;
}

if (($parameters[1] ?? null) === 'seo-files') {
  include __DIR__ . '/settings/seo-files.php';
  return;
}

$data = $settings->getData();
$sitemapStatus = $settings->getSitemapStatus();
$indexNowStatus = $settings->getIndexNowStatus();
$indexNowUrls = $settings->getIndexNowUrlOptions();
$apiStatus = $settings->getApiStatus();
$apiNewToken = '';
if (isset($_SESSION['tipi_api_new_token']) && is_string($_SESSION['tipi_api_new_token'])) {
  $apiNewToken = $_SESSION['tipi_api_new_token'];
  unset($_SESSION['tipi_api_new_token']);
}
$isDemo = class_exists('Tipi') && Tipi::isAdminDemoAccess($user['access'] ?? '');
$data = array_merge(array(
  'layout' => '',
  'design' => '',
  'home_site' => '',
  'meta_title' => '',
  'meta_keywords' => '',
  'meta_desc' => '',
  'smtp_host' => '',
  'smtp_port' => '587',
  'smtp_mail' => '',
  'smtp_login' => '',
  'smtp_pass' => '',
  'analitics' => '',
  'copyright' => '',
  'site_email' => '',
  'contact_address' => '',
  'contact_phone' => '',
  'contact_nip' => '',
  'contact_regon' => '',
  'tipi_profile' => '0',
  'tipi_profile_bar' => '1',
  'tipi_speculation_rules' => '0',
  'tipi_speculation_prefetch' => '1',
  'tipi_speculation_eagerness' => 'moderate',
  'tipi_speculation_prerender' => '0',
  'tipi_speculation_prerender_allowlist' => '',
  'global_robots_noindex_nofollow' => '0',
), is_array($data) ? $data : array());

?>

<section class="content-header"><h1>Ustawienia</h1>
<?php if (!Tipi::isAdminDemoAccess($user['access'] ?? '')): ?>
<a class="btn btn-default" href="<?php echo htmlspecialchars($framework->getUrla('forms/'), ENT_QUOTES, 'UTF-8'); ?>">Formularze</a>
<?php endif; ?>
<a class="btn btn-default" href="<?php echo htmlspecialchars($framework->getUrla('ai/'), ENT_QUOTES, 'UTF-8'); ?>">Połączenia AI</a> <a class="btn btn-default" href="<?php echo htmlspecialchars($framework->getUrla('seo-files/'), ENT_QUOTES, 'UTF-8'); ?>">robots.txt i llms.txt</a></section>
<section class="content">

<form method="post" id="form<?php echo date('Ym') ?>" action="<?php echo $framework->getUrla('save/'); ?>" >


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


// układ
$layouts = isset($sky['layouts']) && is_array($sky['layouts']) ? array_values($sky['layouts']) : array();
if (isset($layouts[0])) {
  unset($layouts[0]);
}
$layouts = array_values($layouts);
echo xform::addField(array(
'label'=>'Układ Strony:',  
'name'=>'layout', 
'value'=>$data['layout'], 
'typ'=>'select', 
'values'=>$layouts,
'class'=>'last'
));  


// Szata graficzna
$designs = xform::getOptionDesign();
$designs = is_array($designs) ? array_values($designs) : array();
if (isset($designs[0])) {
  unset($designs[0]);
}
$designs = array_values($designs);
echo xform::addField(array(
'label'=>'Szata graficzna:',  
'name'=>'design', 
'value'=>$data['design'], 
'typ'=>'select', 
'values'=>$designs,
'info'=>'tipi - jest podstawową szatą graficzną TIPI cms',
'class'=>''
));

//Strona główna 
$sites = $settings->getSites();
$sites = is_array($sites) ? $sites : array();
echo xform::addField(array(
'label'=>'Strona Główna',  
'name'=>'home_site', 
'value'=>$data['home_site'], 
'typ'=>'select', 
'values'=>$sites,
'class'=>''
));

 
 
?>
</div>
<!-- /.box-body -->

</div>

  <!-- general form elements -->
<div class="box box-primary">
<div class="box-header with-border">
<h3 class="box-title">SEO i Meta dane</h3>
</div>

 <!-- /.box-header -->
<div class="box-body">

<?php



// Tytuł Strony [META]
echo xform::addField(array(
'label'=>'Tytuł Strony [META]',  
'name'=>'meta_title',
'value'=>$data['meta_title'], 
'typ'=>'text', 
'info'=>'do 11 słów lub 70 znaków'
));

// Słowa kluczowe [META]
echo xform::addField(array(
'label'=>'Słowa kluczowe [META]',  
'name'=>'meta_keywords',
'value'=>$data['meta_keywords'], 
'typ'=>'textarea', 
'info'=>'słowa kluczowe oddzielamy przecinkami'
));

// Opis [META]
echo xform::addField(array(
'label'=>'Opis [META]',  
'name'=>'meta_desc',
'value'=>$data['meta_desc'], 
'typ'=>'textarea', 
'info'=>'do 70 słów (350 znaków)' 
));

echo xform::addField(array(
'label'=>'Blokada indeksowania strony',
'name'=>'global_robots_noindex_nofollow',
'value'=>$data['global_robots_noindex_nofollow'],
'typ'=>'taknie',
'info'=>'TAK = na wszystkich stronach meta robots: noindex, nofollow. Włącz na czas przygotowywania witryny i wyłącz przed publikacją.'
));



?>

</div>
<!-- /.box-body -->

</div>

 <!-- general form elements -->
<div class="box box-primary">
<div class="box-header with-border">
<h3 class="box-title">Poczta SMTP</h3>
</div>

 <!-- /.box-header -->
<div class="box-body">

<?php

echo xform::addField(array(
'label'=>'Adres serwera SMTP',  
'name'=>'smtp_host',
'value'=>$data['smtp_host'], 
'typ'=>'text', 
));

echo xform::addField(array(
'label'=>'Port SMTP',  
'name'=>'smtp_port',
'value'=>$data['smtp_port'], 
'typ'=>'text', 
));

echo xform::addField(array(
'label'=>'Adres e-mail',  
'name'=>'smtp_mail',
'value'=>$data['smtp_mail'], 
'typ'=>'text', 
));

echo xform::addField(array(
'label'=>'Login do poczty',  
'name'=>'smtp_login',
'value'=>$data['smtp_login'], 
'typ'=>'text', 
));

echo xform::addField(array(
'label'=>'Hasło do poczty',  
'name'=>'smtp_pass',
'value'=>$isDemo ? '' : $data['smtp_pass'], 
'typ'=>'password', 
));


?>

<button
  type="submit"
  class="btn btn-info btn-flat"
  onclick="document.getElementById('form<?php echo date('Ym') ?>').action='<?php echo $framework->getUrla('test-smtp/'); ?>';"
><i class="fa fa-envelope"></i> Testuj SMTP</button>

</div>
<!-- /.box-body -->

</div>


	




</div>

	<!-- left column -->
	<div class="col-md-6 col-ms-12">
        
		<!-- general form elements -->
		<div class="box box-success">
        	<div class="box-header with-border"><h3 class="box-title">Ustawienia Szablonu</h3></div>

            <!-- /.box-header -->
            <div class="box-body">
            <?php
			
            echo xform::addField(array(
            'label'=>'Kod Śledzenia Google Analitcs',  
            'name'=>'analitics',
            'value'=>$data['analitics'], 
            'typ'=>'text', 
            ));
			
            echo xform::addField(array(
            'label'=>'Info w stopce Copyright',  
            'name'=>'copyright',
            'value'=>$data['copyright'], 
            'typ'=>'text', 
            ));
			
			//echo xform::addField(array(
//            'label'=>'Facebook - adres profilu',  
//            'name'=>'facebook',
//            'value'=>$data['facebook'], 
//            'typ'=>'text', 
//            ));
//			
//			echo xform::addField(array(
//            'label'=>'YouTube - adres profilu',  
//            'name'=>'twitter',
//            'value'=>$data['twitter'], 
//            'typ'=>'text', 
//            ));
//			
//			 echo xform::addField(array(
//            'label'=>'Google Plus- adres profilu',  
//            'name'=>'googleplus',
//            'value'=>$data['googleplus'], 
//            'typ'=>'text', 
//            ));
			

			?>
            </div>
		</div>

    <div class="box box-info">
      <div class="box-header with-border"><h3 class="box-title">Blok kontakt</h3></div>

      <div class="box-body">
      <?php

      echo xform::addField(array(
      'label'=>'Adres',
      'name'=>'contact_address',
      'value'=>$data['contact_address'],
      'typ'=>'textarea',
      'info'=>'Adres wyswietlany na stronie kontaktowej'
      ));

      echo xform::addField(array(
      'label'=>'E-mail kontaktowy',
      'name'=>'site_email',
      'value'=>$data['site_email'],
      'typ'=>'text',
      ));

      echo xform::addField(array(
      'label'=>'Telefon',
      'name'=>'contact_phone',
      'value'=>$data['contact_phone'],
      'typ'=>'text',
      ));

      echo xform::addField(array(
      'label'=>'NIP',
      'name'=>'contact_nip',
      'value'=>$data['contact_nip'],
      'typ'=>'text',
      ));

      echo xform::addField(array(
      'label'=>'REGON',
      'name'=>'contact_regon',
      'value'=>$data['contact_regon'],
      'typ'=>'text',
      ));

      ?>
      </div>
    </div>
        
        
        
        <!-- general form elements -->

    <div class="box box-danger">
      <div class="box-header with-border"><h3 class="box-title">Profiler</h3></div>
      <div class="box-body">
      <?php

      echo xform::addField(array(
      'label'=>'Zbieraj dane profilera',
      'name'=>'tipi_profile',
      'value'=>$data['tipi_profile'],
      'typ'=>'taknie',
      'info'=>'Po wlaczeniu requesty HTTP zapisuja dane do var/log/profile.log.'
      ));

      echo xform::addField(array(
      'label'=>'Pokazuj pasek profilera',
      'name'=>'tipi_profile_bar',
      'value'=>$data['tipi_profile_bar'],
      'typ'=>'taknie',
      'info'=>'Pasek jest widoczny na stronach HTML, gdy profiler jest wlaczony.'
      ));

      ?>
      </div>
    </div>

    <div class="box box-primary">
      <div class="box-header with-border"><h3 class="box-title">Speculative Navigation</h3></div>
      <div class="box-body">
      <?php

      echo xform::addField(array(
      'label'=>'Wlacz Speculation Rules',
      'name'=>'tipi_speculation_rules',
      'value'=>$data['tipi_speculation_rules'],
      'typ'=>'taknie',
      'info'=>'Opt-in. Dodaje do head bezpieczne reguly prefetch/prerender dla przegladarek, ktore wspieraja Speculation Rules.'
      ));

      echo xform::addField(array(
      'label'=>'Prefetch linkow wewnetrznych',
      'name'=>'tipi_speculation_prefetch',
      'value'=>$data['tipi_speculation_prefetch'],
      'typ'=>'taknie',
      'info'=>'Tryb startowy: prefetch, eagerness=moderate. Panel, query stringi, pliki, logout i akcje mutujace sa wykluczone.'
      ));

      echo xform::addField(array(
      'label'=>'Eagerness prefetch',
      'name'=>'tipi_speculation_eagerness',
      'value'=>$data['tipi_speculation_eagerness'],
      'typ'=>'select',
      'values'=>array('conservative', 'moderate', 'eager', 'immediate'),
      'info'=>'Zalecane: moderate.'
      ));

      echo xform::addField(array(
      'label'=>'Prerender allowlist',
      'name'=>'tipi_speculation_prerender',
      'value'=>$data['tipi_speculation_prerender'],
      'typ'=>'taknie',
      'info'=>'Prerender tylko dla jawnie wpisanych URL-i. Uzywaj bardzo oszczednie.'
      ));

      echo xform::addField(array(
      'label'=>'URL-e do prerender',
      'name'=>'tipi_speculation_prerender_allowlist',
      'value'=>$data['tipi_speculation_prerender_allowlist'],
      'typ'=>'textarea',
      'info'=>'Jeden URL na linie lub lista po przecinku, np. /kontakt. Bez query stringow i bez panelu.'
      ));

      ?>
      </div>
    </div>

    <div class="box box-info">
      <div class="box-header with-border"><h3 class="box-title">REST API (zapis)</h3></div>
      <div class="box-body">
        <p>Token umozliwia mutacje przez REST API (<code>POST/PUT/PATCH</code>). Odczyt (<code>GET</code>) pozostaje publiczny.</p>

        <?php if (!empty($apiStatus['configured'])): ?>
          <p><strong>Token:</strong> skonfigurowany<?php if (!empty($apiStatus['rotated_at'])): ?>, ostatnia rotacja <?php echo htmlspecialchars((string) $apiStatus['rotated_at']); ?><?php endif; ?>.</p>
        <?php else: ?>
          <p><strong>Token:</strong> brak — wygeneruj token, aby wlaczyc zapis przez API.</p>
        <?php endif; ?>

        <?php if ($apiNewToken !== ''): ?>
          <div class="alert alert-success">
            <strong>Nowy token (skopiuj teraz):</strong>
            <pre style="white-space:pre-wrap;word-break:break-all;margin:8px 0 0;"><?php echo htmlspecialchars($apiNewToken); ?></pre>
          </div>
        <?php endif; ?>

        <?php if ($isDemo): ?>
          <p class="text-muted">Konto DEMO: podglad statusu API bez mozliwosci rotacji tokenu.</p>
        <?php else: ?>
          <button
            type="submit"
            class="btn btn-info btn-flat"
            onclick="document.getElementById('form<?php echo date('Ym') ?>').action='<?php echo $framework->getUrla('api-rotate-token/'); ?>';"
          ><i class="fa fa-key"></i> <?php echo !empty($apiStatus['configured']) ? 'Rotuj token API' : 'Wygeneruj token API'; ?></button>
        <?php endif; ?>
      </div>
    </div>

    <div class="box box-warning">
      <div class="box-header with-border"><h3 class="box-title">Sitemap i robots.txt</h3></div>
      <div class="box-body">
        <p>Generator buduje plik sitemap.xml z aktywnych stron, artykulow i frontendowych modulow, ktore udostepniaja metode getSitemap().</p>

        <?php if (!empty($sitemapStatus['sitemap_exists'])): ?>
          <p><strong>sitemap.xml:</strong> gotowy, <?php echo (int) $sitemapStatus['sitemap_size']; ?> B, aktualizacja <?php echo date('Y-m-d H:i:s', (int) $sitemapStatus['sitemap_mtime']); ?></p>
        <?php else: ?>
          <p><strong>sitemap.xml:</strong> jeszcze nie wygenerowano.</p>
        <?php endif; ?>

        <?php if (!empty($sitemapStatus['robots_exists'])): ?>
          <p><strong>robots.txt:</strong> obecny, <?php echo (int) $sitemapStatus['robots_size']; ?> B, aktualizacja <?php echo date('Y-m-d H:i:s', (int) $sitemapStatus['robots_mtime']); ?></p>
        <?php else: ?>
          <p><strong>robots.txt:</strong> brak w roocie, generator moze go utworzyc automatycznie z wpisem Sitemap.</p>
        <?php endif; ?>

        <p><strong>Publiczne adresy:</strong><br>
          <a href="<?php echo htmlspecialchars($sitemapStatus['sitemap_url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo htmlspecialchars($sitemapStatus['sitemap_url']); ?></a><br>
          <a href="<?php echo htmlspecialchars($sitemapStatus['robots_url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo htmlspecialchars($sitemapStatus['robots_url']); ?></a>
        </p>

        <button
          type="submit"
          class="btn btn-warning btn-flat"
          onclick="document.getElementById('form<?php echo date('Ym') ?>').action='<?php echo $framework->getUrla('generate-sitemap/'); ?>';"
        ><i class="fa fa-sitemap"></i> Wygeneruj sitemap.xml i robots.txt</button>
      </div>
    </div>

    <div class="box box-primary">
      <div class="box-header with-border"><h3 class="box-title">IndexNow / Bing</h3></div>
      <div class="box-body">
        <p>IndexNow informuje Bing o nowych i zmienionych adresach. Do Bing trafiaja tylko widoczne w menu strony oraz opublikowane posty, ktore nie maja ustawionego <code>noindex</code>.</p>

        <?php if (!empty($indexNowStatus['configured'])): ?>
          <p><strong>Plik weryfikacyjny:</strong>
            <?php if (!empty($indexNowStatus['key_file_exists'])): ?>gotowy<?php else: ?>brak — zostanie odtworzony przy wysylce<?php endif; ?><br>
            <a href="<?php echo htmlspecialchars((string) $indexNowStatus['key_url'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer"><?php echo htmlspecialchars((string) $indexNowStatus['key_url'], ENT_QUOTES, 'UTF-8'); ?></a>
          </p>
        <?php else: ?>
          <p><strong>Klucz IndexNow:</strong> jeszcze nie utworzono.</p>
        <?php endif; ?>

        <?php if ($isDemo): ?>
          <p class="text-muted">Konto DEMO: wysylka i generowanie klucza sa wylaczone.</p>
        <?php else: ?>
          <button type="submit" class="btn btn-default btn-flat" onclick="document.getElementById('form<?php echo date('Ym') ?>').action='<?php echo $framework->getUrla('indexnow-generate-key/'); ?>';"><i class="fa fa-key"></i> <?php echo !empty($indexNowStatus['configured']) ? 'Wygeneruj nowy klucz' : 'Utworz klucz i plik'; ?></button>
          <?php if (!empty($indexNowStatus['configured']) && !empty($indexNowUrls)): ?>
            <button type="submit" class="btn btn-primary btn-flat" onclick="document.getElementById('form<?php echo date('Ym') ?>').action='<?php echo $framework->getUrla('indexnow-submit-selected/'); ?>';"><i class="fa fa-send"></i> Wyslij zaznaczone</button>
            <button type="submit" class="btn btn-success btn-flat" onclick="document.getElementById('form<?php echo date('Ym') ?>').action='<?php echo $framework->getUrla('indexnow-submit-all/'); ?>';"><i class="fa fa-cloud-upload"></i> Wyslij wszystkie (<?php echo count($indexNowUrls); ?>)</button>
          <?php endif; ?>
        <?php endif; ?>

        <?php if (!empty($indexNowUrls)): ?>
          <div class="table-responsive" style="max-height:300px;overflow:auto;margin-top:15px;">
            <table class="table table-bordered table-striped">
              <thead><tr><th style="width:40px"><input type="checkbox" onclick="var boxes=this.closest('table').querySelectorAll('tbody input[type=checkbox]'); for(var i=0;i<boxes.length;i++){boxes[i].checked=this.checked;}"></th><th>Adres</th><th>Zrodlo</th></tr></thead>
              <tbody>
              <?php foreach ($indexNowUrls as $indexNowUrl): ?>
                <tr><td><input type="checkbox" name="indexnow_urls[]" value="<?php echo htmlspecialchars((string) $indexNowUrl['url'], ENT_QUOTES, 'UTF-8'); ?>"></td><td><?php echo htmlspecialchars((string) $indexNowUrl['url'], ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo htmlspecialchars((string) $indexNowUrl['source'], ENT_QUOTES, 'UTF-8'); ?></td></tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <p class="text-muted">Brak dostepnych stron menu i postow do wyslania.</p>
        <?php endif; ?>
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
)
));
?>
</div>


</div> 

</form>
</section>
