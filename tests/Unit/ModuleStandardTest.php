<?php

declare(strict_types=1);

namespace Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tipi\Module\Compatibility;
use Tipi\Module\ManifestValidator;
use Tipi\Module\ModuleScaffold;
use Tipi\Module\UpdateSteps;
use Tipi\Module\VersionConstraint;

final class ModuleStandardTest extends TestCase
{
    private string $directory = '';

    protected function tearDown(): void
    {
        if ($this->directory === '' || !is_dir($this->directory)) {
            return;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        /** @var \SplFileInfo $item */
        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($this->directory);
    }

    /** @return iterable<array{string, string, bool}> */
    public static function constraints(): iterable
    {
        yield 'bez operatora to minimum' => ['3.7.1', '2.0.0', true];
        yield 'krotsza wersja' => ['3.7', '>=3.7.0', true];
        yield 'za stara' => ['3.6.3', '>= 3.7.0', false];
        yield 'zakres' => ['3.9.0', '>=3.7, <4.0', true];
        yield 'daszek' => ['4.0.0', '^3.7.0', false];
        yield 'daszek 0.x' => ['0.3.0', '^0.2.1', false];
        yield 'tylda patch' => ['1.3.0', '~1.2.3', false];
        yield 'tylda minor' => ['1.9.0', '~1.2', true];
        yield 'gwiazdka' => ['1.0.0', '*', true];
        yield 'smieci' => ['1.0.0', 'najnowsza', false];
    }

    #[DataProvider('constraints')]
    public function testVersionConstraints(string $version, string $constraint, bool $expected): void
    {
        self::assertSame($expected, VersionConstraint::satisfies($version, $constraint));
    }

    public function testRepositoryManifestsFollowStandard(): void
    {
        $modules = glob(dirname(__DIR__, 2) . '/tipiadmin/tipi/local/*/module.json') ?: [];
        self::assertNotSame([], $modules);

        foreach ($modules as $manifest) {
            $result = ManifestValidator::validateDirectory(dirname($manifest));
            self::assertSame([], $result['errors'], $manifest);
        }
    }

    public function testValidatorReportsBrokenManifest(): void
    {
        $result = ManifestValidator::validate([
            'name' => 'Inny',
            'version' => '1',
            'requires' => ['tipicms' => 'nowa'],
            'depends' => ['../zle'],
            'panel_menu' => ['sort' => '10'],
        ], 'modul');

        self::assertCount(5, $result['errors']);
    }

    public function testCompatibilityChecksRequirementsAndDependencies(): void
    {
        $manifest = [
            'requires' => ['tipicms' => '>=3.8.0', 'extensions' => ['gd']],
            'depends' => ['liga' => '>=2.1.0', 'newsletter'],
        ];

        $problems = Compatibility::problems(
            $manifest,
            '3.7.1',
            '8.4.0',
            ['liga' => ['version' => '2.0.0', 'active' => true]],
            []
        );

        self::assertCount(4, $problems);
        self::assertSame([], Compatibility::problems(
            $manifest,
            '3.8.0',
            '8.4.0',
            [
                'liga' => ['version' => '2.1.0', 'active' => true],
                'newsletter' => ['version' => '1.2.0', 'active' => true],
            ],
            ['gd']
        ));
        $dependents = Compatibility::dependents('liga', ['mecz' => ['depends' => ['liga']]]);
        self::assertSame(['mecz'], $dependents);
    }

    public function testUpdateStepsRunInOrderAndStopOnFailure(): void
    {
        $this->directory = sys_get_temp_dir() . '/tipi_steps_' . bin2hex(random_bytes(6));
        mkdir($this->directory . '/updates', 0755, true);
        foreach (['1.0.0', '1.2.0', '1.10.0', '2.0.0'] as $version) {
            $step = "<?php\nreturn static function (): void {};\n";
            file_put_contents($this->directory . "/updates/{$version}.php", $step);
        }
        file_put_contents(
            $this->directory . '/updates/1.11.0.php',
            "<?php\nreturn static function (): void { throw new \\RuntimeException('stop'); };\n"
        );

        $steps = UpdateSteps::pending($this->directory, '1.0.0', '1.11.0');
        self::assertSame(['1.2.0', '1.10.0', '1.11.0'], array_keys($steps));

        $saved = [];
        try {
            UpdateSteps::run($steps, static function (string $version) use (&$saved): void {
                $saved[] = $version;
            });
            self::fail('Oczekiwano wyjatku.');
        } catch (RuntimeException $e) {
            self::assertSame('stop', $e->getMessage());
        }

        self::assertSame(['1.2.0', '1.10.0'], $saved);
    }

    public function testScaffoldProducesValidModuleAndNeverOverwrites(): void
    {
        $this->directory = sys_get_temp_dir() . '/tipi_scaffold_' . bin2hex(random_bytes(6));
        $files = ModuleScaffold::files('terminy', 'Terminy', '3.7.1');
        ModuleScaffold::write($this->directory, $files);

        $result = ManifestValidator::validateDirectory($this->directory . '/tipiadmin/tipi/local/terminy');
        self::assertSame(['errors' => [], 'warnings' => []], $result);

        foreach ($files as $path => $content) {
            self::assertStringNotContainsString('{{', $content, $path);
            if (str_ends_with($path, '.php')) {
                self::assertNotSame([], token_get_all($content, TOKEN_PARSE), $path);
            }
        }

        $this->expectException(RuntimeException::class);
        ModuleScaffold::write($this->directory, $files);
    }

    public function testScaffoldRejectsReservedName(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ModuleScaffold::files('posts', 'Wpisy', '3.7.1');
    }
}
