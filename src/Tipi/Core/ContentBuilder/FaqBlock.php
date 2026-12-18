<?php

declare(strict_types=1);

namespace Tipi\Core\ContentBuilder;

/**
 * Sekcja FAQ (2.8.0). Lista pytan i odpowiedzi renderowana jako natywny,
 * dostepny z klawiatury akordeon (details/summary). Pytania i odpowiedzi
 * sa zwyklym tekstem; w odpowiedzi zachowywane sa jedynie przelamania linii.
 */
final class FaqBlock implements BlockType
{
    private const MAX_ITEMS = 30;

    public function type(): string
    {
        return 'faq';
    }

    public function normalize(array $block): array
    {
        $items = [];
        foreach (array_slice(is_array($block['items'] ?? null) ? $block['items'] : [], 0, self::MAX_ITEMS) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $question = $this->limit((string) ($item['question'] ?? ''), 300);
            $answer = $this->limit((string) ($item['answer'] ?? ''), 2000);
            if (trim($question) === '' && trim($answer) === '') {
                continue;
            }
            $items[] = ['question' => $question, 'answer' => $answer];
        }

        return [
            'type' => $this->type(),
            'title' => $this->limit((string) ($block['title'] ?? ''), 200),
            'items' => $items,
        ];
    }

    public function render(array $block, string $profile): string
    {
        $block = $this->normalize($block);
        if ($block['items'] === []) {
            return '';
        }

        $html = '<div class="tipi-builder-block tipi-builder-faq">';
        if ($block['title'] !== '') {
            $html .= '<h3 class="tipi-faq-title">'
                . htmlspecialchars($block['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</h3>';
        }
        foreach ($block['items'] as $item) {
            if (trim($item['question']) === '') {
                continue;
            }
            $answer = nl2br(htmlspecialchars($item['answer'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), false);
            $html .= '<details class="tipi-faq-item"><summary class="tipi-faq-question">'
                . htmlspecialchars($item['question'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                . '</summary><div class="tipi-faq-answer">' . $answer . '</div></details>';
        }

        return $html . '</div>';
    }

    public function editorSchema(): array
    {
        return [
            'label' => 'FAQ',
            'fields' => [
                ['name' => 'title', 'type' => 'text', 'max_length' => 200],
                ['name' => 'items', 'type' => 'repeater'],
            ],
        ];
    }

    private function limit(string $value, int $length): string
    {
        return function_exists('mb_substr') ? mb_substr($value, 0, $length) : substr($value, 0, $length);
    }
}
