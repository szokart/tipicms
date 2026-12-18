<?php

declare(strict_types=1);

namespace Tipi\Module\Forms;

use InvalidArgumentException;
use Tipi\Security\SpamGuard;

/**
 * @phpstan-type Field array{type:string,label:string,required:bool,options:list<string>}
 * @phpstan-type Result array{values:array<string,string>,errors:array<string,string>,sent:bool}
 */
final class InquiryForm
{
    /** @var array<string,Field> */
    private array $fields = [];

    private const LIMITS = ['text' => 200, 'email' => 254, 'textarea' => 5000, 'select' => 200, 'checkbox' => 1];

    /** @param array<mixed> $fields */
    public function __construct(private readonly string $recipient, array $fields)
    {
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL) || !$fields || count($fields) > 30) {
            throw new InvalidArgumentException('Podaj adres odbiorcy i od 1 do 30 pól.');
        }

        foreach ($fields as $key => $field) {
            if (!is_string($key) || !preg_match('/^[a-z][a-z0-9_]{0,39}$/D', $key) || !is_array($field)) {
                throw new InvalidArgumentException('Nieprawidłowy identyfikator lub definicja pola.');
            }
            $type = $field['type'] ?? null;
            $required = $field['required'] ?? false;
            if (!is_string($type) || !isset(self::LIMITS[$type]) || !is_bool($required)) {
                throw new InvalidArgumentException('Sprawdź typ i wymagalność pola.');
            }
            $label = self::caption($field['label'] ?? null);
            $options = [];
            if ($type === 'select') {
                $items = $field['options'] ?? null;
                if (!is_array($items) || !$items || count($items) > 50) {
                    throw new InvalidArgumentException('Podaj od 1 do 50 opcji wyboru.');
                }
                foreach ($items as $item) {
                    $option = self::caption($item);
                    if (in_array($option, $options, true)) {
                        throw new InvalidArgumentException('Opcje wyboru muszą być różne.');
                    }
                    $options[] = $option;
                }
            }
            $this->fields[$key] = compact('type', 'label', 'required', 'options');
        }
    }

    private static function caption(mixed $value): string
    {
        if (
            !is_string($value) || trim($value) === '' || !mb_check_encoding($value, 'UTF-8')
            || mb_strlen($value) > 200 || preg_match('/[\x00-\x1f]/', $value)
        ) {
            throw new InvalidArgumentException('Podaj etykietę lub opcję w jednym wierszu do 200 znaków.');
        }
        return trim($value);
    }

    /** @return array<string,Field> */
    public function fields(): array
    {
        return $this->fields;
    }

    /**
     * @param array<string,mixed> $post
     * @param callable(string,string):bool $send Odbiorca z konfiguracji i treść tekstowa.
     * @return Result
     */
    public function submit(array $post, callable $send, string $context = ''): array
    {
        $values = $errors = $lines = $content = [];
        $sent = false;
        $input = $post['answers'] ?? [];
        if (!is_array($input)) {
            $errors[''] = 'Nieprawidłowe dane formularza.';
            $input = [];
        }
        foreach ($this->fields as $key => $field) {
            $type = $field['type'];
            $raw = array_key_exists($key, $input) ? $input[$key] : '';
            if (
                !is_string($raw) || !mb_check_encoding($raw, 'UTF-8') || str_contains($raw, "\0")
                || ($type !== 'textarea' && preg_match('/[\r\n]/', $raw))
            ) {
                $errors[$key] = 'Nieprawidłowa wartość pola.';
                continue;
            }
            $value = $type === 'select' || $type === 'checkbox' ? $raw : trim($raw);
            if (mb_strlen($value) > self::LIMITS[$type]) {
                $errors[$key] = 'Maksymalna liczba znaków to ' . self::LIMITS[$type] . '.';
                continue;
            }
            $values[$key] = $value;
            if ($value === '') {
                if ($field['required']) {
                    $errors[$key] = $type === 'checkbox' ? 'Zaznacz to pole.' : 'Uzupełnij to pole.';
                }
            } elseif ($type === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $errors[$key] = 'Podaj poprawny adres e-mail.';
            } elseif ($type === 'select' && !in_array($value, $field['options'], true)) {
                $errors[$key] = 'Wybierz pozycję z listy.';
            } elseif ($type === 'checkbox' && $value !== '1') {
                $errors[$key] = 'Nieprawidłowa wartość zaznaczenia.';
            }
            if ($type === 'text' || $type === 'textarea') {
                $content[] = $value;
            }
            $answer = $type === 'checkbox' ? ($value === '1' ? 'Tak' : 'Nie') : $value;
            $lines[] = $field['label'] . ': ' . $answer;
        }

        if (!$errors) {
            $token = $post[SpamGuard::TOKEN_FIELD] ?? '';
            $trap = $post[SpamGuard::HONEYPOT_FIELD] ?? '';
            if (
                !is_string($token) || !is_string($trap)
                || SpamGuard::inspect($post, ['tresc' => implode("\n", $content)], $context) !== null
            ) {
                $errors[''] = 'Nie udało się potwierdzić zgłoszenia. Odśwież formularz i spróbuj ponownie.';
            } elseif (!$send($this->recipient, implode("\n", $lines))) {
                $errors[''] = 'Nie udało się wysłać wiadomości. Spróbuj ponownie później.';
            } else {
                $sent = true;
                $values = [];
            }
        }
        return compact('values', 'errors', 'sent');
    }
}
