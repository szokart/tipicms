<?php

declare(strict_types=1);

namespace Tests\Unit;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tipi\Admin\AiWebmaster;

final class AiWebmasterTest extends TestCase
{
    /** @var array<string, string|false> */
    private array $previous = [];

    protected function setUp(): void
    {
        foreach (['OPENAI_API_KEY', 'XAI_API_KEY', 'ANTHROPIC_API_KEY', 'TIPI_AI_OPENAI_MODEL', 'TIPI_AI_GROK_MODEL', 'TIPI_AI_CLAUDE_MODEL'] as $name) {
            $this->previous[$name] = getenv($name);
        }
        putenv('OPENAI_API_KEY=test-key');
        putenv('XAI_API_KEY=test-key');
        putenv('ANTHROPIC_API_KEY=test-key');
        putenv('TIPI_AI_OPENAI_MODEL=test-model');
        putenv('TIPI_AI_GROK_MODEL=test-model');
        putenv('TIPI_AI_CLAUDE_MODEL=test-model');
    }

    protected function tearDown(): void
    {
        foreach ($this->previous as $name => $value) {
            putenv($value === false ? $name : $name . '=' . $value);
        }
    }

    public function testOpenAiRequestDoesNotStoreResponseAndReadsText(): void
    {
        $history = [];
        $handler = HandlerStack::create(new MockHandler([
            new Response(200, [], (string) json_encode(['output' => [['content' => [['type' => 'output_text', 'text' => 'Propozycja']]]]])),
        ]));
        $handler->push(Middleware::history($history));

        self::assertSame('Propozycja', (new AiWebmaster(new Client(['handler' => $handler])))->generate('openai', 'Napisz opis'));
        self::assertSame('https://api.openai.com/v1/responses', (string) $history[0]['request']->getUri());
        $body = json_decode((string) $history[0]['request']->getBody(), true);
        self::assertFalse($body['store']);
        self::assertSame('Napisz opis', $body['input']);
    }

    public function testClaudeUsesMessagesApiAndReadsText(): void
    {
        $history = [];
        $handler = HandlerStack::create(new MockHandler([
            new Response(200, [], (string) json_encode(['content' => [['type' => 'text', 'text' => 'Szkic']]])),
        ]));
        $handler->push(Middleware::history($history));

        self::assertSame('Szkic', (new AiWebmaster(new Client(['handler' => $handler])))->generate('claude', 'Napisz opis'));
        self::assertSame('https://api.anthropic.com/v1/messages', (string) $history[0]['request']->getUri());
        self::assertSame('Bearer test-key', $history[0]['request']->getHeaderLine('Authorization'));
        self::assertSame('2026-10-21', $history[0]['request']->getHeaderLine('anthropic-version'));
    }

    public function testGrokUsesResponsesApiWithoutStoringText(): void
    {
        $history = [];
        $handler = HandlerStack::create(new MockHandler([
            new Response(200, [], (string) json_encode(['output' => [['content' => [['type' => 'output_text', 'text' => 'Plan']]]]])),
        ]));
        $handler->push(Middleware::history($history));

        self::assertSame('Plan', (new AiWebmaster(new Client(['handler' => $handler])))->generate('grok', 'Zrób plan'));
        self::assertSame('https://api.x.ai/v1/responses', (string) $history[0]['request']->getUri());
        self::assertFalse(json_decode((string) $history[0]['request']->getBody(), true)['store']);
    }

    public function testUnknownProviderIsRejectedBeforeHttpRequest(): void
    {
        $this->expectException(RuntimeException::class);
        (new AiWebmaster())->generate('other', 'Zadanie');
    }
}
