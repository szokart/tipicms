<?php

declare(strict_types=1);

namespace Tipi\Core\ContentBuilder;

/**
 * Generyczny blok buildera dostarczany przez moduły (2.7.6).
 *
 * Blok przechowuje `tag` widgetu oraz `params` (edytowalne wartości). Render
 * deleguje do WidgetRegistry, dzięki czemu jeden typ bloku obsługuje wszystkie
 * widgety zarejestrowane przez moduły.
 */
final class WidgetBlock implements BlockType
{
    public function type(): string
    {
        return 'widget';
    }

    public function normalize(array $block): array
    {
        $tag = strtolower(trim((string) ($block['tag'] ?? '')));
        if (preg_match('/^[a-z][a-z0-9_]*$/', $tag) !== 1) {
            $tag = '';
        }

        $params = [];
        foreach ((array) ($block['params'] ?? []) as $key => $value) {
            $key = strtolower((string) $key);
            if (preg_match('/^[a-z][a-z0-9_]*$/', $key) !== 1) {
                continue;
            }
            if (is_scalar($value)) {
                $params[$key] = (string) $value;
            }
        }

        return ['type' => 'widget', 'tag' => $tag, 'params' => $params];
    }

    public function render(array $block, string $profile): string
    {
        $tag = strtolower(trim((string) ($block['tag'] ?? '')));
        if ($tag === '') {
            return '';
        }

        $params = is_array($block['params'] ?? null) ? $block['params'] : [];
        return WidgetRegistry::render($tag, $params);
    }

    public function editorSchema(): array
    {
        return [
            'label' => 'Widget',
            'fields' => [
                ['name' => 'tag', 'type' => 'widget', 'required' => true],
            ],
        ];
    }
}
