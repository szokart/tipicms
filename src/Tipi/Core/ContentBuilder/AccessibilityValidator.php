<?php

declare(strict_types=1);

namespace Tipi\Core\ContentBuilder;

/**
 * Walidator dostępności dokumentów Content Buildera.
 *
 * Poziomy: error (blokuje publikację), warning, notice.
 * Zakłada, że tytuł strony poza builderem to H1 — treść buildera zaczyna się od H2.
 */
final class AccessibilityValidator
{
    /** @var list<string> */
    private const BREAKPOINTS = ['xs', 'sm', 'md', 'lg', 'xl', 'xxl'];

    /** @var array<string, string> */
    private const BREAKPOINT_LABELS = [
        'xs' => 'Telefon <576',
        'sm' => 'SM ≥576',
        'md' => 'MD ≥768',
        'lg' => 'LG ≥992',
        'xl' => 'XL ≥1200',
        'xxl' => 'XXL ≥1400',
    ];

    /** @var list<string> */
    private const GENERIC_LINK_LABELS = [
        'kliknij tutaj',
        'kliknij tu',
        'kliknij',
        'tutaj',
        'tu',
        'więcej',
        'wiecej',
        'czytaj więcej',
        'czytaj wiecej',
        'czytaj dalej',
        'dowiedz się więcej',
        'dowiedz sie wiecej',
        'zobacz więcej',
        'zobacz wiecej',
        'więcej informacji',
        'wiecej informacji',
        'link',
        'odnośnik',
        'odnosnik',
        'strona',
        'przejdź dalej',
        'przejdz dalej',
        'click here',
        'here',
        'read more',
        'more',
        'learn more',
        'continue',
    ];

    /**
     * @param array<string, mixed> $document
     * @return list<array{code: string, severity: string, wcag: list<string>, path: string, message: string}>
     */
    public static function validate(array $document): array
    {
        $document = Document::normalize($document);
        $issues = [];

        foreach ($document['rows'] as $rowIndex => $row) {
            if (!is_array($row)) {
                continue;
            }
            $columns = is_array($row['columns'] ?? null) ? $row['columns'] : [];
            foreach ($columns as $columnIndex => $column) {
                if (!is_array($column)) {
                    continue;
                }
                $blocks = is_array($column['blocks'] ?? null) ? $column['blocks'] : [];
                foreach ($blocks as $blockIndex => $block) {
                    if (!is_array($block)) {
                        continue;
                    }
                    $path = 'rows[' . $rowIndex . '].columns[' . $columnIndex . '].blocks[' . $blockIndex . ']';
                    $type = (string) ($block['type'] ?? '');
                    if ($type === 'image') {
                        foreach (self::validateImage($block, $path) as $issue) {
                            $issues[] = $issue;
                        }
                        foreach (self::validateImageLink($block, $path) as $issue) {
                            $issues[] = $issue;
                        }
                        continue;
                    }
                    if ($type === 'button') {
                        foreach (self::validateButton($block, $path) as $issue) {
                            $issues[] = $issue;
                        }
                        continue;
                    }
                    if ($type === 'embed') {
                        foreach (self::validateEmbed($block, $path) as $issue) {
                            $issues[] = $issue;
                        }
                        continue;
                    }
                    if ($type === 'download') {
                        foreach (self::validateDownload($block, $path) as $issue) {
                            $issues[] = $issue;
                        }
                        continue;
                    }
                    if ($type === 'text') {
                        foreach (self::validateHtmlLinks((string) ($block['content'] ?? ''), $path) as $issue) {
                            $issues[] = $issue;
                        }
                        foreach (self::validateHtmlDownloadLinks((string) ($block['content'] ?? ''), $path) as $issue) {
                            $issues[] = $issue;
                        }
                    }
                }
            }
        }

        foreach (self::validateHeadings($document) as $issue) {
            $issues[] = $issue;
        }

        foreach (self::validateSectionBackgrounds($document) as $issue) {
            $issues[] = $issue;
        }

        foreach (self::validateLayoutOrder($document) as $issue) {
            $issues[] = $issue;
        }

        foreach (self::validateHiddenContent($document) as $issue) {
            $issues[] = $issue;
        }

        return $issues;
    }

    /**
     * @param array<string, mixed> $document
     * @return list<array{code: string, severity: string, wcag: list<string>, path: string, message: string}>
     */
    public static function blockingErrors(array $document): array
    {
        $errors = [];
        foreach (self::validate($document) as $issue) {
            if (($issue['severity'] ?? '') === 'error') {
                $errors[] = $issue;
            }
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $document
     */
    public static function assertPublishable(array $document): void
    {
        $errors = self::blockingErrors($document);
        if ($errors === []) {
            return;
        }

        throw new \DomainException(self::summarize($errors));
    }

    /**
     * @param list<array{code?: string, message?: string}> $issues
     */
    public static function summarize(array $issues): string
    {
        if ($issues === []) {
            return '';
        }

        $messages = [];
        foreach ($issues as $issue) {
            $message = trim((string) ($issue['message'] ?? ''));
            if ($message !== '') {
                $messages[] = $message;
            }
        }

        if ($messages === []) {
            return 'Dokument Content Buildera zawiera błędy dostępności.';
        }

        $unique = array_values(array_unique($messages));
        if (count($unique) === 1) {
            return $unique[0];
        }

        return 'Dokument Content Buildera zawiera błędy dostępności: ' . implode(' ', $unique);
    }

    /**
     * @param array<string, mixed> $block
     * @return list<array{code: string, severity: string, wcag: list<string>, path: string, message: string}>
     */
    private static function validateImage(array $block, string $path): array
    {
        $src = trim((string) ($block['src'] ?? ''));
        if ($src === '') {
            return [];
        }

        $decorative = (bool) ($block['decorative'] ?? false);
        $alt = trim((string) ($block['alt'] ?? ''));
        if ($decorative || $alt !== '') {
            return [];
        }

        return [[
            'code' => 'image.alt_missing',
            'severity' => 'error',
            'wcag' => ['1.1.1'],
            'path' => $path,
            'message' => 'Obraz wymaga tekstu alternatywnego albo oznaczenia jako dekoracyjny.',
        ]];
    }

    /**
     * @param array{schema_version?: int, rows: list<array<string, mixed>>} $document
     * @return list<array{code: string, severity: string, wcag: list<string>, path: string, message: string}>
     */
    private static function validateHeadings(array $document): array
    {
        $headings = self::collectHeadings($document);
        if ($headings === []) {
            return [];
        }

        $issues = [];
        $previousLevel = 1;
        $isFirst = true;

        foreach ($headings as $heading) {
            $level = $heading['level'];
            $path = $heading['path'];

            if ($isFirst && $level > 2) {
                $issues[] = [
                    'code' => 'heading.missing_h2',
                    'severity' => 'warning',
                    'wcag' => ['1.3.1', '2.4.6'],
                    'path' => $path,
                    'message' => 'Pierwszy nagłówek w builderze to H' . $level
                        . ' — treść powinna zaczynać się od H2 (H1 to tytuł strony).',
                ];
            } elseif ($level > $previousLevel + 1) {
                $issues[] = [
                    'code' => 'heading.level_skip',
                    'severity' => 'warning',
                    'wcag' => ['1.3.1', '2.4.6'],
                    'path' => $path,
                    'message' => 'Nagłówek przeskakuje poziom (H' . $previousLevel . ' → H' . $level . ').',
                ];
            }

            $previousLevel = $level;
            $isFirst = false;
        }

        return $issues;
    }

    /**
     * @param array{schema_version?: int, rows: list<array<string, mixed>>} $document
     * @return list<array{level: int, path: string}>
     */
    private static function collectHeadings(array $document): array
    {
        $headings = [];

        foreach ($document['rows'] as $rowIndex => $row) {
            if (!is_array($row)) {
                continue;
            }
            $columns = is_array($row['columns'] ?? null) ? $row['columns'] : [];
            foreach ($columns as $columnIndex => $column) {
                if (!is_array($column)) {
                    continue;
                }
                $blocks = is_array($column['blocks'] ?? null) ? $column['blocks'] : [];
                foreach ($blocks as $blockIndex => $block) {
                    if (!is_array($block)) {
                        continue;
                    }
                    $path = 'rows[' . $rowIndex . '].columns[' . $columnIndex . '].blocks[' . $blockIndex . ']';
                    $type = (string) ($block['type'] ?? '');

                    if ($type === 'heading') {
                        if (trim((string) ($block['text'] ?? '')) === '') {
                            continue;
                        }
                        $level = self::headingTagLevel((string) ($block['level'] ?? 'h2'));
                        if ($level !== null) {
                            $headings[] = ['level' => $level, 'path' => $path];
                        }
                        continue;
                    }

                    if ($type === 'text') {
                        foreach (self::extractHtmlHeadingLevels((string) ($block['content'] ?? '')) as $level) {
                            $headings[] = ['level' => $level, 'path' => $path];
                        }
                        continue;
                    }

                    if ($type === 'faq' && trim((string) ($block['title'] ?? '')) !== '') {
                        // FaqBlock renderuje tytuł jako H3.
                        $headings[] = ['level' => 3, 'path' => $path];
                    }
                }
            }
        }

        return $headings;
    }

    private static function headingTagLevel(string $tag): ?int
    {
        if (preg_match('/^h([1-6])$/i', trim($tag), $match) !== 1) {
            return null;
        }

        return (int) $match[1];
    }

    /**
     * @return list<int>
     */
    private static function extractHtmlHeadingLevels(string $html): array
    {
        if ($html === '' || !preg_match_all(
            '/<h([1-6])\b[^>]*>(.*?)<\/h\1>/is',
            $html,
            $matches,
            PREG_SET_ORDER
        )) {
            return [];
        }

        $levels = [];
        foreach ($matches as $match) {
            $text = trim(html_entity_decode(strip_tags($match[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($text === '') {
                continue;
            }
            $levels[] = (int) $match[1];
        }

        return $levels;
    }

    /**
     * @param array<string, mixed> $block
     * @return list<array{code: string, severity: string, wcag: list<string>, path: string, message: string}>
     */
    private static function validateButton(array $block, string $path): array
    {
        $url = trim((string) ($block['url'] ?? ''));
        if ($url === '') {
            return [];
        }

        $label = self::normalizeLinkText((string) ($block['label'] ?? ''));
        if ($label === '') {
            return [[
                'code' => 'button.empty_label',
                'severity' => 'warning',
                'wcag' => ['2.4.4', '4.1.2'],
                'path' => $path,
                'message' => 'Przycisk z adresem URL wymaga opisowej etykiety.',
            ]];
        }

        if (self::isGenericLinkLabel($label)) {
            return [[
                'code' => 'button.generic_label',
                'severity' => 'warning',
                'wcag' => ['2.4.4'],
                'path' => $path,
                'message' => 'Etykieta przycisku jest zbyt ogólna — opisz cel linku (np. „Zapytaj o wycenę”).',
            ]];
        }

        return [];
    }

    /**
     * @param array<string, mixed> $block
     * @return list<array{code: string, severity: string, wcag: list<string>, path: string, message: string}>
     */
    private static function validateEmbed(array $block, string $path): array
    {
        $url = trim((string) ($block['url'] ?? ''));
        if ($url === '' || !EmbedBlock::isEmbeddableUrl($url)) {
            return [];
        }

        $captionsUrl = trim((string) ($block['captions_url'] ?? ''));
        $transcript = trim((string) ($block['transcript'] ?? ''));
        $audioDescriptionUrl = trim((string) ($block['audio_description_url'] ?? ''));
        $issues = [];

        if ($captionsUrl === '' && $transcript === '') {
            $issues[] = [
                'code' => 'embed.captions_or_transcript_missing',
                'severity' => 'warning',
                'wcag' => ['1.2.2', '1.2.3'],
                'path' => $path,
                'message' => 'Osadzone wideo wymaga napisów (link do pliku VTT) albo transkrypcji tekstowej.',
            ];
        }

        if ($audioDescriptionUrl === '') {
            $issues[] = [
                'code' => 'embed.audio_description_missing',
                'severity' => 'warning',
                'wcag' => ['1.2.5'],
                'path' => $path,
                'message' => 'Rozważ dodanie linku do wersji wideo z audiodeskrypcją lub alternatywy tekstowej.',
            ];
        }

        return $issues;
    }

    /**
     * @param array<string, mixed> $block
     * @return list<array{code: string, severity: string, wcag: list<string>, path: string, message: string}>
     */
    private static function validateDownload(array $block, string $path): array
    {
        $url = trim((string) ($block['url'] ?? ''));
        if ($url === '') {
            return [];
        }

        $format = trim((string) ($block['file_format'] ?? ''));
        $size = trim((string) ($block['file_size'] ?? ''));
        $language = trim((string) ($block['language'] ?? ''));
        $issues = [];

        if ($format === '' || $size === '' || $language === '') {
            $issues[] = [
                'code' => 'download.metadata_missing',
                'severity' => 'warning',
                'wcag' => ['1.1.1', '3.1.2'],
                'path' => $path,
                'message' => 'Dokument do pobrania wymaga opisu formatu, rozmiaru i języka pliku.',
            ];
        }

        return $issues;
    }

    /**
     * @return list<array{code: string, severity: string, wcag: list<string>, path: string, message: string}>
     */
    private static function validateHtmlDownloadLinks(string $html, string $path): array
    {
        if ($html === '' || !preg_match_all(
            '/<a\b[^>]*\bhref\s*=\s*(["\'])(.*?)\1[^>]*>([\s\S]*?)<\/a>/iu',
            $html,
            $matches,
            PREG_SET_ORDER
        )) {
            return [];
        }

        $issues = [];
        foreach ($matches as $match) {
            $tag = $match[0];
            $href = trim(html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($href === '' || stripos($href, 'javascript:') === 0) {
                continue;
            }

            $hasDownloadAttr = preg_match('/\bdownload\b/i', $tag) === 1;
            $isFileLink = preg_match(
                '/\.(pdf|doc|docx|xls|xlsx|ppt|pptx|zip|rar|7z|odt|ods|odp)(\?|#|$)/iu',
                $href
            ) === 1;
            if (!$hasDownloadAttr && !$isFileLink) {
                continue;
            }

            $issues[] = [
                'code' => 'link.download_undescribed',
                'severity' => 'warning',
                'wcag' => ['1.1.1', '3.1.2'],
                'path' => $path,
                'message' => 'Link do pobrania pliku w treści HTML — opisz format, rozmiar i język dokumentu w tekście linku.',
            ];
        }

        return $issues;
    }

    /**
     * @param array<string, mixed> $block
     * @return list<array{code: string, severity: string, wcag: list<string>, path: string, message: string}>
     */
    private static function validateImageLink(array $block, string $path): array
    {
        $src = trim((string) ($block['src'] ?? ''));
        $link = trim((string) ($block['link'] ?? ''));
        if ($src === '' || $link === '') {
            return [];
        }

        $decorative = (bool) ($block['decorative'] ?? false);
        $alt = trim((string) ($block['alt'] ?? ''));
        if (!$decorative && $alt !== '') {
            return [];
        }

        return [[
            'code' => 'link.image_without_name',
            'severity' => 'warning',
            'wcag' => ['2.4.4', '1.1.1'],
            'path' => $path,
            'message' => 'Obraz będący linkiem wymaga tekstu alternatywnego opisującego cel.',
        ]];
    }

    /**
     * @return list<array{code: string, severity: string, wcag: list<string>, path: string, message: string}>
     */
    private static function validateHtmlLinks(string $html, string $path): array
    {
        if ($html === '' || !preg_match_all(
            '/<a\b[^>]*\bhref\s*=\s*(["\'])(.*?)\1[^>]*>([\s\S]*?)<\/a>/iu',
            $html,
            $matches,
            PREG_SET_ORDER
        )) {
            return [];
        }

        $issues = [];
        foreach ($matches as $match) {
            $href = trim(html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($href === '' || stripos($href, 'javascript:') === 0) {
                continue;
            }

            $accessibleName = self::extractLinkAccessibleName($match[3]);
            if ($accessibleName === '') {
                $issues[] = [
                    'code' => 'link.empty_text',
                    'severity' => 'warning',
                    'wcag' => ['2.4.4', '4.1.2'],
                    'path' => $path,
                    'message' => 'Link w treści HTML nie ma opisowego tekstu.',
                ];
                continue;
            }

            if (self::isGenericLinkLabel($accessibleName)) {
                $issues[] = [
                    'code' => 'link.generic_text',
                    'severity' => 'warning',
                    'wcag' => ['2.4.4'],
                    'path' => $path,
                    'message' => 'Link w treści HTML ma zbyt ogólny tekst — opisz cel linku w kontekście.',
                ];
            }
        }

        return $issues;
    }

    private static function extractLinkAccessibleName(string $innerHtml): string
    {
        $text = self::normalizeLinkText($innerHtml);
        if ($text !== '') {
            return $text;
        }

        if (preg_match_all('/<img\b[^>]*\balt\s*=\s*(["\'])(.*?)\1/iu', $innerHtml, $images, PREG_SET_ORDER)) {
            foreach ($images as $image) {
                $alt = self::normalizeLinkText(html_entity_decode($image[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if ($alt !== '') {
                    return $alt;
                }
            }
        }

        return '';
    }

    private static function normalizeLinkText(string $text): string
    {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', trim($text)) ?? trim($text);
        if ($text === '') {
            return '';
        }

        return function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
    }

    private static function isGenericLinkLabel(string $normalizedLabel): bool
    {
        return in_array($normalizedLabel, self::GENERIC_LINK_LABELS, true);
    }

    /**
     * @param array{schema_version?: int, rows: list<array<string, mixed>>} $document
     * @return list<array{code: string, severity: string, wcag: list<string>, path: string, message: string}>
     */
    private static function validateSectionBackgrounds(array $document): array
    {
        $issues = [];

        foreach ($document['rows'] as $rowIndex => $row) {
            if (!is_array($row)) {
                continue;
            }

            $settings = is_array($row['settings'] ?? null) ? $row['settings'] : [];
            foreach (self::sectionBackgroundIssues(
                $settings,
                'rows[' . $rowIndex . '].settings'
            ) as $issue) {
                $issues[] = $issue;
            }

            $columns = is_array($row['columns'] ?? null) ? $row['columns'] : [];
            foreach ($columns as $columnIndex => $column) {
                if (!is_array($column)) {
                    continue;
                }
                $columnSettings = is_array($column['settings'] ?? null) ? $column['settings'] : [];
                foreach (self::sectionBackgroundIssues(
                    $columnSettings,
                    'rows[' . $rowIndex . '].columns[' . $columnIndex . '].settings',
                    true
                ) as $issue) {
                    $issues[] = $issue;
                }
            }
        }

        return $issues;
    }

    /**
     * @param array<string, mixed> $settings
     * @return list<array{code: string, severity: string, wcag: list<string>, path: string, message: string}>
     */
    private static function sectionBackgroundIssues(array $settings, string $path, bool $column = false): array
    {
        $backgroundColor = ColorContrast::normalizeHex((string) ($settings['background_color'] ?? ''));
        $themeClass = (string) ($settings['theme_class'] ?? '');

        $effectiveBackground = $backgroundColor;
        if ($effectiveBackground === null && isset(ColorContrast::THEME_BACKGROUNDS[$themeClass])) {
            $effectiveBackground = ColorContrast::THEME_BACKGROUNDS[$themeClass];
        }

        if ($effectiveBackground === null) {
            return [];
        }

        if (ColorContrast::meetsAaText(ColorContrast::DEFAULT_TEXT, $effectiveBackground)) {
            return [];
        }

        $ratio = ColorContrast::contrastRatio(ColorContrast::DEFAULT_TEXT, $effectiveBackground);
        $ratioLabel = $ratio !== null ? number_format($ratio, 1, ',', '') : '?';

        return [[
            'code' => 'section.contrast_low',
            'severity' => 'warning',
            'wcag' => ['1.4.3'],
            'path' => $path,
            'message' => ($column ? 'Kolor tła kolumny' : 'Kolor tła sekcji')
                . ' ma niski kontrast wobec domyślnego tekstu ('
                . $ratioLabel . ':1, wymagane minimum 4,5:1).',
        ]];
    }

    /**
     * @param array{schema_version?: int, rows: list<array<string, mixed>>} $document
     * @return list<array{code: string, severity: string, wcag: list<string>, path: string, message: string}>
     */
    private static function validateLayoutOrder(array $document): array
    {
        $issues = [];

        foreach ($document['rows'] as $rowIndex => $row) {
            if (!is_array($row)) {
                continue;
            }
            $columns = is_array($row['columns'] ?? null) ? $row['columns'] : [];
            if (count($columns) < 2) {
                continue;
            }

            $ordering = [];
            foreach ($columns as $columnIndex => $column) {
                if (!is_array($column)) {
                    continue;
                }
                $settings = is_array($column['settings'] ?? null) ? $column['settings'] : [];
                $ordering[] = [
                    'index' => $columnIndex,
                    'order' => (int) ($settings['mobile_order'] ?? 0),
                ];
            }

            if (count($ordering) < 2) {
                continue;
            }

            usort($ordering, static function (array $left, array $right): int {
                if ($left['order'] !== $right['order']) {
                    return $left['order'] <=> $right['order'];
                }

                return $left['index'] <=> $right['index'];
            });

            $visualIndices = array_column($ordering, 'index');
            $domIndices = array_keys($columns);
            if ($visualIndices === array_values($domIndices)) {
                continue;
            }

            $issues[] = [
                'code' => 'layout.mobile_order',
                'severity' => 'warning',
                'wcag' => ['1.3.2', '2.4.3'],
                'path' => 'rows[' . $rowIndex . ']',
                'message' => 'Kolejność kolumn na urządzeniach mobilnych różni się od kolejności w kodzie — upewnij się, że sens treści jest zachowany dla czytników ekranu.',
            ];
        }

        return $issues;
    }

    /**
     * @param array{schema_version?: int, rows: list<array<string, mixed>>} $document
     * @return list<array{code: string, severity: string, wcag: list<string>, path: string, message: string}>
     */
    private static function validateHiddenContent(array $document): array
    {
        $issues = [];

        foreach ($document['rows'] as $rowIndex => $row) {
            if (!is_array($row)) {
                continue;
            }

            $rowSettings = is_array($row['settings'] ?? null) ? $row['settings'] : [];
            $rowHidden = self::normalizeHiddenBreakpoints($rowSettings['hidden'] ?? []);
            $columns = is_array($row['columns'] ?? null) ? $row['columns'] : [];

            if ($rowHidden !== [] && self::columnsHaveContent($columns)) {
                $issues[] = self::hiddenContentIssue(
                    'layout.content_hidden',
                    'rows[' . $rowIndex . '].settings',
                    'Sekcja jest ukryta na breakpointach: ' . self::formatBreakpointList($rowHidden)
                        . ' — upewnij się, że nie tracisz istotnej informacji na tych urządzeniach.'
                );
            }

            foreach ($columns as $columnIndex => $column) {
                if (!is_array($column)) {
                    continue;
                }
                $columnSettings = is_array($column['settings'] ?? null) ? $column['settings'] : [];
                $columnHidden = self::normalizeHiddenBreakpoints($columnSettings['hidden'] ?? []);
                if ($columnHidden === [] || !self::columnHasContent($column)) {
                    continue;
                }

                $issues[] = self::hiddenContentIssue(
                    'layout.content_hidden',
                    'rows[' . $rowIndex . '].columns[' . $columnIndex . '].settings',
                    'Kolumna jest ukryta na breakpointach: ' . self::formatBreakpointList($columnHidden)
                        . ' — upewnij się, że nie tracisz istotnej informacji na tych urządzeniach.'
                );
            }
        }

        return $issues;
    }

    /**
     * @param list<array<string, mixed>> $columns
     */
    private static function columnsHaveContent(array $columns): bool
    {
        foreach ($columns as $column) {
            if (is_array($column) && self::columnHasContent($column)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $column
     */
    private static function columnHasContent(array $column): bool
    {
        $blocks = is_array($column['blocks'] ?? null) ? $column['blocks'] : [];
        foreach ($blocks as $block) {
            if (is_array($block) && self::blockHasContent($block)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $block
     */
    private static function blockHasContent(array $block): bool
    {
        $type = (string) ($block['type'] ?? '');

        return match ($type) {
            'text' => trim(html_entity_decode(strip_tags((string) ($block['content'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8')) !== '',
            'heading' => trim((string) ($block['text'] ?? '')) !== '',
            'image' => trim((string) ($block['src'] ?? '')) !== '',
            'button' => trim((string) ($block['label'] ?? '')) !== '' || trim((string) ($block['url'] ?? '')) !== '',
            'faq' => self::faqHasContent($block),
            'embed' => trim((string) ($block['url'] ?? '')) !== '',
            'download' => trim((string) ($block['url'] ?? '')) !== '',
            'widget' => trim((string) ($block['tag'] ?? '')) !== '',
            'spacer' => false,
            default => true,
        };
    }

    /**
     * @param array<string, mixed> $block
     */
    private static function faqHasContent(array $block): bool
    {
        if (trim((string) ($block['title'] ?? '')) !== '') {
            return true;
        }

        foreach (is_array($block['items'] ?? null) ? $block['items'] : [] as $item) {
            if (!is_array($item)) {
                continue;
            }
            if (trim((string) ($item['question'] ?? '')) !== '' || trim((string) ($item['answer'] ?? '')) !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private static function normalizeHiddenBreakpoints(mixed $hidden): array
    {
        if (!is_array($hidden)) {
            return [];
        }

        return array_values(array_intersect(self::BREAKPOINTS, array_map('strval', $hidden)));
    }

    /**
     * @param list<string> $breakpoints
     */
    private static function formatBreakpointList(array $breakpoints): string
    {
        $labels = [];
        foreach ($breakpoints as $breakpoint) {
            $labels[] = self::BREAKPOINT_LABELS[$breakpoint] ?? $breakpoint;
        }

        return implode(', ', $labels);
    }

    /**
     * @return array{code: string, severity: string, wcag: list<string>, path: string, message: string}
     */
    private static function hiddenContentIssue(string $code, string $path, string $message): array
    {
        return [
            'code' => $code,
            'severity' => 'warning',
            'wcag' => ['1.4.10', '1.3.2'],
            'path' => $path,
            'message' => $message,
        ];
    }
}
