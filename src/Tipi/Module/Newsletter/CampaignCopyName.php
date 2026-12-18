<?php

declare(strict_types=1);

namespace Tipi\Module\Newsletter;

/**
 * nazwa kopii kampanii.
 *
 * Klub wysyla te sama tresc do kolejnych list (najpierw sponsorzy, potem
 * media), wiec kopii bywa kilka. Bez numerowania powstawalyby nazwy
 * "Kopia Kopia Kopia Zaproszenie", po ktorych nie da sie nic znalezc.
 */
final class CampaignCopyName
{
    private const PREFIX = 'Kopia ';

    /** Limit kolumny `name` w tabeli kampanii. */
    private const MAX_LENGTH = 190;

    public static function next(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            $name = 'Kampania';
        }

        if (preg_match('~^Kopia (.+?)(?: \((\d+)\))?$~u', $name, $matches) === 1) {
            $base = self::PREFIX . trim($matches[1]);
            $suffix = isset($matches[2]) ? ((int) $matches[2] + 1) : 2;
        } else {
            $base = self::PREFIX . $name;
            $suffix = 0;
        }

        $result = $suffix > 0 ? $base . ' (' . $suffix . ')' : $base;

        if (mb_strlen($result) <= self::MAX_LENGTH) {
            return $result;
        }

        // Przycinamy nazwe bazowa, nie numer — numer odroznia kopie.
        $tail = $suffix > 0 ? ' (' . $suffix . ')' : '';

        return mb_substr($base, 0, self::MAX_LENGTH - mb_strlen($tail)) . $tail;
    }
}
