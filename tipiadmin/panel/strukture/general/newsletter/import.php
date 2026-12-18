<?php

global $newsletterModule;

$groups = $newsletterModule->getGroups();
$kf = keyform::getKf();
?>

<section class="content-header">
  <h1>Import kontaktow <small>listy uczestnikow, partnerow, mediow z pliku CSV</small></h1>
</section>

<section class="content">
  <div class="row">
    <div class="col-md-7">
      <div class="box box-primary">
        <div class="box-header with-border"><h3 class="box-title">Wgraj plik CSV</h3></div>
        <form method="post" action="<?php echo framework::getUrla('import-run'); ?>" enctype="multipart/form-data">
          <div class="box-body">
            <input type="hidden" name="keyform" value="<?php echo $kf; ?>">

            <div class="mb-3">
              <label for="newsletter-csv-file">Plik CSV</label>
              <input type="file" class="form-control" id="newsletter-csv-file" name="csv_file" accept=".csv,text/csv,text/plain">
              <p class="form-text">Maksymalnie 4 MB. Separator ';' lub ',' — rozpoznajemy automatycznie, tak samo kodowanie UTF-8 i Windows-1250.</p>
            </div>

            <div class="mb-3">
              <label for="newsletter-csv-text">...albo wklej dane</label>
              <textarea class="form-control" id="newsletter-csv-text" name="csv_text" rows="8"
                        placeholder="email;imie;nazwisko;firma;redakcja;grupa&#10;kontakt@example.org;Anna;Kowalska;Firma S.A.;;Partnerzy"></textarea>
            </div>

            <div class="mb-3">
              <label>Dopisz wszystkich do list</label>
              <?php if ($groups === []): ?>
                <p class="text-muted">Brak list kontaktow — utworz je najpierw albo zaznacz opcje tworzenia list z pliku.</p>
              <?php else: ?>
                <?php foreach ($groups as $group): ?>
                  <div class="checkbox">
                    <label>
                      <input type="checkbox" name="group_ids[]" value="<?php echo (int) $group['id']; ?>">
                      <?php echo htmlspecialchars((string) $group['name']); ?>
                    </label>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
              <p class="form-text">Dodatkowo uzywamy list z kolumny "grupa" w pliku.</p>
            </div>

            <div class="checkbox">
              <label>
                <input type="checkbox" name="create_groups" value="1" checked>
                Twórz listy wymienione w pliku, jesli jeszcze nie istnieja
              </label>
            </div>

            <div class="checkbox">
              <label>
                <input type="checkbox" name="overwrite" value="1">
                Nadpisuj dane istniejacych kontaktow (imie, firma, status, notatka)
              </label>
            </div>

            <div class="mb-3" style="margin-top:15px;">
              <label for="newsletter-import-basis">Podstawa przetwarzania dla importowanych kontaktow</label>
              <select class="form-control" id="newsletter-import-basis" name="legal_basis">
                <option value="legitimate_interest">uzasadniony interes (kontakty B2B: partnerzy, media)</option>
                <option value="consent">zgoda (osoby prywatne, newsletter)</option>
                <option value="contract">umowa</option>
              </select>
              <p class="form-text">Wartosc z kolumny "podstawa" w pliku ma pierwszenstwo.</p>
            </div>

            <div class="mb-3">
              <label for="newsletter-import-source">Zrodlo pozyskania</label>
              <input type="text" class="form-control" id="newsletter-import-source" name="consent_source"
                     placeholder="np. baza kontaktow prasowych 2026, lista ze spotkania 2026-10-02">
              <p class="form-text">Wymagane przy RODO: skad mamy ten kontakt. Zapisujemy to przy kazdym adresie.</p>
            </div>
          </div>
          <div class="box-footer">
            <button type="submit" class="btn btn-primary btn-flat"><i class="fa fa-upload"></i> Importuj</button>
            <a href="<?php echo framework::getUrla(''); ?>" class="btn btn-outline-secondary btn-flat">Wroc</a>
          </div>
        </form>
      </div>
    </div>

    <div class="col-md-5">
      <div class="box box-info">
        <div class="box-header with-border"><h3 class="box-title">Format pliku</h3></div>
        <div class="box-body">
          <p>Rozpoznawane naglowki kolumn (polskie i angielskie):</p>
          <table class="table table-condensed">
            <tbody>
              <tr><td><code>email</code></td><td>wymagany</td></tr>
              <tr><td><code>imie</code>, <code>nazwisko</code></td><td>personalizacja <code>{{imie}}</code></td></tr>
              <tr><td><code>firma</code></td><td><code>{{firma}}</code> — partnerzy</td></tr>
              <tr><td><code>redakcja</code></td><td><code>{{redakcja}}</code> — media</td></tr>
              <tr><td><code>stanowisko</code>, <code>telefon</code></td><td>opcjonalne</td></tr>
              <tr><td><code>grupa</code></td><td>nazwy list, rozdzielone <code>|</code></td></tr>
              <tr><td><code>podstawa</code></td><td>zgoda / uzasadniony interes / umowa</td></tr>
              <tr><td><code>zrodlo</code>, <code>data zgody</code></td><td>slad RODO</td></tr>
              <tr><td><code>notatka</code></td><td>opcjonalna</td></tr>
            </tbody>
          </table>
          <a href="<?php echo framework::getUrla('export-template'); ?>" class="btn btn-default btn-flat btn-sm">
            <i class="fa fa-download"></i> Pobierz wzor pliku
          </a>
        </div>
      </div>

      <div class="box box-warning">
        <div class="box-header with-border"><h3 class="box-title">Zasady importu</h3></div>
        <div class="box-body">
          <ul style="padding-left:18px;margin:0;">
            <li>Adresy powtarzajace sie w pliku sa pomijane (zostaje pierwszy).</li>
            <li>Kontakt, ktory sam sie wypisal, <strong>nie wraca</strong> przez import — dostanie tylko przypisanie do listy. Ponowny zapis wymaga nowej zgody.</li>
            <li>Bez zaznaczonego nadpisywania uzupelniamy tylko puste pola istniejacych kontaktow.</li>
            <li>Kazdy nowy kontakt dostaje wlasny token wypisu, uzywany w linku i naglowku List-Unsubscribe.</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>
