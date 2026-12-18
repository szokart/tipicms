<?php

declare(strict_types=1);

namespace Tipi\Core\ContentBuilder;

interface BlockType
{
    public function type(): string;

    /**
     * @param array<string, mixed> $block
     * @return array<string, mixed>
     */
    public function normalize(array $block): array;

    /**
     * @param array<string, mixed> $block
     */
    public function render(array $block, string $profile): string;

    /**
     * @return array{label: string, fields: list<array<string, mixed>>}
     */
    public function editorSchema(): array;
}
