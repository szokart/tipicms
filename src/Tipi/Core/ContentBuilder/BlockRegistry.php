<?php

declare(strict_types=1);

namespace Tipi\Core\ContentBuilder;

use InvalidArgumentException;

final class BlockRegistry
{
    /** @var array<string, BlockType> */
    private array $types = [];
    private static ?self $default = null;

    public function register(BlockType $blockType): self
    {
        $type = strtolower(trim($blockType->type()));
        if ($type === '' || !preg_match('/^[a-z][a-z0-9_-]*$/', $type)) {
            throw new InvalidArgumentException('Nieprawidlowa nazwa typu bloku.');
        }
        $this->types[$type] = $blockType;
        return $this;
    }

    /**
     * @param array<string, mixed> $block
     * @return array<string, mixed>|null
     */
    public function normalize(array $block): ?array
    {
        $definition = $this->types[(string) ($block['type'] ?? '')] ?? null;
        return $definition?->normalize($block);
    }

    /** @param array<string, mixed> $block */
    public function render(array $block, string $profile): string
    {
        $definition = $this->types[(string) ($block['type'] ?? '')] ?? null;
        return $definition?->render($block, $profile) ?? '';
    }

    /** @return array<string, array{label: string, fields: list<array<string, mixed>>}> */
    public function editorSchemas(): array
    {
        $schemas = [];
        foreach ($this->types as $type => $definition) {
            $schemas[$type] = $definition->editorSchema();
        }
        return $schemas;
    }

    public static function defaults(): self
    {
        if (self::$default === null) {
            self::$default = (new self())
                ->register(new TextBlock())
                ->register(new ImageBlock())
                ->register(new HeadingBlock())
                ->register(new ButtonBlock())
                ->register(new SpacerBlock())
                ->register(new EmbedBlock())
                ->register(new DownloadBlock())
                ->register(new FaqBlock())
                ->register(new FormBlock())
                ->register(new WidgetBlock());
        }
        return self::$default;
    }
}
