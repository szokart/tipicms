<?php
global $sky;

$aiAvailability = \Tipi\Admin\AiWebmaster::availability();
$aiNames = ['openai' => 'OpenAI', 'grok' => 'Grok (xAI)', 'claude' => 'Claude (Anthropic)'];
$aiUrl = $sky['sky']['admin_url'] . '/aiwebmaster/generate';
$aiCreateUrl = $sky['sky']['admin_url'] . '/aiwebmaster/create';
$aiParentsUrl = $sky['sky']['admin_url'] . '/aiwebmaster/parents';
?>
<div class="tipi-ai-widget" data-tipi-ai-widget>
    <button class="tipi-ai-launcher" type="button" data-ai-open aria-controls="tipi-ai-task" aria-expanded="false">
        <i class="fa fa-magic" aria-hidden="true"></i><span>AI webmaster</span>
    </button>

    <section id="tipi-ai-task" class="tipi-ai-window tipi-ai-task" data-ai-window hidden aria-label="AI webmaster — nowe zadanie">
        <div class="tipi-ai-window-header" data-ai-drag>
            <strong><i class="fa fa-magic" aria-hidden="true"></i> AI webmaster</strong>
            <button type="button" class="tipi-ai-close" data-ai-close="task" aria-label="Zamknij okno zadania">&times;</button>
        </div>
        <form data-ai-form method="post" action="<?php echo htmlspecialchars($aiUrl, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="keyform" value="<?php echo htmlspecialchars(keyform::getKf(), ENT_QUOTES, 'UTF-8'); ?>">
            <div class="tipi-ai-window-body">
                <label for="tipi-ai-provider">Połączenie AI</label>
                <select id="tipi-ai-provider" name="provider" required>
                    <?php foreach ($aiNames as $id => $name): ?>
                        <?php if (!empty($aiAvailability[$id])): ?>
                            <option value="<?php echo $id; ?>"><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
                <label for="tipi-ai-prompt">Zadanie</label>
                <textarea id="tipi-ai-prompt" name="prompt" rows="7" maxlength="6000" placeholder="Np. przygotuj propozycję opisu SEO dla podanej treści..." required></textarea>
                <p class="tipi-ai-hint">Nie wklejaj haseł ani danych osobowych. Zadanie zostanie wysłane do wybranego dostawcy.</p>
                <p class="tipi-ai-error" data-ai-error role="alert" hidden></p>
                <button class="tipi-ai-submit" type="submit" data-ai-submit>Wygeneruj propozycję</button>
            </div>
        </form>
    </section>

    <section class="tipi-ai-window tipi-ai-result" data-ai-window data-ai-result-window hidden aria-label="AI webmaster — propozycja">
        <div class="tipi-ai-window-header" data-ai-drag>
            <strong>Propozycja AI</strong>
            <button type="button" class="tipi-ai-close" data-ai-close="result" aria-label="Zamknij okno wyniku">&times;</button>
        </div>
        <div class="tipi-ai-window-body">
            <p class="tipi-ai-hint">Sprawdź treść przed użyciem na stronie.</p>
            <pre data-ai-result tabindex="0"></pre>
            <button class="tipi-ai-copy" type="button" data-ai-copy>Kopiuj tekst</button>
            <span class="tipi-ai-copy-status" data-ai-copy-status role="status"></span>
            <form class="tipi-ai-create" data-ai-create-form method="post" action="<?php echo htmlspecialchars($aiCreateUrl, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="keyform" value="<?php echo htmlspecialchars(keyform::getKf(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="draft_token" data-ai-draft-token>
                <label for="tipi-ai-title">Tytuł nowej treści</label>
                <input id="tipi-ai-title" name="title" type="text" maxlength="180" required>
                <label for="tipi-ai-target">Utwórz w panelu</label>
                <select id="tipi-ai-target" name="target" data-ai-target>
                    <option value="post">Nieopublikowany wpis</option>
                    <option value="page">Podstrona — zwykły edytor</option>
                    <option value="page_builder">Podstrona — Content Builder</option>
                </select>
                <div data-ai-parent-field data-ai-parent-url="<?php echo htmlspecialchars($aiParentsUrl, ENT_QUOTES, 'UTF-8'); ?>" hidden>
                    <label for="tipi-ai-parent">Strona nadrzędna</label>
                    <select id="tipi-ai-parent" name="parent_id">
                        <option value="0">Brak — strona głównego poziomu</option>
                    </select>
                </div>
                <p class="tipi-ai-hint">Wpis będzie wyłączony. Podstrona powstanie bez treści publicznej; propozycję zobaczysz jako szkic w edytorze. Sprawdź ją przed zapisem.</p>
                <p class="tipi-ai-error" data-ai-create-error role="alert" hidden></p>
                <button class="tipi-ai-submit" type="submit" data-ai-create-submit>Utwórz treść</button>
                <p class="tipi-ai-create-status" data-ai-create-status role="status"></p>
                <a data-ai-edit-link hidden>Otwórz edytor</a>
            </form>
        </div>
    </section>
</div>
