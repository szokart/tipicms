<?php

declare(strict_types=1);

namespace Tipi\Admin;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use RuntimeException;
use Throwable;

final class AiWebmaster
{
    private const PROVIDERS = [
        'openai' => ['key' => 'OPENAI_API_KEY', 'model' => 'TIPI_AI_OPENAI_MODEL', 'url' => 'https://api.openai.com/v1/responses'],
        'grok' => ['key' => 'XAI_API_KEY', 'model' => 'TIPI_AI_GROK_MODEL', 'url' => 'https://api.x.ai/v1/responses'],
        'claude' => ['key' => 'ANTHROPIC_API_KEY', 'model' => 'TIPI_AI_CLAUDE_MODEL', 'url' => 'https://api.anthropic.com/v1/messages'],
    ];

    private ClientInterface $client;

    public function __construct(?ClientInterface $client = null)
    {
        $this->client = $client ?? new Client(['timeout' => 45, 'connect_timeout' => 8, 'http_errors' => false]);
    }

    /** @return array<string, bool> */
    public static function availability(): array
    {
        $needsSaved = false;
        foreach (self::PROVIDERS as $settings) {
            if (self::setting($settings['key']) === '' || self::setting($settings['model']) === '') {
                $needsSaved = true;
                break;
            }
        }
        $saved = $needsSaved ? AiConnectionStore::all() : [];
        $result = [];
        foreach (self::PROVIDERS as $name => $settings) {
            $row = $saved[$name] ?? ['api_key_encrypted' => '', 'model' => ''];
            $hasKey = self::setting($settings['key']) !== '' || $row['api_key_encrypted'] !== '';
            $hasModel = self::setting($settings['model']) !== '' || $row['model'] !== '';
            $result[$name] = $hasKey && $hasModel;
        }

        return $result;
    }

    public function generate(string $provider, string $prompt): string
    {
        $prompt = trim($prompt);
        if (!isset(self::PROVIDERS[$provider])) {
            throw new RuntimeException('Wybrany dostawca AI nie jest skonfigurowany.');
        }
        if ($prompt === '' || (function_exists('mb_strlen') ? mb_strlen($prompt, 'UTF-8') : strlen($prompt)) > 6000) {
            throw new RuntimeException('Zadanie musi mieć od 1 do 6000 znaków.');
        }

        $settings = self::PROVIDERS[$provider];
        $apiKey = self::setting($settings['key']);
        $model = self::setting($settings['model']);
        $saved = ($apiKey === '' || $model === '')
            ? (AiConnectionStore::all()[$provider] ?? ['api_key_encrypted' => '', 'model' => ''])
            : ['api_key_encrypted' => '', 'model' => ''];
        if ($apiKey === '' && $saved['api_key_encrypted'] !== '') {
            $apiKey = AiSecretCipher::decrypt($saved['api_key_encrypted']);
        }
        if ($model === '') {
            $model = $saved['model'];
        }
        if ($apiKey === '' || $model === '') {
            throw new RuntimeException('Wybrany dostawca AI nie jest skonfigurowany.');
        }
        $headers = ['Accept' => 'application/json'];
        $instruction = 'Jesteś asystentem webmastera TIPIcms. Odpowiadaj po polsku. Przygotuj propozycję do ręcznej oceny. Nie twierdź, że zmieniłeś stronę ani że znasz jej dane, jeśli nie podano ich w zadaniu.';
        if ($provider === 'claude') {
            $headers['Authorization'] = 'Bearer ' . $apiKey;
            $headers['anthropic-version'] = '2026-10-21';
            $body = [
                'model' => $model,
                'max_tokens' => 2048,
                'system' => $instruction,
                'messages' => [['role' => 'user', 'content' => $prompt]],
            ];
        } else {
            $headers['Authorization'] = 'Bearer ' . $apiKey;
            $body = [
                'model' => $model,
                'instructions' => $instruction,
                'input' => $prompt,
                'max_output_tokens' => 2048,
                'store' => false,
            ];
        }

        try {
            $response = $this->client->request('POST', $settings['url'], [
                'headers' => $headers,
                'json' => $body,
                'allow_redirects' => false,
            ]);
        } catch (Throwable $exception) {
            throw new RuntimeException('Nie udało się połączyć z dostawcą AI.', 0, $exception);
        }

        if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
            throw new RuntimeException('Dostawca AI odrzucił żądanie (HTTP ' . $response->getStatusCode() . ').');
        }

        $data = json_decode((string) $response->getBody(), true);
        if (!is_array($data)) {
            throw new RuntimeException('Dostawca AI zwrócił nieprawidłową odpowiedź.');
        }

        $parts = [];
        $blocks = $provider === 'claude' ? ($data['content'] ?? []) : ($data['output'] ?? []);
        if (is_array($blocks)) {
            foreach ($blocks as $block) {
                if (!is_array($block)) {
                    continue;
                }
                $content = $provider === 'claude' ? [$block] : ($block['content'] ?? []);
                if (!is_array($content)) {
                    continue;
                }
                foreach ($content as $item) {
                    if (is_array($item) && in_array($item['type'] ?? '', ['text', 'output_text'], true) && is_string($item['text'] ?? null)) {
                        $parts[] = $item['text'];
                    }
                }
            }
        }

        $text = trim(implode("\n\n", $parts));
        if ($text === '') {
            throw new RuntimeException('Dostawca AI nie zwrócił tekstu.');
        }

        return $text;
    }

    private static function setting(string $name): string
    {
        $value = getenv($name);
        return is_string($value) ? trim($value) : '';
    }
}
