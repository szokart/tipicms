<?php

declare(strict_types=1);

namespace Tipi\Core\ContentBuilder;

final class TextBlock implements BlockType
{
    public function type(): string
    {
        return 'text';
    }

    public function normalize(array $block): array
    {
        return ['type' => $this->type(), 'content' => (string) ($block['content'] ?? '')];
    }

    public function render(array $block, string $profile): string
    {
        return '<div class="tipi-builder-block tipi-builder-text">'
            . Sanitizer::html((string) ($block['content'] ?? '')) . '</div>';
    }

    public function editorSchema(): array
    {
        return [
            'label' => 'Tekst',
            'fields' => [
                ['name' => 'content', 'type' => 'wysiwyg', 'required' => false],
            ],
        ];
    }
}
