<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class PostsNotFoundTest extends TestCase
{
    /** @param list<string|null> $parameters */
    #[DataProvider('requests')]
    public function testMissingPostReturns404(array $parameters, int $postId, int $status, string $title): void
    {
        $root = dirname(__DIR__, 2);
        require_once $root . '/tests/Fixtures/posts_controller_stubs.php';

        $posts = 'Posts';
        $posts::$postId = $postId;
        $GLOBALS['parameters'] = $parameters;
        $GLOBALS['sky'] = [];
        $GLOBALS['infosite'] = [
            'tytul_meta' => 'Aktualności',
            'slowa_meta' => '',
            'opis_meta' => '',
        ];
        $GLOBALS['index'] = new class {
            /**
             * @param array<string, mixed> $infosite
             * @return array<string, mixed>
             */
            public function getDesign(array $infosite): array
            {
                return $infosite;
            }

            /** @param array<string, mixed> $infosite */
            public function framework(array $infosite): string
            {
                return dirname(__DIR__) . '/Fixtures/empty_layout.php';
            }
        };
        http_response_code(200);

        require $root . '/tipi/core/posts/controller.php';

        self::assertSame($status, http_response_code());
        self::assertSame($title, $GLOBALS['infosite']['tytul_meta']);
    }

    /** @return array<string, array{list<string|null>, int, int, string}> */
    public static function requests(): array
    {
        return [
            'brak wpisu' => [['usuniety-wpis'], 0, 404, ''],
            'istniejący wpis' => [['wpis'], 5, 200, 'Wpis'],
            'lista wpisów' => [[null], 0, 200, 'Aktualności'],
            'kolejna strona listy' => [['str', '2'], 0, 200, 'Aktualności'],
        ];
    }
}
