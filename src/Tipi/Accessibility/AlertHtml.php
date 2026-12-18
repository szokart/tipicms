<?php

declare(strict_types=1);

namespace Tipi\Accessibility;

/**
 * Wspólny markup komunikatu frontu (.tipi-alert) z rolą alert/status.
 */
final class AlertHtml
{
    public const TYPE_ERROR = 'error';

    public const TYPE_SUCCESS = 'success';

    public const TYPE_INFO = 'info';

    /**
     * @param self::TYPE_*|string $type
     */
    public static function render(
        string $message,
        string $type = self::TYPE_INFO,
        bool $dismissible = true,
        string $extraClass = ''
    ): string {
        $message = trim($message);
        if ($message === '') {
            return '';
        }

        $normalized = strtolower($type);
        if ($normalized === 'danger' || $normalized === '0' || $normalized === self::TYPE_ERROR) {
            $variant = self::TYPE_ERROR;
        } elseif ($normalized === '1' || $normalized === '2' || $normalized === self::TYPE_SUCCESS) {
            $variant = self::TYPE_SUCCESS;
        } else {
            $variant = self::TYPE_INFO;
        }

        $role = $variant === self::TYPE_ERROR ? 'alert' : 'status';
        $live = $variant === self::TYPE_ERROR ? 'assertive' : 'polite';
        $modifier = match ($variant) {
            self::TYPE_ERROR => 'tipi-alert-danger alert-danger',
            self::TYPE_SUCCESS => 'tipi-alert-success alert-success',
            default => 'tipi-alert-info alert-info',
        };
        $icon = match ($variant) {
            self::TYPE_ERROR => 'fa-ban',
            self::TYPE_SUCCESS => 'fa-check',
            default => 'fa-info',
        };

        $close = '';
        if ($dismissible) {
            $close = '<button class="btn-close tipi-alert-close" type="button"'
                . ' data-bs-dismiss="alert" data-dismiss="alert" aria-label="Zamknij"></button>';
        }

        $classes = 'alert ' . $modifier . ' alert-dismissible fade show tipi-alert';
        $safeExtra = trim(preg_replace('/[^a-zA-Z0-9_-]+/', ' ', $extraClass) ?? '');
        if ($safeExtra !== '') {
            $classes .= ' ' . $safeExtra;
        }

        return '<div class="' . $classes . '"'
            . ' role="' . $role . '" aria-live="' . $live . '">'
            . $close
            . '<h4><i class="icon fa ' . $icon . '" aria-hidden="true"></i> '
            . htmlspecialchars($message, ENT_QUOTES, 'UTF-8')
            . '</h4></div>';
    }
}
