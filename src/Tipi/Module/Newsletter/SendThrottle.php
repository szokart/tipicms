<?php

declare(strict_types=1);

namespace Tipi\Module\Newsletter;

/**
 * limity wysylki.
 *
 * Skrzynka nadawcy na hostingu ma limit maili na godzine.
 * Przekroczenie go konczy sie blokada konta, wiec kolejka musi sama
 * przycinac porcje zamiast polegac na dobrej woli operatora.
 */
final class SendThrottle
{
    public const DEFAULT_PER_RUN = 25;
    public const DEFAULT_PER_HOUR = 150;

    /** Twardy sufit jednej porcji — chroni przed timeoutem crona. */
    public const MAX_PER_RUN = 200;

    /**
     * Ile wiadomosci wolno wyslac w tym przebiegu.
     *
     * @param int $perRun     limit porcji (0 = domyslny)
     * @param int $perHour    limit godzinowy (0 lub mniej = bez limitu)
     * @param int $sentLastHour ile faktycznie wyszlo w ostatnich 60 minutach
     */
    public static function allowance(int $perRun, int $perHour, int $sentLastHour): int
    {
        $perRun = $perRun > 0 ? min($perRun, self::MAX_PER_RUN) : self::DEFAULT_PER_RUN;

        if ($perHour <= 0) {
            return $perRun;
        }

        $remaining = $perHour - max(0, $sentLastHour);

        if ($remaining <= 0) {
            return 0;
        }

        return min($perRun, $remaining);
    }

    /**
     * Czytelny komunikat dla panelu, gdy limit godzinowy wstrzymal wysylke.
     */
    public static function describeBlock(int $perHour, int $sentLastHour): string
    {
        return 'Limit godzinowy wysylki zostal osiagniety ('
            . $sentLastHour . '/' . $perHour
            . ' wiadomosci w ostatniej godzinie). Kolejka ruszy dalej automatycznie.';
    }

    /**
     * Szacowany czas domkniecia kolejki — panel pokazuje to przy kolejkowaniu,
     * zeby nikt nie czekal na "natychmiastowa" wysylke 400 maili.
     *
     * @return array{minutes: int, label: string}
     */
    public static function estimate(int $pending, int $perRun, int $perHour, int $runEveryMinutes = 1): array
    {
        if ($pending <= 0) {
            return ['minutes' => 0, 'label' => 'kolejka jest pusta'];
        }

        $perRun = $perRun > 0 ? min($perRun, self::MAX_PER_RUN) : self::DEFAULT_PER_RUN;
        $runEveryMinutes = max(1, $runEveryMinutes);

        $byRun = (int) ceil($pending / $perRun) * $runEveryMinutes;
        $byHour = $perHour > 0 ? (int) ceil($pending / $perHour) * 60 : 0;
        $minutes = max($byRun, $byHour);

        if ($minutes < 60) {
            return ['minutes' => $minutes, 'label' => 'ok. ' . $minutes . ' min'];
        }

        $hours = (int) floor($minutes / 60);
        $rest = $minutes % 60;
        $label = 'ok. ' . $hours . ' godz.' . ($rest > 0 ? ' ' . $rest . ' min' : '');

        return ['minutes' => $minutes, 'label' => $label];
    }
}
