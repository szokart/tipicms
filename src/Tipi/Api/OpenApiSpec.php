<?php

declare(strict_types=1);

namespace Tipi\Api;

/**
 * Opis REST API w formacie OpenAPI 3.1, dostępny pod GET /api/openapi.json.
 * Zmiany w ApiRouter i handlerach trzeba przenosić tutaj.
 */
final class OpenApiSpec
{
    /** @return array<string, mixed> */
    public static function build(string $version): array
    {
        $string = ['type' => 'string'];
        $integer = ['type' => 'integer'];
        $meta = self::object([
            'title' => $string,
            'description' => $string,
            'keywords' => $string,
            'noindex' => ['type' => 'boolean'],
            'og_image' => $string,
        ]);
        $page = [
            'title' => $string,
            'url' => $string,
            'parent_id' => $integer,
            'content_html' => $string,
            'layout' => $string,
            'type' => $integer,
            'sort' => $integer,
            'in_menu' => $string,
            'design' => $string,
            'meta' => $meta,
        ];
        $post = [
            'title' => $string,
            'url' => $string,
            'excerpt' => $string,
            'content_html' => $string,
            'image' => $string,
            'section_id' => $integer,
            'status' => ['type' => 'string', 'enum' => ['0', '1']],
            'published_at' => $string,
            'meta' => $meta,
        ];
        $paging = [
            self::query('limit', $integer),
            self::query('offset', $integer),
            self::query('include', $string),
        ];

        return [
            'openapi' => '3.1.0',
            'info' => [
                'title' => 'TIPIcms REST API',
                'version' => $version !== '' ? $version : '0.0.0',
            ],
            'servers' => [['url' => '/']],
            'paths' => [
                '/api/menu' => ['get' => self::read('Menu główne')],
                '/api/pages' => [
                    'get' => self::read('Lista stron', $paging),
                    'post' => self::write('Nowa strona', $page, ['title'], '201'),
                ],
                '/api/pages/{id}' => [
                    'put' => self::write('Aktualizacja strony', $page, [], '200', [self::path('id', $integer)]),
                ],
                '/api/posts' => [
                    'get' => self::read('Lista wpisów', [...$paging, self::query('section', $integer)]),
                    'post' => self::write('Nowy wpis', $post, ['title'], '201'),
                ],
                '/api/posts/{id}' => [
                    'put' => self::write('Aktualizacja wpisu', $post, [], '200', [self::path('id', $integer)]),
                ],
                '/api/settings/{scope}/{key}' => [
                    'patch' => self::write(
                        'Zapis ustawienia',
                        ['value' => (object) [], 'meta' => ['type' => 'object']],
                        ['value'],
                        '200',
                        [self::path('scope', $string), self::path('key', $string)]
                    ),
                ],
            ],
            'components' => [
                'securitySchemes' => [
                    'bearer' => ['type' => 'http', 'scheme' => 'bearer'],
                    'apiKey' => ['type' => 'apiKey', 'in' => 'header', 'name' => 'X-TIPI-Api-Key'],
                ],
                'schemas' => [
                    'Error' => self::object(['error' => self::object(['code' => $string, 'message' => $string])]),
                ],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    private static function object(array $properties): array
    {
        return ['type' => 'object', 'properties' => $properties];
    }

    /**
     * @param array<string, mixed> $schema
     * @return array<string, mixed>
     */
    private static function query(string $name, array $schema): array
    {
        return ['name' => $name, 'in' => 'query', 'required' => false, 'schema' => $schema];
    }

    /**
     * @param array<string, mixed> $schema
     * @return array<string, mixed>
     */
    private static function path(string $name, array $schema): array
    {
        return ['name' => $name, 'in' => 'path', 'required' => true, 'schema' => $schema];
    }

    /**
     * @param list<array<string, mixed>> $parameters
     * @return array<string, mixed>
     */
    private static function read(string $summary, array $parameters = []): array
    {
        return [
            'summary' => $summary,
            'parameters' => $parameters,
            'responses' => ['200' => ['description' => 'OK'], '429' => self::errorResponse('Limit zapytań')],
        ];
    }

    /**
     * @param array<string, mixed> $properties
     * @param list<string> $required
     * @param list<array<string, mixed>> $parameters
     * @return array<string, mixed>
     */
    private static function write(
        string $summary,
        array $properties,
        array $required,
        string $success,
        array $parameters = []
    ): array {
        $schema = self::object($properties);
        if ($required !== []) {
            $schema['required'] = $required;
        }

        return [
            'summary' => $summary,
            'parameters' => $parameters,
            'security' => [['bearer' => []], ['apiKey' => []]],
            'requestBody' => ['required' => true, 'content' => ['application/json' => ['schema' => $schema]]],
            'responses' => [
                $success => ['description' => 'OK'],
                '401' => self::errorResponse('Brak lub błędny token'),
                '422' => self::errorResponse('Błąd walidacji'),
                '429' => self::errorResponse('Limit zapytań'),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function errorResponse(string $description): array
    {
        return [
            'description' => $description,
            'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error']]],
        ];
    }
}
