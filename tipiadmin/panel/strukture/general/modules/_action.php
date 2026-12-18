<?php

/**
 * Akcja zmieniająca stan modułu: formularz POST z keyform zamiast odnośnika GET.
 */
if (!function_exists('tipi_module_action_form')) {
    function tipi_module_action_form(
        string $url,
        string $label,
        string $class,
        string $icon,
        string $confirm = '',
        string $style = ''
    ): string {
        $escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        $onSubmit = $confirm !== ''
            ? ' onsubmit="return confirm(' . $escape((string) json_encode($confirm, JSON_UNESCAPED_UNICODE)) . ');"'
            : '';

        return '<form method="post" action="' . $escape($url) . '" class="d-inline"' . $onSubmit . '>'
            . Keyform::renderKeyField()
            . '<button type="submit" class="' . $escape($class) . '"'
            . ($style !== '' ? ' style="' . $escape($style) . '"' : '') . '>'
            . '<i class="fa ' . $escape($icon) . '" aria-hidden="true"></i> ' . $escape($label)
            . '</button></form>';
    }
}
