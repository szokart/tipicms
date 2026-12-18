<?php

declare(strict_types=1);

namespace Tipi\Core\ContentBuilder;

use Closure;

final class FormBlock implements BlockType
{
    /** @param (Closure(string):string)|null $display */
    public function __construct(private readonly ?Closure $display = null)
    {
    }

    public function type(): string
    {
        return 'form';
    }

    public function normalize(array $block): array
    {
        $id = $block['form_id'] ?? '';
        return [
            'type' => $this->type(),
            'form_id' => is_string($id) && preg_match('/^form_[a-f0-9]{16}$/D', $id) ? $id : '',
        ];
    }

    public function render(array $block, string $profile): string
    {
        $id = $this->normalize($block)['form_id'];
        return $id !== '' && $this->display !== null ? ($this->display)($id) : '';
    }

    public function editorSchema(): array
    {
        return [
            'label' => 'Formularz',
            'fields' => [['name' => 'form_id', 'type' => 'select', 'required' => true]],
        ];
    }
}
