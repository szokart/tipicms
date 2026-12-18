<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (!defined('ROOT_DIR')) {
    define('ROOT_DIR', TIPI_ROOT_DIR . '/');
}

require_once TIPI_ROOT_DIR . '/sky/core/db.php';
require_once TIPI_ROOT_DIR . '/src/Tipi/Module/LocalModuleRegistration.php';

use Tipi\Module\LocalModuleRegistration;

$options = getopt('', ['apply', 'yes', 'help']);
if (isset($options['help'])) {
    echo "Uzycie: php sky/cli/dedupe_tipi_modules.php [--apply --yes]\n";
    echo "Usuwa duplikaty tipi_modules/typ i dodaje unikalny indeks na tipi_modules.name.\n";
    exit(0);
}

$reportDuplicates = static function (string $table, string $label): void {
    $rows = Db::fetchAll(Db::query(
        'SELECT name, COUNT(*) AS cnt FROM {prefix}' . $table . ' GROUP BY name HAVING cnt > 1 ORDER BY name ASC'
    ));
    echo $label . ': ' . count($rows) . "\n";
    foreach ($rows as $row) {
        echo sprintf("  - %s (%d)\n", (string) ($row['name'] ?? ''), (int) ($row['cnt'] ?? 0));
    }
};

$reportDuplicates('tipi_modules', 'Duplikaty tipi_modules');
$reportDuplicates('typ', 'Duplikaty typ');

if (!isset($options['apply'])) {
    echo "Tryb kontrolny. Aby naprawic: --apply --yes\n";
    exit(0);
}

if (!isset($options['yes'])) {
    fwrite(STDERR, "Brak --yes; nie wykonano zmian.\n");
    exit(2);
}

$deletedTyp = 0;
$typGroups = Db::fetchAll(Db::query(
    'SELECT name FROM {prefix}typ GROUP BY name HAVING COUNT(*) > 1'
));
foreach ($typGroups as $group) {
    $name = trim((string) ($group['name'] ?? ''));
    if ($name === '') {
        continue;
    }

    $rows = Db::fetchAll(Db::query(
        'SELECT id FROM {prefix}typ WHERE name = ? ORDER BY id DESC',
        [$name]
    ));
    $keepId = (int) ($rows[0]['id'] ?? 0);
    for ($i = 1, $count = count($rows); $i < $count; $i++) {
        $duplicateId = (int) ($rows[$i]['id'] ?? 0);
        if ($duplicateId <= 0 || $duplicateId === $keepId) {
            continue;
        }

        Db::query('UPDATE {prefix}root SET typ = ? WHERE typ = ?', [$keepId, $duplicateId]);
        if (Db::query('DELETE FROM {prefix}typ WHERE id = ?', [$duplicateId]) !== false) {
            $deletedTyp++;
        }
    }
}

$deletedModules = LocalModuleRegistration::dedupeAllRegistryRows();
echo "Usunieto duplikatow typ: {$deletedTyp}\n";
echo "Usunieto duplikatow tipi_modules: {$deletedModules}\n";

if ($deletedModules === 0 && LocalModuleRegistration::hasRegistryDuplicateNames()) {
    echo "DIAG: deduplikacja nie usunela rekordow, probuje diagnostyki...\n";
    $sample = Db::fetchAll(Db::query(
        'SELECT tm.`id`, tm.`name`, tm.`display_name`
         FROM {prefix}tipi_modules tm
         INNER JOIN (
             SELECT `name`
             FROM {prefix}tipi_modules
             GROUP BY `name`
             HAVING COUNT(*) > 1
         ) dup ON dup.`name` = tm.`name`
         ORDER BY tm.`name` ASC, tm.`id` ASC
         LIMIT 20'
    ));
    foreach ($sample as $row) {
        echo sprintf(
            "  id=%s name=%s display=%s\n",
            (string) ($row['id'] ?? ''),
            (string) ($row['name'] ?? ''),
            (string) ($row['display_name'] ?? '')
        );
    }
}

$uniqueIndex = LocalModuleRegistration::ensureUniqueRegistryIndex();
echo 'Indeks UNIQUE na tipi_modules.name: ' . ($uniqueIndex ? "OK\n" : "BLAD\n");

echo "Po naprawie:\n";
$reportDuplicates('tipi_modules', 'Duplikaty tipi_modules');
$reportDuplicates('typ', 'Duplikaty typ');

$duplicateGroups = Db::fetchAll(Db::query(
    'SELECT name, COUNT(*) AS cnt FROM {prefix}tipi_modules GROUP BY name HAVING cnt > 1 ORDER BY name ASC'
));

Db::close();

if ($duplicateGroups !== []) {
    fwrite(STDERR, "Nadal wykryto duplikaty tipi_modules: " . count($duplicateGroups) . "\n");
    exit(4);
}

echo "DEDUPE OK\n";
