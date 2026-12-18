<?php

global $framework, $user;

$connections = \Tipi\Admin\AiConnectionStore::all();
$providers = [
    'openai' => ['name' => 'OpenAI', 'key' => 'OPENAI_API_KEY', 'model' => 'TIPI_AI_OPENAI_MODEL'],
    'grok' => ['name' => 'Grok (xAI)', 'key' => 'XAI_API_KEY', 'model' => 'TIPI_AI_GROK_MODEL'],
    'claude' => ['name' => 'Claude (Anthropic)', 'key' => 'ANTHROPIC_API_KEY', 'model' => 'TIPI_AI_CLAUDE_MODEL'],
];
$isDemo = Tipi::isAdminDemoAccess($user['access'] ?? '');
?>
<section class="content-header">
    <h1>Połączenia AI</h1>
    <a class="btn btn-default" href="<?php echo htmlspecialchars($framework->getUrla(), ENT_QUOTES, 'UTF-8'); ?>">Wróć do ustawień</a>
</section>
<section class="content">
    <p>Wpisz klucz API i identyfikator modelu dla wybranego dostawcy. Pusty klucz pozostawia zapisany klucz bez zmian. Zmienne środowiskowe serwera mają pierwszeństwo przed ustawieniami panelu.</p>
    <div class="row">
        <?php foreach ($providers as $id => $provider): ?>
            <?php
            $saved = $connections[$id] ?? ['model' => '', 'api_key_encrypted' => ''];
            $serverKey = getenv($provider['key']);
            $serverModel = getenv($provider['model']);
            $keyFromServer = is_string($serverKey) && trim($serverKey) !== '';
            $modelFromServer = is_string($serverModel) && trim($serverModel) !== '';
            $configured = ($keyFromServer || $saved['api_key_encrypted'] !== '')
                && ($modelFromServer || $saved['model'] !== '');
            ?>
            <div class="col-md-4 col-sm-12">
                <div class="box box-primary">
                    <div class="box-header with-border"><h2 class="box-title"><?php echo htmlspecialchars($provider['name'], ENT_QUOTES, 'UTF-8'); ?></h2></div>
                    <div class="box-body">
                        <p>Status: <strong><?php echo $configured ? 'Gotowe' : 'Niekompletne'; ?></strong></p>
                        <p>Klucz: <?php echo $keyFromServer ? 'ustawiony na serwerze' : ($saved['api_key_encrypted'] !== '' ? 'zapisany w panelu' : 'brak'); ?></p>
                        <?php if ($modelFromServer): ?><p>Model z serwera ma pierwszeństwo.</p><?php endif; ?>
                        <form method="post" action="<?php echo htmlspecialchars($framework->getUrla('ai-save/'), ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off">
                            <input type="hidden" name="keyform" value="<?php echo htmlspecialchars(keyform::getKf(), ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="provider" value="<?php echo htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?>">
                            <div class="form-group">
                                <label for="ai-key-<?php echo $id; ?>">Klucz API</label>
                                <input class="form-control" id="ai-key-<?php echo $id; ?>" type="password" name="api_key" value="" autocomplete="new-password" maxlength="4096" <?php echo $isDemo ? 'disabled' : ''; ?>>
                            </div>
                            <div class="form-group">
                                <label for="ai-model-<?php echo $id; ?>">Identyfikator modelu</label>
                                <input class="form-control" id="ai-model-<?php echo $id; ?>" type="text" name="model" value="<?php echo htmlspecialchars($saved['model'], ENT_QUOTES, 'UTF-8'); ?>" maxlength="128" placeholder="np. model dostępny na Twoim koncie" <?php echo $isDemo ? 'disabled' : ''; ?>>
                            </div>
                            <div class="checkbox"><label><input type="checkbox" name="remove_key" value="1" <?php echo $isDemo ? 'disabled' : ''; ?>> Usuń klucz zapisany w panelu</label></div>
                            <button class="btn btn-primary" type="submit" <?php echo $isDemo ? 'disabled' : ''; ?>>Zapisz połączenie</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
