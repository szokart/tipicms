<?php

declare(strict_types=1);

namespace Tipi\Core\ContentBuilder;

/**
 * WidgetRegistry - rejestr modułowych bloków-widgetów Content Buildera (2.7.6).
 *
 * Moduł rejestruje widget (tag + edytowalne parametry + renderer PHP). Widget
 * jest dostępny jako blok `widget` w builderze (placeholder + edycja parametrów)
 * oraz jako shortcode `{{tag key="value"}}` w trybie WYSIWYG / polu `tresc`.
 *
 * Discovery (bez composera też działa): pliki `widgets.php` w modułach front:
 *   tipi/core/<modul>/widgets.php
 *   tipi/local/<modul>/widgets.php
 *   sky/local/widgets/*.php
 * Każdy plik może zwrócić tablicę definicji albo wywołać WidgetRegistry::register().
 */
final class WidgetRegistry
{
    /** @var array<string, array<string, mixed>> */
    private static array $widgets = [];
    private static bool $booted = false;

    /**
     * Definicja widgetu:
     *   tag (string, wymagany), label, description,
     *   params (lista pól: name, type=text|int|bool|select, label, default, options, max),
     *   render (callable(array $params, array $context): string).
     *
     * @param array<string, mixed> $definition
     */
    public static function register(array $definition): void
    {
        $tag = strtolower(trim((string) ($definition['tag'] ?? '')));
        if ($tag === '' || preg_match('/^[a-z][a-z0-9_]*$/', $tag) !== 1) {
            return;
        }

        $params = [];
        foreach ((array) ($definition['params'] ?? []) as $field) {
            if (!is_array($field)) {
                continue;
            }
            $name = strtolower(trim((string) ($field['name'] ?? '')));
            if ($name === '' || preg_match('/^[a-z][a-z0-9_]*$/', $name) !== 1) {
                continue;
            }
            $type = in_array(($field['type'] ?? 'text'), ['text', 'int', 'bool', 'select'], true)
                ? (string) $field['type'] : 'text';
            $params[$name] = [
                'name' => $name,
                'type' => $type,
                'label' => (string) ($field['label'] ?? $name),
                'default' => is_scalar($field['default'] ?? null) ? (string) $field['default'] : '',
                'options' => is_array($field['options'] ?? null)
                    ? array_values(array_map('strval', $field['options'])) : [],
                'max' => isset($field['max']) ? (int) $field['max'] : null,
            ];
        }

        $render = $definition['render'] ?? null;

        self::$widgets[$tag] = [
            'tag' => $tag,
            'label' => (string) ($definition['label'] ?? $tag),
            'description' => (string) ($definition['description'] ?? ''),
            'params' => $params,
            'render' => is_callable($render) ? $render : null,
        ];
    }

    public static function boot(?string $root = null): void
    {
        if (self::$booted) {
            return;
        }
        self::$booted = true;

        self::registerBuiltins();

        $root = ($root !== null && $root !== '')
            ? rtrim(str_replace('\\', '/', $root), '/')
            : (defined('ROOT_DIR') ? rtrim((string) ROOT_DIR, '\\/') : dirname(__DIR__, 4));

        foreach (self::discoverFiles($root) as $file) {
            try {
                $result = include $file;
                if (is_array($result)) {
                    foreach ($result as $definition) {
                        if (is_array($definition)) {
                            self::register($definition);
                        }
                    }
                }
            } catch (\Throwable) {
                // Nie przerywaj renderu przez błąd definicji modułu.
            }
        }
    }

    public static function isKnown(string $tag): bool
    {
        self::boot();
        return isset(self::$widgets[strtolower(trim($tag))]);
    }

    /**
     * Renderuje widget do finalnego HTML z osadzonym shortcode w atrybucie
     * data-tipi-shortcode (używanym przy konwersji Builder -> WYSIWYG).
     *
     * @param array<string, mixed> $params
     */
    public static function render(string $tag, array $params): string
    {
        self::boot();
        $tag = strtolower(trim($tag));
        $widget = self::$widgets[$tag] ?? null;
        if ($widget === null) {
            return '';
        }

        $clean = self::sanitizeParams($widget, $params);
        $shortcode = self::buildShortcode($tag, $clean);

        $inner = '';
        if (is_callable($widget['render'])) {
            try {
                $inner = (string) ($widget['render'])($clean, ['tag' => $tag]);
            } catch (\Throwable) {
                $inner = '';
            }
        }

        $tagAttr = htmlspecialchars($tag, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<div class="tipi-widget tipi-widget-' . $tagAttr . '"'
            . ' data-tipi-widget="' . $tagAttr . '"'
            . ' data-tipi-shortcode="' . htmlspecialchars($shortcode, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">'
            . $inner
            . '</div>';
    }

    /**
     * Rozwija shortcody `{{tag key="value"}}` w dowolnym HTML (tryb WYSIWYG / tresc).
     */
    public static function renderShortcodes(string $html): string
    {
        if ($html === '' || strpos($html, '{{') === false) {
            return $html;
        }
        self::boot();

        $pattern = '/\{\{\s*([a-z][a-z0-9_]*)((?:\s+[a-z][a-z0-9_]*\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'{}]+))*)\s*\}\}/i';

        return preg_replace_callback($pattern, static function (array $match): string {
            $tag = strtolower($match[1]);
            if (!isset(self::$widgets[$tag])) {
                return $match[0];
            }
            return self::render($tag, self::parseAttributes($match[2]));
        }, $html) ?? $html;
    }

    /**
     * Buduje kanoniczny shortcode dla widgetu.
     *
     * @param array<string, mixed> $params
     */
    public static function buildShortcode(string $tag, array $params): string
    {
        $parts = [strtolower(trim($tag))];
        foreach ($params as $key => $value) {
            $key = strtolower((string) $key);
            if (preg_match('/^[a-z][a-z0-9_]*$/', $key) !== 1) {
                continue;
            }
            $value = str_replace(['"', "\r", "\n"], ['', ' ', ' '], (string) $value);
            $parts[] = $key . '="' . $value . '"';
        }

        return '{{' . implode(' ', $parts) . '}}';
    }

    /**
     * Schematy widgetów dla edytora buildera (label + pola parametrów).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function schemas(): array
    {
        self::boot();
        $out = [];
        foreach (self::$widgets as $tag => $widget) {
            $fields = [];
            foreach ($widget['params'] as $field) {
                $fields[] = [
                    'name' => $field['name'],
                    'type' => $field['type'],
                    'label' => $field['label'],
                    'default' => (string) $field['default'],
                    'options' => $field['options'],
                ];
            }
            $out[$tag] = [
                'tag' => $tag,
                'label' => $widget['label'],
                'description' => $widget['description'],
                'params' => $fields,
            ];
        }
        return $out;
    }

    /**
     * @param array<string, mixed> $widget
     * @param array<string, mixed> $params
     * @return array<string, string>
     */
    private static function sanitizeParams(array $widget, array $params): array
    {
        $clean = [];
        foreach ($widget['params'] as $name => $field) {
            $raw = $params[$name] ?? $field['default'] ?? '';

            switch ($field['type']) {
                case 'int':
                    $value = (int) $raw;
                    if ($field['max'] !== null) {
                        $value = min($value, (int) $field['max']);
                    }
                    $clean[$name] = (string) $value;
                    break;
                case 'bool':
                    $clean[$name] = in_array($raw, ['1', 1, true, 'true', 'on'], true) ? '1' : '0';
                    break;
                case 'select':
                    $value = (string) $raw;
                    $clean[$name] = in_array($value, $field['options'], true)
                        ? $value
                        : (string) ($field['default'] ?? ($field['options'][0] ?? ''));
                    break;
                default:
                    $value = preg_replace('/[\x00-\x1F\x7F]/u', '', (string) $raw) ?? '';
                    $clean[$name] = self::limit($value, 500);
            }
        }
        return $clean;
    }

    /**
     * @return array<string, string>
     */
    private static function parseAttributes(string $raw): array
    {
        $params = [];
        $pattern = '/([a-z][a-z0-9_]*)\s*=\s*("([^"]*)"|\'([^\']*)\'|([^\s"\'{}]+))/i';
        if (preg_match_all($pattern, $raw, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $key = strtolower($match[1]);
                if (($match[2][0] ?? '') === '"') {
                    $value = $match[3] ?? '';
                } elseif (($match[2][0] ?? '') === "'") {
                    $value = $match[4] ?? '';
                } else {
                    $value = $match[5] ?? '';
                }
                $params[$key] = $value;
            }
        }
        return $params;
    }

    private static function limit(string $value, int $length): string
    {
        return function_exists('mb_substr') ? mb_substr($value, 0, $length) : substr($value, 0, $length);
    }

    /**
     * @return array<int, string>
     */
    private static function discoverFiles(string $root): array
    {
        $patterns = [
            $root . '/tipi/core/*/widgets.php',
            $root . '/tipi/local/*/widgets.php',
            $root . '/sky/local/widgets/*.php',
        ];

        $files = [];
        foreach ($patterns as $pattern) {
            foreach (glob($pattern) ?: [] as $file) {
                if (is_file($file)) {
                    $files[] = $file;
                }
            }
        }
        return $files;
    }

    private static function registerBuiltins(): void
    {
        // Wbudowany, bezpieczny widget demonstracyjny: najnowsze wpisy.
        self::register([
            'tag' => 'recent_posts',
            'label' => 'Najnowsze wpisy',
            'description' => 'Lista najnowszych wpisów (read-only). Przykład widgetu wbudowanego.',
            'params' => [
                ['name' => 'items', 'type' => 'int', 'label' => 'Liczba pozycji', 'default' => '5', 'max' => 20],
                ['name' => 'section', 'type' => 'int', 'label' => 'ID działu (0 = wszystkie)', 'default' => '0'],
            ],
            'render' => static fn (array $params): string => self::renderRecentPosts($params),
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    private static function renderRecentPosts(array $params): string
    {
        $limit = max(1, min(20, (int) ($params['items'] ?? 5)));
        $section = max(0, (int) ($params['section'] ?? 0));

        $rows = [];
        try {
            if (class_exists('\\ReadModels', false)) {
                $read = \ReadModels::getPostsListing($section > 0 ? $section : null, 0, $limit);
                if (is_array($read)) {
                    $rows = $read;
                }
            }
            if ($rows === [] && class_exists('\\Db', false)) {
                $where = ['status' => '1'];
                if ($section > 0) {
                    $where['gdzial'] = $section;
                }
                $result = \Db::select('posts', $where, '*', 'czasp DESC, id DESC', '0, ' . $limit);
                while ($row = \Db::fetch($result)) {
                    $rows[] = $row;
                }
            }
        } catch (\Throwable) {
            $rows = [];
        }

        if ($rows === []) {
            return '<p class="tipi-widget-empty">Brak wpisów do wyświetlenia.</p>';
        }

        $html = '<ul class="tipi-widget-recent-posts">';
        foreach ($rows as $row) {
            $title = htmlspecialchars((string) ($row['nazwa'] ?? $row['title'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            if ($title === '') {
                continue;
            }
            $html .= '<li>' . $title . '</li>';
        }
        return $html . '</ul>';
    }
}
