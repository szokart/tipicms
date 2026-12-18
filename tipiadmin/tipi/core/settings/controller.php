<?php

global $infosite;
global $index;
global $parameters;
global $user;

$settings = new Settings();
$infosite['name_site'] = 'Ustawienia';
if (!isset($parameters[1])) {
    $parameters[1] = null;
}

switch ($parameters[1]) {
           case 'forms':
              include dirname(__DIR__) . '/forms/editor.php';
              break;
           case null:
              include($index->framework($infosite));
              break;
           case 'ai':
              header('Cache-Control: no-store');
              include($index->framework($infosite));
              break;
            case 'save':
               $settings->Save();
              break;
            case 'ai-save':
              if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
                  || !keyform::validateKey($_POST)
                  || Tipi::isAdminDemoAccess($user['access'] ?? '')) {
                  tipi::setMsg('Nie można zapisać połączenia AI: brak uprawnień lub nieprawidłowy token formularza.', 0);
                  framework::Redirect('ai/');
                  break;
              }
              try {
                  \Tipi\Admin\AiConnectionStore::save(
                      is_string($_POST['provider'] ?? null) ? $_POST['provider'] : '',
                      is_string($_POST['model'] ?? null) ? $_POST['model'] : '',
                      is_string($_POST['api_key'] ?? null) ? $_POST['api_key'] : '',
                      isset($_POST['remove_key']) && $_POST['remove_key'] === '1'
                  );
                  tipi::setMsg('Połączenie AI zostało zapisane.');
              } catch (\RuntimeException $exception) {
                  tipi::setMsg($exception->getMessage(), 0);
              } catch (\Throwable $exception) {
                  tipi::setMsg('Nie udało się zapisać połączenia AI.', 0);
              }
              framework::Redirect('ai/');
              break;
            case 'seo-files':
              header('Cache-Control: no-store');
              include($index->framework($infosite));
              break;
            case 'seo-files-save':
              if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
                  || !keyform::validateKey($_POST)
                  || Tipi::isAdminDemoAccess($user['access'] ?? '')) {
                  tipi::setMsg('Nie można zapisać pliku: brak uprawnień lub nieprawidłowy token formularza.', 0);
                  framework::Redirect('seo-files/');
                  break;
              }
              $seoFile = is_string($_POST['file'] ?? null) ? $_POST['file'] : '';
              $seoContent = is_string($_POST['content'] ?? null) ? $_POST['content'] : '';
              $operation = ($_POST['operation'] ?? '') === 'restore' ? 'restore' : 'save';
              try {
                  $editor = new \Tipi\Admin\SeoFileEditor(dirname(__DIR__, 4));
                  if ($operation === 'restore') {
                      $editor->restore($seoFile);
                      tipi::setMsg('Przywrócono poprzednią wersję pliku ' . $seoFile . '.');
                  } else {
                      $editor->save($seoFile, $seoContent, is_string($_POST['hash'] ?? null) ? $_POST['hash'] : '');
                      tipi::setMsg('Zapisano plik ' . $seoFile . '.');
                  }
                  \Tipi\Admin\AuditLog::record('seo_file.' . $operation, 'settings', $seoFile);
              } catch (\InvalidArgumentException | \RuntimeException $exception) {
                  if ($operation === 'save') {
                      $_SESSION['tipi_seo_file_draft'] = array('file' => $seoFile, 'content' => $seoContent);
                  }
                  tipi::setMsg($exception->getMessage(), 0);
              }
              framework::Redirect('seo-files/');
              break;
           case 'generate-sitemap':
              $settings->GenerateSitemap();
              break;
           case 'indexnow-generate-key':
              $settings->GenerateIndexNowKey();
              break;
           case 'indexnow-submit-selected':
              $settings->SubmitIndexNow(false);
              break;
           case 'indexnow-submit-all':
              $settings->SubmitIndexNow(true);
              break;
            case 'test-smtp':
              $settings->TestSmtp();
              break;
            case 'api-rotate-token':
              $settings->RotateApiToken();
              break;
            case 'builder-media':
              include dirname(__DIR__) . '/contentbuilder/media.php';
              break;
            case 'ckeditor-media-browser':
              include dirname(__DIR__) . '/contentbuilder/ckeditor_media_browser.php';
              break;
           default:
              include($index->framework($infosite));

}
