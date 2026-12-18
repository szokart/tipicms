<?php

declare(strict_types=1);

global $sky;
global $user;

$editor = new \Tipi\Admin\SeoFileEditor(dirname(__DIR__, 5));
$isDemo = class_exists('Tipi') && Tipi::isAdminDemoAccess($user['access'] ?? '');
$baseUrl = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

// Niezapisana treść po błędzie zapisu (np. konflikt wersji).
$draft = $_SESSION['tipi_seo_file_draft'] ?? null;
unset($_SESSION['tipi_seo_file_draft']);

$descriptions = [
    'robots.txt' => 'Reguły dla robotów wyszukiwarek i AI. „Generuj sitemap” w Ustawieniach uzupełnia w nim adres mapy strony i brakujące wpisy botów AI.',
    'llms.txt' => 'Krótki opis serwisu dla modeli językowych w formacie Markdown.',
    'llms-full.txt' => 'Rozszerzona wersja opisu dla modeli językowych (opcjonalna).',
];
$defaultRobots = class_exists(\Tipi\Core\Seo\RobotsTxt::class)
    ? \Tipi\Core\Seo\RobotsTxt::defaultContent($baseUrl . '/sitemap.xml', $baseUrl)
    : '';
?>

<section class="content-header">
    <h1>Pliki robots.txt i llms.txt</h1>
    <a class="btn btn-default" href="<?php echo $escape($framework->getUrla('')); ?>">Wróć do ustawień</a>
</section>
<section class="content">
    <?php foreach (\Tipi\Admin\SeoFileEditor::FILES as $name) :
        $id = 'seo-' . str_replace('.', '-', $name);
        try {
            $status = $editor->status($name);
        } catch (\Throwable $exception) {
            echo '<div class="alert alert-danger" role="alert">' . $escape($exception->getMessage()) . '</div>';
            continue;
        }
        $content = is_array($draft) && ($draft['file'] ?? '') === $name ? (string) $draft['content'] : $status['content'];
        $warnings = \Tipi\Admin\SeoFileEditor::warnings($name, $content);
        $locked = $isDemo || !$status['writable'];
        ?>
    <form class="box box-primary js-seo-file" method="post" action="<?php echo $escape($framework->getUrla('seo-files-save/')); ?>">
        <input type="hidden" name="keyform" value="<?php echo $escape(keyform::getKf()); ?>">
        <input type="hidden" name="file" value="<?php echo $escape($name); ?>">
        <input type="hidden" name="hash" value="<?php echo $escape($status['hash']); ?>">

        <div class="box-header with-border">
            <h3 class="box-title"><label for="<?php echo $id; ?>"><?php echo $escape($name); ?></label></h3>
        </div>
        <div class="box-body">
            <p id="<?php echo $id; ?>-help"><?php echo $escape($descriptions[$name]); ?></p>
            <p class="text-muted">
                <?php if ($status['exists']) : ?>
                    Ostatnia zmiana: <?php echo $escape(date('d.m.Y H:i', (int) $status['modified'])); ?> ·
                    <a href="<?php echo $escape($baseUrl . '/' . $name); ?>" target="_blank" rel="noopener">Zobacz na stronie</a>
                <?php else : ?>
                    Plik jeszcze nie istnieje - powstanie po zapisie.
                <?php endif; ?>
            </p>
            <?php if (!$status['writable']) : ?>
                <div class="alert alert-danger" role="alert">Serwer PHP nie ma prawa zapisu tego pliku.</div>
            <?php endif; ?>
            <?php foreach ($warnings as $warning) : ?>
                <div class="alert alert-warning" role="alert"><?php echo $escape($warning); ?></div>
            <?php endforeach; ?>
            <textarea id="<?php echo $id; ?>" name="content" class="form-control" rows="14" spellcheck="false"
                      aria-describedby="<?php echo $id; ?>-help" style="font-family: monospace;"
                      <?php echo $locked ? 'readonly' : ''; ?>><?php echo "\n" . $escape($content); ?></textarea>
        </div>
        <?php if (!$locked) : ?>
        <div class="box-footer">
            <button type="submit" name="operation" value="save" class="btn btn-primary">Zapisz <?php echo $escape($name); ?></button>
            <?php if ($name === 'robots.txt' && $defaultRobots !== '') : ?>
                <button type="button" class="btn btn-default js-seo-default"
                        data-default="<?php echo $escape($defaultRobots); ?>">Wstaw domyślną treść</button>
            <?php endif; ?>
            <?php if ($status['has_backup']) : ?>
                <button type="submit" name="operation" value="restore" class="btn btn-default"
                        data-confirm="Zastąpić plik <?php echo $escape($name); ?> poprzednią wersją?">Przywróć poprzednią wersję</button>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </form>
    <?php endforeach; ?>
</section>

<script>
(function () {
    var dirty = new Set();
    document.querySelectorAll('.js-seo-file').forEach(function (form) {
        var field = form.querySelector('textarea');
        field.addEventListener('input', function () { dirty.add(form); });
        var fill = form.querySelector('.js-seo-default');
        if (fill) {
            fill.addEventListener('click', function () {
                field.value = fill.dataset.default;
                dirty.add(form);
                field.focus();
            });
        }
        form.addEventListener('submit', function (event) {
            var question = event.submitter && event.submitter.dataset.confirm;
            var others = Array.from(dirty).some(function (item) { return item !== form; });
            if ((question && !window.confirm(question)) ||
                (others && !window.confirm('Niezapisane zmiany w innych plikach zostaną utracone. Kontynuować?'))) {
                event.preventDefault();
                return;
            }
            dirty.clear();
        });
    });
    window.addEventListener('beforeunload', function (event) {
        if (dirty.size > 0) { event.preventDefault(); }
    });
}());
</script>
