<?php

declare(strict_types=1);

namespace Tipi\Module\Forms;

use InvalidArgumentException;
use Tipi\Security\SpamGuard;

/** @phpstan-import-type Result from InquiryForm */
final class InquiryFormView
{
    /** @param Result|null $result */
    public function render(
        InquiryForm $form,
        string $id,
        string $token,
        ?array $result = null,
        string $success = 'Dziękujemy za wysłanie zapytania.',
        string $button = 'Wyślij zapytanie'
    ): string {
        if (!preg_match('/^[a-z][a-z0-9_-]*$/D', $id)) {
            throw new InvalidArgumentException('Nieprawidłowy identyfikator formularza.');
        }
        if ($result['sent'] ?? false) {
            return '<p role="status">' . self::escape($success) . '</p>';
        }
        $fields = $form->fields();
        $errors = $result['errors'] ?? [];
        $html = '<form method="post" id="' . $id . '" novalidate>'
            . '<input type="hidden" name="inquiry" value="' . $id . '">'
            . '<input type="hidden" name="' . SpamGuard::TOKEN_FIELD . '" value="' . self::escape($token) . '">'
            . '<input hidden autocomplete="off" name="' . SpamGuard::HONEYPOT_FIELD . '" value="">';
        if ($errors) {
            $html .= '<div role="alert" tabindex="-1" autofocus><h3>Nie wysłano formularza</h3><ul>';
            foreach ($errors as $key => $message) {
                $html .= '<li>' . ($key === '' ? self::escape($message)
                    : '<a href="#' . $id . '-' . $key . '">' . self::escape($fields[$key]['label'])
                    . ' — ' . self::escape($message) . '</a>') . '</li>';
            }
            $html .= '</ul></div>';
        }
        foreach ($fields as $key => $field) {
            $target = $id . '-' . $key;
            $attrs = ' id="' . $target . '" name="answers[' . $key . ']"';
            $label = self::escape($field['label']);
            if ($field['required']) {
                $attrs .= ' required';
                $label .= ' (wymagane)';
            }
            $error = '';
            if (isset($errors[$key])) {
                $attrs .= ' aria-invalid="true" aria-describedby="' . $target . '-error"';
                $error = '<span id="' . $target . '-error">' . self::escape($errors[$key]) . '</span>';
            }
            $value = $result['values'][$key] ?? '';
            $html .= '<div><label for="' . $target . '">' . $label . '</label>';
            $html .= match ($field['type']) {
                'textarea' => '<textarea' . $attrs . '>' . self::escape($value) . '</textarea>',
                'select' => $this->select($attrs, $field['options'], $value),
                'checkbox' => '<input type="checkbox"' . $attrs . ' value="1"'
                    . ($value === '1' ? ' checked' : '') . '>',
                default => '<input type="' . $field['type'] . '"' . $attrs . ' value="' . self::escape($value) . '">',
            };
            $html .= $error . '</div>';
        }
        return $html . '<button type="submit">' . self::escape($button) . '</button></form>';
    }

    /** @param list<string> $options */
    private function select(string $attrs, array $options, string $value): string
    {
        $html = '<select' . $attrs . '><option value="">Wybierz</option>';
        foreach ($options as $option) {
            $html .= '<option value="' . self::escape($option) . '"' . ($option === $value ? ' selected' : '')
                . '>' . self::escape($option) . '</option>';
        }
        return $html . '</select>';
    }

    private static function escape(string $text): string
    {
        // Wind przetwarza shortcody i adresy w gotowym HTML strony.
        return strtr(htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), [
            '[' => '&#91;', '{' => '&#123;', '/' => '&#47;',
        ]);
    }
}
