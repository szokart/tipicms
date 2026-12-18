<?php

declare(strict_types=1);

namespace Tipi\Module\Forms;

use InvalidArgumentException;

final class FormDefinition
{
    /** @param array<mixed> $input */
    public static function fromPanel(array $input): self
    {
        $rows = $input['fields'] ?? null;
        if (!is_array($rows) || !$rows || count($rows) > 30) {
            throw new InvalidArgumentException('Dodaj od 1 do 30 pól.');
        }
        $fields = [];
        foreach ($rows as $key => $row) {
            if (!is_array($row) || !is_string($row['options'] ?? '')) {
                throw new InvalidArgumentException('Sprawdź dane pola.');
            }
            $fields[$key] = [
                'type' => $row['type'] ?? '',
                'label' => $row['label'] ?? '',
                'required' => ($row['required'] ?? '') === '1',
                'options' => preg_split('/\r\n|\r|\n/', trim($row['options'] ?? '')),
            ];
        }
        $input['fields'] = $fields;
        return new self($input);
    }

    private readonly InquiryForm $form;
    public readonly string $name;
    public readonly string $recipient;
    public readonly string $button;
    public readonly string $success;

    /** @param array<mixed> $data */
    public function __construct(array $data)
    {
        $this->name = self::text($data['name'] ?? '', 100);
        $this->recipient = self::text($data['recipient'] ?? '', 254);
        $this->button = self::text($data['button'] ?? '', 80);
        $this->success = self::text($data['success'] ?? '', 500);
        $this->form = new InquiryForm($this->recipient, is_array($data['fields'] ?? null) ? $data['fields'] : []);
    }

    public function form(): InquiryForm
    {
        return $this->form;
    }

    /** @return array<string,mixed> */
    public function data(): array
    {
        return [
            'name' => $this->name,
            'recipient' => $this->recipient,
            'button' => $this->button,
            'success' => $this->success,
            'fields' => $this->form->fields(),
        ];
    }

    private static function text(mixed $value, int $limit): string
    {
        if (
            !is_string($value) || trim($value) === '' || !mb_check_encoding($value, 'UTF-8')
            || mb_strlen($value) > $limit || preg_match('/[\x00-\x1f]/', $value)
        ) {
            throw new InvalidArgumentException('Uzupełnij ustawienia formularza i sprawdź długość tekstów.');
        }
        return trim($value);
    }
}
